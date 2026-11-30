<x-layout.admin title="Riwayat Log Import - InvenTrack" header-title="Riwayat Log Import"
  header-description="Lihat riwayat dan detail error dari proses import data.">

  <style>
    .log-import-surface {
      box-sizing: border-box;
      min-height: max(0px, calc(100vh - 10rem));
      margin-top: -2rem;
      background-color: #e8f8f4;
    }

    .log-import-modal-backdrop {
      background: rgba(15, 23, 42, .3);
      backdrop-filter: blur(1px);
    }

    .log-import-scrollbar {
      scrollbar-color: #008b7a #e6f4f0;
      scrollbar-gutter: stable;
      scrollbar-width: thin;
    }

    .log-import-scrollbar::-webkit-scrollbar {
      width: 10px;
      height: 10px;
    }

    .log-import-scrollbar::-webkit-scrollbar-track {
      border-radius: 9999px;
      background: #e6f4f0;
    }

    .log-import-scrollbar::-webkit-scrollbar-thumb {
      border: 2px solid #e6f4f0;
      border-radius: 9999px;
      background: #008b7a;
    }

    .log-import-scrollbar::-webkit-scrollbar-thumb:hover {
      background: #006b5d;
    }
  </style>

  <div x-data="{
      resultsUrl: @js(route('admin.log_import')),
      filterRequest: null,
      searchTimer: null,
      filterLoading: false,
      filterError: '',
      async filterImportLogs(url = null) {
          window.clearTimeout(this.searchTimer);
          if (this.filterRequest) this.filterRequest.abort();
  
          const request = new AbortController();
          this.filterRequest = request;
          this.filterLoading = true;
          this.filterError = '';
  
          const requestUrl = new URL(url || this.resultsUrl, window.location.href);
          if (!url) {
              requestUrl.search = new URLSearchParams(new FormData(this.$refs.filterForm)).toString();
          }
  
          try {
              const response = await fetch(requestUrl, {
                  headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                  signal: request.signal,
              });
              if (!response.ok || response.redirected) throw new Error('Log import tidak dapat dimuat.');
  
              this.$refs.importResults.innerHTML = await response.text();
              window.history.replaceState({}, '', requestUrl);
          } catch (error) {
              if (error.name !== 'AbortError') {
                  this.filterError = error.message || 'Log import tidak dapat dimuat.';
              }
          } finally {
              if (this.filterRequest === request) {
                  this.filterLoading = false;
                  this.filterRequest = null;
              }
          }
      },
      scheduleImportSearch() {
          window.clearTimeout(this.searchTimer);
          this.searchTimer = window.setTimeout(() => this.filterImportLogs(), 250);
      },
      handleImportPagination(event) {
          const target = event.target instanceof Element ? event.target : null;
          const link = target?.closest('a[data-import-pagination]');
          if (!link || !this.$refs.importResults.contains(link)) return;
          event.preventDefault();
          this.filterImportLogs(link.href);
      },
  }" class="log-import-surface relative -mx-8 -mb-8">
    <div class="space-y-4 p-4 sm:p-8">
      <form method="GET" action="{{ route('admin.log_import') }}" x-ref="filterForm" @submit.prevent="filterImportLogs()"
        class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
        <div class="w-full sm:max-w-xs">
          <label for="import-log-search" class="sr-only">Cari semua data log import</label>
          <div class="relative">
            <input id="import-log-search" type="search" name="search" @input="scheduleImportSearch()"
              value="{{ $search }}" maxlength="100" placeholder="Cari Log Import..."
              class="w-full rounded-lg border border-[#B9DED4] bg-transparent py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-500 focus:border-[#008b7a] focus:outline-none focus:ring-2 focus:ring-[#008b7a]/20">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
              <iconify-icon icon="mdi:magnify" width="17" aria-hidden="true"></iconify-icon>
            </span>
          </div>
        </div>
      </form>
      <span x-cloak x-show="filterLoading" role="status" class="sr-only">Memuat log import...</span>
      <div x-cloak x-show="filterError"
        class="flex items-center justify-between rounded-lg border border-rose-200 bg-white px-4 py-3 text-sm text-rose-800"
        role="alert">
        <span x-text="filterError"></span>
        <button type="button" @click="filterImportLogs()"
          class="font-semibold focus:outline-none focus:ring-2 focus:ring-rose-400">Coba lagi</button>
      </div>
      <div id="import-results" x-ref="importResults" @click="handleImportPagination($event)"
        :aria-busy="filterLoading.toString()">
        @fragment('import-results')
          <div class="overflow-hidden rounded-xl border border-[#D3E3DF] bg-white shadow-sm">
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-[#DCE9E6]">
                <thead class="bg-[#F1F8F6]">
                  <tr>
                    <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold text-slate-600">Waktu Mulai
                    </th>
                    <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold text-slate-600">Jenis Input
                    </th>
                    <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold text-slate-600">Nama File</th>
                    <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold text-slate-600">Status</th>
                    <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold text-slate-600">Statistik</th>
                    <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold text-slate-600">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-[#E7EFED] bg-white">
                  @forelse($logs as $log)
                    <tr class="transition-colors hover:bg-[#F7FBFA]">
                      <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-500">
                        {{ $log->mulai_at->format('d M Y, H:i:s') }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-slate-800">
                        {{ ucfirst($log->jenis_input) }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-700">
                        {{ $log->nama_file }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-3">
                        @if ($log->status === 'selesai')
                          <span
                            class="inline-flex rounded-md px-2 py-1 text-xs font-medium bg-emerald-100 text-emerald-800">Selesai</span>
                        @elseif($log->status === 'sebagian')
                          <span
                            class="inline-flex rounded-md px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800">Sebagian</span>
                        @elseif($log->status === 'proses')
                          <span
                            class="inline-flex items-center gap-1 rounded-md bg-sky-100 px-2 py-1 text-xs font-medium text-sky-800">
                            <iconify-icon icon="mdi:loading" class="animate-spin" width="14"></iconify-icon>
                            Dalam antrean / Diproses
                          </span>
                        @else
                          <span
                            class="inline-flex rounded-md px-2 py-1 text-xs font-medium bg-rose-100 text-rose-800">Gagal</span>
                        @endif
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">
                        <span class="text-emerald-600 font-semibold">{{ $log->baris_berhasil }}</span> Sukses /
                        <span class="text-rose-600 font-semibold">{{ $log->baris_gagal }}</span> Gagal
                        <span class="text-slate-400">(Total: {{ $log->total_baris }})</span>
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-right">
                        <button onclick="openLogDetailModal('{{ $log->log_input_id }}')"
                          class="inline-flex items-center gap-1 rounded-md border {{ $log->baris_gagal > 0 || $log->status === 'gagal' ? 'border-rose-200 text-rose-600 hover:bg-rose-50' : 'border-slate-300 text-slate-700 hover:border-sky-400 hover:text-sky-700' }} bg-white px-2.5 py-1.5 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-sky-400">
                          <iconify-icon
                            icon="{{ $log->baris_gagal > 0 || $log->status === 'gagal' ? 'mdi:alert-circle-outline' : 'mdi:information-outline' }}"
                            width="15"></iconify-icon>
                          Detail
                        </button>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                        {{ $search !== '' ? 'Tidak ada log import yang cocok dengan pencarian.' : 'Belum ada riwayat import.' }}
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            <div
              class="flex flex-col gap-3 border-t border-[#E2ECE9] bg-[#F7FBFA] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
              <p class="text-xs text-slate-500">
                Menampilkan {{ $logs->firstItem() ?? 0 }}-{{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} log
                import
              </p>
              <x-pagination :paginator="$logs" label="Navigasi halaman log import"
                link-attribute="data-import-pagination" />
            </div>
          </div>
        @endfragment
      </div>
    </div>
  </div>

  {{-- Modal Detail Error --}}
  <div id="logDetailModal" data-admin-persistent class="fixed inset-0 z-[120] hidden overflow-y-auto"
    aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="relative z-10 flex min-h-screen items-center justify-center p-4 sm:p-6">
      <div class="log-import-modal-backdrop fixed inset-0 z-0 transition-opacity" aria-hidden="true"
        onclick="closeLogDetailModal()"></div>
      <div
        class="relative z-10 my-auto inline-block max-h-[calc(100dvh-2rem)] w-full max-w-2xl transform overflow-y-auto rounded-xl border border-[#D3E3DF] bg-white text-left shadow-[0_16px_40px_rgba(15,45,43,0.2)] transition-all">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
          <h3 class="text-base font-semibold text-slate-800" id="modal-title">
            <span id="modalTitleText">Detail Barang</span>
          </h3>
          <button type="button" onclick="closeLogDetailModal()" aria-label="Tutup detail import"
            class="flex min-h-10 min-w-10 items-center justify-center rounded-md text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a]">
            <iconify-icon icon="mdi:close" width="18" aria-hidden="true"></iconify-icon>
          </button>
        </div>
        <div class="px-4 py-5 sm:p-6">
          <div id="modalLoading" class="py-8 text-center">
            <iconify-icon icon="mdi:loading" class="mb-2 animate-spin text-[#008b7a]" width="28"></iconify-icon>
            <p class="text-xs text-slate-500">Memuat detail import...</p>
          </div>
          <div id="modalError" class="hidden rounded-md border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700"
            role="alert"></div>
          <div id="modalContent" class="hidden space-y-4">
            <div class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
              <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">Nama File</p>
                <p id="detailFileName" class="truncate font-medium text-slate-800"></p>
              </div>
              <div>
                <p class="text-xs font-medium text-slate-500">Total Baris</p>
                <p id="detailTotalRows" class="font-medium text-slate-800"></p>
              </div>
              <div>
                <p class="text-xs font-medium text-slate-500">Berhasil masuk</p>
                <p id="detailSuccessRows" class="font-semibold text-emerald-600"></p>
                <p id="detailSuccessExcelRows" class="hidden break-words text-xs font-medium text-emerald-700"></p>
              </div>
              <div>
                <p class="text-xs font-medium text-slate-500">Gagal</p>
                <p id="detailFailedRows" class="font-semibold text-rose-600"></p>
              </div>
            </div>
            <section aria-labelledby="import-detail-heading">
              <h4 id="import-detail-heading" class="mb-2 text-sm font-medium text-slate-700">Detail Log Import</h4>
              <div id="errorListContainer" class="log-import-scrollbar max-h-48 space-y-3 overflow-y-auto"></div>
            </section>
          </div>
        </div>
        <div class="flex justify-start border-t border-slate-200 px-5 py-3">
          <button type="button" onclick="closeLogDetailModal()"
            class="rounded-md border border-[#8DCFC1] bg-white px-4 py-2 text-sm font-medium text-[#006b5d] transition hover:bg-[#F0FAF7] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a]">
            Tutup
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    const logDetailModal = document.getElementById('logDetailModal');
    document.body.appendChild(logDetailModal);

    async function openLogDetailModal(logId) {
      const modal = logDetailModal;
      const loading = document.getElementById('modalLoading');
      const modalError = document.getElementById('modalError');
      const content = document.getElementById('modalContent');
      const errorContainer = document.getElementById('errorListContainer');

      modal.classList.remove('hidden');
      modal.setAttribute('aria-hidden', 'false');
      document.documentElement.classList.add('overflow-hidden');
      loading.classList.remove('hidden');
      modalError.classList.add('hidden');
      content.classList.add('hidden');
      errorContainer.replaceChildren();

      try {
        const response = await fetch(`/admin/akun/log/${encodeURIComponent(logId)}/detail`, {
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        });
        const res = await response.json();

        if (!response.ok || !res.success || !res.data) {
          throw new Error(res.message || 'Detail import tidak berhasil dimuat.');
        }

        const data = res.data;
        const detailError = Array.isArray(data.detail_error) ? data.detail_error : [];
        const importType = String(data.jenis_input ?? '');
        const isBarangImport = importType === 'barang';
        const fileError = typeof detailError[1] === 'string' ? detailError[1] : '';
        const rowErrors = Array.isArray(detailError[2]) ? detailError[2] : [];
        const successExcelRows = Array.isArray(data.success_excel_rows) ?
          data.success_excel_rows.map(Number).filter(row => Number.isInteger(row) && row > 0) : [];

        document.getElementById('detailFileName').textContent = detailError[0] || data.nama_file ||
          'Tidak diketahui';
        document.getElementById('detailTotalRows').textContent = data.total_baris ?? 0;
        document.getElementById('detailSuccessRows').textContent = data.baris_berhasil ?? 0;
        const successExcelRowsLabel = document.getElementById('detailSuccessExcelRows');
        if (successExcelRows.length > 0) {
          successExcelRowsLabel.textContent = `Baris Excel: ${successExcelRows.join(', ')}`;
          successExcelRowsLabel.classList.remove('hidden');
        } else {
          successExcelRowsLabel.textContent = '';
          successExcelRowsLabel.classList.add('hidden');
        }
        document.getElementById('detailFailedRows').textContent = data.baris_gagal ?? 0;
        const failedCount = Number(data.baris_gagal ?? 0);
        const modalTitleText = document.getElementById('modalTitleText');
        modalTitleText.textContent = isBarangImport ? 'Detail Barang' : 'Detail Akun';

        if (fileError) {
          const fileErrorDiv = document.createElement('div');
          fileErrorDiv.className = 'rounded border-l-2 border-rose-500 bg-rose-50 p-2';

          const fileErrorTitle = document.createElement('p');
          fileErrorTitle.className = 'mb-1 text-[10px] font-semibold text-rose-700';
          fileErrorTitle.textContent = 'Penyebab Import Gagal';

          const fileErrorMessage = document.createElement('p');
          fileErrorMessage.className = 'whitespace-pre-wrap break-words text-xs text-rose-800';
          fileErrorMessage.textContent = fileError;

          fileErrorDiv.append(fileErrorTitle, fileErrorMessage);
          errorContainer.appendChild(fileErrorDiv);
        }

        const fileDiagnostics = importType === 'akun' ? detailError[3] : null;
        if (fileDiagnostics) {
          const diagnosticsDiv = document.createElement('div');
          diagnosticsDiv.className = 'rounded border-l-2 border-amber-500 bg-amber-50 p-2 text-xs text-amber-900';
          const diagnosticsMessage = document.createElement('p');
          const diagnosticsSheetNumber = Number(fileDiagnostics.sheet_number);
          const diagnosticsSheetLabel = diagnosticsSheetNumber > 1 ?
            `Sheet ke-${diagnosticsSheetNumber}. ` :
            '';
          const isBarangWorkbookInAccountImport = importType === 'akun' && fileError.includes('format Data Barang');
          diagnosticsMessage.textContent = isBarangWorkbookInAccountImport ?
            `${diagnosticsSheetLabel}Baris kandidat judul: ${fileDiagnostics.row ?? 'tidak diketahui'}. ` +
            `Kolom terdeteksi: ${Array.isArray(fileDiagnostics.columns) && fileDiagnostics.columns.length ? fileDiagnostics.columns.join(', ') : 'tidak ada'}.` :
            `${diagnosticsSheetLabel}Baris kandidat judul: ${fileDiagnostics.row ?? 'tidak diketahui'}. ` +
            `Kolom terdeteksi: ${Array.isArray(fileDiagnostics.columns) && fileDiagnostics.columns.length ? fileDiagnostics.columns.join(', ') : 'tidak ada'}. ` +
            `Kolom wajib yang belum ditemukan: ${Array.isArray(fileDiagnostics.missing_columns) ? fileDiagnostics.missing_columns.join(', ') || 'tidak ada' : 'username, password'}.`;
          diagnosticsDiv.appendChild(diagnosticsMessage);
          errorContainer.appendChild(diagnosticsDiv);
        }

        if (rowErrors.length > 0) {
          const tableContainer = document.createElement('div');
          tableContainer.className = 'overflow-x-auto rounded-lg border border-[#D8E0DE]';
          const errorTable = document.createElement('table');
          errorTable.className = 'w-full table-fixed divide-y divide-[#D8E0DE] text-left text-xs';
          const tableHead = document.createElement('thead');
          tableHead.className = 'bg-[#F1F4F3]';
          const headerRow = document.createElement('tr');
          ['Baris', 'Kolom', 'Pesan'].forEach((label, index) => {
            const headerCell = document.createElement('th');
            headerCell.scope = 'col';
            const columnWidth = ['w-[18%]', 'w-[22%]', 'w-[60%]'][index];
            headerCell.className = `${columnWidth} px-4 py-3 text-left text-xs font-semibold text-[#145B5D]`;
            headerCell.textContent = label;
            headerRow.appendChild(headerCell);
          });
          tableHead.appendChild(headerRow);
          const tableBody = document.createElement('tbody');
          tableBody.className = 'divide-y divide-[#E2E8E6] bg-white';
          const errorMessages = {
            inconsistent_group: 'Data barang pada baris ini tidak konsisten dengan data yang dikelompokkan sebelumnya.',
            inconsistent_image: 'Gunakan nama file gambar yang sama untuk barang tersebut.',
            duplicate_code: 'Kode barang yang dihasilkan sudah digunakan.',
            duplicate_item: 'Barang dengan data dan lokasi yang sama sudah tercatat; baris dilewati.',
            duplicate_location: 'Kombinasi ruangan, lemari, dan toolbox ini sudah tercatat untuk barang tersebut.'
          };

          rowErrors.forEach(error => {
            const row = document.createElement('tr');
            const rowNumber = Array.isArray(error) ? error[0] : error?.row;
            const rowSheetNumber = !Array.isArray(error) && Number(error?.sheet_number) > 1 ?
              Number(error.sheet_number) :
              null;
            const dataRow = Array.isArray(error) ? null : error?.data_row;
            const rowLabel = rowNumber ? String(rowNumber) : '';
            const excelRowMatch = rowLabel.match(/baris Excel ke-(\d+)/i);
            const column = Array.isArray(error) ? error[2] : error?.column;
            const message = Array.isArray(error) ?
              String(error[1] ?? '') :
              String(error?.message ?? errorMessages[error?.code] ?? 'Periksa kembali data pada baris ini.');
            const displayRowNumber = rowLabel ? (excelRowMatch?.[1] ?? rowLabel) : '—';
            const cellValues = [
              displayRowNumber,
              typeof column === 'string' && column !== '' ? column : '—',
              message.includes('SQLSTATE[') || message.toLowerCase().includes('kesalahan internal') ?
              'Penyimpanan pada baris ini gagal. Periksa kembali data dan lokasi barang; jika tetap gagal, hubungi administrator.' :
              message
            ];

            cellValues.forEach((value, index) => {
              const cell = document.createElement('td');
              cell.className = index === 0 ?
                'break-words px-4 py-3 align-top text-sm text-rose-600' :
                index === 1 ?
                'break-words px-4 py-3 align-top text-sm text-slate-700' :
                'whitespace-pre-wrap break-words px-4 py-3 align-top text-sm text-slate-700';
              // ASVS 1.2.1: Keep spreadsheet-derived values in the text context.
              cell.textContent = value;
              if (index === 0 && rowLabel) {
                const rowDescription = /^\d+$/.test(rowLabel) ? `Baris Excel ke-${rowLabel}` : rowLabel;
                const detailedRowLabel = [
                  rowSheetNumber ? `Sheet ke-${rowSheetNumber}` : null,
                  rowDescription,
                  dataRow ? `Data ke-${dataRow}` : null,
                ].filter(Boolean).join(' · ');
                cell.title = detailedRowLabel;
                cell.setAttribute('aria-label', detailedRowLabel);
              }
              row.appendChild(cell);
            });
            tableBody.appendChild(row);
          });

          errorTable.append(tableHead, tableBody);
          tableContainer.appendChild(errorTable);
          errorContainer.appendChild(tableContainer);
        } else if (failedCount > 0 && !fileError && !fileDiagnostics) {
          const missingDetails = document.createElement('p');
          missingDetails.className = 'rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900';
          missingDetails.textContent =
            'Log import lama ini belum menyimpan rincian kegagalan per baris. Jalankan kembali impor menggunakan format terbaru untuk melihat kolom dan penyebabnya.';
          errorContainer.appendChild(missingDetails);
        } else if (failedCount === 0 && !fileError && !fileDiagnostics) {
          const noFailures = document.createElement('p');
          noFailures.className = 'text-xs text-slate-600';
          noFailures.textContent = 'Tidak ada baris yang gagal pada proses import ini.';
          errorContainer.appendChild(noFailures);
        }

        loading.classList.add('hidden');
        content.classList.remove('hidden');
      } catch (error) {
        console.error('Gagal memuat detail log import:', error);
        loading.classList.add('hidden');
        modalError.textContent = 'Detail import gagal dimuat. Silakan coba lagi.';
        modalError.classList.remove('hidden');
      }
    }

    function closeLogDetailModal() {
      logDetailModal.classList.add('hidden');
      logDetailModal.setAttribute('aria-hidden', 'true');
      document.documentElement.classList.remove('overflow-hidden');
    }

    document.addEventListener('keydown', function(event) {
      if (event.key === "Escape" && !logDetailModal.classList.contains('hidden')) {
        closeLogDetailModal();
      }
    });
  </script>
</x-layout.admin>
