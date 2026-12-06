<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('returns 404 for temporarily disabled geolocation endpoints', function () {
    $admin = User::query()->create([
        'username' => 'location-disabled-admin',
        'first_name' => 'Location',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get('/admin/geo-location')
        ->assertNotFound();

    $this->get('/location/verify')->assertNotFound();
    $this->postJson('/location/check', [
        'latitude' => 0,
        'longitude' => 0,
    ])->assertNotFound();
});

it('does not block authenticated admin or borrower destinations without location data', function () {
    $admin = User::query()->create([
        'username' => 'location-disabled-admin-destination',
        'first_name' => 'Location',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertRedirect('/admin');

    $borrower = User::query()->create([
        'username' => 'location-disabled-borrower',
        'first_name' => 'Location',
        'last_name' => 'Borrower',
        'password_hash' => 'test-password',
        'role' => 'peminjam',
        'is_active' => true,
    ]);

    $this->actingAs($borrower)
        ->get('/dashboard')
        ->assertRedirect(route('user.beranda'));
});
