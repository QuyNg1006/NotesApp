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
    public function index(Request $request)
    {
        return DB::table('notes')->leftJoin('note_passwords', 'note_passwords.note_id', '=', 'notes.id')
            ->where('notes.user_id', $request->user()->id)->whereNull('notes.deleted_at')
            ->select('notes.id', 'note_passwords.note_id as locked')
            ->selectRaw('CASE WHEN note_passwords.note_id IS NULL THEN notes.title ELSE NULL END AS title')
            ->orderByDesc('notes.updated_at')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
        ]);
        $note = $request->user()->notes()->create($data);
        return response()->json(['id' => $note->id], 201);
    }

    private function access(Request $request, Note $note, bool $write = false, bool $owner = false): void
    {
        $isOwner = (int) $note->user_id === (int) $request->user()->id;
        $permission = $isOwner ? 'edit' : DB::table('note_shares')
            ->where('note_id', $note->id)->where('user_id', $request->user()->id)->value('permission');
        abort_unless($permission && (! $owner || $isOwner) && (! $write || $permission === 'edit'), 403);

        $hash = DB::table('note_passwords')->where('note_id', $note->id)->value('password_hash');
        $encodedPassword = $request->header('X-Note-Password-Encoded');
        $password = $encodedPassword === null ? (string) $request->header('X-Note-Password', '') : rawurldecode($encodedPassword);
        if ($hash && ! Hash::check($password, $hash)) {
            throw ValidationException::withMessages(['note_password' => 'Mật khẩu ghi chú không đúng.']);
        }
    }

    public function shared(Request $request)
    {
        // Do not return the title or content of a locked note before password verification.
        return DB::table('note_shares')->join('notes', 'notes.id', '=', 'note_shares.note_id')
            ->join('users', 'users.id', '=', 'notes.user_id')
            ->leftJoin('note_passwords', 'note_passwords.note_id', '=', 'notes.id')
            ->where('note_shares.user_id', $request->user()->id)->whereNull('notes.deleted_at')
            ->select('notes.id', 'note_shares.permission', 'note_shares.created_at as shared_at',
                'users.name as owner_name', 'users.email as owner_email', 'note_passwords.note_id as locked')
            ->selectRaw('CASE WHEN note_passwords.note_id IS NULL THEN notes.title ELSE NULL END AS title')
            ->orderByDesc('note_shares.created_at')->get();
    }

    public function show(Request $request, Note $note)
    {
        $this->access($request, $note);
        return response()->json($note->only(['id', 'title', 'content', 'updated_at']));
    }

    public function update(Request $request, Note $note)
    {
        $this->access($request, $note, true);
        $data = $request->validate(['title' => ['sometimes', 'required', 'string', 'max:255'], 'content' => ['sometimes', 'nullable', 'string']]);
        $note->update($data);
        return response()->json($note->only(['id', 'title', 'content', 'updated_at']));
    }

    public function destroy(Request $request, Note $note)
    {
        $this->access($request, $note, true, true);
        $note->delete();
        return response()->noContent();
    }

    public function setPassword(Request $request, Note $note)
    {
        $this->access($request, $note, true, true);
        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'max:72', 'confirmed']]);
        DB::table('note_passwords')->updateOrInsert(['note_id' => $note->id], [
            'password_hash' => Hash::make($data['password']), 'updated_at' => now(), 'created_at' => now(),
        ]);
        return response()->noContent();
    }

    public function removePassword(Request $request, Note $note)
    {
        $this->access($request, $note, true, true);
        DB::table('note_passwords')->where('note_id', $note->id)->delete();
        return response()->noContent();
    }

    public function shares(Request $request, Note $note)
    {
        $this->access($request, $note, false, true);
        return DB::table('note_shares')->join('users', 'users.id', '=', 'note_shares.user_id')
            ->where('note_id', $note->id)->select('users.id', 'users.name', 'users.email', 'note_shares.permission', 'note_shares.created_at')->get();
    }

    public function share(Request $request, Note $note)
    {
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
        return response()->noContent();
    }

    public function revoke(Request $request, Note $note, User $recipient)
    {
        $this->access($request, $note, true, true);
        DB::table('note_shares')->where('note_id', $note->id)->where('user_id', $recipient->id)->delete();
        return response()->noContent();
    }
}
