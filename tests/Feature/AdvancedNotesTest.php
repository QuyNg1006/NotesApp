<?php

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    Route::middleware('web')->group(base_path('routes/advanced-notes.php'));
    $this->owner = User::factory()->create();
    $this->reader = User::factory()->create();
    $this->stranger = User::factory()->create();
    $this->note = Note::create(['user_id' => $this->owner->id, 'title' => 'Private title', 'content' => 'Secret']);
});

test('a note password is hashed and required to read change or remove it', function () {
    $url = '/advanced-notes/'.$this->note->id;
    $this->actingAs($this->owner)->putJson($url.'/password', ['password' => 'password-one', 'password_confirmation' => 'password-one'])->assertNoContent();
    expect(Hash::check('password-one', DB::table('note_passwords')->where('note_id', $this->note->id)->value('password_hash')))->toBeTrue();
    $this->getJson($url)->assertUnprocessable();
    $this->withHeader('X-Note-Password', 'wrong')->deleteJson($url.'/password')->assertUnprocessable();
    $this->withHeader('X-Note-Password', 'password-one')->putJson($url.'/password', ['password' => 'password-two', 'password_confirmation' => 'password-two'])->assertNoContent();
    $this->withHeader('X-Note-Password', 'password-one')->getJson($url)->assertUnprocessable();
    $this->withHeader('X-Note-Password', 'password-two')->getJson($url)->assertOk()->assertJsonPath('content', 'Secret');
    $this->withHeader('X-Note-Password', 'password-two')->deleteJson($url.'/password')->assertNoContent();
});

test('sharing checks permissions, protects locked content and supports revocation', function () {
    $url = '/advanced-notes/'.$this->note->id;
    $this->actingAs($this->owner)->putJson($url.'/shares', ['emails' => [$this->reader->email], 'permission' => 'read'])->assertNoContent();
    $this->putJson($url.'/password', ['password' => 'password-one', 'password_confirmation' => 'password-one'])->assertNoContent();
    $this->actingAs($this->reader)->getJson('/advanced-notes/shared')->assertOk()->assertDontSee('Private title')->assertDontSee('Secret');
    $this->withHeader('X-Note-Password', 'password-one')->getJson($url)->assertOk();
    $this->withHeader('X-Note-Password', 'password-one')->patchJson($url, ['content' => 'Changed'])->assertForbidden();
    $this->actingAs($this->stranger)->withHeader('X-Note-Password', 'password-one')->getJson($url)->assertForbidden();
    $this->actingAs($this->owner)->withHeader('X-Note-Password', 'password-one')->putJson($url.'/shares', ['emails' => [$this->reader->email], 'permission' => 'edit'])->assertNoContent();
    $this->actingAs($this->reader)->withHeader('X-Note-Password', 'password-one')->patchJson($url, ['content' => 'Changed', 'base_revision' => 0])->assertOk();
    $this->actingAs($this->owner)->withHeader('X-Note-Password', 'password-one')->deleteJson($url.'/shares/'.$this->reader->id)->assertNoContent();
    $this->actingAs($this->reader)->withHeader('X-Note-Password', 'password-one')->getJson($url)->assertForbidden();
});

test('sharing rejects unknown users and non owners', function () {
    $url = '/advanced-notes/'.$this->note->id.'/shares';
    $this->actingAs($this->owner)->putJson($url, ['emails' => ['missing@example.test'], 'permission' => 'read'])->assertUnprocessable();
    $this->actingAs($this->stranger)->putJson($url, ['emails' => [$this->reader->email], 'permission' => 'edit'])->assertForbidden();
});

test('advanced workspace and dashboard use the same notes and security rules', function () {
    $this->withoutVite();
    $this->actingAs($this->owner)->get('/advanced-notes/workspace')->assertRedirect('/?view=shared');
    $this->get('/')->assertOk()->assertSee('Shared with me')->assertSee('advancedControls', false);

    $id = $this->postJson('/api/notes', ['title' => 'Dashboard note', 'content' => 'Original'])->assertCreated()->json('id');
    $this->getJson('/api/notes/'.$id)->assertOk()->assertJsonPath('revision', 0);
    $this->patchJson('/api/notes/'.$id, ['title' => 'Edited', 'base_revision' => 0])->assertOk()->assertJsonPath('revision', 1);
    $this->patchJson('/api/notes/'.$id, ['title' => 'Stale', 'base_revision' => 0])->assertConflict();

    $password = 'mật-khẩu-123';
    $this->putJson('/advanced-notes/'.$id.'/password', ['password' => $password, 'password_confirmation' => $password])->assertNoContent();
    $this->withHeader('X-Note-Password-Encoded', rawurlencode($password))
        ->putJson('/advanced-notes/'.$id.'/shares', ['emails' => [$this->reader->email], 'permission' => 'read'])->assertNoContent();
    $this->getJson('/api/notes/'.$id)->assertOk()->assertJsonPath('title', 'Edited');
    $this->actingAs($this->reader)->getJson('/advanced-notes/shared')->assertOk()->assertDontSee('Edited');
    $this->getJson('/api/notes/'.$id)->assertOk();
    $this->patchJson('/api/notes/'.$id, ['content' => 'Forbidden'])->assertForbidden();
});

test('shared note titles are visible only when the note is unlocked', function () {
    $this->actingAs($this->owner)->putJson('/advanced-notes/'.$this->note->id.'/shares', [
        'emails' => [$this->reader->email], 'permission' => 'read',
    ])->assertNoContent();
    $this->actingAs($this->reader)->getJson('/advanced-notes/shared')->assertOk()->assertJsonPath('0.title', 'Private title')->assertJsonPath('0.content', 'Secret');
    $this->actingAs($this->owner)->putJson('/advanced-notes/'.$this->note->id.'/password', [
        'password' => 'password-one', 'password_confirmation' => 'password-one',
    ])->assertNoContent();
    $this->actingAs($this->reader)->getJson('/advanced-notes/shared')->assertOk()->assertJsonPath('0.title', null)->assertJsonPath('0.content', null)->assertJsonPath('0.owner_name', $this->owner->name)->assertJsonPath('0.permission', 'read');
});
