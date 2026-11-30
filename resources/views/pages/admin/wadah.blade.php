<x-layout.admin title="Toolbox - InvenTrack" headerTitle="Data Toolbox"
  headerDescription="Kelola toolbox penyimpanan dan penempatan stok barang.">
  <div x-data="{
      searchQuery: @js($filters['search'] ?? ''),
      resultsUrl: @js(route('admin.toolbox.index')),
      searchTimer: null,
      filterRequest: null,
      filterLoading: false,
      filterError: '',
      createUrl: @js(route('admin.toolbox.store')),
      updateUrlTemplate: @js(route('admin.toolbox.update', ['toolbox' => '__TOOLBOX__'])),
      modalOpen: @js($errors->any() && in_array(old('toolbox_form'), ['create', 'edit'], true)),
      modalMode: @js(old('toolbox_form') === 'edit' ? 'edit' : 'create'),
      formBusy: false,
      currentToolbox: {
          toolbox_id: @js(old('toolbox_id', '')),
          kode_toolbox: @js(old('kode_toolbox', '')),
          nama_toolbox: @js(old('nama_toolbox', '')),
          keterangan: @js(old('keterangan', ''))
      },
      deleteModalOpen: false,
      deleteBusy: false,
      deleteAction: '',
      pendingDeleteId: '',
      pendingDeleteName: '',
      feedbackMessage: @js(session('success') ?? session('error')),
      feedbackType: @js(session()->has('error') ? 'error' : 'success'),
      init() {
          if (this.modalMode === 'edit' && this.currentToolbox.toolbox_id) {
              this.formAction = this.updateUrl(this.currentToolbox.toolbox_id);
          } else {
              this.formAction = this.createUrl;
          }
          if (this.feedbackMessage) window.showToast(this.feedbackMessage, this.feedbackType);
      },
      formAction: '',
      updateUrl(id) {
          return this.updateUrlTemplate.replace('__TOOLBOX__', encodeURIComponent(id));
      },
      async filterToolboxes(url = null) {
          window.clearTimeout(this.searchTimer);
          this.searchTimer = null;
          if (this.filterRequest) this.filterRequest.abort();
  
          const request = new AbortController();
          this.filterRequest = request;
          this.filterLoading = true;
          this.filterError = '';
          const requestUrl = new URL(url || this.resultsUrl, window.location.href);
  
          if (!url) {
              requestUrl.search = new URLSearchParams({
                  search: this.searchQuery.trim(),
              }).toString();
          }
  
          try {
              const response = await fetch(requestUrl, {
                  headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                  signal: request.signal,
              });
              if (!response.ok || response.redirected) throw new Error('Daftar toolbox tidak dapat dimuat.');
  
              this.$refs.toolboxResults.innerHTML = await response.text();
              window.history.replaceState({}, '', requestUrl);
          } catch (error) {
              if (error.name !== 'AbortError') {
                  this.filterError = error.message || 'Daftar toolbox tidak dapat dimuat.';
                  this.$refs.toolboxResults.querySelectorAll('[data-toolbox-row]').forEach((row) => {
                      row.hidden = false;
                  });
              }
          } finally {
              if (this.filterRequest === request) {
                  this.filterLoading = false;
                  this.filterRequest = null;
              }
          }
      },
      async submitToolboxForm(event) {
          event.preventDefault();
          if (this.formBusy) return;
  
          const form = event.currentTarget;
          this.formBusy = true;
  
          try {
              const response = await fetch(form.action, {
                  method: 'POST',
                  headers: {
                      'X-Requested-With': 'XMLHttpRequest',
                      'Accept': 'application/json',
                  },
                  body: new FormData(form),
              });
              const result = await response.json().catch(() => null);
  
              if (!response.ok || response.redirected) {
                  const validationError = result?.errors ?
                      Object.values(result.errors).flat().find((message) => typeof message === 'string') :
                      null;
                  window.showToast(
                      validationError || result?.message || 'Toolbox gagal disimpan. Coba lagi.',
                      'error'
                  );
                  return;
              }
  
              this.modalOpen = false;
              window.showToast(result?.message || 'Toolbox berhasil disimpan.', 'success');
              await this.filterToolboxes();
          } catch (error) {
              window.showToast(error.message || 'Toolbox gagal disimpan. Periksa koneksi lalu coba lagi.', 'error');
          } finally {
              this.formBusy = false;
          }
      },
      async deleteToolbox(event) {
          event.preventDefault();
          if (this.deleteBusy) return;
  
          const form = event.currentTarget;
          const deletedRow = Array.from(this.$refs.toolboxResults.querySelectorAll('[data-toolbox-row]'))
              .find((row) => JSON.parse(row.querySelector('[data-toolbox-delete]')?.dataset.toolboxDelete || '{}')
                  .toolbox_id === this.pendingDeleteId);
          const currentUrl = new URL(window.location.href);
          this.deleteBusy = true;
  
          try {
              const response = await fetch(form.action, {
                  method: 'POST',
                  headers: {
                      'X-Requested-With': 'XMLHttpRequest',
                      'Accept': 'application/json',
                  },
                  body: new FormData(form),
              });
              const result = await response.json().catch(() => null);
  
              if (response.redirected || response.status === 401 || response.status === 419) {
                  throw new Error('Sesi atau token keamanan tidak valid. Muat ulang halaman sebelum mencoba lagi.');
              }
  
              if (!response.ok) {
                  throw new Error(result?.message || 'Toolbox gagal dihapus. Coba lagi.');
              }
  
              this.deleteModalOpen = false;
              this.deleteAction = '';
              this.pendingDeleteId = '';
              this.pendingDeleteName = '';
              window.showToast(result?.message || 'Toolbox berhasil dihapus.', 'success');
  
              if (deletedRow && this.$refs.toolboxResults.querySelectorAll('[data-toolbox-row]').length === 1) {
                  const currentPage = Number(currentUrl.searchParams.get('page') || 1);
                  if (currentPage > 1) currentUrl.searchParams.set('page', String(currentPage - 1));
              }
              await this.filterToolboxes(currentUrl.href);
          } catch (error) {
              window.showToast(error.message || 'Toolbox gagal dihapus. Periksa koneksi lalu coba lagi.', 'error');
          } finally {
              this.deleteBusy = false;
          }
      },
      searchToolboxes() {
          const searchTerms = this.searchQuery.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
          this.$refs.toolboxResults.querySelectorAll('[data-toolbox-row]').forEach((row) => {
              const searchable = (row.dataset.searchable || '').toLocaleLowerCase();
              row.hidden = !searchTerms.every((term) => searchable.includes(term));
          });
          window.clearTimeout(this.searchTimer);
          this.searchTimer = window.setTimeout(() => this.filterToolboxes(), 100);
      },
      handleToolboxResultsClick(event) {
          const target = event.target instanceof Element ? event.target : null;
          const editButton = target?.closest('[data-toolbox-edit]');
          if (editButton && this.$refs.toolboxResults.contains(editButton)) {
              this.editToolbox(JSON.parse(editButton.dataset.toolboxEdit));
              return;
          }
  
          const deleteButton = target?.closest('[data-toolbox-delete]');
          if (deleteButton && this.$refs.toolboxResults.contains(deleteButton)) {
              this.confirmDelete(JSON.parse(deleteButton.dataset.toolboxDelete));
              return;
          }
  
          const link = target?.closest('a[data-toolbox-pagination]');
          if (!link || !this.$refs.toolboxResults.contains(link)) return;
          event.preventDefault();
          this.filterToolboxes(link.href);
      },
      createToolbox() {
          this.modalMode = 'create';
          this.currentToolbox = { toolbox_id: '', kode_toolbox: '', nama_toolbox: '', keterangan: '' };
          this.formAction = this.createUrl;
          this.modalOpen = true;
      },
      editToolbox(toolbox) {
          this.modalMode = 'edit';
          this.currentToolbox = { ...toolbox, keterangan: toolbox.keterangan || '' };
          this.formAction = this.updateUrl(toolbox.toolbox_id);
          this.modalOpen = true;
      },
      confirmDelete(toolbox) {
          this.deleteAction = this.updateUrl(toolbox.toolbox_id);
          this.pendingDeleteId = toolbox.toolbox_id;
          this.pendingDeleteName = toolbox.nama_toolbox;
          this.deleteModalOpen = true;
      },
      cancelDelete() {
          if (this.deleteBusy) return;
          this.deleteModalOpen = false;
          this.deleteAction = '';
          this.pendingDeleteId = '';
          this.pendingDeleteName = '';
      }
  }" class="relative -mx-8 -mt-8 -mb-8 min-h-[calc(100vh-10rem)] bg-[#E8F8F4] p-4 sm:p-8">
    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      @if (auth()->user()?->canManageInventory())
        <button type="button" @click="createToolbox()"
          class="admin-primary-action inline-flex min-h-10 items-center justify-center gap-2 self-start rounded-lg px-4 py-2 text-sm font-semibold shadow-sm transition">
          <span class="text-base font-bold leading-none" aria-hidden="true">+</span>
          Tambah Toolbox
        </button>
      @endif
      <label class="relative block w-full sm:ml-auto sm:w-72">
        <span class="sr-only">Cari toolbox</span>
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
          <iconify-icon icon="mdi:magnify" width="17" aria-hidden="true"></iconify-icon>
        </span>
        <input type="search" name="search" x-model="searchQuery" @input="searchToolboxes()" maxlength="100"
          placeholder="Cari toolbox..." :aria-busy="filterLoading.toString()"
          class="w-full rounded-lg border border-slate-300 bg-transparent py-2 pl-9 pr-3 text-sm leading-5 text-slate-800 placeholder:text-slate-400 focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
      </label>
    </div>

    <div x-cloak x-show="filterError"
      class="mb-3 flex items-center justify-between rounded-lg border border-rose-200 bg-white px-4 py-3 text-sm text-rose-800"
      role="alert">
      <span x-text="filterError"></span>
      <button type="button" @click="filterToolboxes()"
        class="font-semibold underline focus:outline-none focus:ring-2 focus:ring-rose-400">Coba lagi</button>
    </div>

    <div x-ref="toolboxResults" @click="handleToolboxResultsClick($event)" :aria-busy="filterLoading.toString()">
      @fragment('toolbox-results')
        <div class="overflow-hidden rounded-xl border border-[#D3E3DF] bg-white shadow-sm">
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE9E6]">
              <thead class="bg-[#F1F8F6]">
                <tr>
                  <th scope="col" class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-slate-600">Kode
                    toolbox</th>
                  <th scope="col" class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-slate-600">Nama
                    toolbox</th>
                  <th scope="col" class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-slate-600">
                    Keterangan</th>
                  <th scope="col" class="px-4 py-3 text-center text-xs font-semibold tracking-wide text-slate-600">
                    Jumlah Barang Di Dalam Toolbox</th>
                  @if (auth()->user()?->canManageInventory())
                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold tracking-wide text-slate-600">
                      Aksi</th>
                  @endif
                </tr>
              </thead>
              <tbody class="divide-y divide-[#E7EFED] bg-white">
                @forelse ($toolboxes as $toolbox)
                  <tr data-toolbox-row data-toolbox-id="{{ $toolbox->toolbox_id }}"
                    data-searchable="{{ mb_strtolower(trim($toolbox->kode_toolbox . ' ' . $toolbox->nama_toolbox . ' ' . ($toolbox->keterangan ?? ''))) }}"
                    class="transition hover:bg-emerald-50/50">
                    <td class="whitespace-nowrap px-4 py-3 text-sm font-semibold text-slate-700">
                      {{ $toolbox->kode_toolbox }}</td>
                    <td class="px-4 py-3 text-sm font-medium text-slate-900">{{ $toolbox->nama_toolbox }}</td>
                    <td class="max-w-sm px-4 py-3 text-sm text-slate-600">{{ $toolbox->keterangan ?: '-' }}</td>
                    <td class="px-4 py-3 text-center text-sm text-slate-700">
                      {{ number_format((int) $toolbox->jumlah_stok_barang, 0, ',', '.') }}</td>
                    @if (auth()->user()?->canManageInventory())
                      <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="flex justify-end gap-2">
                          {{-- ASVS V1.2.1/V1.2.3: Escape JSON for both HTML attribute and JavaScript contexts. --}}
                          <button type="button"
                            data-toolbox-edit="{{ json_encode(
                                [
                                    'toolbox_id' => $toolbox->toolbox_id,
                                    'kode_toolbox' => $toolbox->kode_toolbox,
                                    'nama_toolbox' => $toolbox->nama_toolbox,
                                    'keterangan' => $toolbox->keterangan,
                                ],
                                JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG,
                            ) }}"
                            aria-label="Edit {{ $toolbox->nama_toolbox }}" title="Edit toolbox"
                            class="group/action inline-flex h-10 w-10 shrink-0 flex-row items-center justify-start gap-0 overflow-hidden whitespace-nowrap rounded-xl border-2 border-[#00bfa5] bg-[#d6f7ed] px-2 text-[#006859] transition-[width,gap,background-color] duration-200 ease-out hover:w-24 hover:gap-2 hover:bg-[#c5f1e4] focus-visible:w-24 focus-visible:gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2">
                            <iconify-icon icon="boxicons:edit-alt-filled" width="20"
                              aria-hidden="true"></iconify-icon>
                            <span aria-hidden="true"
                              class="max-w-0 overflow-hidden whitespace-nowrap text-xs font-semibold opacity-0 transition-[max-width,opacity] duration-200 group-hover/action:max-w-12 group-hover/action:opacity-100 group-focus-within/action:max-w-12 group-focus-within/action:opacity-100">Edit</span>
                          </button>
                          <button type="button"
                            data-toolbox-delete="{{ json_encode(
                                [
                                    'toolbox_id' => $toolbox->toolbox_id,
                                    'nama_toolbox' => $toolbox->nama_toolbox,
                                ],
                                JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG,
                            ) }}"
                            aria-label="Hapus {{ $toolbox->nama_toolbox }}" title="Hapus toolbox"
                            class="group/action inline-flex h-10 w-10 shrink-0 flex-row items-center justify-start gap-0 overflow-hidden whitespace-nowrap rounded-xl border-2 border-[#e11d48] bg-[#fce4e6] px-2 text-[#be123c] transition-[width,gap,background-color] duration-200 ease-out hover:w-24 hover:gap-2 hover:bg-[#fecdd3] focus-visible:w-24 focus-visible:gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#e11d48] focus-visible:ring-offset-2">
                            <iconify-icon icon="bxs:trash" width="20" aria-hidden="true"></iconify-icon>
                            <span aria-hidden="true"
                              class="max-w-0 overflow-hidden whitespace-nowrap text-xs font-semibold opacity-0 transition-[max-width,opacity] duration-200 group-hover/action:max-w-12 group-hover/action:opacity-100 group-focus-within/action:max-w-12 group-focus-within/action:opacity-100">Hapus</span>
                          </button>
                        </div>
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ auth()->user()?->canManageInventory() ? 5 : 4 }}" class="px-6 py-12 text-center">
                      <iconify-icon icon="mdi:archive-search-outline" class="mb-2 text-slate-300" width="42"
                        aria-hidden="true"></iconify-icon>
                      <p class="text-sm font-medium text-slate-600">
                        @if (filled($filters['search'] ?? null))
                          Tidak ada toolbox yang cocok dengan kata kunci
                          <strong class="font-bold text-slate-900">"{{ $filters['search'] }}"</strong>.
                        @else
                          Belum ada toolbox yang terdaftar.
                        @endif
                      </p>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div
            class="flex flex-col gap-3 border-t border-[#E2ECE9] bg-[#F7FBFA] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">Menampilkan
              {{ $toolboxes->firstItem() ?? 0 }}-{{ $toolboxes->lastItem() ?? 0 }} dari {{ $toolboxes->total() }}
              toolbox
            </p>
            <x-pagination :paginator="$toolboxes" label="Navigasi halaman toolbox" link-attribute="data-toolbox-pagination" />
          </div>
        </div>
      @endfragment
    </div>

    @if (auth()->user()?->canManageInventory())
      <template x-teleport="body">
        <div x-cloak x-show="modalOpen" x-transition.opacity
          class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto p-4 sm:p-6"
          @click.self="if (!formBusy) modalOpen = false" role="presentation">
          <div class="absolute inset-0 bg-slate-950/65 backdrop-blur-sm" @click="if (!formBusy) modalOpen = false">
          </div>
          <section x-show="modalOpen" x-transition
            class="relative z-10 my-auto w-full max-w-lg overflow-hidden rounded-xl border-2 border-[#08A9D6] bg-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]"
            role="dialog" aria-modal="true" aria-labelledby="toolbox-modal-title">
            <form :action="formAction" method="POST" @submit="submitToolboxForm($event)">
              @csrf
              <input type="hidden" name="toolbox_form" :value="modalMode">
              <input type="hidden" name="toolbox_id" :value="currentToolbox.toolbox_id">
              <input type="hidden" name="return_to" value="toolbox">
              <template x-if="modalMode === 'edit'">
                <input type="hidden" name="_method" value="PUT">
              </template>
              <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div class="flex items-center gap-2">
                  <span x-show="modalMode === 'create'" class="text-base font-bold leading-none text-slate-900"
                    aria-hidden="true">+</span>
                  <span x-show="modalMode !== 'create'"
                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                    <iconify-icon icon="boxicons:edit-alt-filled" width="22" aria-hidden="true"></iconify-icon>
                  </span>
                  <h2 id="toolbox-modal-title" class="text-base font-semibold text-slate-900"
                    x-text="modalMode === 'create' ? 'Tambah Toolbox' : 'Edit Toolbox'"></h2>
                </div>
                <button type="button" @click="modalOpen = false" :disabled="formBusy"
                  class="rounded-md p-1 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                  aria-label="Tutup formulir toolbox">
                  <iconify-icon icon="mdi:close" width="20" aria-hidden="true"></iconify-icon>
                </button>
              </div>
              <div class="space-y-4 px-5 py-4">
                <label x-show="modalMode === 'edit'" class="block text-xs font-medium text-slate-700">
                  Kode Toolbox
                  <input name="kode_toolbox" type="text" x-model="currentToolbox.kode_toolbox" readonly
                    class="mt-1 block w-full rounded-md border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-600">
                </label>
                <label class="block text-xs font-medium text-slate-700">
                  Nama Toolbox <span class="text-rose-500">*</span>
                  <input name="nama_toolbox" type="text" maxlength="100" required
                    x-model="currentToolbox.nama_toolbox"
                    class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20"
                    placeholder="Nama toolbox">
                  @error('nama_toolbox')
                    <span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>
                  @enderror
                </label>
                <label class="block text-xs font-medium text-slate-700">
                  Keterangan
                  <textarea name="keterangan" maxlength="255" rows="3" x-model="currentToolbox.keterangan"
                    class="mt-1 block w-full resize-y rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20"
                    placeholder="Keterangan toolbox"></textarea>
                  @error('keterangan')
                    <span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>
                  @enderror
                </label>
              </div>
              <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                <button type="button" @click="modalOpen = false" :disabled="formBusy"
                  class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                  Batal
                </button>
                <button type="submit" :disabled="formBusy" :aria-busy="formBusy.toString()"
                  class="admin-submit-button admin-primary-action inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold shadow-sm transition disabled:cursor-not-allowed disabled:opacity-70">
                  <iconify-icon x-show="formBusy" icon="mdi:loading" class="animate-spin text-lg"
                    aria-hidden="true"></iconify-icon>
                  <iconify-icon x-show="!formBusy && modalMode !== 'create'" icon="mdi:content-save-edit-outline"
                    width="18" aria-hidden="true"></iconify-icon>
                  <span x-show="!formBusy"
                    x-text="modalMode === 'create' ? 'Simpan Toolbox' : 'Simpan Perubahan'"></span>
                  <span x-show="formBusy">Menyimpan...</span>
                </button>
              </div>
            </form>
          </section>
        </div>
      </template>

      <template x-teleport="body">
        <div x-cloak x-show="deleteModalOpen" x-transition.opacity
          class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto p-4 sm:p-6"
          @click.self="cancelDelete()" role="presentation">
          <div class="absolute inset-0 bg-slate-950/65 backdrop-blur-sm" @click="cancelDelete()"></div>
          <section x-show="deleteModalOpen" x-transition
            class="relative z-10 my-auto w-full max-w-md overflow-hidden rounded-xl border-2 border-rose-300 bg-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]"
            role="alertdialog" aria-modal="true" aria-labelledby="toolbox-delete-title">
            <form :action="deleteAction" method="POST" @submit="deleteToolbox($event)">
              @csrf
              @method('DELETE')
              <div class="p-6 text-center">
                <span
                  class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                  <iconify-icon icon="mdi:alert-circle" width="28" aria-hidden="true"></iconify-icon>
                </span>
                <h2 id="toolbox-delete-title" class="text-lg font-semibold text-slate-900">Hapus Toolbox?</h2>
                <p class="mt-2 text-sm text-slate-600">
                  Apakah Anda yakin ingin menghapus toolbox
                  <strong class="font-bold text-slate-800" x-text="pendingDeleteName"></strong> dari daftar toolbox?
                </p>
              </div>
              <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                <button type="button" @click="cancelDelete()" :disabled="deleteBusy"
                  class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                  Batal
                </button>
                <button type="submit" :disabled="deleteBusy" :aria-busy="deleteBusy.toString()"
                  class="inline-flex min-w-28 items-center justify-center gap-2 rounded-md border border-rose-300 bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-70">
                  <iconify-icon x-show="deleteBusy" icon="mdi:loading" class="animate-spin text-lg"
                    aria-hidden="true"></iconify-icon>
                  <iconify-icon x-show="!deleteBusy" icon="bxs:trash" class="text-lg"
                    aria-hidden="true"></iconify-icon>
                  <span x-show="!deleteBusy">Ya, Hapus</span>
                  <span x-show="deleteBusy">Menghapus...</span>
                </button>
              </div>
            </form>
          </section>
        </div>
      </template>
    @endif
  </div>
</x-layout.admin>
