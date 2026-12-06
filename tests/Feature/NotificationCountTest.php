<?php

use App\Models\GeoLocation;
use App\Models\User;
use App\Services\RedisNotificationService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Mockery\MockInterface;

uses(LazilyRefreshDatabase::class);

it('requires authentication to access the notification count', function () {
    $this->getJson(route('notifications.count'))
        ->assertUnauthorized();
});

it('returns the notification count without a recent location', function () {
    $admin = User::query()->create([
        'username' => 'notification-admin',
        'first_name' => 'Notification',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
        'is_active' => true,
    ]);

    GeoLocation::query()->create([
        'latitude' => 0,
        'longitude' => 0,
    ]);

    $this->mock(RedisNotificationService::class, function (MockInterface $mock) use ($admin): void {
        $mock->expects('unreadCount')
            ->with($admin)
            ->andReturn(0);
    });

    $this->actingAs($admin)
        ->getJson(route('notifications.count'))
        ->assertOk()
        ->assertJsonPath('count', 0);
});
