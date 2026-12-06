<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('filters the AJAX loan list by borrower, item, purpose, quantity, and date', function () {
    $admin = User::query()->create([
        'username' => 'loan-search-admin',
        'first_name' => 'Loan',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
    ]);
    $matchingBorrower = User::query()->create([
        'username' => 'needle-user',
        'first_name' => 'Nadia',
        'last_name' => 'Pratama',
        'password_hash' => 'test-password',
        'role' => 'peminjam',
    ]);
    $otherBorrower = User::query()->create([
        'username' => 'other-user',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'password_hash' => 'test-password',
        'role' => 'peminjam',
    ]);
    $matchingCategory = Kategori::query()->create([
        'kode_kategori' => 'CAT-SEARCH-001',
        'nama_kategori' => 'Perangkat Lab',
    ]);
    $otherCategory = Kategori::query()->create([
        'kode_kategori' => 'CAT-SEARCH-002',
        'nama_kategori' => 'Peralatan Foto',
    ]);
    $matchingItem = Barang::query()->create([
        'kategori_id' => $matchingCategory->kategori_id,
        'kode_barang' => 'ITEM-SEARCH-001',
        'nama_barang' => 'Laptop Seminar',
        'satuan' => 'unit',
        'stok_total' => 10,
        'stok_tersedia' => 10,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $otherItem = Barang::query()->create([
        'kategori_id' => $otherCategory->kategori_id,
        'kode_barang' => 'ITEM-SEARCH-002',
        'nama_barang' => 'Kamera Dokumentasi',
        'satuan' => 'unit',
        'stok_total' => 10,
        'stok_tersedia' => 10,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $matchingLoan = Peminjaman::query()->create([
        'akun_id' => $matchingBorrower->akun_id,
        'kode_peminjaman' => 'PJM-SEARCH-001',
        'jenis_peminjaman' => 'barang',
        'keperluan' => 'Praktik lapangan',
        'tanggal_pengajuan' => '2026-12-01 09:00:00',
        'tanggal_rencana_kembali' => '2026-12-15',
    ]);
    $matchingLoan->detailPeminjamans()->create([
        'barang_id' => $matchingItem->barang_id,
        'jumlah_pinjam' => 7,
        'jumlah_kembali' => 0,
        'status' => 'pending',
    ]);
    $otherLoan = Peminjaman::query()->create([
        'akun_id' => $otherBorrower->akun_id,
        'kode_peminjaman' => 'PJM-SEARCH-002',
        'jenis_peminjaman' => 'barang',
        'keperluan' => 'Dokumentasi kegiatan',
        'tanggal_pengajuan' => '2026-12-02 09:00:00',
        'tanggal_rencana_kembali' => '2026-12-16',
    ]);
    $otherLoan->detailPeminjamans()->create([
        'barang_id' => $otherItem->barang_id,
        'jumlah_pinjam' => 1,
        'jumlah_kembali' => 0,
        'status' => 'pending',
    ]);

    foreach ([
        'needle-user',
        'Nadia Pratama',
        'PJM-SEARCH-001',
        'Laptop Seminar',
        'ITEM-SEARCH-001',
        'Perangkat Lab',
        'Praktik lapangan',
        '7',
        '2026-12-01',
    ] as $search) {
        $this->actingAs($admin)
            ->get(route('admin.peminjaman', ['tab' => 'pending', 'search' => $search]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSee($matchingLoan->kode_peminjaman)
            ->assertDontSee($otherLoan->kode_peminjaman)
            ->assertDontSee('Peminjaman - InvenTrack');
    }
});

it('routes scanned QR codes to the pending confirmation or active return workflow', function (
    string $status,
    string $tab,
    string $focusParameter,
    string $expectedMessage,
) {
    $admin = User::query()->create([
        'username' => 'loan-scan-admin',
        'first_name' => 'Loan',
        'last_name' => 'Admin',
        'password_hash' => 'test-password',
        'role' => 'admin',
    ]);
    $borrower = User::query()->create([
        'username' => 'loan-scan-borrower',
        'first_name' => 'Loan',
        'last_name' => 'Borrower',
        'password_hash' => 'test-password',
        'role' => 'peminjam',
    ]);
    $category = Kategori::query()->create([
        'kode_kategori' => 'CAT-SCAN-001',
        'nama_kategori' => 'Perangkat Lab',
    ]);
    $item = Barang::query()->create([
        'kategori_id' => $category->kategori_id,
        'kode_barang' => 'ITEM-SCAN-001',
        'nama_barang' => 'Laptop',
        'satuan' => 'unit',
        'stok_total' => 10,
        'stok_tersedia' => 10,
        'kondisi' => 'baru',
        'kelayakan' => 'layak',
    ]);
    $loan = Peminjaman::query()->create([
        'akun_id' => $borrower->akun_id,
        'kode_peminjaman' => 'PJM-20261206-987654',
        'jenis_peminjaman' => 'barang',
        'keperluan' => 'Kegiatan sekolah',
        'tanggal_pengajuan' => now()->subDay(),
        'tanggal_pinjam' => $status === 'dipinjam' ? now()->subHours(1) : null,
        'tanggal_rencana_kembali' => now()->addWeek()->toDateString(),
    ]);
    $detail = $loan->detailPeminjamans()->create([
        'barang_id' => $item->barang_id,
        'jumlah_pinjam' => 2,
        'jumlah_kembali' => 0,
        'status' => $status,
    ]);

    $expectedUrl = route('admin.peminjaman', [
        'tab' => $tab,
        $focusParameter => $loan->peminjaman_id,
    ], false);
    $this->actingAs($admin)
        ->postJson(route('admin.peminjaman.scan'), ['code' => $loan->kode_peminjaman])
        ->assertOk()
        ->assertJsonPath('loan_id', $loan->peminjaman_id)
        ->assertJsonPath('message', $expectedMessage)
        ->assertJsonPath('redirect_url', $expectedUrl);

    expect($detail->refresh()->status)->toBe($status)
        ->and($detail->jumlah_kembali)->toBe(0);

    $this->get($expectedUrl)
        ->assertOk()
        ->assertSee($focusParameter === 'return' ? 'returnOpen: true' : 'confirmOpen: true', false);
})->with([
    'pending loan' => [
        'pending',
        'pending',
        'confirm',
        'QR berhasil dipindai. Silakan pilih lokasi pengambilan barang.',
    ],
    'borrowed loan' => [
        'dipinjam',
        'borrowed',
        'return',
        'QR berhasil dipindai. Silakan proses pengembalian barang.',
    ],
]);
