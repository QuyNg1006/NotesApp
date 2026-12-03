<?php
namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\NoteAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class NoteController extends Controller
{
    public function __construct(private NoteAccessService $access) {}

    private function payload(Note $note, bool $locked = false): array
    {
        $data = $note->only(['id', 'title', 'content', 'is_pinned', 'pinned_at', 'created_at', 'updated_at', 'revision', 'client_id']);
        $data['locked'] = $locked;
        $data['shared'] = DB::table('note_shares')->where('note_id', $note->id)->exists();
        if ($locked) {
            $data['title'] = null;
            $data['content'] = null;
            $data['tags'] = [];
            $data['images'] = [];
        } else {
            $data['tags'] = $note->tags()->select('tags.id', 'tags.name')->get()->map(fn ($tag) => $tag->only(['id','name']));
            $data['images'] = $note->images()->get()->map(fn ($image) => $image->only(['id','original_name','mime_type','file_size']) + ['url' => '/api/notes/'.$note->id.'/images/'.$image->id]);
        }
        return $data;
    }

    public function index(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:255', 'tag_ids' => 'sometimes|array|max:100', 'tag_ids.*' => 'integer|distinct']);
        $query = $request->user()->notes()->where('is_archived', false);
        $unlocked = fn ($q) => $q->whereNotExists(fn ($sub) => $sub->selectRaw('1')->from('note_passwords')->whereColumn('note_passwords.note_id', 'notes.id'));
        if (($search = trim($data['q'] ?? '')) !== '') {
            $unlocked($query);
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$search.'%')->orWhere('content', 'like', '%'.$search.'%'));
        }
        foreach ($data['tag_ids'] ?? [] as $tagId) {
            $unlocked($query);
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $tagId)->where('tags.user_id', $request->user()->id));
        }
        $notes = $query->orderByDesc('is_pinned')->orderByDesc('pinned_at')->orderByDesc('updated_at')->orderByDesc('id')->get();
        return response()->json($notes->map(fn ($note) => $this->payload($note, $this->access->locked($note))))->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:255', 'content' => 'nullable|string|max:1000000', 'client_id' => 'sometimes|uuid']);
        // client_id is a per-owner idempotency key for replay after an interrupted create.
        if (isset($data['client_id'])) {
            $note = Note::withTrashed()->firstOrCreate(['user_id' => $request->user()->id, 'client_id' => $data['client_id']], $data);
            abort_if($note->trashed(), 409, 'This offline note was already deleted.');
            $this->access->check($request, $note, true, true);
            if ($request->header('X-Offline-Sync') === '1') {
                abort_if($this->access->locked($note) || DB::table('note_shares')->where('note_id', $note->id)->exists(), 409, 'Note is now locked or shared.');
            }
        } else {
            $note = $request->user()->notes()->create($data);
        }
        $created = $note->wasRecentlyCreated;
        return response()->json($this->payload($note->refresh()), $created ? 201 : 200)->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, Note $note)
    {
        $this->access->check($request, $note);
        return response()->json($this->payload($note))->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, Note $note)
    {
        $data = $request->validate(['title' => 'sometimes|required|string|max:255', 'content' => 'sometimes|nullable|string|max:1000000', 'base_revision' => 'sometimes|integer|min:0']);
        return DB::transaction(function () use ($request, $note, $data) {
            $note = Note::query()->lockForUpdate()->findOrFail($note->id);
            $this->access->check($request, $note, true);
            if ($request->header('X-Offline-Sync') === '1') {
                abort_if($this->access->locked($note) || DB::table('note_shares')->where('note_id', $note->id)->exists(), 409, 'Note is now locked or shared.');
                abort_unless((int) $note->user_id === (int) $request->user()->id, 403);
            }
            abort_if(isset($data['base_revision']) && (int) $data['base_revision'] !== $note->revision, 409, 'Note changed on server. Reload before retrying.');
            unset($data['base_revision']);
            $note->fill($data);
            if ($note->isDirty()) { $note->revision++; $note->save(); }
            return response()->json($this->payload($note))->header('Cache-Control', 'no-store');
        });
    }

    public function pin(Request $request, Note $note)
    {
        $data = $request->validate(['is_pinned' => 'required|boolean']);
        $this->access->check($request, $note, true, true);
        if ($note->is_pinned !== (bool) $data['is_pinned']) {
            $note->is_pinned = (bool) $data['is_pinned'];
            $note->pinned_at = $note->is_pinned ? now() : null;
            $note->save();
        }
        return response()->json($this->payload($note))->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, Note $note)
    {
        $data = $request->validate(['base_revision' => 'sometimes|integer|min:0']);
        DB::transaction(function () use ($request, $note, $data) {
            $note = Note::query()->lockForUpdate()->findOrFail($note->id);
            $this->access->check($request, $note, true, true);
            abort_if(isset($data['base_revision']) && (int) $data['base_revision'] !== $note->revision, 409);
            $images = $note->images()->get();
            $note->images()->delete();
            $note->tags()->detach();
            DB::table('note_shares')->where('note_id', $note->id)->delete();
            DB::table('note_passwords')->where('note_id', $note->id)->delete();
            $note->delete(); // retain tombstone for offline create replay; no trash UI.
            DB::afterCommit(function () use ($images) {
                foreach ($images as $image) { Storage::disk($image->disk)->delete($image->path); }
            });
        });
        return response()->noContent();
    }
}
