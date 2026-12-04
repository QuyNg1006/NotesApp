<?php
use App\Events\NoteChanged;
use App\Models\Note;
use App\Models\User;
use App\Services\NoteRealtime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
uses(RefreshDatabase::class);

test('realtime recipients are owner and current recipients only', function () {
    $owner=User::factory()->create(); $reader=User::factory()->create(); $stranger=User::factory()->create();
    $note=Note::create(['user_id'=>$owner->id,'title'=>'Private','content'=>'Secret']);
    $this->actingAs($owner)->putJson('/advanced-notes/'.$note->id.'/shares',['emails'=>[$reader->email],'permission'=>'edit'])->assertNoContent();
    expect(NoteRealtime::recipients($note))->toBe([$owner->id,$reader->id]);
    $event=new NoteChanged(NoteRealtime::recipients($note),$note->id,'updated');
    expect(array_map(fn($c)=>$c->name,$event->broadcastOn()))->toBe(['private-notes.user.'.$owner->id,'private-notes.user.'.$reader->id]);
    expect($event->broadcastWith())->toBe(['id'=>$note->id,'kind'=>'updated']);
    $this->actingAs($stranger)->getJson('/api/notes/'.$note->id)->assertForbidden();
    $this->actingAs($owner)->deleteJson('/advanced-notes/'.$note->id.'/shares/'.$reader->id)->assertNoContent();
    expect(NoteRealtime::recipients($note))->toBe([$owner->id]);
});

test('two editors cannot silently overwrite stale content and current permissions are returned', function () {
    $owner=User::factory()->create(); $editor=User::factory()->create();
    $note=Note::create(['user_id'=>$owner->id,'title'=>'Shared','content'=>'Original']);
    $url='/api/notes/'.$note->id; $share='/advanced-notes/'.$note->id.'/shares';
    $this->actingAs($owner)->putJson($share,['emails'=>[$editor->email],'permission'=>'edit'])->assertNoContent();
    $this->actingAs($editor)->getJson($url)->assertOk()->assertJsonPath('permission','edit')->assertJsonPath('revision',0);
    $this->actingAs($owner)->patchJson($url,['content'=>'Owner edit','base_revision'=>0])->assertOk()->assertJsonPath('revision',1);
    $this->actingAs($editor)->patchJson($url,['content'=>'Missing revision'])->assertConflict();
    $this->patchJson($url,['content'=>'Stale edit','base_revision'=>0])->assertConflict();
    $this->patchJson($url,['content'=>'Editor edit','base_revision'=>1])->assertOk()->assertJsonPath('revision',2);
    $this->actingAs($owner)->putJson($share,['emails'=>[$editor->email],'permission'=>'read'])->assertNoContent();
    $this->actingAs($editor)->getJson($url)->assertOk()->assertJsonPath('permission','read');
    $this->patchJson($url,['content'=>'Forbidden','base_revision'=>2])->assertForbidden();
});
