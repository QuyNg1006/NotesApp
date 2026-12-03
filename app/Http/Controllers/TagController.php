<?php
namespace App\Http\Controllers;
use App\Models\Note;
use App\Models\Tag;
use App\Services\NoteAccessService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index(Request $request) { return $request->user()->tags()->orderBy('name')->get(['id','name']); }
    private function own(Request $request, Tag $tag): void { abort_unless((int) $tag->user_id === (int) $request->user()->id, 403); }
    private function data(Request $request, ?Tag $tag = null): array {
        $unique = Rule::unique('tags','name')->where('user_id', $request->user()->id);
        if ($tag) { $unique->ignore($tag->id); }
        return $request->validate(['name' => ['required','string','max:100',$unique]]);
    }
    public function store(Request $request) { return response()->json($request->user()->tags()->create($this->data($request))->only(['id','name']),201); }
    public function update(Request $request, Tag $tag) { $this->own($request,$tag); $tag->update($this->data($request,$tag)); return $tag->only(['id','name']); }
    public function destroy(Request $request, Tag $tag) { $this->own($request,$tag); $tag->delete(); return response()->noContent(); }
    public function sync(Request $request, Note $note, NoteAccessService $access) {
        $access->check($request,$note,true,true);
        $data = $request->validate(['tag_ids' => 'present|array|max:100', 'tag_ids.*' => ['integer','distinct',Rule::exists('tags','id')->where('user_id',$request->user()->id)]]);
        $note->tags()->sync($data['tag_ids']);
        return $note->tags()->get(['tags.id','tags.name'])->map(fn ($tag) => $tag->only(['id','name']));
    }
}
