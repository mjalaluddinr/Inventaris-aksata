<x-layout.admin title="Ruangan - InvenTrack" headerTitle="Ruangan"
  headerDescription="Daftar ruangan sebagai acuan lokasi baku.">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <style>
    .ruangan-surface {
      box-sizing: border-box;
      min-height: max(0px, calc(100vh - 10rem));
      margin-top: -2rem;
      background-color: #e8f8f4;
    }

    .ruangan-primary-button {
      background: #00E39A;
      border: 1px solid #00E39A;
      color: #003F38;
    }

    .ruangan-primary-button:hover {
      background: #00CD89;
    }

    .ruangan-modal-backdrop {
      background: linear-gradient(135deg, rgba(7, 59, 86, .84), rgba(2, 6, 23, .76), rgba(6, 78, 72, .78));
      backdrop-filter: blur(9px);
    }

    .ruangan-modal-panel {
      border: 2px solid #08a9d6;
      box-shadow: 0 24px 80px rgba(2, 25, 41, .4);
    }

    .ruangan-card {
      background: white;
      border-radius: 0.75rem;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
      transition: all 0.2s ease;
      border: 1px solid #d3e3df;
    }

    .ruangan-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(0, 177, 156, 0.15);
    }

    .ruangan-form-field {
      width: 100%;
      border: 1px solid #cbd5e1;
      border-radius: 0.375rem;
      background: #fff;
      padding: 0.5rem 0.75rem;
      color: #1e293b;
    }

    .ruangan-toggle {
      position: relative;
      display: inline-flex;
      width: 2.5rem;
      height: 1.4rem;
      flex: none;
      cursor: pointer;
    }

    .ruangan-toggle input {
      position: absolute;
      width: 1px;
      height: 1px;
      opacity: 0;
    }

    .ruangan-toggle-track {
      position: absolute;
      inset: 0;
      border-radius: 9999px;
      background: #cbd5e1;
      transition: background-color 0.2s ease;
    }

    .ruangan-toggle-track::after {
      position: absolute;
      top: 0.2rem;
      left: 0.2rem;
      width: 1rem;
      height: 1rem;
      border-radius: 9999px;
      background: #fff;
      content: "";
      transition: transform 0.2s ease;
    }

    .ruangan-toggle input:checked+.ruangan-toggle-track {
      background: #00b19c;
    }

    .ruangan-toggle input:checked+.ruangan-toggle-track::after {
      transform: translateX(1.1rem);
    }

    @keyframes shake {

      0%,
      100% {
        transform: translateX(0);
      }

      25% {
        transform: translateX(-5px);
      }

      75% {
        transform: translateX(5px);
      }
    }
  </style>

  <div x-data="{
      openModal: @js($errors->any() && in_array(old('ruangan_form'), ['create', 'edit'], true)),
      modalMode: @js(old('ruangan_form') === 'edit' ? 'edit' : 'create'),
      currentRuangan: {},
      deleteModalOpen: false,
      deleteShaking: false,
      feedbackType: @js(session()->has('error') ? 'error' : 'success'),
      feedbackMessage: @js(session('success') ?? session('error')),
      feedbackRuanganName: '',
      feedbackRuanganAction: '',
      pendingDeleteForm: null,
      pendingDeleteNama: '',
      searchQuery: @js($filters['search'] ?? ''),
      resultsUrl: @js(route('admin.ruangan.index')),
      filterRequest: null,
      searchTimer: null,
      previewCount: null,
      filterLoading: false,
      filterError: '',
      formBusy: false,
      csrf: '{{ csrf_token() }}',

      init() {
          if (this.modalMode === 'edit' && this.openModal) {
              this.currentRuangan = {
                  ruangan_id: @js(old('ruangan_id')),
                  kode_ruangan: @js(old('kode_ruangan', '')),
                  nama_ruangan: @js(old('nama_ruangan', '')),
                  keterangan: @js(old('keterangan', '')),
              };
          } else {
              this.currentRuangan = {
                  kode_ruangan: '',
                  nama_ruangan: '',
                  keterangan: ''
              };
          }
          if (this.feedbackMessage) this.notifyFeedback();
      },
      notifyFeedback() {
          const message = this.feedbackRuanganName
              ? [
                  { text: 'Ruangan ' },
                  { text: this.feedbackRuanganName, bold: true },
                  { text: ` berhasil ${this.feedbackRuanganAction}.` },
              ]
              : this.feedbackMessage;
          window.showToast(message, this.feedbackType);
      },

      createRuangan() {
          this.modalMode = 'create';
          this.currentRuangan = {
              kode_ruangan: '',
              nama_ruangan: '',
              keterangan: ''
          };
          this.openModal = true;
      },
      closeAccountModal() { this.openModal = false; },

      editRuangan(ruangan) {
          this.modalMode = 'edit';
          this.currentRuangan = {
              ruangan_id: ruangan.ruangan_id,
              kode_ruangan: ruangan.kode_ruangan,
              nama_ruangan: ruangan.nama_ruangan,
              keterangan: ruangan.keterangan || ''
          };
          this.openModal = true;
      },

      async filterRuangan(url = null) {
          window.clearTimeout(this.searchTimer);
          this.searchTimer = null;
          if (this.filterRequest) this.filterRequest.abort();
          const request = new AbortController();
          this.filterRequest = request;
          this.filterLoading = true;
          this.filterError = '';

          const requestUrl = new URL(url || this.resultsUrl, window.location.href);
          if (!url) {
              requestUrl.search = new URLSearchParams({ search: this.searchQuery.trim() }).toString();
          }

          try {
              const response = await fetch(requestUrl, {
                  headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                  signal: request.signal,
              });
              if (!response.ok || response.redirected) throw new Error('Daftar ruangan tidak dapat dimuat.');

              const fragment = await response.text();
              this.$refs.ruanganResults.innerHTML = fragment;
              this.previewCount = null;
              this.updateRuanganCount();
              window.history.replaceState({}, '', requestUrl);
          } catch (error) {
              if (error.name !== 'AbortError') {
                  this.filterError = error.message || 'Daftar ruangan tidak dapat dimuat.';
                  this.$refs.ruanganResults.querySelectorAll('[data-searchable]').forEach(card => card.hidden = false);
                  this.previewCount = null;
                  this.updateRuanganCount();
              }
          } finally {
              if (this.filterRequest === request) {
                  this.filterLoading = false;
                  this.filterRequest = null;
              }
          }
      },
      searchRuangan() {
          const query = this.searchQuery.trim().toLocaleLowerCase();
          const cards = Array.from(this.$refs.ruanganResults.querySelectorAll('[data-searchable]'));
          cards.forEach(card => {
              card.hidden = !(card.dataset.searchable || '').includes(query);
          });
          this.previewCount = cards.filter(card => !card.hidden).length;
          this.updateRuanganCount();
          window.clearTimeout(this.searchTimer);
          this.searchTimer = window.setTimeout(() => {
              this.searchTimer = null;
              this.filterRuangan();
          }, 100);
      },
      updateRuanganCount() {
          const count = this.$refs.ruanganResults.querySelector('[data-ruangan-list-count]');
          if (!count) return;

          count.textContent = this.previewCount === null
              ? `Menampilkan ${count.dataset.pageCount} dari ${count.dataset.totalCount} ruangan`
              : `Menampilkan ${this.previewCount} hasil sementara`;
      },
      handleRuanganPagination(event) {
          const target = event.target instanceof Element ? event.target : null;
          const editButton = target?.closest('[data-ruangan]');
          if (editButton && this.$refs.ruanganResults.contains(editButton)) {
              this.editRuangan(JSON.parse(editButton.dataset.ruangan));
              return;
          }

          const link = target?.closest('a');
          if (!link || !this.$refs.ruanganResults.contains(link)) return;
          if (!link.closest('[data-room-pagination]')) return;
          event.preventDefault();
          this.filterRuangan(link.href);
      },
      handleRuanganDelete(event) {
          const form = event.target instanceof HTMLFormElement ? event.target : null;
          if (!form || !form.matches('[data-ruangan-delete-form]')) return;
          this.requestDelete(form);
      },

      async submitRuangan(event) { await this.sendCrudRequest(event.target); },
      async sendCrudRequest(form) {
          this.formBusy = true;
          this.feedbackRuanganName = '';
          this.feedbackRuanganAction = '';
          try {
              const formData = new FormData(form);
              const isDelete = formData.get('_method') === 'DELETE';
              const action = isDelete
                  ? 'dihapus'
                  : formData.get('ruangan_form') === 'edit' ? 'diperbarui' : 'ditambahkan';
              const ruanganName = isDelete
                  ? this.pendingDeleteNama
                  : String(formData.get('nama_ruangan') || '').trim();
              const response = await fetch(form.action, {
                  method: form.method === 'DELETE' ? 'DELETE' : 'POST',
                  body: formData,
                  headers: { 'Accept': 'text/html', 'X-CSRF-TOKEN': this.csrf }
              });
              const html = await response.text();
              const responseDocument = new DOMParser().parseFromString(html, 'text/html');
              const validationMessage = responseDocument.querySelector('[data-ruangan-validation]')?.dataset.ruanganValidation;
              const successMessage = responseDocument.querySelector('[data-ruangan-success]')?.dataset.ruanganSuccess;
              const errorMessage = responseDocument.querySelector('[data-ruangan-error]')?.dataset.ruanganError;

              if (validationMessage) {
                  this.openModal = false;
                  this.feedbackType = 'error';
                  this.feedbackMessage = validationMessage;
                  this.notifyFeedback();
                  return false;
              }
              if (!response.ok) { throw new Error('Permintaan tidak berhasil.'); }
              if (errorMessage) {
                  this.openModal = false;
                  this.feedbackType = 'error';
                  this.feedbackMessage = errorMessage;
                  this.notifyFeedback();
                  return false;
              }
              if (!successMessage) { throw new Error('Server tidak mengirim konfirmasi penyimpanan.'); }

              this.openModal = false;
              this.feedbackRuanganName = ruanganName;
              this.feedbackRuanganAction = action;
              this.feedbackType = 'success';
              this.feedbackMessage = successMessage;
              this.notifyFeedback();
              await this.filterRuangan();
              return true;
          } catch (error) {
              this.openModal = false;
              this.feedbackType = 'error';
              this.feedbackMessage = error.message || 'Terjadi kesalahan saat menyimpan.';
              this.notifyFeedback();
              return false;
          } finally { this.formBusy = false; }
      },

      requestDelete(form) {
          this.pendingDeleteForm = form;
          this.pendingDeleteNama = form.dataset.nama;
          this.deleteModalOpen = true;
      },
      cancelDelete() {
          this.deleteModalOpen = false;
          this.pendingDeleteForm = null;
          this.pendingDeleteNama = '';
          this.deleteShaking = false;
      },
      shakeDelete() {
          this.deleteShaking = false;
          window.setTimeout(() => this.deleteShaking = true, 10);
          window.setTimeout(() => this.deleteShaking = false, 460);
      },
      handleEscape(event) {
          if (this.deleteModalOpen) {
              event.preventDefault();
              this.shakeDelete();
              return;
          }
          this.openModal = false;
      },
      async submitDelete() {
          if (!this.pendingDeleteForm) return;
          try {
              if (await this.sendCrudRequest(this.pendingDeleteForm)) this.cancelDelete();
          } catch (error) {
              this.feedbackType = 'error';
              this.feedbackMessage = error.message || 'Terjadi kesalahan saat menghapus ruangan.';
              this.notifyFeedback();
          }
      }
  }" @keydown.escape.window="handleEscape($event)"
    class="ruangan-surface relative -mx-8 -mb-8 min-h-full bg-[#E8F8F4]">

    <div class="p-4 sm:p-8">
      <div class="hidden" data-ruangan-validation="{{ $errors->first() }}"
        data-ruangan-success="{{ session('success') }}" data-ruangan-error="{{ session('error') }}"></div>

      <div class="ruangan-toolbar mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        @if(auth()->user()?->canManageInventory())
        <div class="flex flex-wrap gap-2">
          <button type="button" @click="createRuangan()"
            class="ruangan-primary-button inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-[#00E39A] focus:ring-offset-2">
            <span class="text-base font-bold leading-none" aria-hidden="true">+</span>
            Tambah Ruangan
          </button>
        </div>
        @endif
        <label class="ruangan-search relative block w-full sm:ml-auto sm:w-72">
          <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center"><iconify-icon icon="mdi:magnify"
              width="17" class="block text-slate-400"></iconify-icon></span>
          <input type="search" name="search" x-model="searchQuery" @input="searchRuangan()"
            maxlength="100" placeholder="Cari Ruangan..."
            class="w-full rounded-lg border border-slate-300 bg-transparent py-2 pl-9 pr-3 text-sm leading-5 text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
        </label>
      </div>

      <div x-cloak x-show="filterError" class="mb-3 flex items-center justify-between rounded-lg border border-rose-200 bg-white px-4 py-3 text-sm text-rose-800" role="alert">
        <span x-text="filterError"></span>
        <button type="button" @click="filterRuangan()" class="font-semibold underline focus:outline-none focus:ring-2 focus:ring-rose-400">
          Coba lagi
        </button>
      </div>

      <div x-ref="ruanganResults" @click="handleRuanganPagination($event)"
        @submit.prevent="handleRuanganDelete($event)" :aria-busy="filterLoading.toString()">
        @fragment('ruangan-results')
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($ruangans as $ruangan)
          <div data-ruangan-card data-searchable="{{ strtolower($ruangan->kode_ruangan . ' ' . $ruangan->nama_ruangan) }}"
            class="ruangan-card p-5">
            <a href="{{ route('admin.ruangan.show', $ruangan->ruangan_id) }}"
              aria-label="Buka detail {{ $ruangan->nama_ruangan }}"
              class="group/room block rounded-lg text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#00785F] focus-visible:ring-offset-2">
              <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                  <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#e6f4f0] text-[#00785F] transition duration-200 group-hover/room:scale-105 group-hover/room:bg-[#00785F] group-hover/room:text-white">
                      <iconify-icon icon="mdi:door-open" width="28" aria-hidden="true"></iconify-icon>
                  </span>
                  <span class="min-w-0 pt-1">
                    <span class="block truncate text-base font-semibold transition-colors group-hover/room:text-[#00785F]">{{ $ruangan->nama_ruangan }}</span>
                    <span class="mt-1 block text-xs text-slate-500">{{ $ruangan->kode_ruangan }}</span>
                  </span>
                </div>
                <iconify-icon icon="mdi:arrow-right" width="18"
                  class="mt-1 shrink-0 text-slate-300 transition group-hover/room:-translate-y-0.5 group-hover/room:translate-x-0.5 group-hover/room:text-[#00785F]"
                  aria-hidden="true"></iconify-icon>
              </div>

              <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4 text-sm">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#e6f4f0] text-[#00785F]">
                  <iconify-icon icon="mdi:bookshelf" width="20" aria-hidden="true"></iconify-icon>
                </span>
                <span class="font-semibold text-[#00785F]">{{ $ruangan->lemaris_count }} lemari</span>
                @if ($ruangan->keterangan)
                  <span class="ml-auto line-clamp-1 max-w-[55%] text-right text-xs text-slate-500">
                    {{ $ruangan->keterangan }}
                  </span>
                @endif
              </div>
            </a>

            @if(auth()->user()?->canManageInventory())
            <div class="mt-4 flex justify-end gap-2 border-t border-slate-100 pt-3">
              <button type="button"
                data-ruangan="{{ json_encode([
                    'ruangan_id' => $ruangan->ruangan_id,
                    'kode_ruangan' => $ruangan->kode_ruangan,
                    'nama_ruangan' => $ruangan->nama_ruangan,
                    'keterangan' => $ruangan->keterangan,
                ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                aria-label="Edit {{ $ruangan->nama_ruangan }}" title="Edit ruangan"
                class="group/action inline-flex h-10 w-10 shrink-0 flex-row items-center justify-start gap-0 overflow-hidden whitespace-nowrap rounded-xl border-2 border-[#00bfa5] bg-[#d6f7ed] px-2 text-[#006859] transition-[width,gap,background-color] duration-200 ease-out hover:w-24 hover:gap-2 hover:bg-[#c5f1e4] focus-visible:w-24 focus-visible:gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2">
                <iconify-icon icon="boxicons:edit-alt-filled" width="20" aria-hidden="true"></iconify-icon>
                <span aria-hidden="true"
                  class="max-w-0 overflow-hidden whitespace-nowrap text-xs font-semibold opacity-0 transition-[max-width,opacity] duration-200 group-hover/action:max-w-12 group-hover/action:opacity-100 group-focus-within/action:max-w-12 group-focus-within/action:opacity-100">Edit</span>
              </button>
              <form action="{{ route('admin.ruangan.destroy', $ruangan->ruangan_id) }}" method="POST"
                data-ruangan-delete-form data-nama="{{ $ruangan->nama_ruangan }}">
                @csrf @method('DELETE')
                <button type="submit"
                  aria-label="Hapus {{ $ruangan->nama_ruangan }}" title="Hapus ruangan"
                  class="group/action inline-flex h-10 w-10 shrink-0 flex-row items-center justify-start gap-0 overflow-hidden whitespace-nowrap rounded-xl border-2 border-[#e11d48] bg-[#fce4e6] px-2 text-[#be123c] transition-[width,gap,background-color] duration-200 ease-out hover:w-24 hover:gap-2 hover:bg-[#fecdd3] focus-visible:w-24 focus-visible:gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#e11d48] focus-visible:ring-offset-2">
                  <iconify-icon icon="bxs:trash" width="20" aria-hidden="true"></iconify-icon>
                  <span aria-hidden="true"
                    class="max-w-0 overflow-hidden whitespace-nowrap text-xs font-semibold opacity-0 transition-[max-width,opacity] duration-200 group-hover/action:max-w-12 group-hover/action:opacity-100 group-focus-within/action:max-w-12 group-focus-within/action:opacity-100">Hapus</span>
                </button>
              </form>
            </div>
            @endif
          </div>
        @empty
          <div class="col-span-full flex flex-col items-center justify-center py-12 text-center">
            @if (filled($filters['search'] ?? null))
              {{-- ASVS V1.2.1: Blade-escape the search keyword in its HTML text context. --}}
              <iconify-icon icon="mdi:office-building-outline" class="mb-2 text-slate-300" width="42"
                aria-hidden="true"></iconify-icon>
              <p class="text-sm font-semibold text-slate-700">
                Tidak ada ruangan yang cocok dengan kata kunci
                <strong class="font-bold text-slate-900">"{{ $filters['search'] }}"</strong>.
              </p>
            @else
              <iconify-icon icon="mdi:office-building-outline" class="mb-2 text-slate-300" width="48"></iconify-icon>
              <p class="text-sm font-medium text-slate-600">Belum ada ruangan yang terdaftar.</p>
            @endif
          </div>
        @endforelse
      </div>

      <div data-ruangan-list-footer
        class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p data-ruangan-list-count data-page-count="{{ $ruangans->count() }}" data-total-count="{{ $ruangans->total() }}"
          class="text-xs text-slate-500">
          Menampilkan {{ $ruangans->count() }} dari {{ $ruangans->total() }} ruangan
        </p>
        <x-pagination :paginator="$ruangans" label="Navigasi halaman ruangan"
          nav-attribute="data-room-pagination" />
      </div>
        @endfragment
      </div>
    </div>

    @if(auth()->user()?->canManageInventory())
    <template x-teleport="body">
    {{-- MODAL: Tambah / Edit Ruangan --}}
    <div x-show="openModal" x-transition.opacity style="display: none; z-index: 80;"
      class="fixed inset-0 z-[80] flex items-center justify-center overflow-y-auto p-4 sm:p-6" role="dialog"
      aria-modal="true">
      <div class="ruangan-modal-backdrop absolute inset-0" @click="closeAccountModal()"></div>
      <div x-show="openModal" x-transition
        class="ruangan-modal-panel relative z-10 my-auto w-full max-w-lg overflow-hidden rounded-xl border-2 border-[#08A9D6] bg-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]">
        <form
          :action="modalMode === 'create' ? '{{ route('admin.ruangan.store') }}' :
              '{{ route('admin.ruangan.update', '__ID__') }}'
              .replace('__ID__', currentRuangan.ruangan_id)"
          method="POST" @submit.prevent="submitRuangan($event)">
          @csrf
          <input type="hidden" name="ruangan_form" :value="modalMode">
          <template x-if="modalMode === 'edit'">
            <div><input type="hidden" name="_method" value="PUT"><input type="hidden" name="ruangan_id"
                :value="currentRuangan.ruangan_id"></div>
          </template>

          <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div class="flex items-center gap-2">
              <span x-show="modalMode === 'create'" class="text-base font-bold leading-none text-slate-900"
                aria-hidden="true">+</span>
              <span x-show="modalMode !== 'create'"
                class="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
                <iconify-icon icon="mdi:office-building-outline" width="22" aria-hidden="true"></iconify-icon>
              </span>
              <h2 class="text-base font-semibold text-slate-900"
                x-text="modalMode === 'create' ? 'Tambah Ruangan' : 'Edit Ruangan'"></h2>
            </div>
            <button type="button" @click="closeAccountModal()"
              class="rounded-md p-1 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"><iconify-icon
                icon="mdi:close" width="20"></iconify-icon></button>
          </div>

          <div class="px-5 py-4 space-y-4">
            <div>
              <label for="ruangan-code" class="mb-1 block text-xs font-medium text-slate-700">Kode Ruangan <span
                  class="ml-1 text-rose-500" aria-hidden="true">*</span></label>
              <input id="ruangan-code" type="text" name="kode_ruangan" x-model="currentRuangan.kode_ruangan"
                required maxlength="20" placeholder="Contoh: F1.3"
                class="ruangan-form-field block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
            </div>
            <div>
              <label for="ruangan-name" class="mb-1 block text-xs font-medium text-slate-700">Nama Ruangan <span
                  class="ml-1 text-rose-500" aria-hidden="true">*</span></label>
              <input id="ruangan-name" type="text" name="nama_ruangan" x-model="currentRuangan.nama_ruangan" required
                maxlength="100" placeholder="Contoh: Lab RPL D"
                class="ruangan-form-field block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-slate-700">Keterangan</label>
              <textarea name="keterangan" x-model="currentRuangan.keterangan" rows="3" maxlength="255"
                placeholder="Opsional"
                class="ruangan-form-field block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20"></textarea>
            </div>
          </div>

          <div class="ruangan-modal-footer flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
            <button type="button" @click="closeAccountModal()"
              class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-400">Batal              </button>
              <button type="submit" :disabled="formBusy" :aria-busy="formBusy.toString()"
                class="admin-submit-button ruangan-primary-button inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-[#00E39A] focus:ring-offset-2">
              <iconify-icon x-show="formBusy" icon="mdi:loading" class="animate-spin text-lg" aria-hidden="true"></iconify-icon>
              <iconify-icon x-show="!formBusy && modalMode !== 'create'"
                icon="mdi:content-save-edit-outline" width="18" aria-hidden="true"></iconify-icon>
              <span x-show="!formBusy" x-text="modalMode === 'create' ? 'Simpan Ruangan' : 'Simpan Perubahan'"></span>
              <span x-show="formBusy">Menyimpan...</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    </template>

    <template x-teleport="body">
    {{-- MODAL: Konfirmasi Hapus --}}
    <div x-show="deleteModalOpen" x-transition.opacity style="display: none; z-index: 100;"
      class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto p-4 sm:p-6" role="dialog"
      aria-modal="true">
      <div class="ruangan-modal-backdrop absolute inset-0" @click="if (!formBusy) cancelDelete()"></div>
      <div x-show="deleteModalOpen" x-transition :class="deleteShaking ? 'animate-[shake_0.4s_ease-in-out]' : ''"
        class="ruangan-modal-panel relative z-10 my-auto w-full max-w-md overflow-hidden rounded-xl border-2 border-rose-300 bg-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]">

        <div class="p-6 text-center">
          <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-rose-100">
            <iconify-icon icon="mdi:alert-circle" class="text-rose-600" width="28"></iconify-icon>
          </div>
          <h3 class="text-lg font-semibold text-slate-900">Hapus Ruangan?</h3>
          <p class="mt-2 text-sm text-slate-600">
            Apakah Anda yakin ingin menghapus ruangan
            <span class="font-bold text-slate-800" x-text="pendingDeleteNama"></span> dari daftar ruangan?
          </p>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
          <button type="button" @click="cancelDelete()" :disabled="formBusy"
            class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-400">Batal</button>
          <button type="button" @click="submitDelete()" :disabled="formBusy" :aria-busy="formBusy.toString()"
            class="inline-flex min-w-28 items-center justify-center gap-2 rounded-md border border-rose-300 bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70">
            <iconify-icon x-show="formBusy" icon="mdi:loading" class="animate-spin" width="18"
              aria-hidden="true"></iconify-icon>
            <iconify-icon x-show="!formBusy" icon="bxs:trash" class="text-lg" aria-hidden="true"></iconify-icon>
            <span x-show="!formBusy">Ya, Hapus</span>
            <span x-show="formBusy">Menghapus...</span>
          </button>
        </div>
      </div>
    </div>
    </template>
    @endif

  </div>
</x-layout.admin>
