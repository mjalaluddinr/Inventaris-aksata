<?php

use App\Http\Controllers\Admin\ManageBarang;
use App\Models\Barang;
use App\Models\GeoLocation;
use App\Models\Kategori;
use App\Models\LogInput;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

it('allows reusing a soft-deleted name but still rejects an active duplicate', function () {
    $admin = User::query()->create([
        'username' => 'barang-name-admin',
        'first_name' => 'Barang',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
        'is_active' => true,
    ]);
    $category = Kategori::query()->create([
        'kode_kategori' => 'CAT-001',
        'nama_kategori' => 'Elektronik',
    ]);
    $room = Ruangan::query()->create([
        'kode_ruangan' => 'R-001',
        'nama_ruangan' => 'Gudang',
    ]);
    GeoLocation::query()->create([
        'latitude' => 0,
        'longitude' => 0,
    ]);

    $deletedBarang = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-DELETED-001',
        'nama_barang' => 'Proyektor',
        'satuan' => 'UNIT',
        'stok_total' => 1,
        'stok_tersedia' => 1,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $deletedBarang->delete();

    $payload = [
        'kategori_id' => $category->kategori_id,
        'nama_barang' => 'Proyektor',
        'satuan' => 'UNIT',
        'stok_total' => 1,
        'stok_tersedia' => 1,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
        'locations' => [
            [
                'ruangan_id' => $room->ruangan_id,
                'lemari_id' => null,
                'toolbox_id' => null,
                'stok_total' => 1,
                'stok_tersedia' => 1,
            ],
        ],
    ];

    $this->actingAs($admin)
        ->withSession([
            'geo_location.position' => [
                'latitude' => 0,
                'longitude' => 0,
                'recorded_at' => now()->timestamp,
            ],
        ])
        ->postJson(route('admin.barang.store'), $payload)
        ->assertCreated();

    $this->actingAs($admin)
        ->withSession([
            'geo_location.position' => [
                'latitude' => 0,
                'longitude' => 0,
                'recorded_at' => now()->timestamp,
            ],
        ])
        ->postJson(route('admin.barang.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_barang']);

    expect(Barang::query()->where('nama_barang', 'Proyektor')->count())->toBe(1)
        ->and(Barang::withTrashed()->where('nama_barang', 'Proyektor')->count())->toBe(2);
});

it('allows renaming an item to a name used only by a soft-deleted item', function () {
    $admin = User::query()->create([
        'username' => 'barang-update-admin',
        'first_name' => 'Barang',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
        'is_active' => true,
    ]);
    $category = Kategori::query()->create([
        'kode_kategori' => 'CAT-004',
        'nama_kategori' => 'Peralatan',
    ]);
    $room = Ruangan::query()->create([
        'kode_ruangan' => 'R-004',
        'nama_ruangan' => 'Gudang',
    ]);
    GeoLocation::query()->create([
        'latitude' => 0,
        'longitude' => 0,
    ]);
    $deletedBarang = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-DELETED-004',
        'nama_barang' => 'Nama Lama',
        'satuan' => 'UNIT',
        'stok_total' => 1,
        'stok_tersedia' => 1,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $deletedBarang->delete();

    $barang = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-UPDATE-004',
        'nama_barang' => 'Nama Saat Ini',
        'satuan' => 'UNIT',
        'stok_total' => 1,
        'stok_tersedia' => 1,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $barang->lokasiBarangs()->create([
        'ruangan_id' => $room->ruangan_id,
        'stok_total' => 1,
        'stok_tersedia' => 1,
    ]);

    $this->actingAs($admin)
        ->withSession([
            'geo_location.position' => [
                'latitude' => 0,
                'longitude' => 0,
                'recorded_at' => now()->timestamp,
            ],
        ])
        ->putJson(route('admin.barang.update', $barang), [
            'barang_form' => 'edit',
            'kategori_id' => $category->kategori_id,
            'nama_barang' => 'Nama Lama',
            'satuan' => 'UNIT',
            'stok_total' => 1,
            'stok_tersedia' => 1,
            'locations' => [
                [
                    'ruangan_id' => $room->ruangan_id,
                    'lemari_id' => null,
                    'toolbox_id' => null,
                    'stok_total' => 1,
                    'stok_tersedia' => 1,
                ],
            ],
        ])
        ->assertOk();

    expect($barang->fresh()->nama_barang)->toBe('Nama Lama')
        ->and(Barang::withTrashed()->where('nama_barang', 'Nama Lama')->count())->toBe(2);
});

it('allows importing a name that belongs only to a soft-deleted item', function () {
    Storage::fake('local');

    $operator = User::query()->create([
        'username' => 'barang-import-admin',
        'first_name' => 'Barang',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
        'is_active' => true,
    ]);
    $category = Kategori::query()->create([
        'kode_kategori' => 'CAT-002',
        'nama_kategori' => 'Peralatan',
    ]);
    $deletedBarang = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-DELETED-002',
        'nama_barang' => 'Pengukur Digital',
        'satuan' => 'UNIT',
        'stok_total' => 1,
        'stok_tersedia' => 1,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $deletedBarang->delete();

    $logInput = LogInput::query()->create([
        'jenis_input' => 'barang',
        'nama_file' => 'barang.csv',
        'total_baris' => 0,
        'baris_berhasil' => 0,
        'baris_gagal' => 0,
        'status' => 'proses',
    ]);

    Storage::disk('local')->put(
        'imports/barang.csv',
        "kategori,nama_barang,satuan,stok_total,stok_tersedia,kondisi,kelayakan,kode_ruangan,ruangan\n"
            ."Peralatan,Pengukur Digital,UNIT,1,1,baru,layak,R-002,Lab\n",
    );

    app(ManageBarang::class)->processImport(
        $logInput->getKey(),
        'imports/barang.csv',
        null,
        $operator->getKey(),
    );

    expect($logInput->fresh()->status)->toBe('selesai')
        ->and($logInput->fresh()->baris_berhasil)->toBe(1)
        ->and(Barang::query()->where('nama_barang', 'Pengukur Digital')->count())->toBe(1)
        ->and(Barang::withTrashed()->where('nama_barang', 'Pengukur Digital')->count())->toBe(2);
});

it('removes a deleted item image while keeping its record soft-deleted', function () {
    Storage::fake('public');

    $admin = User::query()->create([
        'username' => 'barang-delete-admin',
        'first_name' => 'Barang',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
        'is_active' => true,
    ]);
    $category = Kategori::query()->create([
        'kode_kategori' => 'CAT-003',
        'nama_kategori' => 'Perlengkapan',
    ]);
    $barang = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-IMAGE-001',
        'image_path' => 'barang_img/deleted-item.png',
        'nama_barang' => 'Kamera',
        'satuan' => 'UNIT',
        'stok_total' => 0,
        'stok_tersedia' => 0,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    Storage::disk('public')->put($barang->image_path, 'image-content');
    GeoLocation::query()->create([
        'latitude' => 0,
        'longitude' => 0,
    ]);

    $this->actingAs($admin)
        ->withSession([
            'geo_location.position' => [
                'latitude' => 0,
                'longitude' => 0,
                'recorded_at' => now()->timestamp,
            ],
        ])
        ->deleteJson(route('admin.barang.destroy', $barang))
        ->assertOk();

    Storage::disk('public')->assertMissing('barang_img/deleted-item.png');
    expect(Barang::query()->whereKey($barang->getKey())->exists())->toBeFalse()
        ->and(Barang::withTrashed()->whereKey($barang->getKey())->exists())->toBeTrue();
});
