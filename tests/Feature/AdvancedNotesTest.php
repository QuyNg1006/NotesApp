<?php

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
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
    $this->actingAs($this->reader)->withHeader('X-Note-Password', 'password-one')->patchJson($url, ['content' => 'Changed'])->assertOk();
    $this->actingAs($this->owner)->withHeader('X-Note-Password', 'password-one')->deleteJson($url.'/shares/'.$this->reader->id)->assertNoContent();
    $this->actingAs($this->reader)->withHeader('X-Note-Password', 'password-one')->getJson($url)->assertForbidden();
});

test('sharing rejects unknown users and non owners', function () {
    $url = '/advanced-notes/'.$this->note->id.'/shares';
    $this->actingAs($this->owner)->putJson($url, ['emails' => ['missing@example.test'], 'permission' => 'read'])->assertUnprocessable();
    $this->actingAs($this->stranger)->putJson($url, ['emails' => [$this->reader->email], 'permission' => 'edit'])->assertForbidden();
});

test('registered routes show the workspace and hide protected titles in the note list', function () {
    $this->actingAs($this->owner)->get('/advanced-notes/workspace')->assertOk()->assertSee('Advanced & shared notes', false);
    $this->postJson('/advanced-notes', ['title' => 'Another note', 'content' => 'Body'])->assertCreated();
    $this->getJson('/advanced-notes')->assertOk()->assertSee('Private title')->assertSee('Another note');
    $this->putJson('/advanced-notes/'.$this->note->id.'/password', [
        'password' => 'mật-khẩu-123', 'password_confirmation' => 'mật-khẩu-123',
    ])->assertNoContent();
    $this->getJson('/advanced-notes')->assertOk()->assertDontSee('Private title');
    $this->withHeader('X-Note-Password-Encoded', rawurlencode('mật-khẩu-123'))
        ->getJson('/advanced-notes/'.$this->note->id)->assertOk()->assertJsonPath('content', 'Secret');
    $this->actingAs($this->stranger)->getJson('/advanced-notes')->assertDontSee('Another note');
});
