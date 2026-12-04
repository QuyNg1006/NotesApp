<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Auth\Notifications\ResetPassword;

uses(RefreshDatabase::class);

it('changes an authenticated account password using the current password and confirmation', function () {
    $user = User::factory()->create(['password' => 'OldPass123']);
    $this->actingAs($user)->patch(route('profile.password.update'), [
        'current_password' => 'OldPass123', 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456',
    ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
    expect(Hash::check('NewPass456', $user->fresh()->password))->toBeTrue();
    expect(Hash::check('OldPass123', $user->fresh()->password))->toBeFalse();
});

it('rejects wrong current password or mismatched confirmation', function () {
    $user = User::factory()->create(['password' => 'OldPass123']);
    $this->actingAs($user)->patch(route('profile.password.update'), [
        'current_password' => 'WrongPass123', 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456',
    ])->assertSessionHasErrors('current_password');
    $this->patch(route('profile.password.update'), [
        'current_password' => 'OldPass123', 'password' => 'NewPass456', 'password_confirmation' => 'Different456',
    ])->assertSessionHasErrors('password');
    expect(Hash::check('OldPass123', $user->fresh()->password))->toBeTrue();
});

it('stores preferences per account including unverified users and applies them to the workspace', function () {
    $this->withoutVite();
    $user = User::factory()->unverified()->create();
    $other = User::factory()->create();
    $this->actingAs($user)->patch(route('profile.preferences.update'), [
        'note_font_size' => 'large', 'note_color' => 'blue', 'theme' => 'dark', 'user_id' => $other->id,
    ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
    expect($user->fresh()->theme)->toBe('dark');
    expect($user->fresh()->note_font_size)->toBe('large');
    expect($user->fresh()->note_color)->toBe('blue');
    expect($other->fresh()->theme)->toBe('light');
    $this->get(route('dashboard'))->assertOk()->assertSee('data-bs-theme="dark"', false)->assertSee('data-note-font="large"', false)->assertSee('data-note-color="blue"', false);
});

it('rejects invalid appearance values', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->patch(route('profile.preferences.update'), [
        'note_font_size' => '999', 'note_color' => '<script>', 'theme' => 'invalid',
    ])->assertSessionHasErrors(['note_font_size','note_color','theme']);
    expect($user->fresh()->theme)->toBe('light');
});

it('requires authentication for both profile settings endpoints', function () {
    $this->patch(route('profile.password.update'))->assertRedirect(route('login'));
    $this->patch(route('profile.preferences.update'))->assertRedirect(route('login'));
});

it('sends an activation notification on registration and signs in the new account', function () {
    Notification::fake();
    $this->post(route('register'), ['name'=>'New User', 'email'=>'new@example.com', 'password'=>'Example123', 'password_confirmation'=>'Example123'])->assertRedirect(route('dashboard'));
    $user = User::where('email', 'new@example.com')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('requests a password reset notification for an existing account', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->post(route('password.email'), ['email'=>$user->email])->assertSessionHasNoErrors();
    Notification::assertSentTo($user, ResetPassword::class);
});
