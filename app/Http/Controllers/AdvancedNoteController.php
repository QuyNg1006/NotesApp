<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdvancedNoteController extends Controller
{
    private function access(Request $request, Note $note, bool $write = false, bool $owner = false): void
    {
        app(\App\Services\NoteAccessService::class)->check($request, $note, $write, $owner);
    }

    public function shared(Request $request)
    {
        // Do not return the title or content of a locked note before password verification.
        return response()->json(DB::table('note_shares')->join('notes', 'notes.id', '=', 'note_shares.note_id')
            ->join('users', 'users.id', '=', 'notes.user_id')
            ->leftJoin('note_passwords', 'note_passwords.note_id', '=', 'notes.id')
            ->where('note_shares.user_id', $request->user()->id)->whereNull('notes.deleted_at')
            ->select('notes.id', 'note_shares.permission', 'note_shares.created_at as shared_at',
                'users.name as owner_name', 'users.email as owner_email', 'note_passwords.note_id as locked')
            ->selectRaw('CASE WHEN note_passwords.note_id IS NULL THEN notes.title ELSE NULL END AS title')
            ->selectRaw('CASE WHEN note_passwords.note_id IS NULL THEN notes.content ELSE NULL END AS content')
            ->orderByDesc('note_shares.created_at')->get())->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, Note $note)
    {
        $this->access($request, $note);
        return app(NoteController::class)->show($request, $note);
    }

    public function update(Request $request, Note $note)
    {
        return app(NoteController::class)->update($request, $note);
    }

    public function destroy(Request $request, Note $note)
    {
        return app(NoteController::class)->destroy($request, $note);
    }

    public function setPassword(Request $request, Note $note)
    {
        return DB::transaction(function () use ($request, $note) {
            $note = Note::query()->lockForUpdate()->findOrFail($note->id);
            $this->access($request, $note, true, true);
            $data = $request->validate(['password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', function ($attribute, $value, $fail) { if (is_string($value) && strlen($value)>72) $fail('Password must not exceed 72 UTF-8 bytes.'); }]]);
            DB::table('note_passwords')->updateOrInsert(['note_id' => $note->id], [
                'password_hash' => Hash::make($data['password']), 'updated_at' => now(), 'created_at' => now(),
            ]);
            \App\Services\NoteRealtime::changed($note, 'security');
            return response()->noContent();
        });
    }

    public function removePassword(Request $request, Note $note)
    {
        return DB::transaction(function () use ($request, $note) {
            $note = Note::query()->lockForUpdate()->findOrFail($note->id);
            $this->access($request, $note, true, true);
            DB::table('note_passwords')->where('note_id', $note->id)->delete();
            \App\Services\NoteRealtime::changed($note, 'security');
            return response()->noContent();
        });
    }

    public function shares(Request $request, Note $note)
    {
        $this->access($request, $note, false, true);
        return DB::table('note_shares')->join('users', 'users.id', '=', 'note_shares.user_id')
            ->where('note_id', $note->id)->select('users.id', 'users.name', 'users.email', 'note_shares.permission', 'note_shares.created_at')->get();
    }

    public function share(Request $request, Note $note)
    {
        return DB::transaction(function () use ($request, $note) {
            $note = Note::query()->lockForUpdate()->findOrFail($note->id);
            $this->access($request, $note, true, true);
            $data = $request->validate(['emails' => ['required', 'array', 'min:1', 'max:50'], 'emails.*' => ['required', 'email', 'distinct', 'exists:users,email'], 'permission' => ['required', 'in:read,edit']]);
            $users = User::whereIn('email', $data['emails'])->get();
            if ($users->contains('id', $request->user()->id)) {
                throw ValidationException::withMessages(['emails' => 'Không thể chia sẻ ghi chú với chính mình.']);
            }
            DB::transaction(function () use ($users, $note, $data) {
                foreach ($users as $user) {
                    DB::table('note_shares')->updateOrInsert(
                        ['note_id' => $note->id, 'user_id' => $user->id],
                        fn (bool $exists) => $exists
                            ? ['permission' => $data['permission'], 'updated_at' => now()]
                            : ['permission' => $data['permission'], 'created_at' => now(), 'updated_at' => now()]
                    );
                }
            });
            \App\Services\NoteRealtime::changed($note, 'sharing');
            return response()->noContent();
        });
    }

    public function revoke(Request $request, Note $note, User $recipient)
    {
        return DB::transaction(function () use ($request, $note, $recipient) {
            $note = Note::query()->lockForUpdate()->findOrFail($note->id);
            $this->access($request, $note, true, true);
            DB::table('note_shares')->where('note_id', $note->id)->where('user_id', $recipient->id)->delete();
            \App\Services\NoteRealtime::changed($note, 'sharing', [(int)$recipient->id]);
            return response()->noContent();
        });
    }

}
