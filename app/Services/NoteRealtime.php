<?php
namespace App\Services;
use App\Events\NoteChanged;
use App\Models\Note;
use Illuminate\Support\Facades\DB;

class NoteRealtime
{
    public static function recipients(Note $note): array {
        return array_values(array_unique([(int)$note->user_id, ...DB::table('note_shares')->where('note_id',$note->id)->pluck('user_id')->map(fn($id)=>(int)$id)->all()]));
    }
    public static function changed(Note $note, string $kind='updated', array $extra=[]): void {
        $ids=array_values(array_unique([...self::recipients($note), ...$extra]));
        $id=(int)$note->id;
        DB::afterCommit(function () use ($ids,$id,$kind) {
            try { event(new NoteChanged($ids,$id,$kind)); } catch (\Throwable $e) { report($e); }
        });
    }
}
