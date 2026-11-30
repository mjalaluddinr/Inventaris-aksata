<x-layout.admin title="Dashboard - InvenTrack" header-title="Dashboard" header-description="Selamat datang di InvenTrack.">
  <div class="-mx-8 -mt-8 -mb-8 min-h-[calc(100vh-10rem)] bg-[#E5FCF6]">
    <div class="space-y-6 p-4">
      <section class="grid grid-cols-2 gap-2 sm:grid-cols-4" aria-label="Ringkasan inventaris">
        @foreach ($statistics as $statistic)
          <a href="{{ $statistic['url'] }}"
            class="relative flex h-[72px] min-w-0 items-center gap-2 rounded-xl border border-[#DFECE8] bg-white px-3 py-2 shadow-[0_2px_5px_rgba(15,69,59,0.16)] transition-shadow hover:shadow-[0_3px_8px_rgba(15,69,59,0.2)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008f7e]">
            @if ($statistic['month_value'] > 0)
              <span class="absolute right-2 top-1.5 rounded-full bg-[#C3F7EA] px-1.5 py-0.5 text-[8px] font-semibold leading-none text-[#008f7e]">
                {{ $statistic['month_label'] }}
              </span>
            @endif
            <span @class([
                'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg',
                'bg-[#C3F7EA] text-[#009c86]' => $statistic['tone'] === 'teal',
                'bg-[#C8E7F6] text-[#2484b8]' => $statistic['tone'] === 'blue',
                'bg-[#F7F5D0] text-[#a88b00]' => $statistic['tone'] === 'amber',
                'bg-[#FBE3CF] text-[#d87135]' => $statistic['tone'] === 'orange',
            ])>
              <iconify-icon icon="{{ $statistic['icon'] }}" class="block text-[26px]" aria-hidden="true"></iconify-icon>
            </span>
            <span class="min-w-0 pt-2">
              <span class="block text-[22px] font-bold leading-6 text-[#004639]">{{ number_format($statistic['value'], 0, ',', '.') }}</span>
              <span class="mt-0.5 block text-[10px] leading-3 text-[#565656]">{{ $statistic['label'] }}</span>
            </span>
          </a>
        @endforeach
      </section>

      <div @class([
          'grid grid-cols-1 items-stretch gap-2',
          'sm:grid-cols-[1.5fr_1fr]' => $canProcessLoans,
      ])>
        @if ($canProcessLoans)
          <section class="flex min-w-0 flex-col" aria-label="Peminjaman menunggu konfirmasi">
            <h2 id="pending-loans-title" class="mb-2.5 text-sm font-semibold leading-5 text-[#004639]">
              Peminjaman menunggu konfirmasi
            </h2>
            <a href="{{ route('admin.peminjaman') }}"
              class="flex min-w-0 flex-1 flex-col overflow-hidden rounded-xl border border-[#D9D9D9] bg-white shadow-[0_2px_5px_rgba(15,69,59,0.08)] transition hover:border-[#8dcfc0] hover:shadow-[0_4px_12px_rgba(15,69,59,0.12)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008f7e]">
              @if ($pendingLoans->isNotEmpty())
                <div class="overflow-x-auto">
                  <table class="w-full min-w-[360px] border-collapse text-left text-xs leading-4">
                    <thead class="bg-[#F3F3F3] text-[#00395A]">
                      <tr>
                        <th scope="col" class="rounded-tl-xl px-3 py-2.5 text-xs font-semibold">Peminjam</th>
                        <th scope="col" class="px-3 py-2.5 text-xs font-semibold">Barang</th>
                        <th scope="col" class="px-3 py-2.5 text-xs font-semibold">Keperluan</th>
                        <th scope="col" class="rounded-tr-xl px-3 py-2.5 text-xs font-semibold">Status</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E3E3] text-[#3A3A3A]">
                      @foreach ($pendingLoans as $loan)
                        @php
                          $borrowerName = trim(($loan->akun?->first_name ?? '') . ' ' . ($loan->akun?->last_name ?? ''));
                          $borrowerName = $borrowerName !== '' ? $borrowerName : ($loan->akun?->username ?? 'Akun tidak tersedia');
                        @endphp
                        <tr class="align-top transition-colors last:[&>td:first-child]:rounded-bl-xl last:[&>td:last-child]:rounded-br-xl hover:bg-[#f8fcfb]">
                          <td class="px-3 py-2.5 font-medium">{{ $borrowerName }}</td>
                          <td class="px-3 py-2.5">
                            @php
                              $visibleLoanItems = $loan->detailPeminjamans->take(3);
                              $remainingLoanUnitCount = $loan->detailPeminjamans
                                  ->skip($visibleLoanItems->count())
                                  ->sum('jumlah_pinjam');
                            @endphp
                            <div class="flex flex-col items-start gap-0.5">
                              @foreach ($visibleLoanItems as $loanItem)
                                <span class="max-w-full break-words">
                                  {{ $loanItem->barang?->nama_barang ?? 'Barang tidak tersedia' }} ×{{ $loanItem->jumlah_pinjam }}
                                </span>
                              @endforeach
                              @if ($remainingLoanUnitCount > 0)
                                <strong class="max-w-full break-words">+{{ $remainingLoanUnitCount }} unit barang lainnya</strong>
                              @endif
                            </div>
                          </td>
                          <td class="px-3 py-2.5">{{ filled($loan->keperluan) ? $loan->keperluan : '—' }}</td>
                          <td class="px-3 py-2.5">
                            <div class="flex items-center">
                              <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-[#FCF790] px-2.5 py-1.5 text-[10px] font-semibold leading-none text-[#725d00]">
                                <iconify-icon icon="mdi:timer-sand" aria-hidden="true"></iconify-icon>
                                Menunggu
                              </span>
                            </div>
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              @else
                <div class="flex flex-1 flex-col justify-center py-8 text-center">
                  <p class="text-sm font-medium text-slate-600">Tidak ada peminjaman yang menunggu konfirmasi.</p>
                  <p class="mt-1 text-xs text-slate-500">Pengajuan baru akan muncul di sini.</p>
                </div>
              @endif
            </a>
          </section>
        @endif

        <section class="flex min-w-0 flex-col" aria-labelledby="recent-activities-title">
          <div class="mb-2.5 flex items-center justify-between gap-3">
            <h2 id="recent-activities-title" class="text-sm font-semibold leading-5 text-[#004639]">
              Aktivitas terbaru
            </h2>
          </div>

          @if ($activities->isNotEmpty())
            <ol class="flex flex-1 flex-col overflow-y-auto rounded-xl border border-[#D9D9D9] bg-white">
              @foreach ($activities as $activity)
                @php
                  $activityTitle = strtolower($activity['title']);
                  $activityColor = match (true) {
                      str_contains($activityTitle, 'dipakai'),
                      str_contains($activityTitle, 'dihapus'),
                      str_contains($activityTitle, 'ditarik') => 'bg-[#C70710]',
                      str_contains($activityTitle, 'dikembalikan'),
                      str_contains($activityTitle, 'diubah'),
                      str_contains($activityTitle, 'disesuaikan'),
                      str_contains($activityTitle, 'dipindahkan'),
                      str_contains($activityTitle, 'dikonfirmasi') => 'bg-[#4b75d1]',
                      $activity['type'] === 'import' => 'bg-[#FD8F5C]',
                      str_contains($activityTitle, 'ditambahkan'),
                      str_contains($activityTitle, 'stok masuk') => 'bg-[#00B8A0]',
                      $activity['type'] === 'loan' => 'bg-[#d6a80c]',
                      default => 'bg-slate-400',
                  };
                @endphp
                <li class="flex min-h-[32px] shrink-0 items-start gap-1.5 border-b border-[#E3E3E3] px-2 py-1.5 last:border-b-0">
                  <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full {{ $activityColor }}" aria-hidden="true"></span>
                  <div class="min-w-0 flex-1">
                    <time datetime="{{ $activity['occurred_at']->toIso8601String() }}"
                      class="block text-[9px] font-semibold leading-3 text-[#565656]">
                      {{ $activity['occurred_at']->locale('id')->diffForHumans() }}
                    </time>
                    <p class="break-words text-[10px] leading-[13px] text-[#3A3A3A]">
                      <span class="font-normal text-slate-700">{{ $activity['title'] }}</span>
                      @if (filled($activity['description']))
                        <span class="font-bold text-black"> {{ $activity['description'] }}</span>
                      @endif
                    </p>
                  </div>
                </li>
              @endforeach
            </ol>
          @else
            <div class="flex flex-1 flex-col justify-center rounded-xl border border-[#D9D9D9] bg-white px-4 py-10 text-center">
              <p class="text-sm font-medium text-slate-600">Belum ada aktivitas terbaru.</p>
              <p class="mt-1 text-xs text-slate-500">Aktivitas inventaris akan tampil di sini.</p>
            </div>
          @endif
        </section>
      </div>
    </div>
  </div>
</x-layout.admin>
