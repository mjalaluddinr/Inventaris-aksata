@if ($isPrintPreview)
  <!DOCTYPE html>
  <html lang="id">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/icon.svg') }}">
    <title>Pratinjau Laporan Peminjaman {{ now()->setDate($year, $month, 1)->translatedFormat('F Y') }}</title>
    @fonts('poppins')
    @vite('resources/css/app.css')
    <style>
      @page {
        size: A4 portrait;
        margin: 0;
      }

      .loan-print-page {
        width: 100%;
        min-height: 297mm;
      }

      @media print {

        html,
        body {
          width: 210mm;
          min-height: 297mm;
          background: #fff !important;
        }

        .loan-print-toolbar {
          display: none !important;
        }

        .loan-print-stage {
          display: block !important;
          min-height: 0 !important;
          padding: 0 !important;
          background: #fff !important;
        }

        .loan-print-page {
          width: 210mm !important;
          min-height: 297mm !important;
          margin: 0 !important;
          padding: 14mm 16mm !important;
          border: 0 !important;
          border-radius: 0 !important;
          box-shadow: none !important;
          break-after: avoid;
        }

        .loan-print-chart,
        .loan-print-chart * {
          -webkit-print-color-adjust: exact !important;
          print-color-adjust: exact !important;
        }
      }
    </style>
  </head>

  <body class="min-h-screen bg-[#dff4ea] font-sans text-slate-800">
    <header
      class="loan-print-toolbar sticky top-0 z-10 flex min-h-16 items-center justify-between gap-3 border-b border-[#006b5d] bg-[#007f70] px-4 text-white shadow-md sm:px-6">
      <div class="flex min-w-0 items-center gap-3">
        <a href="{{ $backUrl }}"
          class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/10 transition hover:bg-white/20"
          aria-label="Kembali ke peminjaman">
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="m15 18-6-6 6-6M9 12h11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
              stroke-linejoin="round"></path>
          </svg>
        </a>
        <div class="min-w-0">
          <h1 class="truncate text-sm font-bold sm:text-base">Pratinjau Laporan</h1>
          <p class="truncate text-xs text-emerald-100">Peminjaman ·
            {{ now()->setDate($year, $month, 1)->translatedFormat('F Y') }}</p>
        </div>
      </div>

      <button type="button" onclick="window.print()"
        class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#007466] shadow-sm transition hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path
            d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v7H7v-7Z"
            stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"></path>
          <path d="M17 11h.01" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"></path>
        </svg>
        <span>Cetak / Simpan PDF</span>
      </button>
    </header>

    @php
      $periodStart = now()->setDate($year, $month, 1);
      $periodLabel = $periodStart->translatedFormat('F Y');
      $periodTotal = $weeklyLoans->sum('total');
      $weekCount = $weeklyLoans->count();
      $highestWeeklyTotal = $weeklyLoans->max('total');
      $highestWeek = $weeklyLoans->firstWhere('total', $highestWeeklyTotal);
    @endphp

    <main class="loan-print-stage min-h-[calc(100vh-4rem)] w-full bg-white">
      <article class="loan-print-page mx-auto bg-white px-5 py-7 sm:px-8 sm:py-9 lg:px-12 lg:py-10">
        <header class="border-b-2 border-[#008b7a] pb-5">
          <div class="flex items-start justify-between gap-4">
            <div>
              <p class="text-xs font-bold tracking-[0.2em] text-[#008b7a]">INVENTRACK <span
                  class="font-medium tracking-normal text-slate-400">/ LAPORAN</span></p>
              <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#064e3b] sm:text-3xl">Laporan Peminjaman</h2>
              <p class="mt-1 text-sm text-slate-500">Ringkasan peminjaman berdasarkan minggu dalam bulan</p>
            </div>
            <div class="shrink-0 rounded-xl border border-[#cce8df] bg-[#f0faf6] px-4 py-3 text-right">
              <p class="text-[11px] font-semibold text-[#52776d]">PERIODE</p>
              <p class="mt-0.5 text-xl font-bold text-[#007f70]">{{ $periodLabel }}</p>
            </div>
          </div>
        </header>

        <section class="mt-5 grid grid-cols-3 gap-3" aria-label="Ringkasan periode">
          <div class="rounded-xl border border-[#d9ebe5] bg-[#f7fcfa] px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-[#69847c]">Total unit barang dipinjam</p>
            <p class="mt-1 text-2xl font-bold text-[#086b5d]">{{ number_format($periodTotal, 0, ',', '.') }}</p>
            <p class="text-[10px] text-slate-500">unit barang dipinjam pada {{ $periodLabel }}</p>
          </div>
          <div class="rounded-xl border border-[#d9ebe5] bg-[#f7fcfa] px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-[#69847c]">Rata-rata unit per minggu</p>
            <p class="mt-1 text-2xl font-bold text-[#086b5d]">
              {{ number_format($periodTotal / max(1, $weekCount), 1, ',', '.') }}</p>
            <p class="text-[10px] text-slate-500">unit barang per minggu</p>
          </div>
          <div class="rounded-xl border border-[#d9ebe5] bg-[#f7fcfa] px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-[#69847c]">Minggu tertinggi</p>
            <p class="mt-1 truncate text-xl font-bold text-[#086b5d]">{{ $highestWeek['label'] ?? '-' }}</p>
            <p class="text-[10px] text-slate-500">{{ number_format($highestWeeklyTotal, 0, ',', '.') }} unit barang</p>
          </div>
        </section>

        <section class="mt-6" aria-label="Grafik peminjaman mingguan">
          <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
              <h3 class="text-base font-bold text-slate-800">Tren jumlah unit barang dipinjam</h3>
              <p class="mt-1 text-xs text-slate-500">Jumlah unit barang dipinjam per minggu selama {{ $periodLabel }}
              </p>
            </div>
            <div class="flex items-center gap-2 text-[11px] font-semibold text-[#315d56]">
              <span class="h-3 w-2 rounded-sm bg-[#008b7a]"></span>
              Unit barang
            </div>
          </div>
          <x-admin.grafik :weekly-loans="$weeklyLoans" :period-label="$periodLabel" chart-id="print-loan-report-chart"
            class="loan-print-chart mt-3 rounded-xl border border-[#d9ebe5] bg-[#f7fcfa] px-2 py-3 sm:px-4" />
        </section>

        <section class="mt-5" aria-label="Rangkuman per minggu">
          <div class="mb-2 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Rangkuman per minggu</h3>
            <span class="text-[10px] font-medium text-slate-500">Total unit barang</span>
          </div>
          <div class="grid grid-cols-2 gap-x-6 sm:grid-cols-3">
            @foreach ($weeklyLoans as $week)
              <div class="flex items-center justify-between border-b border-[#e5efeb] py-1.5 text-xs">
                <span class="text-slate-600">{{ $week['label'] }} <span
                    class="text-slate-400">({{ $week['date_range'] }})</span></span>
                <span class="font-bold text-[#14594e]">{{ number_format($week['total'], 0, ',', '.') }}</span>
              </div>
            @endforeach
          </div>
        </section>

        <footer
          class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-[#dcebe6] pt-3 text-[10px] text-slate-500">
          <span>Laporan dibuat {{ now()->translatedFormat('d F Y') }}.</span>
          <span>Inventrack · Laporan Peminjaman {{ $periodLabel }}</span>
        </footer>
      </article>
    </main>
  </body>

  </html>
@else
  <x-layout.admin title="Peminjaman - InvenTrack" header-title="Peminjaman"
    header-description="Konfirmasi, scan QR, dan proses pengembalian.">
    <div class="-mx-8 -mt-8 -mb-8 min-h-[calc(100vh-10rem)] bg-[#E8F8F4] px-4 pb-8 pt-5 sm:px-6 lg:px-8"
      x-data="loanQrScanner" data-endpoint="{{ route('admin.peminjaman.scan', [], false) }}"
      data-csrf-token="{{ csrf_token() }}" data-feedback-message="{{ session('success', '') }}"
      @click="handleLoanNavigation($event)">
      <div class="mx-auto w-full min-w-0">
        @if ($errors->any())
          <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
            <p class="font-semibold">Peminjaman belum dapat diproses.</p>
            <ul class="mt-1 list-inside list-disc">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <div x-ref="loanList" :aria-busy="loanListLoading" :class="loanListLoading ? 'opacity-60' : ''">
          @fragment('loan-list')
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
              <nav class="flex flex-wrap gap-2" aria-label="Status peminjaman">
                @foreach ([
          'pending' => 'Menunggu Konfirmasi',
          'borrowed' => 'Dipinjam',
          'history' => 'Riwayat Selesai',
      ] as $tab => $label)
                  <a href="{{ route('admin.peminjaman', ['tab' => $tab, 'year' => $year, 'search' => $search !== '' ? $search : null]) }}"
                    @if ($activeTab === $tab) aria-current="page" @endif
                    class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold shadow-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a] sm:text-sm {{ $activeTab === $tab ? 'border-[#00c99c] bg-[#00d69f] text-[#003f38]' : 'border-[#9ccfc4] bg-white text-[#153c36] hover:bg-[#effbf7]' }}">
                    {{ $label }}
                  </a>
                @endforeach
              </nav>

              <div class="flex w-full min-w-0 flex-col gap-2 sm:ml-auto sm:w-auto sm:flex-row sm:items-center">
                <form method="GET" action="{{ route('admin.peminjaman') }}" role="search"
                  class="w-full sm:w-72" @submit.prevent="searchLoanList($event)">
                  <input type="hidden" name="tab" value="{{ $activeTab }}">
                  <input type="hidden" name="year" value="{{ $year }}">
                  <label for="admin-loan-search" class="relative block w-full">
                    <span class="sr-only">Cari peminjaman</span>
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                      <iconify-icon icon="mdi:magnify" width="17" aria-hidden="true"></iconify-icon>
                    </span>
                    <input id="admin-loan-search" data-loan-search x-ref="loanSearchInput" type="search"
                      name="search" value="{{ $search }}" maxlength="100" autocomplete="off"
                      placeholder="Cari Peminjaman..." @input.debounce.300ms="searchLoanList($event)"
                      class="w-full rounded-lg border border-slate-300 bg-transparent py-2 pl-9 pr-3 text-sm leading-5 text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
                  </label>
                </form>
                <button type="button" @click="openScanner()"
                  class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 self-end rounded-lg bg-[#00d69f] px-4 py-2.5 text-sm font-bold text-[#003f38] shadow-sm transition hover:bg-[#36e9b3] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a] sm:self-auto">
                  <iconify-icon icon="mdi:qrcode-scan" class="text-lg" aria-hidden="true"></iconify-icon>
                  Scan QR
                </button>
              </div>
            </div>

            <section class="overflow-hidden rounded-xl border border-[#b8d4cd] bg-white shadow-sm"
              aria-label="{{ $activeTab === 'pending' ? 'Peminjaman menunggu konfirmasi' : ($activeTab === 'borrowed' ? 'Barang yang sedang dipinjam' : 'Riwayat peminjaman selesai') }}">
              @if ($peminjamans->isNotEmpty())
                <div class="overflow-x-auto">
                  <table class="w-full min-w-[1200px] table-auto divide-y divide-[#DCE9E6] text-left text-xs">
                    <thead class="bg-[#f3f5f4] text-[#124b45]">
                      <tr>
                        <th scope="col" class="w-[13%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Kode</th>
                        <th scope="col" class="w-[14%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Peminjam
                        </th>
                        <th scope="col" class="w-[18%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Barang</th>
                        <th scope="col" class="w-[7%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Jumlah</th>
                        <th scope="col" class="w-[14%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Keperluan
                        </th>
                        @if ($activeTab === 'pending')
                          <th scope="col" class="w-[10%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Tanggal
                            Pengajuan</th>
                          <th scope="col" class="w-[10%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Rencana
                            Kembali</th>
                        @elseif ($activeTab === 'borrowed')
                          <th scope="col" class="w-[10%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Tanggal
                            Peminjaman</th>
                          <th scope="col" class="w-[10%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Rencana
                            Kembali</th>
                        @else
                          <th scope="col" class="w-[10%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Tanggal
                            Peminjaman</th>
                          <th scope="col" class="w-[10%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Tanggal
                            Dikembalikan</th>
                        @endif
                        <th scope="col" class="w-[14%] whitespace-nowrap px-3 py-3 font-semibold sm:px-4">Aksi</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-[#dce7e4] text-slate-800">
                      @foreach ($peminjamans as $loan)
                        @php
                          $previewDetail = $loan->detailPeminjamans->first();
                          $additionalUnitCount = $loan->detailPeminjamans->skip(1)->sum(
                              fn ($detail) => $activeTab === 'borrowed'
                                  ? $detail->jumlah_pinjam - $detail->jumlah_kembali
                                  : $detail->jumlah_pinjam,
                          );
                        @endphp
                        <tr x-data="{
                            detailOpen: false,
                            openLoanDetails(event) {
                                if (event.target.closest('button, a, input, select, textarea, label, form')) return;
                                this.detailOpen = true;
                            },
                            handleLoanDetailsKeydown(event) {
                                if (event.target !== event.currentTarget || !['Enter', ' '].includes(event.key)) return;
                                event.preventDefault();
                                this.detailOpen = true;
                            }
                        }" data-loan-row="{{ $loan->peminjaman_id }}" tabindex="0"
                          aria-label="Buka detail peminjaman {{ $loan->kode_peminjaman }}" aria-haspopup="dialog"
                          aria-controls="loan-detail-{{ $loan->peminjaman_id }}" @click="openLoanDetails($event)"
                          @keydown="handleLoanDetailsKeydown($event)"
                          class="cursor-pointer align-top transition hover:bg-[#f8fcfb] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a]">
                          <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                            <span class="font-medium">{{ $loan->kode_peminjaman }}</span>
                            @if ($loan->hasCancellationRequest() && $activeTab === 'pending')
                              <span
                                class="ml-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Minta
                                pembatalan</span>
                            @endif
                          </td>
                          <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                            <span
                              class="font-medium">{{ trim(($loan->akun?->first_name ?? '') . ' ' . ($loan->akun?->last_name ?? '')) ?: $loan->akun?->username ?? 'Pengguna' }}</span>
                          </td>
                          <td class="px-3 py-3 sm:px-4"
                            data-loan-item-preview="{{ $previewDetail?->barang?->nama_barang ?? 'Barang tidak tersedia' }}">
                            <span class="block whitespace-nowrap">
                              {{ $previewDetail?->barang?->nama_barang ?? 'Barang tidak tersedia' }}
                            </span>
                            @if ($additionalUnitCount > 0)
                              <strong class="mt-1 block whitespace-nowrap text-xs">+{{ $additionalUnitCount }} unit barang lainnya</strong>
                            @endif
                            <template x-teleport="body">
                              <div x-cloak x-show="detailOpen" x-transition.opacity
                                class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/55 p-4"
                                role="presentation" @click.self="detailOpen = false"
                                @keydown.escape.window="detailOpen = false">
                                <section x-show="detailOpen" x-transition.opacity
                                  id="loan-detail-{{ $loan->peminjaman_id }}"
                                  class="my-auto w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl"
                                  role="dialog" aria-modal="true"
                                  aria-labelledby="loan-detail-title-{{ $loan->peminjaman_id }}">
                                  <header class="flex items-start justify-between border-b border-slate-100 px-5 py-4">
                                    <div>
                                      <h2 id="loan-detail-title-{{ $loan->peminjaman_id }}"
                                        class="font-bold text-slate-900">Detail Barang Peminjaman</h2>
                                      <p class="mt-1 text-xs text-slate-500">{{ $loan->kode_peminjaman }}</p>
                                    </div>
                                    <button type="button" @click="detailOpen = false"
                                      class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a]"
                                      aria-label="Tutup detail peminjaman">
                                      <iconify-icon icon="mdi:close" class="text-xl" aria-hidden="true"></iconify-icon>
                                    </button>
                                  </header>
                                  <div class="max-h-[65vh] space-y-3 overflow-y-auto p-5">
                                    @foreach ($loan->detailPeminjamans as $detail)
                                      <article
                                        data-loan-detail-item="{{ $detail->barang?->nama_barang ?? 'Barang tidak tersedia' }}"
                                        class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                        <h3 class="font-semibold text-slate-900">
                                          {{ $detail->barang?->nama_barang ?? 'Barang tidak tersedia' }}
                                        </h3>
                                        <p class="mt-1 text-sm text-slate-600">
                                          {{ $activeTab === 'borrowed' ? 'Sisa dipinjam' : 'Jumlah pinjam' }}:
                                          x{{ $activeTab === 'borrowed' ? $detail->jumlah_pinjam - $detail->jumlah_kembali : $detail->jumlah_pinjam }}
                                        </p>
                                      </article>
                                    @endforeach
                                  </div>
                                </section>
                              </div>
                            </template>
                          </td>
                          <td class="px-3 py-3 sm:px-4">
                            @if ($previewDetail)
                              <span class="block whitespace-nowrap">
                                x{{ $activeTab === 'borrowed' ? $previewDetail->jumlah_pinjam - $previewDetail->jumlah_kembali : $previewDetail->jumlah_pinjam }}
                              </span>
                            @else
                              <span>—</span>
                            @endif
                          </td>
                          <td class="whitespace-nowrap px-3 py-3 leading-relaxed sm:px-4">{{ $loan->keperluan ?: '—' }}
                          </td>
                          @if ($activeTab === 'pending')
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                              {{ $loan->tanggal_pengajuan?->translatedFormat('d M Y, H:i') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                              {{ $loan->tanggal_rencana_kembali?->translatedFormat('d M Y') ?? '—' }}
                            </td>
                          @elseif ($activeTab === 'borrowed')
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                              {{ $loan->tanggal_pinjam?->translatedFormat('d M Y, H:i') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                              {{ $loan->tanggal_rencana_kembali?->translatedFormat('d M Y') ?? '—' }}
                            </td>
                          @else
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                              {{ $loan->tanggal_pinjam?->translatedFormat('d M Y, H:i') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                              {{ $loan->detailPeminjamans->pluck('tanggal_kembali')->filter()->max()?->translatedFormat('d M Y, H:i') ?? '—' }}
                            </td>
                          @endif
                          <td class="whitespace-nowrap px-3 py-3 sm:px-4">
                            @if ($activeTab === 'pending')
                              <div x-data="{ confirmOpen: @js($activeTab === 'pending' && ($confirmId ?? null) === $loan->peminjaman_id), rejectOpen: false }" class="flex items-center gap-1.5">
                                <button type="button" @click="confirmOpen = true"
                                  class="inline-flex items-center gap-1 rounded-md bg-[#00d69f] px-2.5 py-1.5 text-[10px] font-semibold text-[#003f38] transition hover:bg-[#36e9b3]">
                                  <iconify-icon icon="mdi:check" aria-hidden="true"></iconify-icon>
                                  Konfirmasi
                                </button>
                                <button type="button" @click="rejectOpen = true"
                                  class="inline-flex items-center gap-1 rounded-md bg-rose-600 px-2.5 py-1.5 text-[10px] font-semibold text-white transition hover:bg-rose-700">
                                  <iconify-icon icon="mdi:close" aria-hidden="true"></iconify-icon>
                                  Tolak
                                </button>
                                <template x-teleport="body">
                                  <div x-cloak x-show="confirmOpen" x-transition.opacity
                                    class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto bg-slate-950/55 p-4"
                                    role="presentation" @click.self="confirmOpen = false"
                                    @keydown.escape.window="confirmOpen = false">
                                    <section x-show="confirmOpen" x-transition.opacity
                                      class="my-auto w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl"
                                      role="dialog" aria-modal="true"
                                      aria-labelledby="confirm-title-{{ $loan->peminjaman_id }}">
                                      <header
                                        class="flex items-start justify-between border-b border-slate-100 px-5 py-4">
                                        <div>
                                          <h2 id="confirm-title-{{ $loan->peminjaman_id }}"
                                            class="font-bold text-slate-900">Konfirmasi Pengambilan Barang</h2>
                                          <p class="mt-1 text-xs text-slate-500">{{ $loan->kode_peminjaman }}</p>
                                        </div>
                                        <button type="button" @click="confirmOpen = false"
                                          class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a]"
                                          aria-label="Tutup konfirmasi">
                                          <iconify-icon icon="mdi:close" class="text-xl"
                                            aria-hidden="true"></iconify-icon>
                                        </button>
                                      </header>
                                      <form method="POST" action="{{ route('admin.peminjaman.confirm', $loan) }}"
                                        @submit.prevent="submitLoanAction($event)">
                                        @csrf
                                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                                        <div class="max-h-[55vh] space-y-3 overflow-y-auto p-5">
                                          @foreach ($loan->detailPeminjamans as $detail)
                                            @php
                                              $locations = $detail->barang?->lokasiBarangs ?? collect();
                                              $reservations = $detail->logMutasiBarangs;
                                              $reservedByLocation = collect();
                                              $reservationLocations = collect();
                                              foreach ($reservations as $reservation) {
                                                  $toolboxId = $reservation->reservationToolboxId();
                                                  $matchingLocations = $locations->filter(
                                                      static fn($location): bool => $location->ruangan_id ===
                                                          $reservation->ruangan_id &&
                                                          $location->lemari_id === $reservation->lemari_asal_id &&
                                                          ($toolboxId === null || $location->toolbox_id === $toolboxId),
                                                  );
                                                  $reservationLocation =
                                                      $matchingLocations->count() === 1
                                                          ? $matchingLocations->first()
                                                          : null;
                                                  $reservationLocations->put(
                                                      $reservation->log_mutasi_barang_id,
                                                      $reservationLocation,
                                                  );
                                                  if ($reservationLocation !== null) {
                                                      $locationId = $reservationLocation->lokasi_barang_id;
                                                      $reservedByLocation->put(
                                                          $locationId,
                                                          (int) ($reservedByLocation->get($locationId, 0) +
                                                              $reservation->jumlah),
                                                      );
                                                  }
                                              }
                                              $locationOptions = $locations
                                                  ->filter(static fn($location): bool => $location->ruangan !== null)
                                                  ->keyBy('lokasi_barang_id')
                                                  ->map(
                                                      fn($location): array => [
                                                          'location' => $location,
                                                          'available' =>
                                                              (int) $location->stok_tersedia +
                                                              (int) ($reservedByLocation[$location->lokasi_barang_id] ??
                                                                  0),
                                                      ],
                                                  )
                                                  ->filter(
                                                      static fn(array $location): bool => $location['available'] > 0,
                                                  )
                                                  ->sortBy(
                                                      static fn(array $option): string => implode(' ', [
                                                          $option['location']->ruangan?->nama_ruangan ?? '',
                                                          $option['location']->lemari?->nama_lemari ?? '',
                                                          $option['location']->toolbox?->nama_toolbox ?? '',
                                                      ]),
                                                      SORT_NATURAL | SORT_FLAG_CASE,
                                                  );
                                              $canChooseLocation =
                                                  $locations->isNotEmpty() &&
                                                  $reservations->isNotEmpty() &&
                                                  $reservations->every(
                                                      fn($reservation): bool => $reservation->ruangan_id !== null &&
                                                          $reservationLocations->get(
                                                              $reservation->log_mutasi_barang_id,
                                                          ) !== null,
                                                  );
                                            @endphp
                                            <div x-data="{ hasEmptyAllocation: false }"
                                              x-init="hasEmptyAllocation = [...$el.querySelectorAll('[data-allocation-quantity]')].some(input => input.value.trim() === '')"
                                              @input="hasEmptyAllocation = [...$el.querySelectorAll('[data-allocation-quantity]')].some(input => input.value.trim() === '')"
                                              class="rounded-xl border border-[#dce7e4] bg-[#fbfefd] p-3.5">
                                              <div class="flex items-start justify-between gap-3">
                                                <p class="min-w-0 break-words text-sm font-bold text-slate-900">
                                                  {{ $detail->barang?->nama_barang ?? 'Barang tidak tersedia' }}<span
                                                    x-cloak x-show="hasEmptyAllocation" class="ml-1 text-rose-600"><span
                                                      aria-hidden="true">*</span><span class="sr-only"> (wajib
                                                      diisi)</span></span>
                                                </p>
                                                <span
                                                  class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">×{{ number_format($detail->jumlah_pinjam, 0, ',', '.') }}</span>
                                              </div>
                                              @if ($canChooseLocation && $locationOptions->isNotEmpty())
                                                <div class="mt-2 space-y-2">
                                                  @foreach ($locationOptions as $locationId => $locationOption)
                                                    @php
                                                      $allocationInputId =
                                                          'pickup-quantity-' .
                                                          $detail->detail_peminjaman_id .
                                                          '-' .
                                                          $locationId;
                                                      $allocationErrorKey =
                                                          'allocations.' .
                                                          $detail->detail_peminjaman_id .
                                                          '.' .
                                                          $locationId;
                                                      $selectedQuantity = old(
                                                          'allocations.' .
                                                              $detail->detail_peminjaman_id .
                                                              '.' .
                                                              $locationId,
                                                          $reservedByLocation[$locationId] ?? 0,
                                                      );
                                                      $location = $locationOption['location'];
                                                    @endphp
                                                    <div class="rounded-lg border border-slate-200 bg-white px-3 py-2.5">
                                                      <div class="flex items-center justify-between gap-3">
                                                        <label for="{{ $allocationInputId }}"
                                                          class="min-w-0 text-xs font-semibold text-slate-800">
                                                          <span
                                                            class="block">{{ $location->ruangan->nama_ruangan }}</span>
                                                          <span
                                                            class="mt-1 block text-[11px] font-medium text-slate-500">
                                                            @if ($location->lemari_id === null)
                                                              Tidak di dalam lemari
                                                            @else
                                                              Lemari:
                                                              {{ $location->lemari?->nama_lemari ?? 'Data lemari tidak tersedia' }}
                                                            @endif
                                                            @if ($location->toolbox_id !== null)
                                                              · Toolbox:
                                                              {{ $location->toolbox?->nama_toolbox ?? 'Data toolbox tidak tersedia' }}
                                                            @endif
                                                          </span>
                                                        </label>
                                                        <span class="shrink-0 text-[11px] text-slate-500">Maks.
                                                          Dipinjamkan:
                                                          {{ number_format($locationOption['available'], 0, ',', '.') }}</span>
                                                      </div>
                                                      <input id="{{ $allocationInputId }}"
                                                        name="allocations[{{ $detail->detail_peminjaman_id }}][{{ $locationId }}]"
                                                        type="number" inputmode="numeric" min="0"
                                                        max="{{ $locationOption['available'] }}"
                                                        value="{{ $selectedQuantity }}" required
                                                        data-allocation-quantity
                                                        data-skip-admin-field-indicator
                                                        class="mt-2 block h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-800 focus:border-[#008b7a] focus:outline-none focus:ring-2 focus:ring-[#008b7a]/25">
                                                      @if ($errors->has($allocationErrorKey))
                                                        <p class="mt-1 text-xs font-medium text-rose-600">
                                                          {{ $errors->first($allocationErrorKey) }}</p>
                                                      @endif
                                                    </div>
                                                  @endforeach
                                                </div>
                                                @if ($errors->has('allocations.' . $detail->detail_peminjaman_id))
                                                  <p class="mt-2 text-xs font-medium text-rose-600">
                                                    {{ $errors->first('allocations.' . $detail->detail_peminjaman_id) }}
                                                  </p>
                                                @endif
                                              @elseif ($canChooseLocation)
                                                <p class="mt-2 text-xs text-amber-700">Sumber stok tidak dapat dipilih;
                                                  alokasi saat ini akan dipertahankan.</p>
                                                @foreach ($detail->logMutasiBarangs as $reservation)
                                                  <div
                                                    class="mt-2 flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-white px-3 py-2.5 text-xs">
                                                    @php
                                                      $reservationLocation = $reservationLocations->get(
                                                          $reservation->log_mutasi_barang_id,
                                                      );
                                                    @endphp
                                                    <p class="min-w-0 font-semibold text-slate-800">
                                                      <span
                                                        class="block">{{ $reservation->ruangan?->nama_ruangan ?? 'Lokasi tidak tersedia' }}</span>
                                                      <span class="mt-1 block font-medium text-slate-500">
                                                        @if ($reservation->lemari_asal_id === null)
                                                          Tidak di dalam lemari
                                                        @else
                                                          Lemari:
                                                          {{ $reservation->lemariAsal?->nama_lemari ?? 'Data lemari tidak tersedia' }}
                                                        @endif
                                                        @if ($reservation->reservationToolboxId() !== null || $reservationLocation?->toolbox_id !== null)
                                                          · Toolbox:
                                                          {{ $reservationLocation?->toolbox?->nama_toolbox ?? 'Data toolbox tidak tersedia' }}
                                                        @endif
                                                      </span>
                                                    </p>
                                                    <span
                                                      class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 font-bold text-emerald-800">×{{ number_format($reservation->jumlah, 0, ',', '.') }}</span>
                                                  </div>
                                                @endforeach
                                              @else
                                                @forelse ($detail->logMutasiBarangs as $reservation)
                                                  <div
                                                    class="mt-2 flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-white px-3 py-2.5 text-xs">
                                                    @php
                                                      $reservationLocation = $reservationLocations->get(
                                                          $reservation->log_mutasi_barang_id,
                                                      );
                                                    @endphp
                                                    <p class="min-w-0 font-semibold text-slate-800">
                                                      <span
                                                        class="block">{{ $reservation->ruangan?->nama_ruangan ?? 'Lokasi tidak tersedia' }}</span>
                                                      <span class="mt-1 block font-medium text-slate-500">
                                                        @if ($reservation->lemari_asal_id === null)
                                                          Tidak di dalam lemari
                                                        @else
                                                          Lemari:
                                                          {{ $reservation->lemariAsal?->nama_lemari ?? 'Data lemari tidak tersedia' }}
                                                        @endif
                                                        @if ($reservation->reservationToolboxId() !== null || $reservationLocation?->toolbox_id !== null)
                                                          · Toolbox:
                                                          {{ $reservationLocation?->toolbox?->nama_toolbox ?? 'Data toolbox tidak tersedia' }}
                                                        @endif
                                                      </span>
                                                    </p>
                                                    <span
                                                      class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 font-bold text-emerald-800">×{{ number_format($reservation->jumlah, 0, ',', '.') }}</span>
                                                  </div>
                                                @empty
                                                  <p
                                                    class="mt-2 rounded-lg bg-slate-100 px-3 py-2 text-xs text-slate-500">
                                                    Lokasi reservasi belum tercatat.</p>
                                                @endforelse
                                              @endif
                                            </div>
                                          @endforeach
                                        </div>
                                        <footer class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                                          <button type="button" @click="confirmOpen = false"
                                            class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a]">Batal</button>
                                          <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00d69f] px-4 py-2 text-xs font-bold text-[#003f38] transition hover:bg-[#36e9b3] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a] disabled:cursor-wait disabled:opacity-70">
                                            <iconify-icon data-loan-action-spinner icon="mdi:loading"
                                              class="hidden animate-spin text-lg" aria-hidden="true"></iconify-icon>
                                            <iconify-icon data-loan-action-icon icon="mdi:check-circle-outline"
                                              aria-hidden="true"></iconify-icon>
                                            <span data-loan-action-label>Konfirmasi Peminjaman</span>
                                          </button>
                                        </footer>
                                      </form>
                                    </section>
                                  </div>
                                </template>
                                <template x-teleport="body">
                                  <div x-cloak x-show="rejectOpen" x-transition.opacity
                                    class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto bg-slate-950/55 p-4"
                                    role="presentation" @click.self="rejectOpen = false"
                                    @keydown.escape.window="rejectOpen = false">
                                    <section x-show="rejectOpen" x-transition.opacity
                                      class="my-auto w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
                                      role="dialog" aria-modal="true"
                                      aria-labelledby="reject-title-{{ $loan->peminjaman_id }}">
                                      <header
                                        class="flex items-start justify-between border-b border-slate-100 px-5 py-4">
                                        <div>
                                          <h2 id="reject-title-{{ $loan->peminjaman_id }}"
                                            class="font-bold text-slate-900">Tolak Peminjaman</h2>
                                          <p class="mt-1 text-xs text-slate-500">{{ $loan->kode_peminjaman }}</p>
                                        </div>
                                        <button type="button" @click="rejectOpen = false"
                                          class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100"
                                          aria-label="Tutup penolakan">
                                          <iconify-icon icon="mdi:close" class="text-xl"
                                            aria-hidden="true"></iconify-icon>
                                        </button>
                                      </header>
                                      <form method="POST" action="{{ route('admin.peminjaman.reject', $loan) }}"
                                        class="p-5" @submit.prevent="submitLoanAction($event)">
                                        @csrf
                                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                                        <label for="reject-reason-{{ $loan->peminjaman_id }}"
                                          class="block text-xs font-semibold text-slate-700">Alasan penolakan</label>
                                        <textarea id="reject-reason-{{ $loan->peminjaman_id }}" name="reason" required maxlength="255" rows="3"
                                          placeholder="Tuliskan alasan penolakan..."
                                          class="mt-2 block w-full resize-y rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal text-slate-800 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20"></textarea>
                                        <p class="mt-2 text-xs text-slate-500">Stok yang sudah dipesan akan dikembalikan.
                                        </p>
                                        <footer class="mt-5 flex justify-end gap-2">
                                          <button type="button" @click="rejectOpen = false"
                                            class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                                          <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-700 disabled:cursor-wait disabled:opacity-70">
                                            <iconify-icon data-loan-action-spinner icon="mdi:loading"
                                              class="hidden animate-spin text-lg" aria-hidden="true"></iconify-icon>
                                            <iconify-icon data-loan-action-icon icon="mdi:close-circle-outline"
                                              aria-hidden="true"></iconify-icon>
                                            <span data-loan-action-label>Tolak Pengajuan</span>
                                          </button>
                                        </footer>
                                      </form>
                                    </section>
                                  </div>
                                </template>
                              </div>
                            @elseif ($activeTab === 'borrowed')
                              <div x-data="{ returnOpen: @js($activeTab === 'borrowed' && ($returnId ?? null) === $loan->peminjaman_id) }">
                                <button type="button" @click="returnOpen = true"
                                  class="whitespace-nowrap rounded-md border border-[#00a88f] px-2.5 py-1.5 text-left text-[10px] font-semibold text-[#007f70] transition hover:bg-[#e6f8f3]">Proses
                                  Pengembalian</button>
                                <template x-teleport="body">
                                  <div x-cloak x-show="returnOpen" x-transition.opacity
                                    class="fixed inset-0 z-[90] flex items-center justify-center overflow-hidden overscroll-contain bg-slate-950/55 p-4"
                                    role="presentation" @click.self="returnOpen = false"
                                    @keydown.escape.window="returnOpen = false">
                                    <section x-show="returnOpen" x-transition.opacity
                                      class="my-auto flex max-h-[calc(100dvh-2rem)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
                                      role="dialog" aria-modal="true"
                                      aria-labelledby="return-title-{{ $loan->peminjaman_id }}">
                                      <header
                                        class="flex shrink-0 items-center justify-between border-b border-slate-200 px-5 py-4">
                                        <div>
                                          <h2 id="return-title-{{ $loan->peminjaman_id }}"
                                            class="font-bold text-slate-900">Proses Pengembalian</h2>
                                          <p class="mt-1 text-xs text-slate-500">{{ $loan->kode_peminjaman }}</p>
                                        </div>
                                        <button type="button" @click="returnOpen = false"
                                          class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100"
                                          aria-label="Tutup pengembalian">
                                          <iconify-icon icon="mdi:close" class="text-xl"
                                            aria-hidden="true"></iconify-icon>
                                        </button>
                                      </header>
                                      <form method="POST" action="{{ route('admin.peminjaman.return', $loan) }}"
                                        class="flex min-h-0 flex-1 flex-col" novalidate data-return-form
                                        @submit.prevent="submitLoanAction($event)">
                                        @csrf
                                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                                        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-5">
                                          <div class="space-y-3">
                                          @foreach ($loan->detailPeminjamans as $detail)
                                            @php
                                              $remainingQuantity = $detail->jumlah_pinjam - $detail->jumlah_kembali;
                                              $returnConditions = [
                                                  'baik' => 'Baik',
                                                  'rusak_ringan' => 'Rusak ringan',
                                                  'rusak_berat' => 'Rusak berat',
                                                  'hilang' => 'Hilang',
                                              ];
                                            @endphp
                                            <div x-data="returnConditionRows({ detailId: @js($detail->detail_peminjaman_id), requiredQuantity: {{ $remainingQuantity }} })"
                                              data-return-detail="{{ $detail->detail_peminjaman_id }}"
                                              data-item-name="{{ $detail->barang?->nama_barang ?? 'Barang tidak tersedia' }}"
                                              data-required-quantity="{{ $remainingQuantity }}"
                                              class="space-y-3 border-b border-slate-100 pb-4 text-xs">
                                              <div class="flex min-w-0 items-center justify-between gap-3">
                                                  <p class="min-w-0 break-words font-semibold text-slate-800">
                                                  {{ $detail->barang?->nama_barang ?? 'Barang tidak tersedia' }}<span
                                                    x-cloak x-show="requiredQuantity > 0"
                                                    class="ml-1 text-rose-600"><span
                                                      aria-hidden="true">*</span><span class="sr-only"> (wajib
                                                      diisi)</span></span>
                                                </p>
                                                <span aria-label="Jumlah dipinjam {{ $detail->jumlah_pinjam }} unit"
                                                  class="inline-flex shrink-0 items-center rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-800">
                                                  {{ $detail->jumlah_pinjam }}x
                                                </span>
                                              </div>
                                              <div class="space-y-2.5">
                                                <template x-for="(row, index) in rows" :key="row.id">
                                                  <div data-return-row
                                                    class="grid grid-cols-2 items-end gap-3">
                                                    <label class="block font-semibold text-slate-600">
                                                      Jumlah kembali
                                                      <input type="number" min="1" step="1"
                                                        inputmode="numeric" :max="maxQuantityFor(row.id)"
                                                        :id="inputId(index, 'quantity')"
                                                        :name="inputName(index, 'quantity')" data-return-quantity
                                                        x-model.number="row.quantity"
                                                        @input="$nextTick(() => updateRows(row.id, 'quantity'))"
                                                        class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-normal text-slate-800 focus:border-[#00a88f] focus:outline-none focus:ring-2 focus:ring-[#00a88f]/20">
                                                    </label>
                                                    <label class="block font-semibold text-slate-600">
                                                      Kondisi
                                                      <select :id="inputId(index, 'condition')"
                                                        :name="inputName(index, 'condition')" data-return-condition
                                                        x-model="row.condition"
                                                        @change="$nextTick(() => updateRows(row.id, 'condition'))"
                                                        class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-[#00a88f] focus:outline-none focus:ring-2 focus:ring-[#00a88f]/20">
                                                        <option value="">Pilih kondisi</option>
                                                        @foreach ($returnConditions as $condition => $conditionLabel)
                                                          <option value="{{ $condition }}">{{ $conditionLabel }}
                                                          </option>
                                                        @endforeach
                                                      </select>
                                                    </label>
                                                  </div>
                                                </template>
                                              </div>
                                            </div>
                                          @endforeach
                                          </div>
                                          <label class="mt-4 block text-xs font-semibold text-slate-700">
                                            Catatan pengembalian
                                            <textarea name="note" maxlength="255" rows="2"
                                              class="mt-1.5 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-normal focus:border-[#00a88f] focus:outline-none focus:ring-2 focus:ring-[#00a88f]/20"></textarea>
                                          </label>
                                        </div>
                                        <footer class="flex shrink-0 justify-end gap-2 border-t border-slate-100 bg-white px-5 py-4">
                                          <button type="button" @click="returnOpen = false"
                                            class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                                          <button type="submit"
                                            class="admin-primary-action inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-bold transition disabled:cursor-wait disabled:opacity-70">
                                            <iconify-icon data-loan-action-spinner icon="mdi:loading"
                                              class="hidden animate-spin text-lg" aria-hidden="true"></iconify-icon>
                                            <iconify-icon data-loan-action-icon icon="mdi:check-circle-outline"
                                              aria-hidden="true"></iconify-icon>
                                            <span data-loan-action-label>Simpan Pengembalian</span>
                                          </button>
                                        </footer>
                                      </form>
                                    </section>
                                  </div>
                                </template>
                              </div>
                            @else
                              @php
                                $loanStatuses = $loan->detailPeminjamans->pluck('status')->unique();
                                $statusLabel = $loanStatuses->count() === 1 ? $loanStatuses->first() : 'selesai';
                                $statusText =
                                    $statusLabel === 'dibatalkan' ? 'Peminjaman Dibatalkan' : ucfirst($statusLabel);
                              @endphp
                              <span
                                class="rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $statusLabel === 'dikembalikan' ? 'bg-emerald-100 text-emerald-800' : (in_array($statusLabel, ['ditolak', 'dibatalkan'], true) ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700') }}">
                                {{ $statusText }}
                              </span>
                            @endif
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
                @if ($peminjamans->hasPages())
                  <div class="border-t border-[#dce7e4] px-4 py-3">
                    <x-pagination :paginator="$peminjamans" label="Navigasi halaman peminjaman" />
                  </div>
                @endif
              @else
                <div class="px-6 py-12 text-center">
                  <iconify-icon icon="mdi:clipboard-text-clock-outline" class="text-4xl text-[#76a99e]"
                    aria-hidden="true"></iconify-icon>
                  @php
                    $emptyTabLabel = match ($activeTab) {
                        'pending' => 'Menunggu Konfirmasi',
                        'borrowed' => 'Dipinjam',
                        default => 'Riwayat Selesai',
                    };
                  @endphp
                  @if ($search !== '')
                    <p class="mt-2 text-sm font-bold text-slate-800">Tidak ada hasil untuk "{{ $search }}".</p>
                    <p class="mt-1 text-xs text-slate-500">Coba kata kunci kode, peminjam, barang, keperluan, status, atau tanggal.</p>
                  @else
                    <p class="mt-2 text-sm font-bold text-slate-800">Belum ada data pada tab {{ $emptyTabLabel }} ini.</p>
                    <p class="mt-1 text-xs text-slate-500">Peminjaman akan muncul di sini saat statusnya berubah.</p>
                  @endif
                </div>
              @endif
            </section>
          @endfragment
        </div>
        <p x-cloak x-show="loanListError" x-text="loanListError"
          class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
        </p>

        <section id="loan-report" class="mt-7" aria-labelledby="loan-report-title"
          :aria-busy="loanReportLoading.toString()">
          <div x-ref="loanReportContent" :class="loanReportLoading ? 'opacity-60' : ''">
            @fragment('loan-report')
              <div data-loan-report-fragment>
                <h2 id="loan-report-title" class="mb-2 text-base font-bold text-[#064e3b]">Laporan Peminjaman per
                  Periode</h2>
                <div class="rounded-xl border border-[#b8d4cd] bg-white p-4 shadow-sm sm:p-5">
                  <header class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs text-slate-500">Pilih periode lalu ekspor</p>
                    <p class="loan-report-print-year hidden">Periode laporan:
                      {{ now()->setDate($year, $month, 1)->translatedFormat('F Y') }}</p>
                    <form method="GET" action="{{ route('admin.peminjaman') }}"
                      class="flex flex-wrap items-center justify-end gap-2 sm:gap-3">
                      <input type="hidden" name="tab" value="{{ $activeTab }}">
                      <label for="loan-report-year" class="sr-only">Pilih tahun laporan</label>
                      <div class="relative">
                        <select id="loan-report-year" name="year" @change="loadLoanReport($event)"
                          class="w-28 appearance-none [-webkit-appearance:none] bg-none rounded-lg border border-[#8cbeb3] bg-white px-2 py-1.5 pr-7 text-xs font-semibold text-slate-700 transition hover:border-[#008b7a] focus:border-[#008b7a] focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a]"
                          @disabled($reportYears === [])>
                          @foreach ($reportYears as $reportYear)
                            <option value="{{ $reportYear }}" @selected($year === $reportYear)>{{ $reportYear }}
                            </option>
                          @endforeach
                        </select>
                        <svg
                          class="pointer-events-none absolute right-2 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-600"
                          viewBox="0 0 20 20" fill="none" aria-hidden="true">
                          <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                        </svg>
                      </div>
                      <label for="loan-report-month" class="sr-only">Pilih bulan laporan</label>
                      <div class="relative">
                        <select id="loan-report-month" name="month" @change="loadLoanReport($event)"
                          class="w-28 appearance-none [-webkit-appearance:none] bg-none rounded-lg border border-[#8cbeb3] bg-white px-2 py-1.5 pr-7 text-xs font-semibold text-slate-700 transition hover:border-[#008b7a] focus:border-[#008b7a] focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a]">
                          @foreach (range(1, 12) as $reportMonth)
                            <option value="{{ $reportMonth }}" @selected($month === $reportMonth)>
                              {{ now()->setDate($year, $reportMonth, 1)->translatedFormat('F') }}
                            </option>
                          @endforeach
                        </select>
                        <svg
                          class="pointer-events-none absolute right-2 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-600"
                          viewBox="0 0 20 20" fill="none" aria-hidden="true">
                          <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                        </svg>
                      </div>
                    </form>
                  </header>

                  <x-admin.grafik :weekly-loans="$weeklyLoans" :period-label="now()->setDate($year, $month, 1)->translatedFormat('F Y')" id="loan-report-chart"
                    chart-id="admin-loan-report-chart"
                    class="mt-4 rounded-xl border border-[#d9ebe5] bg-[#f7fcfa] px-2 py-4 sm:px-4" />
                  <footer class="mt-4 flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.peminjaman.export', ['year' => $year, 'month' => $month]) }}"
                      class="rounded-lg border border-[#00a88f] px-3 py-2 text-xs font-semibold text-[#007f70] transition hover:bg-[#e6f8f3]">Export
                      Excel</a>
                    <a href="{{ route('admin.peminjaman.print', ['year' => $year, 'month' => $month, 'tab' => $activeTab]) }}"
                      class="rounded-lg border border-[#00a88f] px-3 py-2 text-xs font-semibold text-[#007f70] transition hover:bg-[#e6f8f3]">
                      Export PDF
                    </a>
                  </footer>
                </div>
              </div>
            @endfragment
          </div>
          <p x-cloak x-show="loanReportError" x-text="loanReportError"
            class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
          </p>
        </section>
      </div>

      <template x-teleport="body">
        <div x-cloak x-show="scannerOpen" x-transition.opacity
          class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/70 p-4" role="presentation"
          @click.self="closeScanner()" @keydown.escape.window="closeScanner()">
          <section x-show="scannerOpen" x-transition.opacity
            class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true"
            aria-labelledby="loan-scanner-title">
            <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
              <div>
                <h2 id="loan-scanner-title" class="text-lg font-bold text-slate-900">Scan QR Peminjaman</h2>
              </div>
              <button type="button" @click="closeScanner()"
                class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100"
                aria-label="Tutup pemindai">
                <iconify-icon icon="mdi:close" class="text-xl" aria-hidden="true"></iconify-icon>
              </button>
            </header>
            <div class="space-y-4 p-5">
              <div class="relative mx-auto w-full max-w-[32rem] max-h-[55vh] overflow-hidden rounded-xl bg-slate-950"
                :style="`aspect-ratio: ${cameraAspectRatio}`">
                <video x-ref="cameraVideo" x-show="cameraReady" autoplay muted playsinline
                  class="h-full w-full object-contain" aria-label="Kamera untuk memindai QR"></video>
                <canvas x-ref="scanCanvas" class="hidden" aria-hidden="true"></canvas>
                <div x-show="!cameraReady"
                  class="absolute inset-0 flex flex-col items-center justify-center gap-2 px-5 text-center text-white">
                  <iconify-icon icon="mdi:qrcode-scan" class="text-4xl text-emerald-300"
                    aria-hidden="true"></iconify-icon>
                  <p class="text-xs text-white/80"
                    x-text="scannerMessage || 'Kamera akan aktif setelah izin diberikan.'"></p>
                </div>
              </div>
              <p x-show="isScanning"
                class="rounded-lg bg-white px-4 py-2 text-center text-sm font-bold text-rose-600 shadow-sm">Arahkan
                Kamera Ke Kode QR</p>
              <p x-show="scannerMessage" x-text="scannerMessage"
                  class="text-sm text-slate-700" role="status"></p>
              <button x-show="cameraSupported && !isScanning && !isSubmitting" type="button" @click="startCamera()"
                class="w-full rounded-lg border border-[#00a88f] px-4 py-2.5 text-sm font-semibold text-[#007f70] hover:bg-[#e6f8f3]">Aktifkan
                kamera</button>
            </div>
          </section>
        </div>
      </template>

    </div>
  </x-layout.admin>
@endif
