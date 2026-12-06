<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageBarang\ImportRequest;
use App\Http\Requests\ManageBarang\StoreRequest;
use App\Http\Requests\ManageBarang\UpdateRequest;
use App\Jobs\ImportBarangJob;
use App\Models\Barang;
use App\Models\BarangDipakai;
use App\Models\Kategori;
use App\Models\Lemari;
use App\Models\LogInput;
use App\Models\LogMutasiBarang;
use App\Models\LokasiBarang;
use App\Models\Ruangan;
use App\Models\Toolbox;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\File;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReader2;
use ZipArchive;

class ManageBarang extends Controller
{
    private const MUTATION_LABELS = [
        'masuk' => 'Barang Masuk',
        'dipinjam' => 'Dipinjam',
        'dikembalikan' => 'Dikembalikan',
        'dipakai' => 'Dipakai di Ruangan',
        'ditarik' => 'Ditarik dari Ruangan',
        'dipindahkan' => 'Dipindahkan',
        'penyesuaian' => 'Penyesuaian',
    ];

    private const MAX_IMPORT_ROWS = 1000;

    private const MAX_IMPORT_COLUMNS = 32;

    private const MAX_IMPORT_SHEETS = 10;

    private const MAX_IMPORT_ZIP_ENTRIES = 2000;

    private const MAX_IMPORT_IMAGE_BYTES = 5242880;

    private const MAX_IMPORT_TOTAL_IMAGE_BYTES = 52428800;

    private const MAX_IMPORT_IMAGE_PIXELS = 40000000;

    private const BARANG_IMAGE_DISK = 'public';

    private const IMPORT_COLUMNS = [
        'kategori' => ['kategori', 'nama_kategori'],
        'keterangan_kategori' => ['keterangan_kategori'],
        'kode_ruangan' => ['kode_ruangan'],
        'ruangan' => ['ruangan', 'nama_ruangan'],
        'keterangan_ruangan' => ['keterangan_ruangan'],
        'lemari' => ['lemari', 'nama_lemari'],
        'keterangan_lemari' => ['keterangan_lemari'],
        'toolbox' => ['toolbox', 'wadah', 'nama_toolbox'],
        'keterangan_toolbox' => ['keterangan_toolbox', 'keterangan_wadah'],
        'nomor_barang' => ['no', 'nomor', 'nomor_barang'],
        'nama_barang' => ['nama_barang', 'nama'],
        'satuan' => ['satuan'],
        'stok_total' => ['stok_total', 'jumlah_total', 'jumlah_total_lokasi', 'jumlah'],
        'stok_tersedia' => ['stok_tersedia', 'jumlah_tersedia', 'jumlah_tersedia_lokasi'],
        'kondisi' => ['kondisi'],
        'kelayakan' => ['kelayakan'],
        'spesifikasi' => ['spesifikasi', 'spesifikasi_barang'],
        'image' => ['image', 'gambar', 'gambar_barang', 'image_barang', 'foto', 'file_gambar', 'nama_file_gambar'],
    ];

    public function index(Request $request): View|string
    {
        $requestedBarangId = $request->query('barang_id');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kategori_id' => [
                'nullable',
                'string',
                Rule::exists('kategori', 'kategori_id')->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            'ruangan_id' => [
                'nullable',
                'string',
                Rule::exists('ruangan', 'ruangan_id'),
            ],
            'lemari_id' => [
                'nullable',
                'string',
                Rule::exists('lemari', 'lemari_id')->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            'kondisi' => ['nullable', Rule::in(['baru', 'lama'])],
            'kelayakan' => ['nullable', Rule::in(['layak', 'tidak_layak'])],
            'panel' => ['nullable', Rule::in(['history', 'usage'])],
            'mutation_page' => ['nullable', 'integer', 'min:1'],
            'usage_page' => ['nullable', 'integer', 'min:1'],
            'mutation_search' => ['nullable', 'string', 'max:100'],
            'mutation_tipe' => ['nullable', Rule::in(array_keys(self::MUTATION_LABELS))],
        ]);
        // ASVS 2.2.1: Validate the optional selection without redirecting on stale or malformed IDs.
        if (
            is_string($requestedBarangId) &&
            Str::isUuid($requestedBarangId) &&
            Barang::query()->whereKey($requestedBarangId)->exists()
        ) {
            $filters['barang_id'] = $requestedBarangId;
        }

        $canRecordUsage = $request->user()?->canRecordUsage() ?? false;
        $canManageAllAccounts = $request->user()?->canManageAllAccounts() ?? false;

        if ($canRecordUsage && ! $canManageAllAccounts) {
            $filters['panel'] = 'usage';
        }

        $search = trim($filters['search'] ?? '');
        $searchTerms = preg_split('/[\s\/]+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $numericCastType = (new Barang)->getConnection()->getDriverName() === 'mysql' ? 'CHAR' : 'TEXT';

        $applyBarangFilters = static fn (Builder $query): Builder => $query
            // ASVS 2.2.1 / 1.2.4: Search validated terms with bindings across fixed item and location fields.
            ->when($searchTerms !== [], function (Builder $query) use ($searchTerms, $numericCastType): void {
                foreach ($searchTerms as $term) {
                    $pattern = '%'.$term.'%';
                    $query->where(function (Builder $query) use ($pattern, $numericCastType): void {
                        $query->where('kode_barang', 'like', $pattern)
                            ->orWhere('nama_barang', 'like', $pattern)
                            ->orWhere('satuan', 'like', $pattern)
                            ->orWhere('kondisi', 'like', $pattern)
                            ->orWhere('kelayakan', 'like', $pattern)
                            ->orWhere('spesifikasi', 'like', $pattern)
                            ->orWhereRaw("CAST(stok_total AS {$numericCastType}) LIKE ?", [$pattern])
                            ->orWhereRaw("CAST(stok_tersedia AS {$numericCastType}) LIKE ?", [$pattern])
                            ->orWhereHas('kategori', function (Builder $kategori) use ($pattern): void {
                                $kategori->where(function (Builder $kategoriSearch) use ($pattern): void {
                                    $kategoriSearch->where('nama_kategori', 'like', $pattern)
                                        ->orWhere('keterangan', 'like', $pattern);
                                });
                            })
                            ->orWhereHas('lokasiBarangs', function (Builder $lokasi) use ($pattern, $numericCastType): void {
                                $lokasi->where(function (Builder $locationSearch) use ($pattern, $numericCastType): void {
                                    $locationSearch
                                        ->whereRaw("CAST(stok_total AS {$numericCastType}) LIKE ?", [$pattern])
                                        ->orWhereRaw("CAST(stok_tersedia AS {$numericCastType}) LIKE ?", [$pattern])
                                        ->orWhereHas('ruangan', function (Builder $ruangan) use ($pattern): void {
                                            $ruangan->where(function (Builder $roomSearch) use ($pattern): void {
                                                $roomSearch->where('kode_ruangan', 'like', $pattern)
                                                    ->orWhere('nama_ruangan', 'like', $pattern)
                                                    ->orWhere('keterangan', 'like', $pattern);
                                            });
                                        })
                                        ->orWhereHas('lemari', function (Builder $lemari) use ($pattern): void {
                                            $lemari->where(function (Builder $cabinetSearch) use ($pattern): void {
                                                $cabinetSearch->where('kode_lemari', 'like', $pattern)
                                                    ->orWhere('nama_lemari', 'like', $pattern)
                                                    ->orWhere('keterangan', 'like', $pattern);
                                            });
                                        })
                                        ->orWhereHas('toolbox', function (Builder $toolbox) use ($pattern): void {
                                            $toolbox->where(function (Builder $toolboxSearch) use ($pattern): void {
                                                $toolboxSearch->where('kode_toolbox', 'like', $pattern)
                                                    ->orWhere('nama_toolbox', 'like', $pattern)
                                                    ->orWhere('keterangan', 'like', $pattern);
                                            });
                                        });
                                });
                            });
                    });
                }
            })
            ->when($filters['kategori_id'] ?? null, fn ($query, string $id) => $query->where('kategori_id', $id))
            ->when($filters['ruangan_id'] ?? null, function ($query, string $id): void {
                $query->whereHas('lokasiBarangs', fn ($locations) => $locations->where('ruangan_id', $id));
            })
            ->when($filters['lemari_id'] ?? null, function ($query, string $id): void {
                $query->whereHas('lokasiBarangs', fn ($locations) => $locations->where('lemari_id', $id));
            })
            ->when($filters['kondisi'] ?? null, fn ($query, string $value) => $query->where('kondisi', $value))
            ->when($filters['kelayakan'] ?? null, fn ($query, string $value) => $query->where('kelayakan', $value));

        $barangs = $applyBarangFilters(Barang::query())
            ->with([
                'kategori',
                'lokasiBarangs' => fn ($query) => $query->orderBy('created_at')->orderBy('lokasi_barang_id'),
                'lokasiBarangs.ruangan',
                'lokasiBarangs.lemari',
                'lokasiBarangs.toolbox',
            ])
            ->when(
                $request->user()?->canManageInventory(),
                fn (Builder $query) => $query->withCount([
                    'barangDipakais as active_usages_count' => fn (Builder $query) => $query->where('status', 'aktif'),
                    'detailPeminjamans as active_loans_count' => fn (Builder $query) => $query->whereIn('status', ['pending', 'dipinjam']),
                ]),
            )
            ->latest()
            ->orderByDesc('kode_barang')
            ->paginate(10)
            ->withQueryString();

        $kategoris = Kategori::query()->orderBy('nama_kategori')->get(['kategori_id', 'nama_kategori']);
        $ruangans = Ruangan::query()->orderBy('nama_ruangan')->get(['ruangan_id', 'nama_ruangan']);
        $lemaris = Lemari::query()->orderBy('nama_lemari')->get(['lemari_id', 'ruangan_id', 'nama_lemari']);
        $toolboxes = Toolbox::query()->orderBy('nama_toolbox')->get(['toolbox_id', 'kode_toolbox', 'nama_toolbox']);
        $selectedBarang = null;
        $usageAccounts = collect();
        $mutationLogs = collect();
        $activeUsages = collect();
        $usageLocations = collect();
        $usageBarangs = collect();

        if ($canRecordUsage) {
            $usageBarangs = $barangs->getCollection();
            $selectedBarang = $usageBarangs->firstWhere('barang_id', $filters['barang_id'] ?? null)
                ?? $usageBarangs->first();

            if ($selectedBarang instanceof Barang) {
                $usageAccounts = User::query()
                    ->where('is_active', true)
                    ->where(function (Builder $query): void {
                        $query->where('role', 'admin')
                            ->orWhere(function (Builder $query): void {
                                $query->where('role', 'laboran')
                                    ->whereHas('privileges', fn (Builder $query) => $query
                                        ->where('hak_akses', 'meminjamkan'));
                            });
                    })
                    ->orderBy('first_name')
                    ->orderBy('last_name')
                    ->get(['akun_id', 'first_name', 'last_name', 'username', 'role']);

                if ($canManageAllAccounts) {
                    $mutationSearch = trim($filters['mutation_search'] ?? '');
                    $mutationLogs = LogMutasiBarang::query()
                        ->with([
                            'barang',
                            'ruangan',
                            'lemariAsal.ruangan',
                            'lemariTujuan.ruangan',
                            'akun',
                            'olehAkun',
                            'detailPeminjaman.peminjaman',
                            'barangDipakai.ruangan',
                        ])
                        ->when($filters['mutation_tipe'] ?? null, fn (Builder $query, string $type) => $query->where('tipe', $type))
                        ->when($mutationSearch !== '', function (Builder $query) use ($mutationSearch): void {
                            $query->where(function (Builder $query) use ($mutationSearch): void {
                                $query->where('keterangan', 'like', '%'.$mutationSearch.'%')
                                    ->orWhere('tipe', 'like', '%'.$mutationSearch.'%')
                                    ->orWhereHas('barang', function (Builder $barang) use ($mutationSearch): void {
                                        $barang->where('kode_barang', 'like', '%'.$mutationSearch.'%')
                                            ->orWhere('nama_barang', 'like', '%'.$mutationSearch.'%');
                                    })
                                    ->orWhereHas('ruangan', function (Builder $ruangan) use ($mutationSearch): void {
                                        $ruangan->where('kode_ruangan', 'like', '%'.$mutationSearch.'%')
                                            ->orWhere('nama_ruangan', 'like', '%'.$mutationSearch.'%');
                                    })
                                    ->orWhereHas('lemariAsal', function (Builder $lemari) use ($mutationSearch): void {
                                        $lemari->where('kode_lemari', 'like', '%'.$mutationSearch.'%')
                                            ->orWhere('nama_lemari', 'like', '%'.$mutationSearch.'%');
                                    })
                                    ->orWhereHas('lemariTujuan', function (Builder $lemari) use ($mutationSearch): void {
                                        $lemari->where('kode_lemari', 'like', '%'.$mutationSearch.'%')
                                            ->orWhere('nama_lemari', 'like', '%'.$mutationSearch.'%');
                                    })
                                    ->orWhereHas('akun', function (Builder $akun) use ($mutationSearch): void {
                                        $akun->where('username', 'like', '%'.$mutationSearch.'%')
                                            ->orWhere('first_name', 'like', '%'.$mutationSearch.'%')
                                            ->orWhere('last_name', 'like', '%'.$mutationSearch.'%');
                                    })
                                    ->orWhereHas('olehAkun', function (Builder $akun) use ($mutationSearch): void {
                                        $akun->where('username', 'like', '%'.$mutationSearch.'%')
                                            ->orWhere('first_name', 'like', '%'.$mutationSearch.'%')
                                            ->orWhere('last_name', 'like', '%'.$mutationSearch.'%');
                                    });
                            });
                        })
                        ->orderByDesc('created_at')
                        ->orderByDesc('log_mutasi_barang_id')
                        ->paginate(10, ['*'], 'mutation_page')
                        ->appends($request->except('mutation_page'))
                        ->appends([
                            'panel' => 'history',
                        ]);
                }

                $activeUsages = BarangDipakai::query()
                    ->where('status', 'aktif')
                    ->whereHas('barang')
                    ->with(['barang', 'ruangan', 'akun'])
                    ->orderByDesc('tanggal_pasang')
                    ->orderByDesc('barang_dipakai_id')
                    ->paginate(10, ['*'], 'usage_page')
                    ->appends($request->except(['fragment', 'mutation_page', 'usage_page']))
                    ->appends([
                        'panel' => 'usage',
                    ]);
                $usageLocations = $ruangans;
            }

        }

        $mutationLabels = self::MUTATION_LABELS;

        /** @var View $renderedView */
        $renderedView = view('pages.admin.barang', compact(
            'activeUsages',
            'barangs',
            'filters',
            'kategoris',
            'lemaris',
            'mutationLabels',
            'mutationLogs',
            'ruangans',
            'selectedBarang',
            'toolboxes',
            'usageBarangs',
            'usageAccounts',
            'usageLocations',
        ));

        if ($request->ajax()) {
            if ($request->header('X-Fragment') === 'barang-usage-panel' || $request->input('fragment') === 'barang-usage-panel') {
                return $renderedView->fragment('barang-usage-panel');
            }

            return $renderedView->fragment('barang-results');
        }

        return $renderedView;
    }

    public function recordUsage(Request $request, Barang $barang): RedirectResponse|JsonResponse
    {
        // ASVS 2.2.1/2.2.2/8.2.1: Validate the usage destination, selected account, and local date at the trusted boundary.
        $attributes = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'ruangan_id' => [
                'required',
                'uuid',
                Rule::exists('ruangan', 'ruangan_id'),
            ],
            'akun_id' => [
                // ASVS 8.3.1: Do not rely on the client to restrict eligible usage accounts.
                'required',
                'uuid',
                Rule::exists('akun', 'akun_id')->where(function (QueryBuilder $query): void {
                    $query->where('is_active', true)
                        ->whereNull('deleted_at')
                        ->where(function (QueryBuilder $query): void {
                            $query->where('role', 'admin')
                                ->orWhere(function (QueryBuilder $query): void {
                                    $query->where('role', 'laboran')
                                        ->whereExists(function (QueryBuilder $query): void {
                                            $query->selectRaw('1')
                                                ->from('privilege')
                                                ->whereColumn('privilege.akun_id', 'akun.akun_id')
                                                ->where('privilege.hak_akses', 'meminjamkan');
                                        });
                                });
                        });
                }),
            ],
            'tanggal_pasang' => [
                'required',
                'date',
                'before_or_equal:'.today('Asia/Jakarta')->toDateString(),
            ],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        DB::transaction(function () use ($attributes, $actor, $barang): void {
            $lockedBarang = Barang::query()
                ->whereKey($barang->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $usageAccount = User::query()
                ->whereKey($attributes['akun_id'])
                ->where('is_active', true)
                ->where(function (Builder $query): void {
                    $query->where('role', 'admin')
                        ->orWhere(function (Builder $query): void {
                            $query->where('role', 'laboran')
                                ->whereHas('privileges', fn (Builder $query) => $query
                                    ->where('hak_akses', 'meminjamkan'));
                        });
                })
                ->lockForUpdate()
                ->first();

            if (! $usageAccount instanceof User) {
                throw ValidationException::withMessages([
                    'akun_id' => 'Akun yang memakai barang harus admin aktif atau laboran aktif dengan hak meminjamkan.',
                ]);
            }

            $usageRoom = Ruangan::query()
                ->whereKey($attributes['ruangan_id'])
                ->lockForUpdate()
                ->first();

            if (! $usageRoom instanceof Ruangan) {
                throw ValidationException::withMessages([
                    'ruangan_id' => 'Ruangan pemakaian tidak ditemukan atau sudah tidak aktif.',
                ]);
            }

            $locations = $lockedBarang->lokasiBarangs()
                ->where('stok_tersedia', '>', 0)
                ->orderBy('lokasi_barang_id')
                ->lockForUpdate()
                ->get();
            $quantity = (int) $attributes['jumlah'];
            $locationAvailableStock = $locations->sum('stok_tersedia');

            // ASVS 2.2.3: Enforce availability across locked storage locations, not the usage destination.
            if ($quantity > $lockedBarang->stok_tersedia || $quantity > $locationAvailableStock) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah pemakaian melebihi stok tersedia pada lokasi penyimpanan barang.',
                ]);
            }

            $remainingQuantity = $quantity;
            $stockAfterAllocation = $lockedBarang->stok_tersedia;
            $stockAllocations = [];

            foreach ($locations as $location) {
                if ($remainingQuantity === 0) {
                    break;
                }

                $allocatedQuantity = min($remainingQuantity, $location->stok_tersedia);
                $location->stok_tersedia -= $allocatedQuantity;
                $location->save();
                $stockAllocations[] = [
                    'ruangan_id' => $location->ruangan_id,
                    'lemari_id' => $location->lemari_id,
                    'jumlah' => $allocatedQuantity,
                    'stok_sebelum' => $stockAfterAllocation,
                    'stok_sesudah' => $stockAfterAllocation - $allocatedQuantity,
                ];
                $stockAfterAllocation -= $allocatedQuantity;
                $remainingQuantity -= $allocatedQuantity;
            }

            $lockedBarang->stok_tersedia -= $quantity;
            $lockedBarang->save();

            $usage = BarangDipakai::query()->create([
                'barang_id' => $lockedBarang->barang_id,
                'ruangan_id' => $attributes['ruangan_id'],
                'akun_id' => $usageAccount->akun_id,
                'jumlah' => $quantity,
                'keterangan' => $attributes['keterangan'] ?? null,
                'status' => 'aktif',
                'tanggal_pasang' => $attributes['tanggal_pasang'],
            ]);

            foreach ($stockAllocations as $allocation) {
                LogMutasiBarang::query()->create([
                    'barang_id' => $lockedBarang->barang_id,
                    'ruangan_id' => $allocation['ruangan_id'],
                    'lemari_asal_id' => $allocation['lemari_id'],
                    'akun_id' => $usageAccount->akun_id,
                    'oleh_akun_id' => $actor->akun_id,
                    'barang_dipakai_id' => $usage->barang_dipakai_id,
                    'tipe' => 'dipakai',
                    'jumlah' => $allocation['jumlah'],
                    'stok_sebelum' => $allocation['stok_sebelum'],
                    'stok_sesudah' => $allocation['stok_sesudah'],
                    'keterangan' => 'Stok penyimpanan dikurangi untuk pemakaian di '.$usageRoom->nama_ruangan.'.',
                    'created_at' => now(),
                ]);
            }
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pemakaian barang berhasil dicatat.',
                'barang_id' => $barang->barang_id,
            ]);
        }

        return redirect()->route('admin.barang', [
            'barang_id' => $barang->barang_id,
            'panel' => 'usage',
        ])->with('success', "Barang {$barang->nama_barang} berhasil dicatat untuk pemakaian.");
    }

    public function withdrawUsage(Request $request, Barang $barang, BarangDipakai $usage): RedirectResponse|JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        DB::transaction(function () use ($actor, $barang, $usage): void {
            $lockedBarang = Barang::query()
                ->whereKey($barang->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedUsage = $lockedBarang->barangDipakais()
                ->whereKey($usage->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUsage->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'pemakaian' => 'Pemakaian ini sudah ditarik kembali.',
                ]);
            }

            $usageMutations = $lockedUsage->logMutasiBarangs()
                ->where('tipe', 'dipakai')
                ->orderBy('log_mutasi_barang_id')
                ->lockForUpdate()
                ->get();
            $quantity = $lockedUsage->jumlah;

            if ($usageMutations->isEmpty() || $usageMutations->sum('jumlah') !== $quantity) {
                throw ValidationException::withMessages([
                    'pemakaian' => 'Rincian lokasi penyimpanan untuk pemakaian ini tidak lengkap.',
                ]);
            }

            $locations = $lockedBarang->lokasiBarangs()
                ->orderBy('lokasi_barang_id')
                ->lockForUpdate()
                ->get();
            $globalCapacity = $lockedBarang->stok_total - $lockedBarang->stok_tersedia;
            $locationCapacity = $locations->sum(
                static fn (LokasiBarang $location): int => max(0, $location->stok_total - $location->stok_tersedia),
            );

            if ($quantity > $globalCapacity || $quantity > $locationCapacity) {
                throw ValidationException::withMessages([
                    'pemakaian' => 'Lokasi penyimpanan tidak memiliki kapasitas yang cukup untuk mengembalikan barang.',
                ]);
            }

            $remainingCapacities = $locations->mapWithKeys(
                static fn (LokasiBarang $location): array => [
                    $location->lokasi_barang_id => max(0, $location->stok_total - $location->stok_tersedia),
                ],
            )->all();
            $restoredAllocations = [];
            $stockAfterAllocation = $lockedBarang->stok_tersedia;

            // ASVS 2.2.3: Restore recorded allocations without exceeding any storage location's capacity.
            foreach ($usageMutations as $usageMutation) {
                if ($usageMutation->ruangan_id === null) {
                    throw ValidationException::withMessages([
                        'pemakaian' => 'Lokasi penyimpanan asal untuk pemakaian ini tidak tersedia.',
                    ]);
                }

                $remainingQuantity = $usageMutation->jumlah;
                $candidateLocations = $locations->sortBy(
                    static fn (LokasiBarang $location): int => (
                        $location->ruangan_id === $usageMutation->ruangan_id
                        && ($usageMutation->lemari_asal_id === null
                            || $location->lemari_id === $usageMutation->lemari_asal_id)
                    ) ? 0 : 1,
                )->values();

                foreach ($candidateLocations as $location) {
                    if ($remainingQuantity === 0) {
                        break;
                    }

                    $restoredQuantity = min(
                        $remainingQuantity,
                        $remainingCapacities[$location->lokasi_barang_id],
                    );
                    if ($restoredQuantity === 0) {
                        continue;
                    }

                    $location->stok_tersedia += $restoredQuantity;
                    $location->save();
                    $remainingCapacities[$location->lokasi_barang_id] -= $restoredQuantity;
                    $restoredAllocations[] = [
                        'ruangan_id' => $location->ruangan_id,
                        'lemari_id' => $location->lemari_id,
                        'jumlah' => $restoredQuantity,
                        'stok_sebelum' => $stockAfterAllocation,
                        'stok_sesudah' => $stockAfterAllocation + $restoredQuantity,
                    ];
                    $stockAfterAllocation += $restoredQuantity;
                    $remainingQuantity -= $restoredQuantity;
                }

                if ($remainingQuantity > 0) {
                    throw ValidationException::withMessages([
                        'pemakaian' => 'Lokasi penyimpanan tidak memiliki kapasitas yang cukup untuk mengembalikan barang.',
                    ]);
                }
            }

            $lockedBarang->stok_tersedia = $stockAfterAllocation;
            $lockedBarang->save();

            $lockedUsage->update([
                'status' => 'ditarik',
                'tanggal_tarik' => now(),
            ]);

            foreach ($restoredAllocations as $allocation) {
                LogMutasiBarang::query()->create([
                    'barang_id' => $lockedBarang->barang_id,
                    'ruangan_id' => $allocation['ruangan_id'],
                    'lemari_tujuan_id' => $allocation['lemari_id'],
                    'akun_id' => $lockedUsage->akun_id,
                    'oleh_akun_id' => $actor->akun_id,
                    'barang_dipakai_id' => $lockedUsage->barang_dipakai_id,
                    'tipe' => 'ditarik',
                    'jumlah' => $allocation['jumlah'],
                    'stok_sebelum' => $allocation['stok_sebelum'],
                    'stok_sesudah' => $allocation['stok_sesudah'],
                    'keterangan' => mb_substr(
                        $lockedUsage->keterangan
                          ? 'Pemakaian ditarik kembali: '.$lockedUsage->keterangan
                          : 'Pemakaian ditarik kembali.',
                        0,
                        255,
                    ),
                    'created_at' => now(),
                ]);
            }
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Barang berhasil ditarik kembali.',
                'barang_id' => $barang->barang_id,
            ]);
        }

        return redirect()->route('admin.ruangan.show', $usage->ruangan_id)
            ->with('success', "Barang {$barang->nama_barang} berhasil ditarik kembali.");
    }

    public function import(ImportRequest $request): JsonResponse
    {
        $files = $request->file('files', []);
        if (! is_array($files)) {
            $files = [];
        }
        if ($request->file('file') !== null) {
            array_unshift($files, $request->file('file'));
        }

        $imagesZip = $request->file('images_zip');
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $localDisk = Storage::disk('local');
        $logs = [];
        $uploadDirectories = [];
        $jobs = [];

        try {
            foreach ($files as $file) {
                $fileName = Str::of(preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $file->getClientOriginalName()))) ?: 'barang-import')
                    ->limit(255, '')
                    ->toString();
                $uploadDirectory = 'temp/barang-import/uploads/'.Str::uuid();
                $uploadDirectories[] = $uploadDirectory;
                $filePath = $file->storeAs(
                    $uploadDirectory,
                    'data.'.Str::lower($file->getClientOriginalExtension()),
                    'local',
                );
                $imagesZipPath = $imagesZip?->storeAs($uploadDirectory, 'images.zip', 'local');

                if (! is_string($filePath) || ($imagesZip !== null && ! is_string($imagesZipPath))) {
                    throw new \RuntimeException('File impor gagal disimpan.');
                }

                $log = LogInput::create([
                    'jenis_input' => 'barang',
                    'nama_file' => $fileName,
                    'total_baris' => 0,
                    'baris_berhasil' => 0,
                    'baris_gagal' => 0,
                    'status' => 'proses',
                    'mulai_at' => now(),
                ]);
                $logs[] = $log;
                $jobs[] = new ImportBarangJob(
                    $log->log_input_id,
                    $uploadDirectory,
                    $filePath,
                    $imagesZipPath,
                    $actor->akun_id,
                );
            }

            // ASVS 2.2.2: ImportRequest validates each upload before dispatch.
            // Windows cannot reliably spawn Laravel's separate background PHP process.
            $queueConnection = PHP_OS_FAMILY === 'Windows' ? 'deferred' : 'background';
            Bus::chain($jobs)
                ->onConnection($queueConnection)
                ->dispatch();
        } catch (\Throwable $exception) {
            foreach ($uploadDirectories as $uploadDirectory) {
                $localDisk->deleteDirectory($uploadDirectory);
            }
            report($exception);

            foreach ($logs as $log) {
                $log->update([
                    'status' => 'gagal',
                    'detail_error' => [
                        $log->nama_file,
                        'Import gagal disiapkan untuk diproses. Silakan coba kembali.',
                        [],
                    ],
                    'selesai_at' => now(),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'File gagal disiapkan untuk proses import. Silakan coba kembali.',
            ], 503);
        }

        $imports = array_map(
            static fn (LogInput $log): array => [
                'log_id' => $log->log_input_id,
                'file_name' => $log->nama_file,
                'status' => $log->status,
            ],
            $logs,
        );

        return response()->json([
            'success' => true,
            'status' => 'proses',
            'log_id' => count($imports) === 1 ? $imports[0]['log_id'] : null,
            'imports' => $imports,
            'message' => count($imports).' file berhasil diterima dan sedang diproses.',
        ], 202);
    }

    public function processImport(
        string $logInputId,
        string $filePath,
        ?string $imagesZipPath,
        string $operatorId,
    ): void {
        $log = LogInput::query()->findOrFail($logInputId);
        $fileName = $log->nama_file;
        $operator = User::query()->findOrFail($operatorId);
        $path = Storage::disk('local')->path($filePath);

        try {
            if (! is_file($path)) {
                $this->completeImport($log, $fileName, 0, 0, 0, [], 'File tidak dapat dibaca.');

                return;
            }

            $reader = IOFactory::createReaderForFile($path);
            if (! $reader instanceof IReader2 || ! $this->hasBoundedWorksheetInfo($reader->listWorksheetInfo($path))) {
                $this->completeImport(
                    $log,
                    $fileName,
                    0,
                    0,
                    0,
                    [],
                    'File melebihi batas pemrosesan. Maksimal 1.000 baris data dan 32 kolom.',
                );

                return;
            }

            $emptyImport = new class implements ToArray
            {
                public function array(array $array): void {}
            };

            $sheets = Excel::toArray($emptyImport, $path);
        } catch (\Throwable $e) {
            report($e);

            $this->completeImport(
                $log,
                $fileName,
                0,
                0,
                0,
                [],
                'Gagal membaca file Excel. Periksa format dan isi file.',
            );

            return;
        }

        $hasWorksheetRows = array_filter(
            $sheets,
            static fn (mixed $sheetRows): bool => is_array($sheetRows) && $sheetRows !== [],
        ) !== [];
        if (! $hasWorksheetRows) {
            $this->completeImport($log, $fileName, 0, 0, 0, [], 'File tidak memiliki data untuk diimpor.');

            return;
        }

        // 1. Find the first non-empty worksheet with a complete barang header.
        $rows = [];
        $mapping = null;
        $bestMissingColumns = [];
        $bestHeaderScore = -1;
        $bestSheetNumber = null;
        $headerRowIndex = -1;
        $sourceSheetNumber = null;
        $emptyMatchingSheet = null;
        foreach ($sheets as $sheetIndex => $sheetRows) {
            if (! is_array($sheetRows) || $sheetRows === []) {
                continue;
            }

            for ($index = 0; $index < min(50, count($sheetRows)); $index++) {
                $candidateMapping = $this->detectImportColumns($sheetRows[$index]);
                if ($candidateMapping === null || $candidateMapping === []) {
                    continue;
                }

                $missingColumns = $this->missingImportColumns($candidateMapping);
                if ($missingColumns === []) {
                    $candidateDataRows = array_slice($sheetRows, $index + 1);
                    $candidateNonEmptyRows = array_filter(
                        $candidateDataRows,
                        fn (mixed $row): bool => is_array($row) && ! $this->isEmptyImportRow($row),
                    );

                    if ($candidateNonEmptyRows !== []) {
                        $rows = $sheetRows;
                        $mapping = $candidateMapping;
                        $headerRowIndex = $index;
                        $sourceSheetNumber = $sheetIndex + 1;

                        break 2;
                    }

                    $emptyMatchingSheet ??= [
                        'rows' => $sheetRows,
                        'mapping' => $candidateMapping,
                        'header_row_index' => $index,
                        'sheet_number' => $sheetIndex + 1,
                    ];

                    continue;
                }

                if (count($candidateMapping) > $bestHeaderScore) {
                    $bestHeaderScore = count($candidateMapping);
                    $bestMissingColumns = $missingColumns;
                    $bestSheetNumber = $sheetIndex + 1;
                }
            }
        }

        if ($mapping === null && $emptyMatchingSheet !== null) {
            $rows = $emptyMatchingSheet['rows'];
            $mapping = $emptyMatchingSheet['mapping'];
            $headerRowIndex = $emptyMatchingSheet['header_row_index'];
            $sourceSheetNumber = $emptyMatchingSheet['sheet_number'];
        }

        if ($mapping === null) {
            $missingColumns = $bestMissingColumns !== []
                ? $bestMissingColumns
                : $this->missingImportColumns([]);
            $sheetContext = $bestSheetNumber !== null && $bestSheetNumber > 1
                ? " pada sheet ke-{$bestSheetNumber}"
                : '';
            $this->completeImport(
                $log,
                $fileName,
                0,
                0,
                0,
                [],
                'Kolom wajib belum tersedia: '.implode(', ', $missingColumns)
                    .$sheetContext
                    .'. Kode Barang, Kode Lemari, dan Kode Toolbox dibuat otomatis; hanya Kode Ruangan yang diisi.',
            );

            return;
        }

        $dataRows = array_slice($rows, $headerRowIndex + 1);
        $nonEmptyRows = array_filter(
            $dataRows,
            fn (mixed $row): bool => is_array($row) && ! $this->isEmptyImportRow($row),
        );
        if ($nonEmptyRows === []) {
            $this->completeImport(
                $log,
                $fileName,
                0,
                0,
                0,
                [],
                'File tidak memiliki baris data untuk diimpor.',
                [],
                $sourceSheetNumber,
            );

            return;
        }

        if (count($nonEmptyRows) > self::MAX_IMPORT_ROWS) {
            $this->completeImport(
                $log,
                $fileName,
                count($nonEmptyRows),
                0,
                count($nonEmptyRows),
                [],
                'File melebihi batas 1.000 baris data per impor.',
                [],
                $sourceSheetNumber,
            );

            return;
        }

        /** @var EloquentCollection<int, Kategori> $kategoriRecords */
        $kategoriRecords = Kategori::withTrashed()->get(['kategori_id', 'nama_kategori', 'keterangan', 'deleted_at']);
        $kategoriByName = $this->referenceIndex($kategoriRecords, 'nama_kategori');

        /** @var EloquentCollection<int, Ruangan> $ruanganRecords */
        $ruanganRecords = Ruangan::query()->get([
            'ruangan_id',
            'kode_ruangan',
            'nama_ruangan',
            'keterangan',
            'deleted_at',
        ]);
        $ruanganByName = $this->referenceIndex($ruanganRecords, 'nama_ruangan');
        $ruanganByCode = $this->referenceIndex($ruanganRecords, 'kode_ruangan');

        /** @var EloquentCollection<int, Lemari> $lemariRecords */
        $lemariRecords = Lemari::withTrashed()->get([
            'lemari_id',
            'ruangan_id',
            'kode_lemari',
            'nama_lemari',
            'keterangan',
            'deleted_at',
        ]);
        $lemariByRoomAndCode = [];
        foreach ($lemariRecords as $lemari) {
            $codeKey = (string) $lemari->getAttribute('ruangan_id').'|'.Str::lower(trim((string) $lemari->getAttribute('kode_lemari')));
            if (! array_key_exists($codeKey, $lemariByRoomAndCode)) {
                $lemariByRoomAndCode[$codeKey] = $lemari;
            }
        }
        $lemariByName = $this->referenceIndex($lemariRecords, 'nama_lemari');
        $ruanganById = $ruanganRecords->keyBy('ruangan_id');

        /** @var EloquentCollection<int, Toolbox> $toolboxRecords */
        $toolboxRecords = Toolbox::withTrashed()->get([
            'toolbox_id',
            'nama_toolbox',
            'keterangan',
            'deleted_at',
        ]);
        $toolboxByName = $this->referenceIndex($toolboxRecords, 'nama_toolbox');

        $usedCodes = array_fill_keys(
            Barang::withTrashed()
                ->pluck('kode_barang')
                ->map(static fn (string $code): string => Str::upper($code))
                ->all(),
            true,
        );
        $importedItems = [];
        $existingBarangNames = [];
        $existingItems = Barang::query()
            ->with([
                'kategori' => fn ($query) => $query->withTrashed(),
                'lokasiBarangs' => fn ($query) => $query->with([
                    'ruangan',
                    'lemari' => fn ($query) => $query->withTrashed(),
                    'toolbox' => fn ($query) => $query->withTrashed(),
                ]),
            ])
            ->get([
                'barang_id',
                'kategori_id',
                'nama_barang',
                'satuan',
                'stok_total',
                'stok_tersedia',
                'kondisi',
                'kelayakan',
                'spesifikasi',
            ]);
        foreach ($existingItems as $existingItem) {
            $existingBarangNames[Str::lower(trim($existingItem->nama_barang))] = true;
            $existingData = [
                'kategori' => $existingItem->kategori?->nama_kategori ?? '',
                'nama_barang' => $existingItem->nama_barang,
                'satuan' => $existingItem->satuan,
                'stok_total' => $existingItem->stok_total,
                'stok_tersedia' => $existingItem->stok_tersedia,
                'kondisi' => $existingItem->kondisi,
                'kelayakan' => $existingItem->kelayakan,
                'spesifikasi' => $existingItem->spesifikasi,
            ];
            $locations = $existingItem->lokasiBarangs;

            if ($locations->isEmpty()) {
                $importedItems[$this->importItemFingerprint($existingData, null, null)] = true;

                continue;
            }

            foreach ($locations as $location) {
                $locationData = [
                    ...$existingData,
                    'stok_total' => $location->stok_total,
                    'stok_tersedia' => $location->stok_tersedia,
                ];
                $importedItems[$this->importItemFingerprint(
                    $locationData,
                    $location->ruangan?->nama_ruangan,
                    $location->lemari?->nama_lemari,
                    $location->toolbox?->nama_toolbox,
                )] = true;
            }
        }
        $nextCodeNumber = 0;
        foreach (array_keys($usedCodes) as $code) {
            if (preg_match('/^BRG-(\d+)$/i', $code, $matches) === 1) {
                $nextCodeNumber = max($nextCodeNumber, (int) $matches[1]);
            }
        }

        $totalRows = 0;
        $successRows = 0;
        $failedRows = 0;
        $rowErrors = [];
        $successExcelRows = [];
        $importGroups = [];
        $importGroupsByName = [];

        $imageReferences = [];
        if (isset($mapping['image'])) {
            foreach ($dataRows as $row) {
                $imageReference = $this->importCell($row[$mapping['image']] ?? null);
                if ($imageReference !== null) {
                    $imageReferences[Barang::normalizeImageReference($imageReference)] = true;
                }
            }
        }

        $temporaryDirectory = null;
        try {
            $extractedImages = $this->extractImportImages(
                $imagesZipPath === null ? null : Storage::disk('local')->path($imagesZipPath),
                $imageReferences,
                $temporaryDirectory,
            );
        } catch (\Throwable $exception) {
            report($exception);

            $this->completeImport(
                $log,
                $fileName,
                0,
                0,
                0,
                [],
                'Gagal memproses gambar ZIP. Pastikan arsip valid dan berisi gambar JPG, PNG, atau WEBP yang sesuai batas ukuran.',
                [],
                $sourceSheetNumber,
            );

            return;
        }

        try {
            foreach ($dataRows as $index => $row) {
                if ($this->isEmptyImportRow($row)) {
                    continue;
                }

                $totalRows++;
                $rowNumber = $headerRowIndex + $index + 2;
                $rowErrorContext = [
                    'row' => $rowNumber,
                    'data_row' => $totalRows,
                    'sheet_number' => $sourceSheetNumber,
                ];

                $mappedRow = [];
                foreach ($mapping as $field => $columnIndex) {
                    if (in_array($field, ['ruangan', 'lemari', 'toolbox', 'kode_ruangan'], true)) {
                        $mappedRow[$field] = $this->importLocationCell($row[$columnIndex] ?? null);
                    } else {
                        $mappedRow[$field] = $this->importCell($row[$columnIndex] ?? null);
                    }
                }

                $sourceCondition = Str::lower(trim((string) ($mappedRow['kondisi'] ?? '')));
                $condition = $this->normalizeImportCondition($sourceCondition);
                $eligibility = filled($mappedRow['kelayakan'] ?? null)
                    ? $this->normalizeImportEligibility((string) $mappedRow['kelayakan'])
                    : ($this->normalizeImportEligibility($sourceCondition) ?? 'layak');

                $roomName = $mappedRow['ruangan'] ?? null;
                $roomCode = $mappedRow['kode_ruangan'] ?? null;
                $roomDescription = $mappedRow['keterangan_ruangan'] ?? null;
                $cabinetName = $mappedRow['lemari'] ?? null;
                $cabinetCode = $mappedRow['kode_lemari'] ?? null;
                $cabinetDescription = $mappedRow['keterangan_lemari'] ?? null;
                $toolboxName = $mappedRow['toolbox'] ?? null;
                $toolboxDescription = $mappedRow['keterangan_toolbox'] ?? null;
                $existingCabinet = null;
                if ($cabinetName !== null) {
                    $normalizedCabinetName = Str::lower(trim($cabinetName));
                    if ($roomName === null) {
                        $existingCabinet = $lemariByName[$normalizedCabinetName] ?? null;
                        if ($existingCabinet instanceof Lemari) {
                            $existingRoom = $ruanganById->get($existingCabinet->ruangan_id);
                            if ($existingRoom instanceof Ruangan) {
                                $roomName = $existingRoom->nama_ruangan;
                                $roomCode = $existingRoom->kode_ruangan;
                            } else {
                                $existingCabinet = null;
                            }
                        }
                    }

                }
                $sourceGroupNumber = $mappedRow['nomor_barang'] ?? null;
                $imageReference = filled($mappedRow['image'] ?? null)
                    ? Barang::normalizeImageReference($mappedRow['image'])
                    : null;
                $groupName = $mappedRow['nama_barang'] ?? null;

                $data = [
                    'nomor_barang' => $sourceGroupNumber,
                    'kategori' => $mappedRow['kategori'] ?? null,
                    'keterangan_kategori' => $mappedRow['keterangan_kategori'] ?? null,
                    'nama_barang' => $mappedRow['nama_barang'] ?? null,
                    'satuan' => $mappedRow['satuan'] ?? null,
                    'stok_total' => $mappedRow['stok_total'] ?? null,
                    'stok_tersedia' => $mappedRow['stok_tersedia'] ?? $mappedRow['stok_total'] ?? 1,
                    'kondisi' => $condition,
                    'kelayakan' => $eligibility,
                    'spesifikasi' => $mappedRow['spesifikasi'] ?? null,
                    'kode_ruangan' => $roomCode,
                    'ruangan' => $roomName,
                    'keterangan_ruangan' => $roomDescription,
                    'kode_lemari' => $cabinetCode,
                    'lemari' => $cabinetName,
                    'keterangan_lemari' => $cabinetDescription,
                    'toolbox' => $toolboxName,
                    'keterangan_toolbox' => $toolboxDescription,
                ];

                $groupKey = filled($groupName)
                    ? 'master:'.$this->importGroupFingerprint($data)
                    : 'row:'.$rowNumber;
                $existingGroup = $importGroups[$groupKey] ?? null;
                $code = $existingGroup['kode_barang'] ?? null;

                if ($code === null) {
                    do {
                        $code = sprintf('BRG-%03d', ++$nextCodeNumber);
                    } while (isset($usedCodes[Str::upper($code)]) || in_array(
                        Str::upper($code),
                        array_column($importGroups, 'kode_barang'),
                        true,
                    ));
                }

                $data['kode_barang'] = $code;

                // ASVS V2.2.1/V2.2.2/V2.2.3: Validate each row and group matching master data across locations.
                $validator = Validator::make($data, [
                    'nomor_barang' => ['nullable', 'string', 'max:30'],
                    'kategori' => ['required', 'string', 'max:100'],
                    'keterangan_kategori' => ['nullable', 'string', 'max:255'],
                    'kode_barang' => ['required', 'string', 'max:30'],
                    'nama_barang' => ['required', 'string', 'max:150'],
                    'satuan' => ['required', 'string', 'max:20'],
                    'stok_total' => ['required', 'integer', 'min:0'],
                    'stok_tersedia' => ['required', 'integer', 'min:0', 'lte:stok_total'],
                    'kondisi' => ['required', Rule::in(['baru', 'lama'])],
                    'kelayakan' => ['required', Rule::in(['layak', 'tidak_layak'])],
                    'spesifikasi' => ['nullable', 'string', 'max:255'],
                    'kode_ruangan' => ['required', 'string', 'max:20'],
                    'ruangan' => ['required', 'string', 'max:100'],
                    'keterangan_ruangan' => ['nullable', 'string', 'max:255'],
                    'lemari' => [
                        Rule::requiredIf($cabinetCode !== null || $cabinetDescription !== null),
                        'nullable',
                        'string',
                        'max:100',
                    ],
                    'keterangan_lemari' => ['nullable', 'string', 'max:255'],
                    'toolbox' => [
                        Rule::requiredIf($toolboxDescription !== null),
                        'nullable',
                        'string',
                        'max:100',
                    ],
                    'keterangan_toolbox' => ['nullable', 'string', 'max:255'],
                ], [
                    'kondisi.required' => 'Kondisi barang wajib diisi atau tidak dikenali.',
                    'kondisi.in' => 'Kondisi barang harus Baru atau Lama.',
                    'nama_barang.required' => 'Nama Barang wajib diisi.',
                    'kode_ruangan.required' => 'Kode Ruangan wajib diisi.',
                    'ruangan.required' => 'Ruangan wajib diisi.',
                    'lemari.required' => 'Nama Lemari wajib diisi jika keterangannya dimasukkan.',
                    'toolbox.required' => 'Nama Toolbox wajib diisi jika keterangannya dimasukkan.',
                    'required' => 'Kolom ini wajib diisi.',
                    'string' => 'Isi kolom harus berupa teks.',
                    'integer' => 'Isi kolom harus berupa angka bulat.',
                    'min' => 'Jumlah tidak boleh kurang dari :min.',
                    'lte' => 'Jumlah tersedia tidak boleh melebihi jumlah total.',
                    'max' => 'Isi kolom tidak boleh lebih dari :max karakter.',
                    'in' => 'Nilai kolom tidak dikenali.',
                ]);

                if ($validator->fails()) {
                    $failedRows++;
                    $failedField = $validator->errors()->keys()[0] ?? null;
                    $rowErrors[] = $rowErrorContext + [
                        'column' => $this->importColumnLabel(is_string($failedField) ? $failedField : null),
                        'message' => implode(' | ', $validator->errors()->all()),
                    ];

                    continue;
                }

                $normalizedCode = Str::upper($code);
                if (isset($usedCodes[$normalizedCode]) && $existingGroup === null) {
                    $failedRows++;
                    $rowErrors[] = $rowErrorContext + [
                        'code' => 'duplicate_code',
                        'column' => 'KODE BARANG',
                        'message' => 'Kode barang yang dihasilkan sudah digunakan. Ulangi impor atau hubungi administrator.',
                    ];

                    continue;
                }

                $validated = $validator->validated();
                $masterFingerprint = $this->importGroupFingerprint($validated);
                if (
                    $existingGroup !== null
                    && $existingGroup['master_fingerprint'] !== $masterFingerprint
                ) {
                    $failedRows++;
                    $rowErrors[] = $rowErrorContext + [
                        'code' => 'inconsistent_group',
                        'column' => 'DATA BARANG',
                        'message' => 'Data barang pada baris ini tidak konsisten dengan data yang dikelompokkan sebelumnya. Periksa nama, kategori, satuan, spesifikasi, kondisi, dan kelayakan.',
                    ];

                    continue;
                }

                $normalizedItemName = Str::lower(trim($validated['nama_barang']));
                if (isset($existingBarangNames[$normalizedItemName])) {
                    $failedRows++;
                    $rowErrors[] = $rowErrorContext + [
                        'code' => 'duplicate_name',
                        'column' => 'NAMA BARANG',
                        'message' => 'Nama barang sudah digunakan oleh barang yang masih aktif.',
                    ];

                    continue;
                }

                $nameGroupKey = $importGroupsByName[$normalizedItemName] ?? null;
                if ($nameGroupKey !== null && $nameGroupKey !== $groupKey) {
                    $failedRows++;
                    $rowErrors[] = $rowErrorContext + [
                        'code' => 'duplicate_name',
                        'column' => 'NAMA BARANG',
                        'message' => 'Nama barang sudah digunakan oleh data barang lain pada file impor.',
                    ];

                    continue;
                }

                $itemFingerprint = $this->importItemFingerprint(
                    $validated,
                    $roomName,
                    $cabinetName,
                    $toolboxName,
                );
                if (isset($importedItems[$itemFingerprint])) {
                    $failedRows++;
                    $rowErrors[] = $rowErrorContext + [
                        'code' => 'duplicate_item',
                        'column' => 'DATA BARANG / LOKASI',
                        'message' => 'Barang dengan data dan lokasi yang sama sudah tercatat. Baris ini dilewati agar tidak terjadi duplikasi.',
                    ];

                    continue;
                }

                $locationKey = Str::lower(trim((string) $roomName)).'|'
                    .Str::lower(trim((string) $cabinetName)).'|'
                    .Str::lower(trim((string) $toolboxName));
                if ($existingGroup !== null && isset($existingGroup['locations'][$locationKey])) {
                    $failedRows++;
                    $rowErrors[] = $rowErrorContext + [
                        'code' => 'duplicate_location',
                        'column' => 'LOKASI',
                        'message' => 'Kombinasi ruangan, lemari, dan toolbox ini sudah tercatat untuk barang tersebut.',
                    ];

                    continue;
                }

                if (
                    $existingGroup !== null
                    && $existingGroup['image_reference'] !== null
                    && $imageReference !== null
                    && $existingGroup['image_reference'] !== $imageReference
                ) {
                    $failedRows++;
                    $rowErrors[] = $rowErrorContext + [
                        'code' => 'inconsistent_image',
                        'column' => 'GAMBAR BARANG',
                        'message' => 'Data barang yang sama menggunakan nama file gambar berbeda. Gunakan gambar yang sama untuk semua lokasi barang tersebut.',
                    ];

                    continue;
                }

                $imagePathStored = null;
                $groupedBarangId = null;
                $importStage = 'GAMBAR BARANG';
                $mutationPrefix = 'Import barang dari ';
                $sheetLabel = $sourceSheetNumber !== null && $sourceSheetNumber > 1
                    ? "sheet ke-{$sourceSheetNumber}, "
                    : '';
                $mutationSuffix = " ({$sheetLabel}baris Excel ke-{$rowNumber}).";
                $mutationDescription = $mutationPrefix.mb_substr(
                    $fileName,
                    0,
                    max(0, 255 - mb_strlen($mutationPrefix) - mb_strlen($mutationSuffix)),
                ).$mutationSuffix;
                try {
                    // 3. Pencocokan nama file gambar dari Excel dengan file di dalam ZIP
                    $imageColumnValue = $mappedRow['image'] ?? null;
                    if ($imageReference !== null && ($existingGroup === null || $existingGroup['image_reference'] === null)) {
                        $cleanImageName = $imageReference;
                        if (isset($extractedImages[$cleanImageName])) {
                            $imgData = $extractedImages[$cleanImageName];
                            $imagePathStored = $this->storeLocalImage(
                                new File($imgData['path']),
                            );
                        }
                    }

                    DB::transaction(function () use (
                        $validator,
                        &$kategoriByName,
                        &$ruanganByName,
                        &$ruanganByCode,
                        &$lemariByName,
                        &$lemariByRoomAndCode,
                        &$toolboxByName,
                        $operator,
                        $log,
                        $roomName,
                        $roomCode,
                        $roomDescription,
                        $cabinetName,
                        $cabinetCode,
                        $cabinetDescription,
                        $toolboxName,
                        $toolboxDescription,
                        $imagePathStored,
                        $existingGroup,
                        &$groupedBarangId,
                        &$importStage,
                        $mutationDescription,
                    ): void {
                        $validated = $validator->validated();
                        $importStage = 'NAMA KATEGORI';
                        $kategori = $this->resolveKategori(
                            $validated['kategori'],
                            $validated['keterangan_kategori'] ?? null,
                            $kategoriByName,
                        );
                        $importStage = 'KODE RUANGAN / NAMA RUANGAN';
                        $ruangan = $this->resolveRuangan(
                            $roomName,
                            $roomCode,
                            $roomDescription,
                            $ruanganByName,
                            $ruanganByCode,
                        );
                        $importStage = 'NAMA LEMARI';
                        $lemari = $ruangan instanceof Ruangan && filled($cabinetName)
                          ? $this->resolveLemari(
                              $ruangan,
                              $cabinetName,
                              $cabinetCode,
                              $cabinetDescription,
                              $lemariByName,
                              $lemariByRoomAndCode,
                          )
                          : null;
                        $importStage = 'NAMA TOOLBOX';
                        $toolbox = filled($toolboxName)
                            ? $this->resolveToolbox($toolboxName, $toolboxDescription, $toolboxByName)
                            : null;

                        $importStage = 'DATA BARANG';
                        if ($existingGroup !== null) {
                            $barang = Barang::query()
                                ->whereKey($existingGroup['barang_id'])
                                ->lockForUpdate()
                                ->firstOrFail();
                            $groupedBarangId = $barang->barang_id;
                            $stockBefore = $barang->stok_tersedia;
                            if ($imagePathStored !== null && $barang->image_path === null) {
                                $barang->image_path = $imagePathStored;
                                $barang->save();
                            }
                            $barang->increment('stok_total', (int) $validated['stok_total']);
                            $barang->increment('stok_tersedia', (int) $validated['stok_tersedia']);
                        } else {
                            $barang = Barang::create([
                                'kategori_id' => $kategori->kategori_id,
                                'kode_barang' => $validated['kode_barang'],
                                'image_path' => $imagePathStored,
                                'nama_barang' => $validated['nama_barang'],
                                'satuan' => $validated['satuan'],
                                'stok_total' => $validated['stok_total'],
                                'stok_tersedia' => $validated['stok_tersedia'],
                                'kondisi' => $validated['kondisi'] ?? 'baru',
                                'kelayakan' => $validated['kelayakan'] ?? 'layak',
                                'spesifikasi' => $validated['spesifikasi'] ?? null,
                            ]);
                            $groupedBarangId = $barang->barang_id;
                            $stockBefore = 0;
                        }

                        $importStage = 'LOKASI BARANG';
                        if ($ruangan instanceof Ruangan) {
                            $barang->lokasiBarangs()->create([
                                'ruangan_id' => $ruangan->ruangan_id,
                                'lemari_id' => $lemari?->lemari_id,
                                'toolbox_id' => $toolbox?->toolbox_id,
                                'stok_total' => $validated['stok_total'],
                                'stok_tersedia' => $validated['stok_tersedia'],
                            ]);
                        }

                        $importStage = 'RIWAYAT MUTASI';
                        $this->recordInboundMutation(
                            $barang,
                            $operator,
                            $ruangan?->ruangan_id,
                            $lemari?->lemari_id,
                            (int) $validated['stok_total'],
                            $stockBefore,
                            $stockBefore + (int) $validated['stok_tersedia'],
                            $log->log_input_id,
                            $mutationDescription,
                        );
                    });
                } catch (ValidationException $exception) {
                    if (isset($imagePathStored) && is_string($imagePathStored)) {
                        $this->deleteStoredImage($imagePathStored);
                    }

                    $failedRows++;
                    $failedField = $exception->validator->errors()->keys()[0] ?? null;
                    $rowErrors[] = $rowErrorContext + [
                        'column' => $this->importColumnLabel(is_string($failedField) ? $failedField : null),
                        'message' => $exception->validator->errors()->first(),
                    ];

                    continue;
                } catch (\Throwable $exception) {
                    if (isset($imagePathStored) && is_string($imagePathStored)) {
                        $this->deleteStoredImage($imagePathStored);
                    }

                    // ASVS V16.5.1: Report unexpected failures without exposing internal details in import results.
                    report($exception);

                    $failedRows++;
                    $rowErrors[] = $rowErrorContext + $this->importPersistenceFailure($importStage);

                    continue;
                }

                $successRows++;
                $successExcelRows[] = $rowNumber;
                if ($existingGroup === null) {
                    $usedCodes[$normalizedCode] = true;
                    $importGroupsByName[$normalizedItemName] = $groupKey;
                    $importGroups[$groupKey] = [
                        'barang_id' => $groupedBarangId,
                        'kode_barang' => $code,
                        'master_fingerprint' => $masterFingerprint,
                        'image_reference' => $imageReference,
                        'locations' => [$locationKey => true],
                    ];
                } else {
                    $importGroups[$groupKey]['locations'][$locationKey] = true;
                    $importGroups[$groupKey]['image_reference'] ??= $imageReference;
                }
                $importedItems[$itemFingerprint] = true;
            }

            $this->completeImport(
                $log,
                $fileName,
                $totalRows,
                $successRows,
                $failedRows,
                $rowErrors,
                null,
                $successExcelRows,
                $sourceSheetNumber,
            );
        } finally {
            if ($temporaryDirectory !== null) {
                Storage::disk('local')->deleteDirectory($temporaryDirectory);
            }
        }
    }

    public function importStatus(LogInput $logInput): JsonResponse
    {
        abort_unless($logInput->jenis_input === 'barang', 404);

        $status = $logInput->status;
        $sourceSheetNumber = is_numeric($logInput->detail_error[3]['sheet_number'] ?? null)
            ? (int) $logInput->detail_error[3]['sheet_number']
            : null;
        $successExcelRows = array_values(array_filter(
            is_array($logInput->detail_error[3]['success_rows'] ?? null)
                ? $logInput->detail_error[3]['success_rows']
                : [],
            static fn (mixed $row): bool => is_numeric($row) && (int) $row > 0,
        ));
        $message = match ($status) {
            'proses' => 'Import sedang diproses.',
            'selesai' => "Import selesai. Berhasil: {$logInput->baris_berhasil}, gagal: {$logInput->baris_gagal}.",
            'sebagian' => "Import selesai sebagian. Berhasil: {$logInput->baris_berhasil}, gagal: {$logInput->baris_gagal}.",
            default => 'Import gagal diproses. Periksa format file, kolom wajib, dan arsip ZIP.',
        };
        if ($successExcelRows !== []) {
            $visibleRows = array_slice($successExcelRows, 0, 15);
            $message .= ' Baris Excel berhasil: '.implode(', ', $visibleRows);
            if (count($successExcelRows) > count($visibleRows)) {
                $message .= ' dan '.(count($successExcelRows) - count($visibleRows))
                    .' baris lainnya; buka Detail Import untuk daftar lengkap.';
            } else {
                $message .= '.';
            }
        }

        $rowErrors = is_array($logInput->detail_error[2] ?? null)
            ? $logInput->detail_error[2]
            : [];
        $failureSummaries = [];

        foreach (array_slice($rowErrors, 0, 3) as $rowError) {
            if (! is_array($rowError)) {
                continue;
            }

            $formattedError = $this->formatImportRowError($rowError);
            $excelRow = $formattedError['row'];
            $dataRow = $formattedError['data_row'];
            $rowLabel = $dataRow !== null && $excelRow !== null
                ? "Data ke-{$dataRow} (baris Excel ke-{$excelRow})"
                : ($excelRow !== null ? "Baris Excel ke-{$excelRow}" : 'Baris tidak diketahui');
            if (($formattedError['sheet_number'] ?? null) !== null) {
                $rowLabel = "Sheet ke-{$formattedError['sheet_number']} · {$rowLabel}";
            }
            $failureSummaries[] = "{$rowLabel} ({$formattedError['column']}): {$formattedError['message']}";
        }

        if ($failureSummaries !== []) {
            $message .= ' '.implode(' ', $failureSummaries);
            if (count($rowErrors) > count($failureSummaries)) {
                $message .= ' Dan '.(count($rowErrors) - count($failureSummaries)).' kegagalan lainnya; buka Log Import untuk detail lengkap.';
            }
        } elseif ($status === 'gagal' && is_string($logInput->detail_error[1] ?? null)) {
            $message .= ' '.$logInput->detail_error[1];
        }

        return response()->json([
            'success' => $status !== 'gagal',
            'status' => $status,
            'total_rows' => $logInput->total_baris,
            'success_rows' => $logInput->baris_berhasil,
            'failed_rows' => $logInput->baris_gagal,
            'source_sheet_number' => $sourceSheetNumber,
            'success_excel_rows' => $successExcelRows,
            'message' => $message,
        ]);
    }

    /**
     * @return array{row: ?int, data_row: ?int, column: string, message: string, sheet_number?: int}
     */
    private function formatImportRowError(array $error): array
    {
        $errorColumns = [
            'inconsistent_group' => 'DATA BARANG',
            'inconsistent_image' => 'GAMBAR BARANG',
            'duplicate_code' => 'KODE BARANG',
            'duplicate_item' => 'DATA BARANG / LOKASI',
            'duplicate_location' => 'LOKASI',
        ];
        $errorMessages = [
            'inconsistent_group' => 'Data barang pada baris ini tidak konsisten dengan data yang dikelompokkan sebelumnya. Periksa nama, kategori, satuan, spesifikasi, kondisi, dan kelayakan.',
            'inconsistent_image' => 'Data barang yang sama menggunakan nama file gambar berbeda. Gunakan gambar yang sama untuk semua lokasi barang tersebut.',
            'duplicate_code' => 'Kode barang yang dihasilkan sudah digunakan. Ulangi impor atau hubungi administrator.',
            'duplicate_item' => 'Barang dengan data dan lokasi yang sama sudah tercatat. Baris ini dilewati agar tidak terjadi duplikasi.',
            'duplicate_location' => 'Kombinasi ruangan, lemari, dan toolbox ini sudah tercatat untuk barang tersebut.',
        ];
        $knownColumns = [
            'NOMOR BARANG',
            'GAMBAR BARANG',
            'NAMA BARANG',
            'SPESIFIKASI BARANG',
            'NAMA KATEGORI',
            'KETERANGAN KATEGORI',
            'KODE RUANGAN',
            'NAMA RUANGAN',
            'KETERANGAN RUANGAN',
            'KODE LEMARI',
            'NAMA LEMARI',
            'KETERANGAN LEMARI',
            'NAMA TOOLBOX',
            'KETERANGAN TOOLBOX',
            'JUMLAH TOTAL',
            'JUMLAH TERSEDIA',
            'SATUAN',
            'KONDISI',
            'KELAYAKAN',
            'DATA BARANG',
            'DATA BARANG / LOKASI',
            'LOKASI',
            'LOKASI BARANG',
            'RIWAYAT MUTASI',
            'KODE RUANGAN / NAMA RUANGAN',
        ];
        $code = is_string($error['code'] ?? null) ? $error['code'] : '';
        $column = is_string($error['column'] ?? null) ? $error['column'] : '';
        if (! in_array($column, $knownColumns, true)) {
            $column = $errorColumns[$code] ?? 'DATA BARANG';
        }

        $message = is_string($error['message'] ?? null)
            ? trim($error['message'])
            : ($errorMessages[$code] ?? 'Data pada baris ini tidak dapat diproses. Periksa kembali nilai dan lokasi barang.');

        if (preg_match('/must not be greater than (\\d+) characters/i', $message, $matches) === 1) {
            $message = "Kolom {$column} maksimal {$matches[1]} karakter.";
        } elseif (
            str_contains($message, 'SQLSTATE[')
            || str_contains(Str::lower($message), 'kesalahan internal')
        ) {
            $message = "Penyimpanan pada kolom {$column} gagal. Periksa kembali nilai dan lokasi barang; jika tetap gagal, hubungi administrator dengan nomor baris Excel ini.";
        }

        $formattedError = [
            'row' => is_numeric($error['row'] ?? null) ? (int) $error['row'] : null,
            'data_row' => is_numeric($error['data_row'] ?? null) ? (int) $error['data_row'] : null,
            'column' => $column,
            'message' => $message !== '' ? $message : ($errorMessages[$code] ?? 'Data pada baris ini tidak dapat diproses.'),
        ];
        if (is_numeric($error['sheet_number'] ?? null) && (int) $error['sheet_number'] > 1) {
            $formattedError['sheet_number'] = (int) $error['sheet_number'];
        }

        return $formattedError;
    }

    private function importColumnLabel(?string $field): string
    {
        return match ($field) {
            'nomor_barang' => 'NOMOR BARANG',
            'image' => 'GAMBAR BARANG',
            'nama_barang' => 'NAMA BARANG',
            'spesifikasi' => 'SPESIFIKASI BARANG',
            'kategori' => 'NAMA KATEGORI',
            'keterangan_kategori' => 'KETERANGAN KATEGORI',
            'kode_ruangan' => 'KODE RUANGAN',
            'ruangan' => 'NAMA RUANGAN',
            'keterangan_ruangan' => 'KETERANGAN RUANGAN',
            'kode_lemari' => 'KODE LEMARI',
            'lemari' => 'NAMA LEMARI',
            'keterangan_lemari' => 'KETERANGAN LEMARI',
            'toolbox' => 'NAMA TOOLBOX',
            'keterangan_toolbox' => 'KETERANGAN TOOLBOX',
            'stok_total' => 'JUMLAH TOTAL',
            'stok_tersedia' => 'JUMLAH TERSEDIA',
            'satuan' => 'SATUAN',
            'kondisi' => 'KONDISI',
            'kelayakan' => 'KELAYAKAN',
            default => 'DATA BARANG',
        };
    }

    /**
     * @return array{column: string, message: string}
     */
    private function importPersistenceFailure(string $stage): array
    {
        return match ($stage) {
            'GAMBAR BARANG' => [
                'column' => 'GAMBAR BARANG',
                'message' => 'Gambar barang gagal disimpan. Periksa nama file pada Excel dan pastikan gambar tersedia di ZIP.',
            ],
            'NAMA KATEGORI' => [
                'column' => 'NAMA KATEGORI',
                'message' => 'Kategori gagal disimpan. Periksa nama dan keterangan kategori.',
            ],
            'KODE RUANGAN / NAMA RUANGAN' => [
                'column' => 'KODE RUANGAN / NAMA RUANGAN',
                'message' => 'Ruangan gagal disimpan. Pastikan kode ruangan sesuai dengan nama ruangan.',
            ],
            'NAMA LEMARI' => [
                'column' => 'NAMA LEMARI',
                'message' => 'Lemari gagal disimpan. Periksa nama lemari dan pastikan kode serta ruangan sesuai.',
            ],
            'NAMA TOOLBOX' => [
                'column' => 'NAMA TOOLBOX',
                'message' => 'Toolbox gagal disimpan. Periksa nama dan keterangan toolbox.',
            ],
            'DATA BARANG' => [
                'column' => 'DATA BARANG',
                'message' => 'Data barang gagal disimpan. Periksa nama, kategori, satuan, jumlah, kondisi, dan kelayakan.',
            ],
            'LOKASI BARANG' => [
                'column' => 'LOKASI BARANG',
                'message' => 'Lokasi barang gagal disimpan. Periksa kode dan nama ruangan serta pastikan lokasi belum tercatat untuk barang yang sama.',
            ],
            'RIWAYAT MUTASI' => [
                'column' => 'RIWAYAT MUTASI',
                'message' => 'Riwayat mutasi gagal dicatat, sehingga perubahan barang dan stok dibatalkan. Coba kembali atau hubungi administrator.',
            ],
            default => [
                'column' => 'DATA BARANG',
                'message' => 'Data pada baris ini tidak dapat disimpan. Periksa kolom dan lokasi; jika tetap gagal, hubungi administrator dengan nomor baris Excel.',
            ],
        };
    }

    public function store(StoreRequest $request): RedirectResponse|JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $imagePathStored = null;

        try {
            $barang = DB::transaction(function () use ($request, $actor, &$imagePathStored): Barang {
                $attributes = $request->validated();
                $locations = $attributes['locations'];
                unset($attributes['locations'], $attributes['image']);

                if ($request->hasFile('image')) {
                    $imagePathStored = $this->storeLocalImage($request->file('image'));
                    $attributes['image_path'] = $imagePathStored;
                }

                $barang = Barang::create($attributes);
                $stockBefore = 0;

                foreach ($locations as $locationAttributes) {
                    $location = $barang->lokasiBarangs()->create($locationAttributes);
                    $stockAfter = $stockBefore + $location->stok_tersedia;
                    $this->recordInboundMutation(
                        $barang,
                        $actor,
                        $location->ruangan_id,
                        $location->lemari_id,
                        $location->stok_total,
                        $stockBefore,
                        $stockAfter,
                        null,
                        'Barang ditambahkan dari formulir.',
                    );
                    $stockBefore = $stockAfter;
                }

                return $barang;
            });
        } catch (\Throwable $exception) {
            if (is_string($imagePathStored)) {
                $this->deleteStoredImage($imagePathStored);
            }

            if ($request->expectsJson()) {
                report($exception);

                return response()->json([
                    'message' => 'Gambar atau data barang gagal disimpan. Periksa kembali data dan coba lagi.',
                ], 422);
            }

            throw $exception;
        }

        $message = "Barang {$barang->nama_barang} berhasil ditambahkan.";

        if ($request->expectsJson()) {
            // ASVS V4.1.1: Return a JSON body with the matching Content-Type for AJAX clients.
            return response()->json(['message' => $message], 201);
        }

        return redirect()->route('admin.barang')
            ->with('success', $message)
            ->with('barang_feedback_name', $barang->nama_barang)
            ->with('barang_feedback_action', 'ditambahkan');
    }

    private function storeLocalImage(\Symfony\Component\HttpFoundation\File\File $file): string
    {
        $extension = $file->guessExtension();
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new \RuntimeException('Format gambar barang tidak didukung.');
        }

        // ASVS 5.3.2: Generate object names on the server instead of trusting uploaded filenames.
        $path = Storage::disk(self::BARANG_IMAGE_DISK)->putFileAs(
            'barang_img',
            $file,
            Str::uuid().'.'.$extension,
        );

        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('Gambar barang gagal disimpan.');
        }

        return $path;
    }

    private function deleteStoredImage(string $imageReference): void
    {
        $path = $this->localBarangImagePath($imageReference);

        if ($path === null) {
            throw new \RuntimeException('Referensi gambar barang tidak valid.');
        }

        $storage = Storage::disk(self::BARANG_IMAGE_DISK);
        if ($storage->exists($path) && ! $storage->delete($path)) {
            throw new \RuntimeException('Gambar barang lama gagal dihapus dari penyimpanan.');
        }
    }

    private function localBarangImagePath(string $imageReference): ?string
    {
        $path = $imageReference;

        if (str_starts_with($path, Barang::SUPABASE_IMAGE_PATH_PREFIX)) {
            $path = substr($path, strlen(Barang::SUPABASE_IMAGE_PATH_PREFIX));
        }

        // ASVS 5.3.2: Restrict deletion to generated image paths on the public disk.
        return preg_match('/\Abarang_img\/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)\z/i', $path) === 1
            ? $path
            : null;
    }

    public function update(UpdateRequest $request, Barang $barang): RedirectResponse|JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $previousImagePath = null;
        $newImagePathStored = null;

        try {
            DB::transaction(function () use ($request, $barang, $actor, &$previousImagePath, &$newImagePathStored): void {
                $attributes = $request->validated();
                $isEdit = $attributes['barang_form'] === 'edit';
                $locations = $attributes['locations'] ?? [];
                $statusField = $attributes['status_field'] ?? null;
                unset($attributes['barang_form'], $attributes['status_field'], $attributes['locations'], $attributes['image']);
                if ($isEdit) {
                    unset($attributes['kondisi'], $attributes['kelayakan']);
                } elseif (is_string($statusField)) {
                    $attributes = [$statusField => $attributes[$statusField]];
                }

                $lockedBarang = Barang::query()
                    ->whereKey($barang->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($request->hasFile('image')) {
                    $previousImagePath = $lockedBarang->image_path;
                    $newImagePathStored = $this->storeLocalImage($request->file('image'));
                    $attributes['image_path'] = $newImagePathStored;
                }

                if ($isEdit) {
                    $this->syncStockLocations($lockedBarang, $locations, $actor);
                }

                $lockedBarang->update($attributes);
            });
        } catch (\Throwable $exception) {
            if (is_string($newImagePathStored)) {
                $this->deleteStoredImage($newImagePathStored);
            }

            if ($request->expectsJson()) {
                report($exception);

                return response()->json([
                    'message' => 'Gambar atau data barang gagal disimpan. Periksa kembali data dan coba lagi.',
                ], 422);
            }

            throw $exception;
        }

        if (is_string($previousImagePath)) {
            $this->deleteStoredImage($previousImagePath);
        }

        $barang->refresh();
        $message = "Barang {$barang->nama_barang} berhasil diperbarui.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('admin.barang')
            ->with('success', $message)
            ->with('barang_feedback_name', $barang->nama_barang)
            ->with('barang_feedback_action', 'diperbarui');
    }

    private function syncStockLocations(Barang $barang, array $allocations, User $operator): void
    {
        $existingLocations = $barang->lokasiBarangs()
            ->with(['ruangan', 'lemari', 'toolbox'])
            ->lockForUpdate()
            ->get()
            ->keyBy(fn (LokasiBarang $location): string => $this->stockLocationKey(
                $location->ruangan_id,
                $location->lemari_id,
                $location->toolbox_id,
            ));
        $desiredLocations = [];

        foreach ($allocations as $attributes) {
            $key = $this->stockLocationKey(
                $attributes['ruangan_id'],
                $attributes['lemari_id'] ?? null,
                $attributes['toolbox_id'] ?? null,
            );
            $desiredLocations[$key] = [
                'ruangan_id' => $attributes['ruangan_id'],
                'lemari_id' => $attributes['lemari_id'] ?: null,
                'toolbox_id' => $attributes['toolbox_id'] ?: null,
                'stok_total' => (int) $attributes['stok_total'],
                'stok_tersedia' => (int) $attributes['stok_tersedia'],
            ];
        }

        $existingTotal = $existingLocations->sum('stok_total');
        $existingAvailable = $existingLocations->sum('stok_tersedia');
        $unallocatedTotal = $barang->stok_total - $existingTotal;
        $unallocatedAvailable = $barang->stok_tersedia - $existingAvailable;

        $hasActiveReservations = $barang->barangDipakais()
            ->where('status', 'aktif')
            ->exists()
            || $barang->detailPeminjamans()
                ->whereIn('status', ['pending', 'dipinjam'])
                ->exists();

        if ($hasActiveReservations) {
            if ($unallocatedTotal < 0) {
                throw ValidationException::withMessages([
                    'stock_location_total' => 'Jumlah total stok per lokasi tidak boleh melebihi jumlah total stok barang.',
                ]);
            }

            if ($unallocatedAvailable < 0) {
                throw ValidationException::withMessages([
                    'stock_location_available' => 'Jumlah stok tersedia per lokasi tidak boleh melebihi jumlah stok tersedia barang.',
                ]);
            }

            if ($unallocatedAvailable > $unallocatedTotal) {
                throw ValidationException::withMessages([
                    'stock_location_available' => 'Jumlah stok tersedia per lokasi tidak boleh kurang dari jumlah stok tersedia barang.',
                ]);
            }
        }

        // Only active usage and loan records should prevent stock from changing locations.
        $unallocatedReserved = $hasActiveReservations
            ? $unallocatedTotal - $unallocatedAvailable
            : 0;
        $newlyAllocatedReserved = 0;

        foreach ($existingLocations as $key => $location) {
            $reservedQuantity = $hasActiveReservations
                ? $location->stok_total - $location->stok_tersedia
                : 0;
            $desired = $desiredLocations[$key] ?? null;

            if ($desired === null && $reservedQuantity > 0) {
                throw ValidationException::withMessages([
                    'locations' => 'Lokasi tidak dapat dihapus karena masih memiliki barang yang sedang dipinjam atau dipakai.',
                ]);
            }

            $desiredReservedQuantity = $desired === null || ! $hasActiveReservations
                ? 0
                : $desired['stok_total'] - $desired['stok_tersedia'];

            if ($desired !== null && $desiredReservedQuantity < $reservedQuantity) {
                throw ValidationException::withMessages([
                    'locations' => 'Stok yang sedang dipinjam atau dipakai harus tetap berada di lokasi asal.',
                ]);
            }

            $newlyAllocatedReserved += max(0, $desiredReservedQuantity - $reservedQuantity);
        }

        foreach ($desiredLocations as $key => $desired) {
            if (! $existingLocations->has($key) && $hasActiveReservations) {
                $newlyAllocatedReserved += $desired['stok_total'] - $desired['stok_tersedia'];
            }
        }

        if ($newlyAllocatedReserved !== $unallocatedReserved) {
            throw ValidationException::withMessages([
                'locations' => 'Stok yang sedang dipinjam atau dipakai harus tetap berada di lokasi asal, dan stok sisa harus sesuai dengan jumlah barang.',
            ]);
        }

        $roomIds = collect($desiredLocations)
            ->pluck('ruangan_id')
            ->merge($existingLocations->pluck('ruangan_id'))
            ->unique()
            ->values();
        $cabinetIds = collect($desiredLocations)
            ->pluck('lemari_id')
            ->merge($existingLocations->pluck('lemari_id'))
            ->filter()
            ->unique()
            ->values();
        $toolboxIds = collect($desiredLocations)
            ->pluck('toolbox_id')
            ->merge($existingLocations->pluck('toolbox_id'))
            ->filter()
            ->unique()
            ->values();
        $roomNames = Ruangan::query()->whereIn('ruangan_id', $roomIds)->pluck('nama_ruangan', 'ruangan_id');
        $cabinetNames = Lemari::query()->whereIn('lemari_id', $cabinetIds)->pluck('nama_lemari', 'lemari_id');
        $toolboxNames = Toolbox::query()->whereIn('toolbox_id', $toolboxIds)->pluck('nama_toolbox', 'toolbox_id');
        $sources = [];
        $targets = [];

        foreach ($existingLocations as $key => $location) {
            $availableAfter = $desiredLocations[$key]['stok_tersedia'] ?? 0;
            $surplus = $location->stok_tersedia - $availableAfter;

            if ($surplus > 0) {
                $sources[] = [
                    'location' => $location,
                    'quantity' => $surplus,
                    'remaining' => $location->stok_tersedia,
                ];
            }
        }

        if ($unallocatedAvailable > 0) {
            $sources[] = [
                'location' => null,
                'quantity' => $unallocatedAvailable,
                'remaining' => $unallocatedAvailable,
            ];
        }

        foreach ($desiredLocations as $key => $desired) {
            $availableBefore = $existingLocations->get($key)?->stok_tersedia ?? 0;
            $increase = $desired['stok_tersedia'] - $availableBefore;

            if ($increase > 0) {
                $targets[] = [
                    'attributes' => $desired,
                    'quantity' => $increase,
                    'initial_quantity' => $increase,
                    'stock_before' => $availableBefore,
                ];
            }
        }

        foreach ($sources as &$source) {
            foreach ($targets as &$target) {
                if ($source['quantity'] === 0 || $target['quantity'] === 0) {
                    continue;
                }

                $quantity = min($source['quantity'], $target['quantity']);
                $sourceLocation = $source['location'];
                $destination = $target['attributes'];
                $sourceRoomId = $sourceLocation?->ruangan_id;
                $sourceCabinetId = $sourceLocation?->lemari_id;
                $sourceLabel = $sourceLocation === null
                  ? 'stok barang yang belum memiliki lokasi'
                  : $this->stockLocationLabel(
                      $sourceRoomId,
                      $sourceCabinetId,
                      $sourceLocation->toolbox_id,
                      $roomNames,
                      $cabinetNames,
                      $toolboxNames,
                  );
                $destinationLabel = $this->stockLocationLabel(
                    $destination['ruangan_id'],
                    $destination['lemari_id'],
                    $destination['toolbox_id'],
                    $roomNames,
                    $cabinetNames,
                    $toolboxNames,
                );
                // ASVS 2.2.3: Distinguish toolbox placement changes from transfers between cabinets.
                $isToolboxPlacementAdjustment = $sourceLocation !== null
                    && $sourceRoomId === $destination['ruangan_id']
                    && $sourceCabinetId !== null
                    && $sourceCabinetId === $destination['lemari_id']
                    && $sourceLocation->toolbox_id !== $destination['toolbox_id'];
                $mutationType = $isToolboxPlacementAdjustment ? 'penyesuaian' : 'dipindahkan';
                $mutationDescription = $isToolboxPlacementAdjustment
                    ? "Penempatan disesuaikan dari {$sourceLabel} ke {$destinationLabel}."
                    : "Stok dipindahkan dari {$sourceLabel} ke {$destinationLabel}.";

                LogMutasiBarang::query()->create([
                    'barang_id' => $barang->barang_id,
                    'ruangan_id' => $sourceRoomId ?? $destination['ruangan_id'],
                    'lemari_asal_id' => $sourceCabinetId,
                    'lemari_tujuan_id' => $destination['lemari_id'],
                    'akun_id' => null,
                    'oleh_akun_id' => $operator->akun_id,
                    'tipe' => $mutationType,
                    'jumlah' => $quantity,
                    'stok_sebelum' => $source['remaining'],
                    'stok_sesudah' => $source['remaining'] - $quantity,
                    'keterangan' => $mutationDescription,
                    'created_at' => now(),
                ]);

                $source['quantity'] -= $quantity;
                $source['remaining'] -= $quantity;
                $target['quantity'] -= $quantity;
            }
            unset($target);
        }
        unset($source);

        foreach ($sources as $source) {
            if ($source['quantity'] === 0) {
                continue;
            }

            $sourceLocation = $source['location'];
            $this->recordStockAdjustment(
                $barang,
                $operator,
                $sourceLocation?->ruangan_id,
                $sourceLocation?->lemari_id,
                null,
                $source['quantity'],
                $source['remaining'],
                $source['remaining'] - $source['quantity'],
                'Stok dikurangi saat mengubah jumlah barang.',
            );
        }

        foreach ($targets as $target) {
            if ($target['quantity'] === 0) {
                continue;
            }

            $destination = $target['attributes'];
            $stockBefore = $target['stock_before']
                + $target['initial_quantity']
                - $target['quantity'];

            $this->recordStockAdjustment(
                $barang,
                $operator,
                $destination['ruangan_id'],
                null,
                $destination['lemari_id'],
                $target['quantity'],
                $stockBefore,
                $stockBefore + $target['quantity'],
                'Stok ditambahkan saat mengubah jumlah barang.',
            );
        }

        foreach ($desiredLocations as $key => $attributes) {
            $location = $existingLocations->get($key);

            if ($location instanceof LokasiBarang) {
                $location->update($attributes);
            } else {
                $barang->lokasiBarangs()->create($attributes);
            }
        }

        foreach ($existingLocations as $key => $location) {
            if (! array_key_exists($key, $desiredLocations)) {
                $location->delete();
            }
        }
    }

    private function recordStockAdjustment(
        Barang $barang,
        User $operator,
        ?string $roomId,
        ?string $sourceCabinetId,
        ?string $destinationCabinetId,
        int $quantity,
        int $stockBefore,
        int $stockAfter,
        string $description,
    ): void {
        LogMutasiBarang::query()->create([
            'barang_id' => $barang->barang_id,
            'ruangan_id' => $roomId,
            'lemari_asal_id' => $sourceCabinetId,
            'lemari_tujuan_id' => $destinationCabinetId,
            'akun_id' => null,
            'oleh_akun_id' => $operator->akun_id,
            'tipe' => 'penyesuaian',
            'jumlah' => $quantity,
            'stok_sebelum' => $stockBefore,
            'stok_sesudah' => $stockAfter,
            'keterangan' => $description,
            'created_at' => now(),
        ]);
    }

    private function stockLocationKey(string $roomId, ?string $cabinetId, ?string $toolboxId): string
    {
        return $roomId.'|'.($cabinetId ?? '').'|'.($toolboxId ?? '');
    }

    private function stockLocationLabel(
        string $roomId,
        ?string $cabinetId,
        ?string $toolboxId,
        Collection $roomNames,
        Collection $cabinetNames,
        Collection $toolboxNames,
    ): string {
        $roomName = $roomNames->get($roomId, 'Ruangan tidak tersedia');
        $cabinetName = $cabinetId === null ? null : $cabinetNames->get($cabinetId, 'Lemari tidak tersedia');
        $toolboxName = $toolboxId === null ? null : $toolboxNames->get($toolboxId, 'Toolbox tidak tersedia');
        $locationNames = array_filter([
            $roomName,
            $cabinetName,
            $toolboxName === null ? 'Di luar toolbox' : 'Di dalam '.$toolboxName,
        ]);

        return implode(' · ', $locationNames);
    }

    private function recordInboundMutation(
        Barang $barang,
        User $operator,
        ?string $roomId,
        ?string $cabinetId,
        int $quantity,
        int $stockBefore,
        int $stockAfter,
        ?string $inputLogId,
        string $description,
    ): void {
        LogMutasiBarang::query()->create([
            'barang_id' => $barang->barang_id,
            'ruangan_id' => $roomId,
            'lemari_tujuan_id' => $cabinetId,
            'akun_id' => null,
            'oleh_akun_id' => $operator->akun_id,
            'log_input_id' => $inputLogId,
            'tipe' => 'masuk',
            'jumlah' => $quantity,
            'stok_sebelum' => $stockBefore,
            'stok_sesudah' => $stockAfter,
            'keterangan' => $description,
            'created_at' => now(),
        ]);
    }

    public function destroy(Request $request, Barang $barang): RedirectResponse|JsonResponse
    {
        $barangName = $barang->nama_barang;
        $imagePath = null;

        $errorMessage = DB::transaction(function () use ($barang, &$imagePath): ?string {
            $lockedBarang = Barang::query()
                ->whereKey($barang->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBarang->detailPeminjamans()->whereIn('status', ['pending', 'dipinjam'])->exists()) {
                return "Barang {$lockedBarang->nama_barang} tidak dapat dihapus karena masih memiliki peminjaman yang menunggu atau belum dikembalikan.";
            }

            if ($lockedBarang->barangDipakais()->where('status', 'aktif')->exists()) {
                return "Barang {$lockedBarang->nama_barang} tidak dapat dihapus karena masih digunakan di ruangan.";
            }

            $imagePath = $lockedBarang->image_path;
            $lockedBarang->delete();

            return null;
        }, 3);

        if ($errorMessage !== null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $errorMessage], 409);
            }

            return redirect()->route('admin.barang')
                ->with('error', $errorMessage);
        }

        if (is_string($imagePath)) {
            $localImagePath = $this->localBarangImagePath($imagePath);
            if ($localImagePath !== null) {
                $this->deleteStoredImage($localImagePath);
            }
        }

        if ($request->expectsJson()) {
            $request->session()->flash('success', "Barang {$barangName} berhasil dihapus.");
            $request->session()->flash('barang_feedback_name', $barangName);
            $request->session()->flash('barang_feedback_action', 'dihapus');

            return response()->json(['message' => "Barang {$barangName} berhasil dihapus."]);
        }

        return redirect()->route('admin.barang')
            ->with('success', "Barang {$barangName} berhasil dihapus.")
            ->with('barang_feedback_name', $barangName)
            ->with('barang_feedback_action', 'dihapus');
    }

    private function completeImport(
        LogInput $log,
        string $fileName,
        int $totalRows,
        int $successRows,
        int $failedRows,
        array $rowErrors,
        ?string $fileError = null,
        array $successExcelRows = [],
        ?int $sourceSheetNumber = null,
    ): void {
        $status = $fileError !== null || ($failedRows > 0 && $successRows === 0)
          ? 'gagal'
          : ($failedRows > 0 ? 'sebagian' : 'selesai');

        $log->update([
            'total_baris' => $totalRows,
            'baris_berhasil' => $successRows,
            'baris_gagal' => $failedRows,
            'status' => $status,
            'detail_error' => [
                $fileName,
                $fileError,
                $rowErrors,
                ['success_rows' => $successExcelRows, 'sheet_number' => $sourceSheetNumber],
            ],
            'selesai_at' => now(),
        ]);
    }

    private function importItemFingerprint(
        array $data,
        ?string $roomName,
        ?string $cabinetName,
        ?string $toolboxName = null,
    ): string {
        // ASVS V2.2.1: Compare location data separately so one named item can span multiple locations.
        $normalized = [
            Str::lower(trim((string) ($data['kategori'] ?? ''))),
            Str::lower(trim((string) ($data['nama_barang'] ?? ''))),
            Str::lower(trim((string) ($data['satuan'] ?? ''))),
            (int) ($data['stok_total'] ?? 0),
            (int) ($data['stok_tersedia'] ?? 0),
            Str::lower(trim((string) ($data['kondisi'] ?? ''))),
            Str::lower(trim((string) ($data['kelayakan'] ?? ''))),
            Str::lower(trim((string) ($data['spesifikasi'] ?? ''))),
            $roomName === null ? null : Str::lower(trim($roomName)),
            $cabinetName === null ? null : Str::lower(trim($cabinetName)),
            $toolboxName === null ? null : Str::lower(trim($toolboxName)),
        ];

        return hash('sha256', serialize($normalized));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function importGroupFingerprint(array $data): string
    {
        $normalized = [
            Str::lower(trim((string) ($data['kategori'] ?? ''))),
            Str::lower(trim((string) ($data['nama_barang'] ?? ''))),
            Str::lower(trim((string) ($data['satuan'] ?? ''))),
            Str::lower(trim((string) ($data['kondisi'] ?? ''))),
            Str::lower(trim((string) ($data['kelayakan'] ?? ''))),
            Str::lower(trim((string) ($data['spesifikasi'] ?? ''))),
        ];

        return hash('sha256', serialize($normalized));
    }

    private function extractImportImages(?string $zipPath, array $imageReferences, ?string &$temporaryDirectory): array
    {
        if ($zipPath === null || $imageReferences === []) {
            return [];
        }

        $zip = new ZipArchive;
        if (! is_file($zipPath) || $zip->open($zipPath) !== true) {
            throw new \RuntimeException('Arsip ZIP tidak dapat dibuka.');
        }

        if ($zip->numFiles > self::MAX_IMPORT_ZIP_ENTRIES) {
            $zip->close();
            throw new \RuntimeException('Arsip ZIP berisi terlalu banyak file.');
        }

        $localDisk = Storage::disk('local');
        $temporaryDirectory = 'temp/barang-import/'.Str::uuid();

        try {
            if (! $localDisk->makeDirectory($temporaryDirectory)) {
                throw new \RuntimeException('Direktori sementara tidak dapat dibuat.');
            }

            $temporaryPath = $localDisk->path($temporaryDirectory);
            $extractedImages = [];
            $totalImageBytes = 0;

            // ASVS 2.2.1: Bound archive entries and expanded image bytes before extraction.
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entryName = $zip->getNameIndex($index);
                if (! is_string($entryName)) {
                    continue;
                }

                $normalizedEntryName = str_replace('\\', '/', $entryName);
                if (
                    str_starts_with($normalizedEntryName, '/')
                    || preg_match('/^[A-Za-z]:/', $normalizedEntryName) === 1
                    || str_ends_with($normalizedEntryName, '/')
                    || preg_match('/[\x00-\x1F\x7F:?"<>|*]/', $normalizedEntryName) === 1
                ) {
                    continue;
                }

                $pathSegments = explode('/', $normalizedEntryName);
                if (in_array('', $pathSegments, true) || in_array('.', $pathSegments, true) || in_array('..', $pathSegments, true)) {
                    continue;
                }

                $baseName = end($pathSegments);
                $extension = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
                if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }

                $normalizedImageName = Barang::normalizeImageReference($normalizedEntryName);
                $normalizedBaseName = Barang::normalizeImageReference($baseName);
                if (! isset($imageReferences[$normalizedImageName]) && ! isset($imageReferences[$normalizedBaseName])) {
                    continue;
                }

                if (
                    isset($extractedImages[$normalizedImageName])
                    || (! isset($imageReferences[$normalizedImageName]) && isset($extractedImages[$normalizedBaseName]))
                ) {
                    continue;
                }

                $entry = $zip->statIndex($index);
                $entrySize = is_array($entry) ? ($entry['size'] ?? null) : null;
                if (! is_int($entrySize) || $entrySize > self::MAX_IMPORT_IMAGE_BYTES) {
                    throw new \RuntimeException('Ukuran gambar di arsip ZIP melewati batas.');
                }

                $totalImageBytes += $entrySize;
                if ($totalImageBytes > self::MAX_IMPORT_TOTAL_IMAGE_BYTES) {
                    throw new \RuntimeException('Total ukuran gambar di arsip ZIP melewati batas.');
                }

                $source = $zip->getStream($entryName);
                if ($source === false) {
                    throw new \RuntimeException("File gambar ZIP tidak dapat diekstrak: {$entryName}");
                }

                $relativeImagePath = $temporaryDirectory.'/'.$index.'.'.$extension;
                $imagePath = $temporaryPath.DIRECTORY_SEPARATOR.$index.'.'.$extension;
                try {
                    $stored = $localDisk->put($relativeImagePath, $source);
                } finally {
                    fclose($source);
                }

                if (! $stored) {
                    throw new \RuntimeException("File gambar ZIP tidak dapat disimpan sementara: {$entryName}");
                }

                // ASVS 5.2.2: Validate image bytes and use the detected format before public storage.
                $imageInfo = @getimagesize($imagePath);
                $imageExtension = is_array($imageInfo)
                    ? match ($imageInfo['mime'] ?? null) {
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        default => null,
                    }
                : null;
                if (
                    ! is_array($imageInfo)
                    || $imageExtension === null
                    || (($imageInfo[0] ?? 0) * ($imageInfo[1] ?? 0)) > self::MAX_IMPORT_IMAGE_PIXELS
                ) {
                    $localDisk->delete($relativeImagePath);
                    throw new \RuntimeException('File ZIP berisi gambar yang tidak valid atau terlalu besar.');
                }

                $image = ['path' => $imagePath, 'ext' => $imageExtension];
                $extractedImages[$normalizedImageName] = $image;
                $extractedImages[$normalizedBaseName] ??= $image;
            }

            return $extractedImages;
        } catch (\Throwable $exception) {
            $localDisk->deleteDirectory($temporaryDirectory);
            $temporaryDirectory = null;

            throw $exception;
        } finally {
            $zip->close();
        }
    }

    private function detectImportColumns(array $headers): ?array
    {
        $mapping = [];
        foreach ($headers as $index => $header) {
            $normalized = trim(preg_replace('/[^a-z0-9]+/', '_', Str::ascii(Str::lower((string) $header))) ?? '', '_');
            foreach (self::IMPORT_COLUMNS as $field => $aliases) {
                if (! in_array($normalized, $aliases, true)) {
                    continue;
                }

                if (array_key_exists($field, $mapping)) {
                    return null;
                }

                $mapping[$field] = $index;
            }
        }

        return $mapping;
    }

    private function missingImportColumns(array $mapping): array
    {
        $requiredColumns = [
            'kategori' => 'Kategori',
            'nama_barang' => 'Nama Barang',
            'satuan' => 'Satuan',
            'stok_total' => 'Jumlah Total',
            'kondisi' => 'Kondisi',
            'kode_ruangan' => 'Kode Ruangan',
            'ruangan' => 'Ruangan',
        ];
        $missingColumns = [];

        foreach ($requiredColumns as $field => $label) {
            if (! array_key_exists($field, $mapping)) {
                $missingColumns[] = $label;
            }
        }

        return $missingColumns;
    }

    private function hasBoundedWorksheetInfo(array $worksheets): bool
    {
        if ($worksheets === [] || count($worksheets) > self::MAX_IMPORT_SHEETS) {
            return false;
        }

        foreach ($worksheets as $worksheet) {
            if (
                ($worksheet['totalRows'] ?? PHP_INT_MAX) > self::MAX_IMPORT_ROWS + 50
                || ($worksheet['totalColumns'] ?? PHP_INT_MAX) > self::MAX_IMPORT_COLUMNS
            ) {
                return false;
            }
        }

        return true;
    }

    private function isEmptyImportRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->importCell($value) !== null) {
                return false;
            }
        }

        return true;
    }

    private function referenceIndex(iterable $records, string $nameField): array
    {
        $index = [];

        foreach ($records as $record) {
            $key = Str::lower(trim((string) $record->getAttribute($nameField)));
            if (! array_key_exists($key, $index)) {
                $index[$key] = $record;
            } elseif ($index[$key] instanceof Model) {
                if ($index[$key]->getAttribute('deleted_at') !== null && $record->getAttribute('deleted_at') === null) {
                    $index[$key] = $record;
                } elseif (($index[$key]->getAttribute('deleted_at') !== null) === ($record->getAttribute('deleted_at') !== null)) {
                    $index[$key] = null;
                }
            }
        }

        return $index;
    }

    private function resolveKategori(string $name, ?string $description, array &$index): Kategori
    {
        $key = Str::lower(trim($name));
        $kategori = $index[$key] ?? Kategori::withTrashed()
            ->whereRaw('LOWER(TRIM(nama_kategori)) = ?', [$key])
            ->first();

        if (! $kategori instanceof Kategori) {
            $kategori = Kategori::create([
                'nama_kategori' => trim($name),
                'keterangan' => $description,
            ]);
        } else {
            if ($kategori->trashed()) {
                $kategori->restore();
            }

            if ($description !== null && $kategori->keterangan !== $description) {
                $kategori->keterangan = $description;
                $kategori->save();
            }
        }

        $index[$key] = $kategori;

        return $kategori;
    }

    private function resolveRuangan(
        string $name,
        ?string $code,
        ?string $description,
        array &$nameIndex,
        array &$codeIndex,
    ): Ruangan {
        $key = Str::lower(trim($name));
        $normalizedCode = $code === null ? null : Str::lower(trim($code));
        $roomByName = $nameIndex[$key] ?? Ruangan::query()
            ->whereRaw('LOWER(TRIM(nama_ruangan)) = ?', [$key])
            ->first();
        $roomByCode = $normalizedCode === null
            ? null
            : ($codeIndex[$normalizedCode] ?? Ruangan::query()
                ->whereRaw('LOWER(TRIM(kode_ruangan)) = ?', [$normalizedCode])
                ->first());

        if (
            $roomByName instanceof Ruangan
            && $roomByCode instanceof Ruangan
            && $roomByName->getKey() !== $roomByCode->getKey()
        ) {
            throw ValidationException::withMessages([
                'kode_ruangan' => 'Kode ruangan tidak sesuai dengan nama ruangan.',
            ]);
        }

        $ruangan = $roomByName ?? $roomByCode;
        if (! $ruangan instanceof Ruangan) {
            $ruangan = Ruangan::create([
                'kode_ruangan' => trim((string) ($code ?? $this->nextLocationCode(
                    'RGN',
                    Ruangan::query()->lockForUpdate()->pluck('kode_ruangan')->all(),
                ))),
                'nama_ruangan' => trim($name),
                'keterangan' => $description,
            ]);
        } else {
            if (Str::lower(trim($ruangan->nama_ruangan)) !== $key) {
                throw ValidationException::withMessages([
                    'kode_ruangan' => 'Kode ruangan tidak sesuai dengan nama ruangan.',
                ]);
            }

            if ($normalizedCode !== null && Str::lower(trim($ruangan->kode_ruangan)) !== $normalizedCode) {
                throw ValidationException::withMessages([
                    'kode_ruangan' => 'Kode ruangan tidak sesuai dengan nama ruangan.',
                ]);
            }

            if ($description !== null && $ruangan->keterangan !== $description) {
                $ruangan->keterangan = $description;
                $ruangan->save();
            }
        }

        $nameIndex[$key] = $ruangan;
        $codeIndex[Str::lower(trim($ruangan->kode_ruangan))] = $ruangan;

        return $ruangan;
    }

    private function resolveLemari(
        Ruangan $ruangan,
        string $name,
        ?string $code,
        ?string $description,
        array &$nameIndex,
        array &$codeIndex,
    ): Lemari {
        $key = Str::lower(trim($name));
        $normalizedCode = $code === null ? null : Str::lower(trim($code));
        $cabinetByName = $nameIndex[$key] ?? Lemari::withTrashed()
            ->whereRaw('LOWER(TRIM(nama_lemari)) = ?', [Str::lower(trim($name))])
            ->first();
        if ($cabinetByName instanceof Lemari && $cabinetByName->ruangan_id !== $ruangan->ruangan_id) {
            throw ValidationException::withMessages([
                'lemari' => 'Nama lemari sudah digunakan di ruangan lain.',
            ]);
        }

        $codeKey = $normalizedCode === null ? null : $ruangan->ruangan_id.'|'.$normalizedCode;
        $cabinetByCode = $codeKey === null
            ? null
            : ($codeIndex[$codeKey] ?? Lemari::withTrashed()
                ->where('ruangan_id', $ruangan->ruangan_id)
                ->whereRaw('LOWER(TRIM(kode_lemari)) = ?', [$normalizedCode])
                ->first());

        if (
            $cabinetByName instanceof Lemari
            && $cabinetByCode instanceof Lemari
            && $cabinetByName->getKey() !== $cabinetByCode->getKey()
        ) {
            throw ValidationException::withMessages([
                'kode_lemari' => 'Kode lemari tidak sesuai dengan nama lemari pada ruangan ini.',
            ]);
        }

        $lemari = $cabinetByName ?? $cabinetByCode;
        if (! $lemari instanceof Lemari) {
            $lemari = Lemari::create([
                'ruangan_id' => $ruangan->ruangan_id,
                'kode_lemari' => $code === null ? null : trim($code),
                'nama_lemari' => trim($name),
                'keterangan' => $description,
            ]);
        } else {
            if (Str::lower(trim($lemari->nama_lemari)) !== Str::lower(trim($name))) {
                throw ValidationException::withMessages([
                    'kode_lemari' => 'Kode lemari tidak sesuai dengan nama lemari pada ruangan ini.',
                ]);
            }

            if ($normalizedCode !== null && Str::lower(trim($lemari->kode_lemari)) !== $normalizedCode) {
                throw ValidationException::withMessages([
                    'kode_lemari' => 'Kode lemari tidak sesuai dengan nama lemari pada ruangan ini.',
                ]);
            }

            if ($lemari->trashed()) {
                $lemari->restore();
            }

            if ($description !== null && $lemari->keterangan !== $description) {
                $lemari->keterangan = $description;
                $lemari->save();
            }
        }

        $nameIndex[$key] = $lemari;
        $codeIndex[$ruangan->ruangan_id.'|'.Str::lower(trim($lemari->kode_lemari))] = $lemari;

        return $lemari;
    }

    private function resolveToolbox(string $name, ?string $description, array &$index): Toolbox
    {
        $key = Str::lower(trim($name));
        $toolbox = $index[$key] ?? Toolbox::withTrashed()
            ->whereRaw('LOWER(TRIM(nama_toolbox)) = ?', [$key])
            ->first();

        if (! $toolbox instanceof Toolbox) {
            $toolbox = Toolbox::create([
                'nama_toolbox' => trim($name),
                'keterangan' => $description,
            ]);
        } else {
            if ($toolbox->trashed()) {
                $toolbox->restore();
            }

            if ($description !== null && $toolbox->keterangan !== $description) {
                $toolbox->keterangan = $description;
                $toolbox->save();
            }
        }

        $index[$key] = $toolbox;

        return $toolbox;
    }

    private function normalizeImportCondition(?string $value): ?string
    {
        $normalized = Str::lower(trim((string) $value));
        $hasNewCondition = preg_match('/\bbaru\b/', $normalized) === 1;
        $hasOldCondition = preg_match('/\blama\b/', $normalized) === 1;

        if ($hasNewCondition === $hasOldCondition) {
            return null;
        }

        return $hasNewCondition ? 'baru' : 'lama';
    }

    private function normalizeImportEligibility(string $value): ?string
    {
        $normalized = trim(
            preg_replace('/[^a-z0-9]+/', '_', Str::ascii(Str::lower(trim($value))) ?? '') ?? '',
            '_',
        );

        if (preg_match('/(?:^|_)(?:tidak_layak|tidak_layak_pakai|rusak|tidak_baik)(?:_|$)/', $normalized) === 1) {
            return 'tidak_layak';
        }

        if (preg_match('/(?:^|_)(?:baik|layak|layak_pakai)(?:_|$)/', $normalized) === 1) {
            return 'layak';
        }

        return null;
    }

    private function importCell(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function importLocationCell(mixed $value): ?string
    {
        $value = $this->importCell($value);

        return in_array($value, ['-', '–', '—'], true) ? null : $value;
    }

    private function nextLocationCode(string $prefix, array $usedCodes): string
    {
        $usedCodes = array_fill_keys(array_map('strtoupper', $usedCodes), true);
        $nextNumber = 0;

        foreach (array_keys($usedCodes) as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'\-(\d+)$/i', $code, $matches) === 1) {
                $nextNumber = max($nextNumber, (int) $matches[1]);
            }
        }

        do {
            $code = sprintf('%s-%03d', $prefix, ++$nextNumber);
        } while (isset($usedCodes[$code]));

        return $code;
    }
}
