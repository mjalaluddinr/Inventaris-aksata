<?php

use App\Models\Barang;
use App\Models\GeoLocation;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders stock states and shows up to ten related products', function () {
    $borrower = User::query()->create([
        'username' => 'stock-label-borrower',
        'first_name' => 'Stock',
        'last_name' => 'Borrower',
        'password_hash' => 'test-password',
        'role' => 'peminjam',
        'is_active' => true,
    ]);
    $category = Kategori::query()->create([
        'kode_kategori' => 'CAT-STOCK',
        'nama_kategori' => 'Peralatan',
    ]);
    $stockTen = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-STOCK-010',
        'nama_barang' => 'Stok Sepuluh',
        'satuan' => 'UNIT',
        'stok_total' => 10,
        'stok_tersedia' => 10,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $stockEleven = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-STOCK-011',
        'nama_barang' => 'Stok Sebelas',
        'satuan' => 'UNIT',
        'stok_total' => 11,
        'stok_tersedia' => 11,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-STOCK-000',
        'nama_barang' => 'Stok Kosong',
        'satuan' => 'UNIT',
        'stok_total' => 10,
        'stok_tersedia' => 0,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    for ($index = 1; $index <= 11; $index++) {
        Barang::query()->create([
            'kategori_id' => $category->kategori_id,
            'kode_barang' => sprintf('ITEM-RECOMMENDED-%02d', $index),
            'nama_barang' => sprintf('Produk Rekomendasi %02d', $index),
            'satuan' => 'UNIT',
            'stok_total' => 20,
            'stok_tersedia' => 20,
            'kondisi' => 'baru',
            'kelayakan' => 'layak',
        ]);
    }
    GeoLocation::query()->create([
        'latitude' => 0,
        'longitude' => 0,
    ]);

    $this->actingAs($borrower)
        ->withSession([
            'geo_location.position' => [
                'latitude' => 0,
                'longitude' => 0,
                'recorded_at' => now()->timestamp,
            ],
        ])
        ->get(route('user.beranda'))
        ->assertOk()
        ->assertSeeText('Terbatas')
        ->assertSeeText('Tersedia')
        ->assertSee('bg-amber-100 text-amber-800', false);

    $this->get(route('user.catalog', ['q' => 'Stok Sepuluh']))
        ->assertOk()
        ->assertSeeText('Stok Sepuluh')
        ->assertSeeText('Terbatas')
        ->assertSee('bg-amber-100 text-amber-800', false);

    $this->get(route('user.catalog', ['q' => 'Stok Sebelas']))
        ->assertOk()
        ->assertSeeText('Stok Sebelas')
        ->assertSeeText('Tersedia');

    $this->get(route('user.catalog', ['q' => 'Stok Kosong']))
        ->assertOk()
        ->assertSeeText('Tidak tersedia')
        ->assertSee('bg-red-100 text-red-800', false);

    $this->get(route('user.barang.detail', ['barang' => $stockTen->getKey()]))
        ->assertOk()
        ->assertSeeText('Terbatas')
        ->assertSeeText('Produk Rekomendasi 10')
        ->assertDontSeeText('Produk Rekomendasi 11');

    $this->get(route('user.barang.detail', ['barang' => $stockEleven->getKey()]))
        ->assertOk()
        ->assertSeeText('Tersedia');
});
