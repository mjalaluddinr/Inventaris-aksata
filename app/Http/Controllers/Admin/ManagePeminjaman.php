<?php

namespace App\Http\Controllers\Admin;

use App\Exports\PeminjamanExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\ManagePeminjaman\RejectPeminjamanRequest;
use App\Http\Requests\ManagePeminjaman\ReturnPeminjamanRequest;
use App\Http\Requests\ManagePeminjaman\ScanPeminjamanRequest;
use App\Models\Barang;
use App\Models\DetailPeminjaman;
use App\Models\LogMutasiBarang;
use App\Models\LokasiBarang;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\RedisNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManagePeminjaman extends Controller
{
    private const RESERVATION_NOTE = 'Reservasi QR peminjaman';

    public function __construct(private RedisNotificationService $notifications) {}

    public function index(Request $request): View|string
    {
        $reportYears = $this->reportYears();
        $yearRules = $reportYears === []
            ? ['nullable', 'integer', 'min:2000', 'max:2100']
            : ['nullable', 'integer', Rule::in($reportYears)];

        $filters = $request->validate([
            'tab' => ['nullable', 'in:pending,borrowed,history'],
            'year' => $yearRules,
            // ASVS 2.2.1: Restrict the reporting month to a real calendar month.
            'month' => ['nullable', 'integer', 'between:1,12'],
            // ASVS 2.2.1: Accept only a well-formed loan ID for pending-modal focus.
            'confirm' => ['nullable', 'uuid'],
            // ASVS 2.2.1: Accept only a well-formed loan ID for return-modal focus.
            'return' => ['nullable', 'uuid'],
            'search' => ['nullable', 'string', 'max:100'],
            // ASVS 2.2.1: Restrict AJAX responses to known server-rendered fragments.
            'fragment' => ['nullable', Rule::in(['loan-list', 'loan-report'])],
        ]);
        $activeTab = $filters['tab'] ?? 'pending';
        $confirmId = $filters['confirm'] ?? null;
        $returnId = $filters['return'] ?? null;
        $search = trim($filters['search'] ?? '');
        $year = (int) ($filters['year'] ?? ($reportYears[0] ?? now()->year));
        $month = (int) ($filters['month'] ?? now()->month);

        $loanRelations = [
            'akun',
            'diprosesAkun',
            'detailPeminjamans.barang',
            'detailPeminjamans.logMutasiBarangs' => fn (HasMany $query) => $query
                ->where('tipe', 'dipinjam')
                ->with(['ruangan', 'lemariAsal']),
        ];
        if ($activeTab === 'pending') {
            $loanRelations[] = 'detailPeminjamans.barang.lokasiBarangs.ruangan';
            $loanRelations[] = 'detailPeminjamans.barang.lokasiBarangs.lemari';
            $loanRelations[] = 'detailPeminjamans.barang.lokasiBarangs.toolbox';
        }

        $loanQuery = $this->loanQueryForTab($activeTab);
        if ($activeTab === 'pending' && $confirmId !== null) {
            $loanQuery->whereKey($confirmId);
        }
        if ($activeTab === 'borrowed' && $returnId !== null) {
            $loanQuery->whereKey($returnId);
        }
        if ($search !== '') {
            $this->applyLoanSearch($loanQuery, $search);
        }

        $peminjamans = $loanQuery
            ->with($loanRelations)
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('peminjaman_id')
            ->paginate(10)
            ->withQueryString();

        $weeklyLoans = $this->weeklyLoanSummary($year, $month);

        /** @var View $renderedView */
        $renderedView = view('pages.admin.peminjaman', compact(
            'activeTab',
            'confirmId',
            'month',
            'peminjamans',
            'reportYears',
            'returnId',
            'search',
            'weeklyLoans',
            'year',
        ))->with('isPrintPreview', false);

        return $renderedView->fragmentIf($request->ajax(), $filters['fragment'] ?? 'loan-list');
    }

    public function printReport(Request $request): View
    {
        $reportYears = $this->reportYears();
        $yearRules = $reportYears === []
            ? ['nullable', 'integer', 'min:2000', 'max:2100']
            : ['nullable', 'integer', Rule::in($reportYears)];
        $filters = $request->validate([
            'year' => $yearRules,
            'month' => ['nullable', 'integer', 'between:1,12'],
            'tab' => ['nullable', 'in:pending,borrowed,history'],
        ]);
        $year = (int) ($filters['year'] ?? ($reportYears[0] ?? now()->year));
        $month = (int) ($filters['month'] ?? now()->month);
        $activeTab = $filters['tab'] ?? 'pending';
        $weeklyLoans = $this->weeklyLoanSummary($year, $month);
        $backUrl = route('admin.peminjaman', array_filter([
            'tab' => $activeTab,
            'year' => $reportYears === [] ? null : $year,
            'month' => $month,
        ], static fn (mixed $value): bool => $value !== null));

        return view('pages.admin.peminjaman', [
            'backUrl' => $backUrl,
            'isPrintPreview' => true,
            'month' => $month,
            'weeklyLoans' => $weeklyLoans,
            'year' => $year,
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function reportYears(): array
    {
        $yearExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y', tanggal_pengajuan)",
            default => 'YEAR(tanggal_pengajuan)',
        };

        return DB::table('peminjaman')
            ->whereNotNull('tanggal_pengajuan')
            ->selectRaw("{$yearExpression} as report_year")
            ->distinct()
            ->orderByDesc('report_year')
            ->pluck('report_year')
            ->map(static fn (string|int $year): int => (int) $year)
            ->all();
    }

    /**
     * @return Collection<int, array{label: string, date_range: string, total: int}>
     */
    private function weeklyLoanSummary(int $year, int $month): Collection
    {
        $periodStart = now()->setDate($year, $month, 1)->startOfDay();
        $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();
        $daysInMonth = (int) $periodStart->format('t');
        $weekCount = intdiv($daysInMonth + 6, 7);
        $dateExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => 'DATE(peminjaman.tanggal_pengajuan)',
            default => 'DATE(peminjaman.tanggal_pengajuan)',
        };
        $dailyTotals = DB::table('detail_peminjaman')
            ->join('peminjaman', 'peminjaman.peminjaman_id', '=', 'detail_peminjaman.peminjaman_id')
            ->whereIn('detail_peminjaman.status', ['pending', 'dipinjam', 'dikembalikan'])
            ->whereBetween('peminjaman.tanggal_pengajuan', [$periodStart, $periodEnd])
            ->selectRaw("{$dateExpression} as report_date, SUM(detail_peminjaman.jumlah_pinjam) as total")
            ->groupByRaw($dateExpression)
            ->get();
        $weeklyTotals = array_fill(1, $weekCount, 0);

        foreach ($dailyTotals as $dailyTotal) {
            $day = (int) substr((string) $dailyTotal->report_date, 8, 2);
            $weekNumber = intdiv($day - 1, 7) + 1;
            $weeklyTotals[$weekNumber] += (int) $dailyTotal->total;
        }

        $monthLabel = $periodStart->translatedFormat('M');

        return collect(range(1, $weekCount))
            ->map(static function (int $weekNumber) use ($daysInMonth, $monthLabel, $weeklyTotals): array {
                $weekStart = (($weekNumber - 1) * 7) + 1;
                $weekEnd = min($daysInMonth, $weekNumber * 7);

                return [
                    'label' => 'Minggu '.$weekNumber,
                    'date_range' => $weekStart.'-'.$weekEnd.' '.$monthLabel,
                    'total' => $weeklyTotals[$weekNumber],
                ];
            });
    }

    public function scan(ScanPeminjamanRequest $request): JsonResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        $code = $request->validated('code');
        $scanResult = DB::transaction(function () use ($code): array {
            $loan = Peminjaman::query()
                ->where('kode_peminjaman', $code)
                ->lockForUpdate()
                ->first();

            if (! $loan) {
                throw ValidationException::withMessages([
                    'code' => 'QR tidak valid atau pengajuan sudah diproses.',
                ]);
            }

            $details = $this->lockLoanDetails($loan);
            if ($details->every(static fn (DetailPeminjaman $detail): bool => $detail->status === 'pending')) {
                $this->ensureLoanCanBeConfirmed($loan, $details);

                return [
                    'loan_id' => $loan->peminjaman_id,
                    'tab' => 'pending',
                ];
            }
            if ($details->every(static fn (DetailPeminjaman $detail): bool => $detail->status === 'dipinjam')) {
                $this->ensureLoanHasStatus($loan, $details, 'dipinjam');

                return [
                    'loan_id' => $loan->peminjaman_id,
                    'tab' => 'borrowed',
                ];
            }

            throw ValidationException::withMessages([
                'code' => 'QR tidak valid atau pengajuan sudah diproses.',
            ]);
        }, 3);

        $loanId = $scanResult['loan_id'];
        $tab = $scanResult['tab'];
        $focusParameter = $tab === 'pending' ? 'confirm' : 'return';
        $message = $tab === 'pending'
            ? 'QR berhasil dipindai. Silakan pilih lokasi pengambilan barang.'
            : 'QR berhasil dipindai. Silakan proses pengembalian barang.';
        session()->flash('success', $message);

        return response()->json([
            'message' => $message,
            'loan_id' => $loanId,
            'redirect_url' => route('admin.peminjaman', [
                'tab' => $tab,
                $focusParameter => $loanId,
            ], false),
        ]);
    }

    public function confirm(Request $request, Peminjaman $peminjaman): JsonResponse|RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);
        $validated = $request->validate([
            'allocations' => ['sometimes', 'array'],
            'allocations.*' => ['required', 'array'],
            'allocations.*.*' => ['required', 'integer', 'min:0'],
            'tab' => ['nullable', 'in:pending,borrowed,history'],
        ]);
        $activeTab = $validated['tab'] ?? 'pending';

        $this->confirmLoan($peminjaman->peminjaman_id, $admin, $validated['allocations'] ?? [], true);

        return $this->respondToLoanAction(
            $request,
            $activeTab,
            'Peminjaman berhasil dikonfirmasi.',
        );
    }

    public function reject(RejectPeminjamanRequest $request, Peminjaman $peminjaman): JsonResponse|RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);
        $reason = $request->validated('reason');
        $activeTab = $request->validated('tab', 'pending');

        $loan = DB::transaction(function () use ($admin, $peminjaman, $reason): Peminjaman {
            $loan = Peminjaman::query()
                ->whereKey($peminjaman->peminjaman_id)
                ->lockForUpdate()
                ->firstOrFail();
            $details = $this->lockLoanDetails($loan);

            $this->ensureLoanHasStatus($loan, $details, 'pending');

            foreach ($details as $detail) {
                $this->restoreReservation($loan, $detail, $admin, 'Reservasi dipulihkan karena pengajuan ditolak.');
                $detail->status = 'ditolak';
                $detail->catatan_kembali = $reason;
                $detail->save();
            }

            $loan->diproses_akun_id = $admin->akun_id;
            $loan->clearCancellationRequest();
            $loan->save();

            return $loan;
        }, 3);

        $this->notifyBorrower(
            $loan->akun_id,
            "Pengajuan peminjaman ditolak. Alasan: {$reason}",
        );

        return $this->respondToLoanAction(
            $request,
            $activeTab,
            'Pengajuan peminjaman ditolak dan stok dikembalikan.',
        );
    }

    public function returnItems(ReturnPeminjamanRequest $request, Peminjaman $peminjaman): JsonResponse|RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);
        $validated = $request->validated();
        $activeTab = $validated['tab'] ?? 'borrowed';

        DB::transaction(function () use ($admin, $peminjaman, $validated): void {
            $loan = Peminjaman::query()
                ->whereKey($peminjaman->peminjaman_id)
                ->lockForUpdate()
                ->firstOrFail();
            $details = $this->lockLoanDetails($loan);
            $this->ensureLoanHasStatus($loan, $details, 'dipinjam');

            $expectedIds = $details->pluck('detail_peminjaman_id')->sort()->values()->all();
            $receivedReturnIds = collect(array_keys($validated['returns']))->sort()->values()->all();

            if ($expectedIds !== $receivedReturnIds) {
                throw ValidationException::withMessages([
                    'returns' => 'Data kondisi barang tidak lengkap. Muat ulang halaman lalu coba lagi.',
                ]);
            }

            // ASVS 2.2.1/2.2.2 and 2.3.3: require the complete locked loan balance to be returned atomically.
            foreach ($details as $detail) {
                $returnRows = $validated['returns'][$detail->detail_peminjaman_id];
                $quantity = array_sum(array_map(
                    static fn (array $returnRow): int => (int) $returnRow['quantity'],
                    $returnRows,
                ));
                $remainingQuantity = $detail->jumlah_pinjam - $detail->jumlah_kembali;

                if ($remainingQuantity < 1 || $quantity !== $remainingQuantity) {
                    $itemName = $detail->barang?->nama_barang ?? 'Barang tersebut';
                    $message = $remainingQuantity < 1
                        ? "Pengembalian {$itemName} sudah tidak memiliki jumlah yang tersisa."
                        : ($quantity > $remainingQuantity
                            ? "Jumlah kembali untuk {$itemName} tidak boleh melebihi {$remainingQuantity} unit yang masih dipinjam."
                            : "Jumlah kembali untuk {$itemName} tidak boleh kurang dari {$remainingQuantity} unit yang masih dipinjam.");

                    throw ValidationException::withMessages([
                        'returns.'.$detail->detail_peminjaman_id => $message,
                    ]);
                }

                $returnedConditions = [];
                $conditionQuantities = [];
                foreach ($returnRows as $returnRow) {
                    $condition = $returnRow['condition'];
                    $conditionQuantities[$condition] = ($conditionQuantities[$condition] ?? 0)
                        + (int) $returnRow['quantity'];
                }

                foreach (['baik', 'rusak_ringan', 'rusak_berat', 'hilang'] as $condition) {
                    $conditionQuantity = $conditionQuantities[$condition] ?? 0;
                    if ($conditionQuantity === 0) {
                        continue;
                    }

                    $this->restoreReservation(
                        $loan,
                        $detail,
                        $admin,
                        'Pengembalian barang: '.$condition,
                        $condition,
                        $conditionQuantity,
                    );
                    $returnedConditions[] = $condition;
                }

                $detail->jumlah_kembali += $quantity;
                $detail->status = $detail->jumlah_kembali === $detail->jumlah_pinjam
                    ? 'dikembalikan'
                    : 'dipinjam';
                $detail->tanggal_kembali = $detail->status === 'dikembalikan' ? now() : null;
                $detail->kondisi_kembali = count($returnedConditions) === 1 ? $returnedConditions[0] : null;
                $detail->catatan_kembali = $validated['note'] ?? null;
                $detail->save();
            }

            $loan->diproses_akun_id = $admin->akun_id;
            $loan->clearCancellationRequest();
            $loan->save();
        }, 3);

        $borrower = $peminjaman->akun;
        $borrowerName = trim(($borrower?->first_name ?? '').' '.($borrower?->last_name ?? ''))
            ?: ($borrower?->username ?? 'peminjam');
        $this->notifications->notifyLoanProcessors(
            "Seluruh barang peminjaman dari {$borrowerName} telah dikembalikan dan dicatat.",
        );
        $this->notifications->clearLoanReminderMarkers(
            $peminjaman->peminjaman_id,
            $peminjaman->akun_id,
        );

        $this->notifyBorrower(
            $peminjaman->akun_id,
            'Seluruh barang peminjaman Anda telah dikembalikan dan dicatat.',
        );

        return $this->respondToLoanAction(
            $request,
            $activeTab,
            'Peminjaman berhasil dikembalikan sepenuhnya.',
        );
    }

    private function respondToLoanAction(Request $request, string $activeTab, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'tab' => $activeTab,
            ]);
        }

        return redirect()
            ->route('admin.peminjaman', ['tab' => $activeTab])
            ->with('success', $message);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $year = (int) $filters['year'];
        $month = (int) ($filters['month'] ?? now()->month);
        $periodStart = now()->setDate($year, $month, 1)->startOfDay();
        $loans = Peminjaman::query()
            ->with(['akun', 'detailPeminjamans.barang'])
            ->whereBetween('tanggal_pengajuan', [
                $periodStart,
                $periodStart->copy()->endOfMonth()->endOfDay(),
            ])
            ->orderBy('tanggal_pengajuan')
            ->get();

        $rows = $loans->flatMap(static function (Peminjaman $loan): Collection {
            return $loan->detailPeminjamans->map(static fn (DetailPeminjaman $detail): array => [
                $loan->kode_peminjaman,
                trim(($loan->akun?->first_name ?? '').' '.($loan->akun?->last_name ?? '')),
                $detail->barang?->nama_barang ?? 'Barang tidak tersedia',
                $detail->jumlah_pinjam,
                $loan->keperluan,
                $detail->status === 'dibatalkan' ? 'Peminjaman Dibatalkan' : $detail->status,
                $loan->tanggal_pengajuan?->format('d-m-Y H:i'),
                $loan->tanggal_rencana_kembali?->format('d-m-Y'),
            ]);
        });

        return Excel::download(
            new PeminjamanExport($rows),
            sprintf('laporan-peminjaman-%d-%02d.xlsx', $year, $month),
        );
    }

    /**
     * @param  array<string, array<string, int|string>>  $selectedAllocations
     */
    private function confirmLoan(
        string $loanId,
        User $admin,
        array $selectedAllocations = [],
        bool $requireAllocationSelection = false,
    ): void {
        DB::transaction(function () use ($admin, $loanId, $selectedAllocations, $requireAllocationSelection): void {
            $loan = Peminjaman::query()->whereKey($loanId)->lockForUpdate()->firstOrFail();
            $details = $this->lockLoanDetails($loan);
            $this->ensureLoanCanBeConfirmed($loan, $details);

            $unknownDetails = array_diff(array_keys($selectedAllocations), $details->pluck('detail_peminjaman_id')->all());
            if ($unknownDetails !== []) {
                throw ValidationException::withMessages([
                    'allocations' => 'Pilihan alokasi tidak sesuai dengan barang pada pengajuan ini.',
                ]);
            }

            foreach ($details as $detail) {
                $this->reallocateReservation(
                    $loan,
                    $detail,
                    $admin,
                    $selectedAllocations[$detail->detail_peminjaman_id] ?? null,
                    $requireAllocationSelection,
                );
                $detail->status = 'dipinjam';
                $detail->save();
            }

            $loan->tanggal_pinjam = now();
            $loan->diproses_akun_id = $admin->akun_id;
            $loan->save();

            DB::afterCommit(function () use ($loan): void {
                $this->notifyBorrower(
                    $loan->akun_id,
                    'Pengajuan peminjaman Anda telah disetujui admin dan kini berstatus dipinjam.',
                );
            });
        }, 3);
    }

    /**
     * @param  array<string, int|string>|null  $selectedLocationQuantities
     */
    private function reallocateReservation(
        Peminjaman $loan,
        DetailPeminjaman $detail,
        User $admin,
        ?array $selectedLocationQuantities,
        bool $requireAllocationSelection,
    ): void {
        // ASVS 2.2.1/2.2.2 and 2.3.3/2.3.4: validate selected locations against locked stock before moving reservations.
        $locations = LokasiBarang::query()
            ->with('ruangan')
            ->where('barang_id', $detail->barang_id)
            ->orderBy('ruangan_id')
            ->orderBy('lemari_id')
            ->orderBy('toolbox_id')
            ->orderBy('lokasi_barang_id')
            ->lockForUpdate()
            ->get();

        if ($locations->isEmpty()) {
            if ($selectedLocationQuantities !== null) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Barang ini tidak memiliki lokasi stok yang dapat dipilih.',
                ]);
            }

            return;
        }

        $reservations = LogMutasiBarang::query()
            ->where('detail_peminjaman_id', $detail->detail_peminjaman_id)
            ->where('tipe', 'dipinjam')
            ->where('keterangan', 'like', self::RESERVATION_NOTE.'%')
            ->orderBy('created_at')
            ->orderBy('log_mutasi_barang_id')
            ->lockForUpdate()
            ->get();

        if ($reservations->isEmpty()) {
            if ($selectedLocationQuantities !== null) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Lokasi reservasi barang ini belum tercatat.',
                ]);
            }

            return;
        }

        if ((int) $reservations->sum('jumlah') !== $detail->jumlah_pinjam) {
            throw ValidationException::withMessages([
                "allocations.{$detail->detail_peminjaman_id}" => 'Catatan reservasi stok tidak sesuai. Periksa data inventaris sebelum melanjutkan.',
            ]);
        }

        if ($reservations->contains(static fn (LogMutasiBarang $reservation): bool => $reservation->ruangan_id === null)) {
            if ($selectedLocationQuantities !== null) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Lokasi reservasi barang ini tidak dapat dipastikan.',
                ]);
            }

            return;
        }

        if ($selectedLocationQuantities === null) {
            if ($requireAllocationSelection) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Tentukan jumlah pengambilan dari tiap lokasi penyimpanan.',
                ]);
            }

            return;
        }

        $reservedByLocation = collect();
        foreach ($reservations as $reservation) {
            $location = $this->findLockedReservationLocation($locations, $reservation);
            if (! $location) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Lokasi reservasi barang ini tidak dapat dipastikan.',
                ]);
            }

            $locationId = $location->lokasi_barang_id;
            $reservedByLocation->put(
                $locationId,
                (int) ($reservedByLocation->get($locationId, 0) + $reservation->jumlah),
            );
        }

        $locationsById = $locations
            ->filter(static fn (LokasiBarang $location): bool => $location->ruangan !== null)
            ->keyBy('lokasi_barang_id');
        $availableByLocation = $locationsById
            ->map(fn (LokasiBarang $location): int => (int) $location->stok_tersedia
                + (int) $reservedByLocation->get($location->lokasi_barang_id, 0));
        $selectedLocationQuantities = collect($selectedLocationQuantities)
            ->map(static fn (int|string $quantity): int => (int) $quantity)
            ->sortKeys();
        $validLocationIds = $locationsById->keys()->map(static fn (string $locationId): string => $locationId)->all();
        if (array_diff(array_map('strval', $selectedLocationQuantities->keys()->all()), $validLocationIds) !== []) {
            throw ValidationException::withMessages([
                "allocations.{$detail->detail_peminjaman_id}" => 'Pilih lokasi penyimpanan yang memiliki stok untuk barang ini.',
            ]);
        }

        $allocatedQuantity = $selectedLocationQuantities->sum();
        if ($allocatedQuantity !== $detail->jumlah_pinjam) {
            $itemName = $detail->barang?->nama_barang ?? 'Barang tersebut';

            // ASVS 1.2.1: Keep this validation feedback text-only; the toast renders message parts with x-text.
            throw ValidationException::withMessages([
                "allocations.{$detail->detail_peminjaman_id}" => "Total alokasi {$itemName} dari seluruh lokasi penyimpanan adalah {$allocatedQuantity} unit, sedangkan jumlah yang diajukan adalah {$detail->jumlah_pinjam} unit.",
            ]);
        }

        foreach ($selectedLocationQuantities as $locationId => $quantity) {
            if ($quantity > (int) ($availableByLocation[$locationId] ?? 0)) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Jumlah pengambilan melebihi stok yang tersedia di salah satu lokasi.',
                ]);
            }
        }

        $selectedLocationQuantities = $selectedLocationQuantities
            ->filter(static fn (int $quantity): bool => $quantity > 0);
        $currentQuantitiesByLocation = $reservedByLocation->sortKeys();
        if ($currentQuantitiesByLocation->all() === $selectedLocationQuantities->sortKeys()->all()) {
            return;
        }

        $sourceAllocations = [];
        foreach ($reservations as $reservation) {
            if ($reservation->ruangan_id === null) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Lokasi reservasi barang ini tidak dapat dipastikan.',
                ]);
            }

            $location = $this->findLockedReservationLocation($locations, $reservation);
            if (! $location) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Lokasi stok reservasi tidak ditemukan. Periksa data inventaris sebelum melanjutkan.',
                ]);
            }

            $stockBefore = $location->stok_tersedia;
            if ($stockBefore + $reservation->jumlah > $location->stok_total) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Stok lokasi tidak cukup untuk memindahkan reservasi ini.',
                ]);
            }

            $location->stok_tersedia += $reservation->jumlah;
            $location->save();

            $sourceAllocations[] = [
                'location' => $location,
                'reservation' => $reservation,
                'stock_before' => $stockBefore,
            ];
        }

        foreach ($sourceAllocations as $sourceAllocation) {
            /** @var LogMutasiBarang $reservation */
            $reservation = $sourceAllocation['reservation'];
            $reservation->tipe = 'dipindahkan';
            $reservation->oleh_akun_id = $admin->akun_id;
            $reservation->stok_sebelum = $sourceAllocation['stock_before'];
            $reservation->stok_sesudah = $sourceAllocation['location']->stok_tersedia;
            $reservation->keterangan = 'Reservasi peminjaman dialihkan sesuai pilihan lokasi admin.';
            $reservation->save();
        }

        foreach ($selectedLocationQuantities as $locationId => $quantity) {
            $location = $locationsById->get($locationId);
            if (! $location || $quantity > $location->stok_tersedia) {
                throw ValidationException::withMessages([
                    "allocations.{$detail->detail_peminjaman_id}" => 'Stok lokasi berubah. Muat ulang halaman sebelum mencoba lagi.',
                ]);
            }

            $stockBefore = $location->stok_tersedia;
            $location->stok_tersedia -= $quantity;
            $location->save();

            LogMutasiBarang::query()->create([
                'barang_id' => $detail->barang_id,
                'ruangan_id' => $location->ruangan_id,
                'lemari_asal_id' => $location->lemari_id,
                'akun_id' => $loan->akun_id,
                'oleh_akun_id' => $admin->akun_id,
                'detail_peminjaman_id' => $detail->detail_peminjaman_id,
                'tipe' => 'dipinjam',
                'jumlah' => $quantity,
                'stok_sebelum' => $stockBefore,
                'stok_sesudah' => $location->stok_tersedia,
                'keterangan' => LogMutasiBarang::keteranganWithToolbox(self::RESERVATION_NOTE, $location->toolbox_id),
                'created_at' => now(),
            ]);
        }
    }

    private function notifyBorrower(string $borrowerId, string $message): void
    {
        $borrower = User::query()
            ->whereKey($borrowerId)
            ->where('is_active', true)
            ->first();

        if ($borrower instanceof User) {
            $this->notifications->notifyUser($borrower, $message);
        }
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, DetailPeminjaman>
     */
    private function lockLoanDetails(Peminjaman $loan): \Illuminate\Database\Eloquent\Collection
    {
        return DetailPeminjaman::query()
            ->where('peminjaman_id', $loan->peminjaman_id)
            ->orderBy('barang_id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, DetailPeminjaman>  $details
     */
    private function ensureLoanCanBeConfirmed(Peminjaman $loan, \Illuminate\Database\Eloquent\Collection $details): void
    {
        $this->ensureLoanHasStatus($loan, $details, 'pending');

        if ($loan->hasCancellationRequest()) {
            throw ValidationException::withMessages([
                'peminjaman' => 'Pengajuan ini memiliki permintaan pembatalan dan tidak dapat dikonfirmasi.',
            ]);
        }
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, DetailPeminjaman>  $details
     */
    private function ensureLoanHasStatus(Peminjaman $loan, \Illuminate\Database\Eloquent\Collection $details, string $status): void
    {
        if ($details->isEmpty() || $details->contains(static fn (DetailPeminjaman $detail): bool => $detail->status !== $status)) {
            throw ValidationException::withMessages([
                'peminjaman' => 'Status pengajuan sudah berubah. Muat ulang halaman sebelum mencoba lagi.',
            ]);
        }
    }

    private function restoreReservation(
        Peminjaman $loan,
        DetailPeminjaman $detail,
        User $admin,
        string $description,
        string $condition = 'baik',
        ?int $quantity = null,
    ): void {
        $barang = Barang::withTrashed()
            ->whereKey($detail->barang_id)
            ->lockForUpdate()
            ->firstOrFail();
        $reservations = LogMutasiBarang::query()
            ->where('detail_peminjaman_id', $detail->detail_peminjaman_id)
            ->where('tipe', 'dipinjam')
            ->where('keterangan', 'like', self::RESERVATION_NOTE.'%')
            ->orderBy('created_at')
            ->orderBy('log_mutasi_barang_id')
            ->lockForUpdate()
            ->get();

        if ($reservations->isEmpty()) {
            $reservations = collect([new LogMutasiBarang([
                'barang_id' => $barang->barang_id,
                'jumlah' => $detail->jumlah_pinjam,
            ])]);
        }

        $reservedQuantity = (int) $reservations->sum('jumlah');
        $quantity ??= $reservedQuantity;

        if ($reservedQuantity !== $detail->jumlah_pinjam) {
            throw ValidationException::withMessages([
                'peminjaman' => 'Catatan reservasi stok tidak sesuai. Periksa stok barang sebelum melanjutkan.',
            ]);
        }

        if ($quantity < 1 || $quantity > $detail->jumlah_pinjam - $detail->jumlah_kembali) {
            throw ValidationException::withMessages([
                'quantities' => 'Jumlah pengembalian tidak sesuai dengan sisa barang yang dipinjam.',
            ]);
        }

        $previousReturns = LogMutasiBarang::query()
            ->where('detail_peminjaman_id', $detail->detail_peminjaman_id)
            ->whereIn('tipe', ['dikembalikan', 'ditarik', 'penyesuaian'])
            ->where('keterangan', 'like', 'Pengembalian barang:%')
            ->get()
            ->groupBy(static fn (LogMutasiBarang $log): string => implode('|', [
                $log->ruangan_id ?? '',
                $log->lemari_asal_id ?? '',
                $log->reservationToolboxId() ?? '',
            ]))
            ->map(static fn (Collection $logs): int => (int) $logs->sum('jumlah'));

        $remainingReservedByLocation = $reservations
            ->groupBy(static fn (LogMutasiBarang $reservation): string => implode('|', [
                $reservation->ruangan_id ?? '',
                $reservation->lemari_asal_id ?? '',
                $reservation->reservationToolboxId() ?? '',
            ]))
            ->map(function (Collection $locationReservations, string $locationKey) use ($previousReturns): array {
                return [
                    'reservation' => $locationReservations->first(),
                    'remaining' => max(
                        0,
                        (int) $locationReservations->sum('jumlah') - ($previousReturns[$locationKey] ?? 0),
                    ),
                ];
            });

        if ($remainingReservedByLocation->sum('remaining') < $quantity) {
            throw ValidationException::withMessages([
                'peminjaman' => 'Jumlah reservasi tidak mencukupi untuk pengembalian ini.',
            ]);
        }

        if ($condition === 'baik' && $barang->stok_tersedia + $quantity > $barang->stok_total) {
            throw ValidationException::withMessages([
                'peminjaman' => 'Stok tersedia melebihi stok total. Periksa data inventaris sebelum melanjutkan.',
            ]);
        }

        if ($condition === 'hilang' && $barang->stok_total < $quantity) {
            throw ValidationException::withMessages([
                'peminjaman' => 'Stok total tidak cukup untuk mencatat barang hilang.',
            ]);
        }

        $quantityRemaining = $quantity;
        foreach ($remainingReservedByLocation as $allocation) {
            if ($quantityRemaining === 0) {
                break;
            }

            $reservation = $allocation['reservation'];
            $allocationQuantity = min($quantityRemaining, $allocation['remaining']);
            if ($allocationQuantity === 0) {
                continue;
            }

            $location = null;
            if ($reservation->ruangan_id !== null) {
                $location = $this->findReservationLocation($barang->barang_id, $reservation);

                if (! $location) {
                    throw ValidationException::withMessages([
                        'peminjaman' => 'Lokasi stok reservasi tidak ditemukan. Periksa data inventaris sebelum melanjutkan.',
                    ]);
                }

                if ($condition === 'baik' && $location->stok_tersedia + $allocationQuantity > $location->stok_total) {
                    throw ValidationException::withMessages([
                        'peminjaman' => 'Stok lokasi tidak cukup untuk menerima pengembalian. Periksa data inventaris.',
                    ]);
                }

                if ($condition === 'hilang' && $location->stok_total < $allocationQuantity) {
                    throw ValidationException::withMessages([
                        'peminjaman' => 'Stok lokasi tidak cukup untuk mencatat barang hilang.',
                    ]);
                }
            }

            $stockBefore = $location?->stok_tersedia ?? $barang->stok_tersedia;
            $stockAfter = $stockBefore;

            if ($condition === 'baik') {
                if ($location) {
                    $location->stok_tersedia += $allocationQuantity;
                    $location->save();
                    $stockAfter = $location->stok_tersedia;
                }

                $barang->stok_tersedia += $allocationQuantity;
            } elseif ($condition === 'hilang') {
                if ($location) {
                    $location->stok_total -= $allocationQuantity;
                    $location->save();
                }

                $barang->stok_total -= $allocationQuantity;
            }

            $mutationType = match ($condition) {
                'baik' => 'dikembalikan',
                'hilang' => 'penyesuaian',
                default => 'penyesuaian',
            };

            LogMutasiBarang::query()->create([
                'barang_id' => $barang->barang_id,
                'ruangan_id' => $reservation->ruangan_id,
                'lemari_asal_id' => $reservation->lemari_asal_id,
                'akun_id' => $loan->akun_id,
                'oleh_akun_id' => $admin->akun_id,
                'detail_peminjaman_id' => $detail->detail_peminjaman_id,
                'tipe' => $mutationType,
                'jumlah' => $allocationQuantity,
                'stok_sebelum' => $stockBefore,
                'stok_sesudah' => $stockAfter,
                'keterangan' => LogMutasiBarang::keteranganWithToolbox($description, $location?->toolbox_id),
                'created_at' => now(),
            ]);
            $quantityRemaining -= $allocationQuantity;
        }

        $barang->save();
    }

    private function findReservationLocation(string $barangId, LogMutasiBarang $reservation): ?LokasiBarang
    {
        $locations = LokasiBarang::query()
            ->where('barang_id', $barangId)
            ->where('ruangan_id', $reservation->ruangan_id);

        $locations = $reservation->lemari_asal_id === null
            ? $locations->whereNull('lemari_id')
            : $locations->where('lemari_id', $reservation->lemari_asal_id);

        return $this->findLockedReservationLocation($locations->lockForUpdate()->get(), $reservation);
    }

    /**
     * @param  Collection<int, LokasiBarang>  $locations
     */
    private function findLockedReservationLocation(Collection $locations, LogMutasiBarang $reservation): ?LokasiBarang
    {
        $toolboxId = $reservation->reservationToolboxId();
        $matches = $locations->filter(static fn (LokasiBarang $location): bool => $location->ruangan_id === $reservation->ruangan_id
            && $location->lemari_id === $reservation->lemari_asal_id
            && ($toolboxId === null || $location->toolbox_id === $toolboxId));

        if ($matches->count() > 1) {
            throw ValidationException::withMessages([
                'peminjaman' => 'Lokasi stok reservasi tidak dapat dipastikan. Periksa data inventaris sebelum melanjutkan.',
            ]);
        }

        return $matches->first();
    }

    private function loanQueryForTab(string $tab): Builder
    {
        $query = Peminjaman::query()->whereHas('detailPeminjamans');

        return match ($tab) {
            'pending' => $query->whereHas('detailPeminjamans', static fn (Builder $details) => $details->where('status', 'pending')),
            'borrowed' => $query->whereHas('detailPeminjamans', static fn (Builder $details) => $details->where('status', 'dipinjam')),
            default => $query
                ->whereDoesntHave('detailPeminjamans', static fn (Builder $details) => $details->whereIn('status', ['pending', 'dipinjam']))
                ->whereHas('detailPeminjamans'),
        };
    }

    private function applyLoanSearch(Builder $query, string $search): void
    {
        $searchPattern = '%'.$search.'%';
        $searchParts = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [$search];

        $query->where(function (Builder $matches) use ($search, $searchParts, $searchPattern): void {
            $matches
                ->where('kode_peminjaman', 'like', $searchPattern)
                ->orWhere('jenis_peminjaman', 'like', $searchPattern)
                ->orWhere('keperluan', 'like', $searchPattern)
                ->orWhere('catatan', 'like', $searchPattern)
                ->orWhereHas('akun', function (Builder $account) use ($searchParts, $searchPattern): void {
                    $account->where(function (Builder $accountMatches) use ($searchParts, $searchPattern): void {
                        $accountMatches
                            ->where('username', 'like', $searchPattern)
                            ->orWhere(function (Builder $nameMatches) use ($searchParts): void {
                                foreach ($searchParts as $part) {
                                    $partPattern = '%'.$part.'%';
                                    $nameMatches->where(function (Builder $namePart) use ($partPattern): void {
                                        $namePart
                                            ->where('first_name', 'like', $partPattern)
                                            ->orWhere('last_name', 'like', $partPattern);
                                    });
                                }
                            });
                    });
                })
                ->orWhereHas('detailPeminjamans', function (Builder $details) use ($search, $searchPattern): void {
                    $details
                        ->where('status', 'like', $searchPattern)
                        ->orWhere('kondisi_kembali', 'like', $searchPattern)
                        ->orWhere('catatan_kembali', 'like', $searchPattern)
                        ->orWhereHas('barang', function (Builder $barang) use ($searchPattern): void {
                            $barang
                                ->where('nama_barang', 'like', $searchPattern)
                                ->orWhere('kode_barang', 'like', $searchPattern)
                                ->orWhere('satuan', 'like', $searchPattern)
                                ->orWhere('spesifikasi', 'like', $searchPattern)
                                ->orWhereHas('kategori', fn (Builder $kategori) => $kategori
                                    ->where('nama_kategori', 'like', $searchPattern));
                        });

                    if (ctype_digit($search)) {
                        $details
                            ->orWhere('jumlah_pinjam', (int) $search)
                            ->orWhere('jumlah_kembali', (int) $search);
                    }
                });

            if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $search) === 1) {
                $matches
                    ->orWhereDate('tanggal_pengajuan', $search)
                    ->orWhereDate('tanggal_pinjam', $search)
                    ->orWhereDate('tanggal_rencana_kembali', $search)
                    ->orWhereHas('detailPeminjamans', fn (Builder $details) => $details
                        ->whereDate('tanggal_kembali', $search));
            }
        });
    }
}
