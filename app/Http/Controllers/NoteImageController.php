<?php
namespace App\Http\Controllers;
use App\Models\Note;
use App\Models\NoteImage;
use App\Services\NoteAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class NoteImageController extends Controller
{
    public function __construct(private NoteAccessService $access) {}
    public function store(Request $request, Note $note) {
        $this->access->check($request,$note,true);
        $request->validate(['images' => 'required|array|min:1|max:10','images.*' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120']);
        $paths = [];
        try {
            $result = DB::transaction(function () use ($request,$note,&$paths) {
                $note = Note::query()->lockForUpdate()->findOrFail($note->id);
                $this->access->check($request,$note,true);
                return collect($request->file('images'))->map(function ($file) use ($note,&$paths) {
                    $path = $file->store('note-images/'.$note->id,'local');
                    abort_unless($path,500,'Image storage failed.');
                    $paths[] = $path;
                    $image = $note->images()->create(['disk'=>'local','path'=>$path,'original_name'=>mb_substr($file->getClientOriginalName(),0,255),'mime_type'=>$file->getMimeType(),'file_size'=>$file->getSize()]);
                    return $image->only(['id','original_name','mime_type','file_size']) + ['url'=>'/api/notes/'.$note->id.'/images/'.$image->id];
                });
            });
        } catch (\Throwable $e) { Storage::disk('local')->delete($paths); throw $e; }
        \App\Services\NoteRealtime::changed($note);
        return response()->json($result,201);
    }
    private function belongs(Note $note, NoteImage $image): void { abort_unless((int)$image->note_id === (int)$note->id,404); }
    public function show(Request $request, Note $note, NoteImage $image) {
        $this->access->check($request,$note); $this->belongs($note,$image);
        abort_unless(Storage::disk($image->disk)->exists($image->path),404);
        return Storage::disk($image->disk)->response($image->path,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Type'=>$image->mime_type]);
    }
    public function destroy(Request $request, Note $note, NoteImage $image) {
        $this->access->check($request,$note,true); $this->belongs($note,$image);
        $image->delete(); Storage::disk($image->disk)->delete($image->path);
        \App\Services\NoteRealtime::changed($note);
        return response()->noContent();
    }
}
