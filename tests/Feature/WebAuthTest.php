<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(RefreshDatabase::class);

it('logs in with case insensitive email', function () {
    $user = User::factory()->create([
        'email' => 'patient@example.com',
        'password' => 'password123',
        'role' => User::ROLE_PATIENT,
    ]);

    $response = $this->post('/login', [
        'email' => 'Patient@Example.com',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials', function () {
    User::factory()->create([
        'email' => 'patient@example.com',
        'password' => 'password123',
    ]);

    $response = $this->from('/login')->post('/login', [
        'email' => 'patient@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect('/login');
    $this->assertGuest();
});

it('redirects to google oauth when configured', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
    ]);

    Socialite::fake('google');

    $response = $this->get('/auth/google');

    $response->assertRedirect();
});

it('shows configuration error when google oauth is missing', function () {
    config([
        'services.google.client_id' => null,
        'services.google.client_secret' => null,
    ]);

    $response = $this->get('/auth/google');

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
});

it('logs in via google callback', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
    ]);

    $socialiteUser = (new SocialiteUser)->map([
        'id' => 'google-123',
        'name' => 'Google Patient',
        'email' => 'google.user@example.com',
    ]);

    Socialite::fake('google', $socialiteUser);

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('dashboard'));
    $this->assertDatabaseHas('users', [
        'email' => 'google.user@example.com',
        'google_id' => 'google-123',
        'role' => User::ROLE_PATIENT,
    ]);
});
