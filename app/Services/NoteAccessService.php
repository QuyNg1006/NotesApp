<?php
namespace App\Services;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class NoteAccessService
{
    public function check(Request $request, Note $note, bool $write = false, bool $owner = false): void
    {
        $isOwner = (int) $note->user_id === (int) $request->user()->id;
        $permission = $isOwner ? 'edit' : DB::table('note_shares')->where('note_id', $note->id)
            ->where('user_id', $request->user()->id)->value('permission');
        abort_unless(in_array($permission, ['read', 'edit'], true) && (! $owner || $isOwner) && (! $write || $permission === 'edit'), 403);
        $hash = DB::table('note_passwords')->where('note_id', $note->id)->value('password_hash');
        $encodedPassword = $request->header('X-Note-Password-Encoded');
        $password = $encodedPassword === null ? (string) $request->header('X-Note-Password', '') : rawurldecode($encodedPassword);
        if ($hash && ! Hash::check($password, $hash)) {
            throw ValidationException::withMessages(['note_password' => 'Mật khẩu ghi chú không đúng.']);
        }
    }

    public function locked(Note $note): bool
    {
        return DB::table('note_passwords')->where('note_id', $note->id)->exists();
    }
}
