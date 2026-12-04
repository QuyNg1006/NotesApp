<?php

use App\Models\User;
use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->other = User::factory()->create();
    $this->actingAs($this->owner);
});

test('create read edit search and delete a note', function () {
    $id = $this->postJson('/api/notes', ['title'=>'Study','content'=>'Laravel example'])->assertCreated()->json('id');
    $this->getJson('/api/notes?q=Laravel')->assertOk()->assertJsonCount(1);
    $this->getJson('/api/notes?q=Study')->assertOk()->assertJsonCount(1);
    $this->getJson('/api/notes/'.$id)->assertOk()->assertJsonPath('title','Study');
    $this->patchJson('/api/notes/'.$id,['content'=>'Updated','base_revision'=>0])->assertOk()->assertJsonPath('revision',1);
    $this->patchJson('/api/notes/'.$id,['content'=>'Stale','base_revision'=>0])->assertConflict();
    $this->deleteJson('/api/notes/'.$id,['base_revision'=>1])->assertNoContent();
    $this->getJson('/api/notes/'.$id)->assertNotFound();
});

test('offline create replay does not duplicate or resurrect notes', function () {
    $data = ['title'=>'Offline','client_id'=>(string) \Illuminate\Support\Str::uuid()];
    $id = $this->postJson('/api/notes',$data)->assertCreated()->json('id');
    $this->postJson('/api/notes',$data)->assertOk()->assertJsonPath('id',$id);
    $this->getJson('/api/notes')->assertJsonCount(1);
    $this->deleteJson('/api/notes/'.$id)->assertNoContent();
    $this->postJson('/api/notes',$data)->assertConflict();
});

test('pin sorting uses pin time and unpin clears it', function () {
    $a = $this->postJson('/api/notes',['title'=>'A'])->json('id');
    $b = $this->postJson('/api/notes',['title'=>'B'])->json('id');
    $this->patchJson('/api/notes/'.$a.'/pin',['is_pinned'=>true])->assertOk();
    $this->travel(2)->seconds();
    $this->patchJson('/api/notes/'.$b.'/pin',['is_pinned'=>true])->assertOk();
    $this->getJson('/api/notes')->assertJsonPath('0.id',$b)->assertJsonPath('1.id',$a);
    $this->patchJson('/api/notes/'.$b.'/pin',['is_pinned'=>false])->assertOk()->assertJsonPath('pinned_at',null);
    $this->getJson('/api/notes')->assertJsonPath('0.id',$a);
});

test('labels rename filter and delete without deleting notes', function () {
    $id = $this->postJson('/api/notes',['title'=>'Note'])->json('id');
    $tag = $this->postJson('/api/tags',['name'=>'Study'])->assertCreated()->json('id');
    $tag2 = $this->postJson('/api/tags',['name'=>'Work'])->assertCreated()->json('id');
    $this->putJson('/api/notes/'.$id.'/tags',['tag_ids'=>[$tag,$tag2]])->assertOk()->assertJsonCount(2);
    $this->patchJson('/api/tags/'.$tag,['name'=>'Learning'])->assertOk();
    $this->getJson('/api/notes?tag_ids[]='.$tag)->assertOk()->assertJsonCount(1)->assertSee('Learning');
    $this->deleteJson('/api/tags/'.$tag)->assertNoContent();
    $this->getJson('/api/notes/'.$id)->assertOk();
    $this->getJson('/api/notes?tag_ids[]='.$tag)->assertJsonCount(0);
});

test('other users cannot access private notes or tags', function () {
    $id = $this->postJson('/api/notes',['title'=>'Secret'])->json('id');
    $tag = $this->postJson('/api/tags',['name'=>'Private'])->json('id');
    $this->actingAs($this->other)->getJson('/api/notes')->assertJsonCount(0);
    $this->getJson('/api/notes/'.$id)->assertForbidden();
    $this->patchJson('/api/notes/'.$id,['title'=>'Intrusion'])->assertForbidden();
    $this->deleteJson('/api/notes/'.$id)->assertForbidden();
    $this->deleteJson('/api/tags/'.$tag)->assertForbidden();
    $otherNote = $this->postJson('/api/notes',['title'=>'Own'])->json('id');
    $this->putJson('/api/notes/'.$otherNote.'/tags',['tag_ids'=>[$tag]])->assertUnprocessable();
});

test('locked notes hide content in listing and search and enforce share rights', function () {
    $note = Note::create(['user_id'=>$this->owner->id,'title'=>'Hidden','content'=>'Secret']);
    DB::table('note_passwords')->insert(['note_id'=>$note->id,'password_hash'=>Hash::make('secret123'),'created_at'=>now(),'updated_at'=>now()]);
    $url = '/api/notes/'.$note->id;
    $this->getJson('/api/notes')->assertJsonPath('0.locked',true)->assertJsonPath('0.title',null)->assertJsonPath('0.content',null);
    $this->getJson('/api/notes?q=Secret')->assertJsonCount(0);
    $this->getJson($url)->assertUnprocessable();
    DB::table('note_shares')->insert(['note_id'=>$note->id,'user_id'=>$this->other->id,'permission'=>'read','created_at'=>now(),'updated_at'=>now()]);
    $this->actingAs($this->other)->withHeader('X-Note-Password','secret123')->getJson($url)->assertOk();
    $this->patchJson($url,['content'=>'No'])->assertForbidden();
    DB::table('note_shares')->where('note_id',$note->id)->update(['permission'=>'edit']);
    $this->patchJson($url,['content'=>'Yes','base_revision'=>0])->assertOk();
    $this->deleteJson($url)->assertForbidden();
});

test('image uploads use private storage and reject unauthorized access', function () {
    Storage::fake('local');
    $id = $this->postJson('/api/notes',['title'=>'Images'])->json('id');
    // A valid one-pixel PNG; no GD dependency for constructing this fixture.
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aL9sAAAAASUVORK5CYII=');
    $file = UploadedFile::fake()->createWithContent('sample.png',$png);
    $imageId = $this->post('/api/notes/'.$id.'/images',['images'=>[$file]],['Accept'=>'application/json'])->assertCreated()->json('0.id');
    $image = \App\Models\NoteImage::findOrFail($imageId);
    expect($image->disk)->toBe('local');
    Storage::disk('local')->assertExists($image->path);
    $url = '/api/notes/'.$id.'/images/'.$imageId;
    $this->actingAs($this->other)->getJson($url)->assertForbidden();
    $this->actingAs($this->owner)->get($url)->assertOk();
    $this->deleteJson($url)->assertNoContent();
    Storage::disk('local')->assertMissing($image->path);
});

test('offline session endpoint authenticates identity and does not cache csrf', function () {
    $this->getJson('/api/session')->assertOk()->assertJsonPath('user_id', $this->owner->id)->assertJsonStructure(['csrf']);
    $this->post('/logout');
    $this->getJson('/api/session')->assertUnauthorized();
});

test('owner can synchronize an unlocked shared note but recipient cannot', function () {
    $id = $this->postJson('/api/notes',['title'=>'Private'])->assertCreated()->json('id');
    DB::table('note_shares')->insert(['note_id'=>$id,'user_id'=>$this->other->id,'permission'=>'read','created_at'=>now(),'updated_at'=>now()]);
    $this->withHeader('X-Offline-Sync','1')->patchJson('/api/notes/'.$id,['title'=>'Offline update','base_revision'=>0])->assertOk()->assertJsonPath('revision',1);
    $this->actingAs($this->other)->patchJson('/api/notes/'.$id,['title'=>'Forbidden','base_revision'=>1])->assertForbidden();
    $this->actingAs($this->owner)->patchJson('/api/notes/'.$id,['title'=>'Stale','base_revision'=>0])->assertConflict();
    $this->getJson('/api/notes/'.$id)->assertJsonPath('title','Offline update');
});

test('unverified users can use their workspace', function () {
    $this->withoutVite();
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get('/')->assertOk()->assertSee('Your account is unverified');
    $this->postJson('/api/notes',['title'=>'Unverified user note'])->assertCreated();
});

test('stale workspace account header cannot read or write notes for another session', function () {
    $this->withHeader('X-Notes-User', (string) $this->other->id)->getJson('/api/notes')->assertUnauthorized();
    $this->postJson('/api/notes',['title'=>'Wrong account'])->assertUnauthorized();
    $this->withHeader('X-Notes-User', (string) $this->owner->id)->getJson('/api/notes')->assertOk()->assertJsonCount(0);
});


test('offline sync rejects editable received notes and locked owner notes', function () {
    $id = $this->postJson('/api/notes',['title'=>'Protected'])->assertCreated()->json('id');
    DB::table('note_shares')->insert(['note_id'=>$id,'user_id'=>$this->other->id,'permission'=>'edit','created_at'=>now(),'updated_at'=>now()]);
    $this->actingAs($this->other)->withHeader('X-Offline-Sync','1')->patchJson('/api/notes/'.$id,['title'=>'Denied','base_revision'=>0])->assertForbidden();
    $this->actingAs($this->owner)->putJson('/advanced-notes/'.$id.'/password',['password'=>'password-one','password_confirmation'=>'password-one'])->assertNoContent();
    $this->withHeader('X-Note-Password','password-one')->patchJson('/api/notes/'.$id,['title'=>'Denied','base_revision'=>0])->assertConflict();
});
