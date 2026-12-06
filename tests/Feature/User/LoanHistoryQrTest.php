<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('shows a QR code for an active borrowed loan to the borrower', function () {
    $borrower = User::query()->create([
        'username' => 'loan-history-borrower',
        'first_name' => 'Loan',
        'last_name' => 'Borrower',
        'password_hash' => 'test-password',
        'role' => 'peminjam',
        'is_active' => true,
    ]);
    $category = Kategori::query()->create([
        'kode_kategori' => 'CAT-HISTORY-001',
        'nama_kategori' => 'Perangkat Lab',
    ]);
    $item = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-HISTORY-001',
        'nama_barang' => 'Laptop',
        'satuan' => 'unit',
        'stok_total' => 10,
        'stok_tersedia' => 8,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $loan = Peminjaman::query()->create([
        'akun_id' => $borrower->akun_id,
        'kode_peminjaman' => 'PJM-20261206-112233',
        'jenis_peminjaman' => 'barang',
        'keperluan' => 'Kegiatan sekolah',
        'tanggal_pengajuan' => now()->subDay(),
        'tanggal_pinjam' => now()->subHours(1),
        'tanggal_rencana_kembali' => now()->addWeek()->toDateString(),
    ]);
    $loan->detailPeminjamans()->create([
        'barang_id' => $item->barang_id,
        'jumlah_pinjam' => 2,
        'jumlah_kembali' => 0,
        'status' => 'dipinjam',
    ]);

    $this->actingAs($borrower)
        ->get(route('user.history'))
        ->assertOk()
        ->assertSee('Tampilkan QR')
        ->assertSee('data-loan-qr="'.$loan->kode_peminjaman.'"', false)
        ->assertSee('memproses pengembalian barang')
        ->assertDontSee('Batalkan Peminjaman');
});
