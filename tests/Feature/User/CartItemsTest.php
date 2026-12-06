<?php

use App\Models\Barang;
use App\Models\GeoLocation;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('requires authentication to refresh borrower cart items', function () {
    $this->getJson(route('user.cart.items'))
        ->assertUnauthorized();
});

it('requires borrower portal access to refresh cart items', function () {
    $admin = User::query()->create([
        'username' => 'cart-items-admin',
        'first_name' => 'Cart',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->getJson(route('user.cart.items', ['ids' => ['a24a4b20-31f2-4e16-bd5a-efdc958a9a8b']]))
        ->assertForbidden();
});

it('returns active cart items without requiring a fresh location', function () {
    $borrower = User::query()->create([
        'username' => 'cart-items-borrower',
        'first_name' => 'Cart',
        'last_name' => 'Borrower',
        'password_hash' => 'test-password',
        'role' => 'peminjam',
        'is_active' => true,
    ]);
    $category = Kategori::query()->create([
        'kode_kategori' => 'CAT-CART',
        'nama_kategori' => 'Peralatan',
    ]);
    $activeBarang = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-CART-001',
        'nama_barang' => 'Barang Aktif',
        'satuan' => 'UNIT',
        'stok_total' => 2,
        'stok_tersedia' => 2,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $deletedBarang = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-CART-002',
        'nama_barang' => 'Barang Terhapus',
        'satuan' => 'UNIT',
        'stok_total' => 1,
        'stok_tersedia' => 1,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $deletedBarang->delete();
    GeoLocation::query()->create([
        'latitude' => 0,
        'longitude' => 0,
    ]);

    $response = $this->actingAs($borrower)
        ->getJson(route('user.cart.items', [
            'ids' => [$activeBarang->getKey(), $deletedBarang->getKey()],
        ]))
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.id', $activeBarang->getKey())
        ->assertJsonPath('items.0.name', 'Barang Aktif')
        ->assertJsonPath('items.0.stock', 2);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});
