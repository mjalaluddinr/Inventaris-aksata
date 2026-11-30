<x-layout.admin title="Manajemen Akun - InvenTrack" header-title="Manajemen Akun"
  header-description="Kelola akun, peran, dan status akses pengguna.">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <style>
    .akun-surface {
      box-sizing: border-box;
      min-height: max(0px, calc(100vh - 10rem));
      margin-top: -2rem;
      background-color: #e8f8f4;
    }

    .akun-primary-button {
      background: #00E39A;
      border: 1px solid #00E39A;
      color: #003F38;
    }

    .akun-primary-button:hover {
      background: #00CD89;
    }

    .akun-primary-button:disabled {
      background: #94a3b8;
      border-color: #cbd5e1;
      cursor: not-allowed;
    }

    .akun-primary-button:disabled[aria-busy="true"] {
      background: #00E39A;
      border-color: #00E39A;
      color: #003F38;
    }

    .akun-modal-backdrop {
      background: linear-gradient(135deg, rgba(7, 59, 86, .84), rgba(2, 6, 23, .76), rgba(6, 78, 72, .78));
      backdrop-filter: blur(9px);
    }

    .akun-modal-panel {
      box-shadow: 0 24px 80px rgba(2, 25, 41, .4);
    }

    html.akun-modal-open {
      overflow: hidden;
    }

    html.akun-modal-open main {
      overflow: hidden;
    }

    .akun-form-grid {
      display: grid;
      gap: .75rem 1rem;
    }

    .akun-form-field {
      width: 100%;
      border: 1px solid #cbd5e1;
      border-radius: .375rem;
      background: #fff;
      padding: .5rem .75rem;
      color: #1e293b;
    }

    @media (min-width: 640px) {
      .akun-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }
  </style>

  {{-- ASVS 16.5.1: Keep raw importer exceptions out of client-visible feedback. --}}
  @php
    $feedbackMessage = (string) session('success', '');

    if (session()->has('import_log_id')) {
        $importMessage = $feedbackMessage;
        $feedbackMessage = match (session('import_status')) {
            'gagal' => 'Import gagal. Periksa ringkasan pada Log Import.',
            'sebagian' => 'Import selesai sebagian. Periksa ringkasan pada Log Import.',
            default => 'Import selesai.',
        };

        if (
            preg_match(
                '/^Import selesai\.\s*Berhasil:\s*(\d+),\s*Gagal:\s*(\d+)\.$/',
                $importMessage,
                $importCounts,
            ) === 1
        ) {
            $feedbackMessage = "Import selesai. Berhasil: {$importCounts[1]}, Gagal: {$importCounts[2]}.";
        }
    }
  @endphp
  <div x-data="{
      openModal: @js($errors->any() && in_array(old('akun_form'), ['create', 'edit'], true)),
      modalMode: @js(old('akun_form') === 'edit' ? 'edit' : 'create'),
      createDraft: { first_name: '', last_name: '', username: '', password: '', role: @js(auth()->user()?->role === 'admin' ? 'peminjam' : 'laboran'), is_active: true },
      currentUser: {},
      passwordRecoveryDialogOpen: false,
      passwordRecoveryRequest: null,
      passwordRecoveryBusy: false,
      recoveryTemporaryPassword: @js(session('recovery_temporary_password')),
      recoveryTemporaryPasswordOpen: @js(session()->has('recovery_temporary_password')),
      recoveryPasswordCopied: false,
      passwordVisible: false,
      openImport: false,
      importBusy: false,
      passwordResetOpen: @js($passwordResetUser !== null),
      passwordResetCloseUrl: @js(route('admin.akun.index', [], false)),
      feedbackMessage: @js($feedbackMessage),
      feedbackAccountName: '',
      feedbackAccountAction: '',
      feedbackStatus: @js(session('import_status') ?? 'success'),
      importLogId: @js(session('import_log_id')),
      searchQuery: @js($filters['search'] ?? ''),
      resultsUrl: @js(route('admin.akun.index', [], false)),
      searchRequest: null,
      searchTimer: null,
      searchPreviewCount: null,
      searchError: '',
      accountBusy: false,
      importFileName: '',
      importFileSize: '',
      importStatusUrl: @js(route('admin.akun.import.status', ['logInput' => '__LOG_ID__'], false)),
      importStatusPollTimer: null,
      importStatusRetryNotified: false,
      openLogDetail: false,
      logDetailLoading: false,
      logDetailData: null,
      csrf: '{{ csrf_token() }}',
      statuses: { @foreach ($users as $u) '{{ $u->akun_id }}': {{ $u->is_active ? 'true' : 'false' }}, @endforeach },
  
      init() {
          if (this.modalMode === 'edit' && this.openModal) {
              this.currentUser = {
                  akun_id: @js(old('akun_id')),
                  first_name: @js(old('first_name', '')),
                  last_name: @js(old('last_name', '')),
                  username: @js(old('username', '')),
                  password: '',
                  role: @js(old('role', 'peminjam')),
                  is_active: @js(old('is_active', '1') === '1'),
              };
          } else { this.currentUser = this.createDraft; }
          this.bindAccountListEvents(this.$refs.accountResults.querySelector('[data-account-tbody]'));
          if (this.feedbackMessage) this.notifyFeedback();
      },
  
      createUser() {
          this.modalMode = 'create';
          this.passwordVisible = false;
          this.currentUser = JSON.parse(JSON.stringify(this.createDraft));
          this.openModal = true;
      },
      closeAccountModal() {
          this.openModal = false;
      },
      setCreateRole(role) {
          this.currentUser.role = role;
      },
  
      editUser(user) {
          this.modalMode = 'edit';
          this.passwordVisible = false;
          this.currentUser = {
              akun_id: user.akun_id,
              first_name: user.first_name || '',
              last_name: user.last_name || '',
              username: user.username,
              role: user.role,
              is_active: user.is_active == 1,
              password: '',
          };
          this.openModal = true;
      },
      notifyFeedback() {
          const message = this.feedbackAccountName ? [
                  { text: 'Akun ' },
                  { text: this.feedbackAccountName, bold: true },
                  { text: ` berhasil ${this.feedbackAccountAction}.` },
              ] :
              this.feedbackMessage;
          const type = this.feedbackStatus === 'sebagian' ?
              'warning' : ['error', 'gagal'].includes(this.feedbackStatus) ?
              'error' :
              'success';
          const title = this.feedbackStatus === 'sebagian' ?
              'Import selesai sebagian' :
              this.feedbackStatus === 'gagal' ?
              'Import gagal' :
              '';
  
          window.showToast(message, type, 5000, title);
      },
      accountFieldLabel(field) {
          return ({
              first_name: 'Nama Depan',
              last_name: 'Nama Belakang',
              username: 'Username',
              password: 'Password',
              role: 'Role',
          })[field] || null;
      },
      bindAccountListEvents(body) {
          if (!body || body.dataset.ajaxHandlers) return;
          body.addEventListener('click', event => {
              const recoveryButton = event.target.closest('[data-password-recovery-review]');
              if (recoveryButton) {
                  this.passwordRecoveryRequest = JSON.parse(recoveryButton.dataset.passwordRecoveryReview);
                  this.passwordRecoveryBusy = false;
                  this.passwordRecoveryDialogOpen = true;
                  return;
              }
              const editButton = event.target.closest('[data-account-user]');
              if (editButton) this.editUser(JSON.parse(editButton.dataset.accountUser));
          });
          body.dataset.ajaxHandlers = 'true';
      },
  
      matchesAccount(searchableText) {
          const searchable = searchableText.toLocaleLowerCase();
          const searchTerms = this.searchQuery.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
          return searchTerms.every(term => searchable.includes(term));
      },
      filterAccounts(query = this.searchQuery) {
          this.searchQuery = query;
          const rows = Array.from(this.$refs.accountResults.querySelectorAll('[data-account-row]'));
          rows.forEach(row => row.hidden = !this.matchesAccount(row.dataset.searchable || ''));
          this.searchPreviewCount = rows.filter(row => !row.hidden).length;
          window.clearTimeout(this.searchTimer);
          this.searchTimer = window.setTimeout(() => {
              this.searchTimer = null;
              this.searchAccounts();
          }, 100);
      },
      async searchAccounts(url = null) {
          window.clearTimeout(this.searchTimer);
          this.searchTimer = null;
          if (this.searchRequest) this.searchRequest.abort();
          const request = new AbortController();
          this.searchRequest = request;
          this.searchError = '';
  
          const requestUrl = new URL(url || this.resultsUrl, window.location.href);
          if (!url) {
              requestUrl.search = new URLSearchParams({ search: this.searchQuery.trim() }).toString();
          }
  
          try {
              const response = await fetch(requestUrl, {
                  headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                  signal: request.signal,
              });
              if (!response.ok || response.redirected) throw new Error('Daftar akun tidak dapat dimuat.');
  
              this.$refs.accountResults.innerHTML = await response.text();
              this.statuses = {};
              this.$refs.accountResults.querySelectorAll('[data-account-row]').forEach(row => {
                  this.statuses[row.dataset.accountId] = row.dataset.accountStatus === '1';
              });
              window.Alpine.initTree(this.$refs.accountResults);
              this.bindAccountListEvents(this.$refs.accountResults.querySelector('[data-account-tbody]'));
              this.searchPreviewCount = null;
              window.history.replaceState({}, '', requestUrl);
          } catch (error) {
              if (error.name !== 'AbortError') {
                  this.searchError = error.message || 'Daftar akun tidak dapat dimuat.';
              }
          } finally {
              if (this.searchRequest === request) {
                  this.searchRequest = null;
              }
          }
      },
      handleAccountPagination(event) {
          const link = event.target instanceof Element ? event.target.closest('a') : null;
          if (!link || !this.$refs.accountResults.contains(link)) return;
          event.preventDefault();
          this.searchAccounts(link.href);
      },
  
      async toggleAccountStatus(userId) {
          try {
              const response = await fetch(`/admin/akun/${userId}/toggle-status`, {
                  method: 'PATCH',
                  headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
              });
              const data = await response.json();
              if (!response.ok || !data.success) {
                  throw new Error('Gagal mengubah status akun.');
              }
              this.statuses[userId] = data.is_active;
              this.importLogId = null;
              this.feedbackAccountName = '';
              this.feedbackAccountAction = '';
              this.feedbackMessage = data.message;
              this.feedbackStatus = 'success';
              this.notifyFeedback();
          } catch (error) {
              console.error('Gagal mengubah status:', error);
              this.importLogId = null;
              this.feedbackAccountName = '';
              this.feedbackAccountAction = '';
              this.feedbackMessage = 'Gagal mengubah status akun. Silakan coba lagi.';
              this.feedbackStatus = 'error';
              this.notifyFeedback();
          }
      },
  
      async submitAccount(event) {
          const form = event.target;
          this.feedbackAccountName = '';
          this.feedbackAccountAction = '';
          const invalidFields = Array.from(form.querySelectorAll(':invalid'));
          form.querySelectorAll('[required]').forEach(field => {
              if (!field.value.trim() && !invalidFields.includes(field)) invalidFields.push(field);
          });
  
          if (invalidFields.length) {
              const invalidFieldLabels = [...new Set(
                  invalidFields
                  .map(field => this.accountFieldLabel(field.name))
                  .filter(Boolean)
              )];
              this.feedbackMessage = invalidFieldLabels.length ?
                  `Data tidak valid: ${invalidFieldLabels.join(', ')}.` :
                  'Data akun belum lengkap atau belum valid.';
              this.feedbackStatus = 'error';
              this.notifyFeedback();
              return false;
          }
  
          await this.sendCrudRequest(form);
      },
      async sendCrudRequest(form) {
          this.accountBusy = true;
          this.feedbackAccountName = '';
          this.feedbackAccountAction = '';
          try {
              const formData = new FormData(form);
              const accountAction = formData.get('akun_form') === 'edit' ? 'diperbarui' : 'ditambahkan';
              const accountName = [formData.get('first_name'), formData.get('last_name')]
                  .map(name => String(name || '').trim())
                  .filter(Boolean)
                  .join(' ') || String(formData.get('username') || '').trim();
              const response = await fetch(form.action, {
                  method: 'POST',
                  body: formData,
                  headers: {
                      'Accept': 'text/html',
                      'X-CSRF-TOKEN': this.csrf,
                  }
              });
              const html = await response.text();
              const responseDocument = new DOMParser().parseFromString(html, 'text/html');
              const validationMessage = responseDocument.querySelector('[data-account-validation]')?.dataset.accountValidation;
              const validationFields = responseDocument.querySelector('[data-account-validation]')?.dataset.accountInvalidFields;
              const successMessage = responseDocument.querySelector('[data-account-success]')?.dataset.accountSuccess;
              const hasAccountResults = responseDocument.querySelector('[data-account-tbody]');
              const accountIndexPath = new URL(this.resultsUrl, window.location.href).pathname;
              const redirectedToAccountIndex = response.redirected &&
                  new URL(response.url, window.location.href).pathname === accountIndexPath;
              const editOrCreateSucceeded = response.ok &&
                  redirectedToAccountIndex && Boolean(hasAccountResults);
              if (validationMessage) {
                  const invalidFieldLabels = [...new Set(
                      (validationFields || '')
                      .split(',')
                      .map(field => this.accountFieldLabel(field))
                      .filter(Boolean)
                  )];
                  this.feedbackMessage = invalidFieldLabels.length ?
                      `Data tidak valid: ${invalidFieldLabels.join(', ')}.` :
                      validationMessage;
                  this.feedbackStatus = 'error';
                  this.notifyFeedback();
                  return false;
              }
              if (!response.ok || (!successMessage && !editOrCreateSucceeded)) {
                  throw new Error('Permintaan akun tidak berhasil.');
              }
  
              try {
                  this.refreshAccountList(responseDocument);
              } catch (refreshError) {
                  console.error('Akun berhasil diperbarui, tetapi daftar gagal ditampilkan ulang.', refreshError);
              }
              this.openModal = false;
              this.feedbackAccountName = accountName;
              this.feedbackAccountAction = accountAction;
              this.feedbackMessage = successMessage ||
                  `Akun berhasil ${accountAction}.`;
              this.feedbackStatus = 'success';
              this.notifyFeedback();
              return true;
          } catch (error) {
              this.feedbackMessage = error instanceof TypeError ?
                  'Tidak dapat menghubungkan ke server. Periksa koneksi lalu coba lagi.' :
                  (error.message || 'Terjadi kesalahan saat menyimpan akun.');
              this.feedbackStatus = 'error';
              this.notifyFeedback();
              return false;
          } finally { this.accountBusy = false; }
      },
  
      refreshAccountList(responseDocument) {
          const refreshedResults = responseDocument.querySelector('[data-account-results]');
          const refreshedTbody = responseDocument.querySelector('[data-account-tbody]');
          if (!refreshedResults && !refreshedTbody) {
              throw new Error('Server tidak mengirim daftar akun terbaru.');
          }
          window.clearTimeout(this.searchTimer);
          this.searchTimer = null;
          this.$refs.accountResults.innerHTML = refreshedResults ?
              refreshedResults.innerHTML :
              responseDocument.body.innerHTML;
          this.statuses = {};
          this.$refs.accountResults.querySelectorAll('[data-account-row]').forEach(row => {
              this.statuses[row.dataset.accountId] = row.dataset.accountStatus === '1';
          });
          window.Alpine.initTree(this.$refs.accountResults);
          this.bindAccountListEvents(this.$refs.accountResults.querySelector('[data-account-tbody]'));
          if (this.searchQuery.trim()) {
              this.filterAccounts(this.searchQuery);
          } else {
              this.searchPreviewCount = null;
          }
      },
  
      handleEscape(event) {
          if (this.recoveryTemporaryPasswordOpen) {
              event.preventDefault();
              this.closeRecoveryTemporaryPassword();
              return;
          }
          if (this.passwordRecoveryDialogOpen) {
              event.preventDefault();
              this.passwordRecoveryDialogOpen = false;
              this.passwordRecoveryRequest = null;
              this.passwordRecoveryBusy = false;
              return;
          }
          if (this.passwordResetOpen) {
              event.preventDefault();
              this.closePasswordReset();
              return;
          }
          this.openModal = false;
          this.openImport = false;
          this.openLogDetail = false;
      },
      closePasswordReset() {
          this.passwordResetOpen = false;
          this.$refs.passwordResetForm?.reset();
          window.history.replaceState({}, '', this.passwordResetCloseUrl);
      },
      async copyRecoveryTemporaryPassword() {
          if (!this.recoveryTemporaryPassword) return;
          try {
              await navigator.clipboard.writeText(this.recoveryTemporaryPassword);
              this.recoveryPasswordCopied = true;
          } catch (error) {
              console.error('Gagal menyalin password sementara:', error);
              window.showToast('Password belum dapat disalin. Silakan salin secara manual.', 'error');
          }
      },
      closeRecoveryTemporaryPassword() {
          this.recoveryTemporaryPasswordOpen = false;
          this.recoveryTemporaryPassword = '';
      },
      setImportFile(files) {
          if (files && files.length) {
              this.importFileName = files[0].name;
              this.importFileSize = files[0].size < 1024 ?
                  `${files[0].size} B` :
                  `${(files[0].size / 1024).toFixed(1)} KB`;
          }
      },
      clearImportFile() {
          this.importFileName = '';
          this.importFileSize = '';
          this.$refs.accountImportFile.value = '';
      },
      async submitAccountImport(event) {
          if (this.importBusy) return;
  
          this.importBusy = true;
          this.importStatusRetryNotified = false;
  
          try {
              const response = await fetch(event.currentTarget.action, {
                  method: 'POST',
                  body: new FormData(event.currentTarget),
                  headers: {
                      Accept: 'application/json',
                      'X-Requested-With': 'XMLHttpRequest',
                  },
              });
              const data = await response.json().catch(() => ({}));
  
              if (!response.ok || !data.success || !data.log_id) {
                  const message = response.status === 422 ?
                      'File tidak valid. Pilih file .xlsx, .xls, atau .csv maksimal 5 MB.' :
                      data.message || 'File gagal dimasukkan ke antrean. Silakan coba kembali.';
                  throw new Error(message);
              }
  
              this.importLogId = data.log_id;
              this.openImport = false;
              this.clearImportFile();
              window.clearTimeout(this.importStatusPollTimer);
              this.importStatusPollTimer = window.setTimeout(
                  () => this.checkAccountImportStatus(data.log_id),
                  1000,
              );
          } catch (error) {
              console.error('Gagal mengantrekan import akun:', error);
              window.showToast(error.message || 'Import akun gagal dimulai. Silakan coba lagi.', 'error');
          } finally {
              this.importBusy = false;
          }
      },
      async checkAccountImportStatus(logId) {
          try {
              const statusUrl = this.importStatusUrl.replace('__LOG_ID__', encodeURIComponent(logId));
              const response = await fetch(statusUrl, {
                  headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
              });
              const data = await response.json().catch(() => ({}));
  
              if (!response.ok || !data.success) {
                  throw new Error('Status import akun tidak dapat dimuat.');
              }
  
              if (data.status === 'proses') {
                  this.importStatusPollTimer = window.setTimeout(
                      () => this.checkAccountImportStatus(logId),
                      2000,
                  );
                  return;
              }
  
              this.importLogId = null;
              this.importStatusRetryNotified = false;
              const type = data.status === 'gagal' ?
                  'error' :
                  data.status === 'sebagian' ? 'warning' : 'success';
              const title = data.status === 'gagal' ?
                  'Import gagal' :
                  data.status === 'sebagian' ? 'Import selesai sebagian' : 'Import selesai';
              const action = ['gagal', 'sebagian'].includes(data.status) ? { label: 'Lihat detail', onClick: () => this.fetchLogDetail(logId) } :
                  null;
  
              window.showToast(data.message, type, 10000, title, action);
              if (data.success_rows > 0) this.searchAccounts();
          } catch (error) {
              console.error('Gagal memeriksa status import akun:', error);
              if (!this.importStatusRetryNotified) {
                  window.showToast(
                      'Status antrean belum dapat diperbarui. Sistem akan mencoba kembali otomatis.',
                      'warning',
                  );
                  this.importStatusRetryNotified = true;
              }
              this.importStatusPollTimer = window.setTimeout(
                  () => this.checkAccountImportStatus(logId),
                  5000,
              );
          }
      },
      openImportFilePicker() { this.$refs.accountImportFile.click(); },
      handleImportFileKeydown(event) {
          if (event.target !== event.currentTarget) return;
          if (event.key === 'Enter' || event.key === ' ') {
              event.preventDefault();
              this.openImportFilePicker();
          }
      },
      handleImportDrop(event) {
          const files = event.dataTransfer.files;
          if (!files.length) return;
          const transfer = new DataTransfer();
          transfer.items.add(files[0]);
          this.$refs.accountImportFile.files = transfer.files;
          this.setImportFile(files);
      },
      async fetchLogDetail(logId) {
          if (!logId) return;
          this.openLogDetail = true;
          this.logDetailLoading = true;
          this.logDetailData = null;
          try {
              const response = await fetch(`/admin/akun/log/${encodeURIComponent(logId)}/detail`, {
                  headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
              });
              const json = await response.json();
              if (!response.ok || !json.success || !json.data) {
                  throw new Error('Detail import tidak berhasil dimuat.');
              }
              this.logDetailData = json.data;
          } catch (error) {
              console.error('Gagal memuat detail log:', error);
              window.showToast('Detail import gagal dimuat. Silakan coba kembali.', 'error');
          } finally { this.logDetailLoading = false; }
      }
  }" @keydown.escape.window="handleEscape($event)"
    x-effect="document.documentElement.classList.toggle('akun-modal-open', openModal || openImport || passwordRecoveryDialogOpen || recoveryTemporaryPasswordOpen || passwordResetOpen || openLogDetail)"
    class="akun-surface relative -mx-8 -mb-8 min-h-full bg-[#E8F8F4]">

    <div class="p-4 sm:p-8">
      <div class="akun-toolbar mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2">
          <button type="button" @click="createUser()"
            class="akun-primary-button inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-[#00E39A] focus:ring-offset-2">
            <span class="text-base font-bold leading-none" aria-hidden="true">+</span> Tambah Akun
          </button>
          @if (auth()->user()?->canManageAllAccounts())
            <button type="button" @click="openImport = true"
              class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-emerald-400 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-sidebar-start focus:ring-offset-2">
              <iconify-icon icon="mdi:file-excel" class="text-emerald-600" width="18"></iconify-icon> Import Akun
            </button>
          @endif
        </div>
        <label class="akun-search relative block w-full sm:w-72">
          <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center"><iconify-icon icon="mdi:magnify"
              width="17" class="block text-slate-400"></iconify-icon></span>
          <input type="search" data-account-search x-model="searchQuery" @input="filterAccounts($event.target.value)"
            maxlength="100" placeholder="Cari Akun..."
            class="w-full rounded-lg border border-slate-300 bg-transparent py-2 pl-9 pr-3 text-sm leading-5 text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
        </label>
      </div>

      <div x-cloak x-show="searchError"
        class="mb-3 flex items-center justify-between rounded-lg border border-rose-200 bg-white px-4 py-3 text-sm text-rose-800"
        role="alert">
        <span x-text="searchError"></span>
        <button type="button" @click="searchAccounts()"
          class="font-semibold underline focus:outline-none focus:ring-2 focus:ring-rose-400">
          Coba lagi
        </button>
      </div>

      <div x-ref="accountResults" data-account-results @click="handleAccountPagination($event)"
        :aria-busy="(searchRequest !== null).toString()">
        @fragment('account-results')
          @if ($errors->any() || session()->has('success'))
            <div class="hidden" data-account-validation="{{ $errors->first() }}"
              data-account-invalid-fields="{{ implode(',', $errors->keys()) }}"
              data-account-success="{{ session()->has('import_log_id') ? '' : $feedbackMessage }}"></div>
          @endif
          <div class="overflow-hidden rounded-xl border border-[#D3E3DF] bg-white shadow-sm mb-8">
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-[#DCE9E6]">
                <thead class="bg-[#F1F8F6]">
                  <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">No</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Nama</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Username</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Role</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Login Terakhir</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-slate-600">Aksi</th>
                  </tr>
                </thead>
                <tbody data-account-tbody class="divide-y divide-[#E7EFED] bg-white">
                  @forelse ($users as $index => $user)
                    <tr data-account-row data-account-id="{{ $user->akun_id }}"
                      data-account-status="{{ $user->is_active ? '1' : '0' }}"
                      data-searchable="{{ strtolower(trim($user->first_name . ' ' . $user->last_name . ' ' . $user->username)) }}"
                      x-show="matchesAccount($el.dataset.searchable)" class="transition-colors hover:bg-[#F7FBFA]">
                      <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-500">{{ $users->firstItem() + $index }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-slate-800">
                        <div class="text-sm font-medium text-slate-800">{{ $user->first_name }} {{ $user->last_name }}
                        </div>
                        @if (isset($pendingPasswordRequests[$user->akun_id]))
                          <button type="button"
                            data-password-recovery-review="{{ json_encode(
                                [
                                    'akun_id' => $user->akun_id,
                                    'first_name' => $user->first_name,
                                    'last_name' => $user->last_name,
                                    'username' => $user->username,
                                    'approve_url' => route('admin.akun.password-request.approve', $user->akun_id),
                                    'reject_url' => route('admin.akun.password-request.reject', $user->akun_id),
                                ],
                                JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG,
                            ) }}"
                            class="mt-1 inline-flex items-center gap-1 rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-800 transition hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-400"
                            aria-haspopup="dialog">
                            <iconify-icon icon="mdi:lock-question" width="13" aria-hidden="true"></iconify-icon>
                            Mengajukan ganti password
                          </button>
                        @endif
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">
                        <div class="font-bold text-slate-900 text-sm">{{ $user->username }}</div>
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-700">
                        @php $roleColors = ['admin' => 'bg-rose-100 text-rose-800', 'laboran' => 'bg-blue-100 text-blue-800', 'peminjam' => 'bg-emerald-100 text-emerald-800']; @endphp
                        <span
                          class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium {{ $roleColors[$user->role] ?? 'bg-gray-100 text-gray-800' }}">
                          {{ ucfirst($user->role) }}
                        </span>
                      </td>
                      <td class="whitespace-nowrap px-4 py-3">
                        <button @click="toggleAccountStatus('{{ $user->akun_id }}')"
                          class="inline-flex items-center gap-2 rounded-md px-2 py-1 text-xs font-medium transition cursor-pointer hover:opacity-80"
                          :class="statuses['{{ $user->akun_id }}'] ? 'bg-emerald-100 text-emerald-800' :
                              'bg-rose-100 text-rose-800'">
                          <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75"
                              :class="statuses['{{ $user->akun_id }}'] ? 'bg-emerald-400' : 'bg-rose-400'"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2"
                              :class="statuses['{{ $user->akun_id }}'] ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                          </span>
                          <span x-text="statuses['{{ $user->akun_id }}'] ? 'Aktif' : 'Nonaktif'"></span>
                        </button>
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">
                        {{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->format('d M Y H:i') : 'Belum Pernah' }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="flex justify-end gap-2">
                          <button type="button"
                            data-account-user="{{ json_encode(
                                [
                                    'akun_id' => $user->akun_id,
                                    'first_name' => $user->first_name,
                                    'last_name' => $user->last_name,
                                    'username' => $user->username,
                                    'role' => $user->role,
                                    'is_active' => $user->is_active,
                                ],
                                JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG,
                            ) }}"
                            aria-label="Edit {{ $user->username }}" title="Edit akun"
                            class="group/action inline-flex h-10 w-10 shrink-0 flex-row items-center justify-start gap-0 overflow-hidden whitespace-nowrap rounded-xl border-2 border-[#00bfa5] bg-[#d6f7ed] px-2 text-[#006859] transition-[width,gap,background-color] duration-200 ease-out hover:w-24 hover:gap-2 hover:bg-[#c5f1e4] focus-visible:w-24 focus-visible:gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2">
                            <iconify-icon icon="boxicons:edit-alt-filled" width="20"
                              aria-hidden="true"></iconify-icon>
                            <span aria-hidden="true"
                              class="max-w-0 overflow-hidden whitespace-nowrap text-xs font-semibold opacity-0 transition-[max-width,opacity] duration-200 group-hover/action:max-w-12 group-hover/action:opacity-100 group-focus-within/action:max-w-12 group-focus-within/action:opacity-100">Edit</span>
                          </button>
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="7" class="px-6 py-12 text-center"><iconify-icon icon="mdi:account-off-outline"
                          class="mb-2 text-slate-300" width="42"></iconify-icon>
                        @if (filled($filters['search'] ?? null))
                          <p class="text-sm font-medium text-slate-600">
                            Tidak ada akun yang terdaftar dengan kata kunci
                            <strong class="font-bold text-slate-900">"{{ $filters['search'] }}"</strong>.
                          </p>
                        @else
                          <p class="text-sm font-medium text-slate-600">Belum ada akun yang terdaftar.</p>
                        @endif
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            <div data-account-list-footer
              class="flex flex-col gap-3 border-t border-[#E2ECE9] bg-[#F7FBFA] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
              <p class="text-xs text-slate-500"
                x-text="searchPreviewCount === null ? 'Menampilkan {{ $users->count() }} dari {{ $users->total() }} akun' : `Menampilkan ${searchPreviewCount} hasil sementara`">
                Menampilkan {{ $users->count() }} dari {{ $users->total() }} akun
              </p>
              <x-pagination :paginator="$users" label="Navigasi halaman akun" />
            </div>
          @endfragment
        </div>
      </div>
    </div>

    {{-- ========================================== --}}
    {{-- MODAL: Tambah / Edit Akun --}}
    {{-- ========================================== --}}
    <template x-teleport="body">
      <div x-show="openModal" x-transition.opacity style="display: none; z-index: 80;"
        class="fixed inset-0 z-[80] flex items-center justify-center overflow-y-auto overscroll-contain p-4 sm:p-6"
        role="dialog" aria-modal="true">
        <div class="akun-modal-backdrop absolute inset-0 backdrop-blur-md" @click="closeAccountModal()"></div>
        <div x-show="openModal" x-transition
          class="akun-modal-panel relative z-10 my-auto w-full max-w-xl overflow-hidden rounded-xl border-2 border-[#08A9D6] bg-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]">
          <form id="account-form"
            :action="modalMode === 'create' ? '{{ route('admin.akun.store') }}' :
                '{{ route('admin.akun.update', '__ID__') }}'
                .replace('__ID__', currentUser.akun_id)"
            method="POST" novalidate @submit.prevent="submitAccount($event)">
            @csrf
            <input type="hidden" name="akun_form" :value="modalMode">
            <input type="hidden" name="role" :value="currentUser.role">
            <template x-if="modalMode === 'edit'">
              <div><input type="hidden" name="_method" value="PUT"><input type="hidden" name="akun_id"
                  :value="currentUser.akun_id"></div>
            </template>

            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
              <div class="flex items-center gap-2">
                <span x-show="modalMode === 'create'" class="text-base font-bold leading-none text-slate-900"
                  aria-hidden="true">+</span>
                <span x-show="modalMode !== 'create'"
                  class="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
                  <iconify-icon icon="boxicons:edit-alt-filled" width="22" aria-hidden="true"></iconify-icon>
                </span>
                <h2 class="text-base font-semibold text-slate-900"
                  x-text="modalMode === 'create' ? 'Tambah Akun' : 'Edit Akun'"></h2>
              </div>
              <button type="button" @click="closeAccountModal()"
                class="rounded-md p-1 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"><iconify-icon
                  icon="mdi:close" width="20"></iconify-icon></button>
            </div>

            <div class="akun-form-grid px-5 py-4 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs font-medium text-slate-700">Nama Depan <span
                    class="text-rose-500">*</span></label>
                <input type="text" name="first_name" x-model="currentUser.first_name" required maxlength="100"
                  placeholder="Masukkan nama depan"
                  class="akun-form-field block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-slate-700">Nama Belakang <span
                    class="text-rose-500">*</span></label>
                <input type="text" name="last_name" x-model="currentUser.last_name" required maxlength="100"
                  placeholder="Masukkan nama belakang"
                  class="akun-form-field block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-slate-700">Username <span
                    class="text-rose-500">*</span></label>
                <input type="text" name="username" x-model="currentUser.username" required maxlength="50"
                  placeholder="Masukkan username"
                  class="akun-form-field block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
              </div>
              <div>
                {{-- ASVS 6.2.6: Mask passwords by default and reveal them only on explicit user action. --}}
                <label for="account-password" class="mb-1 block text-xs font-medium text-slate-700">Password <span
                    class="text-rose-500">*</span></label>
                <div class="relative">
                  <input id="account-password" type="password" :type="passwordVisible ? 'text' : 'password'"
                    name="password" x-model="currentUser.password" :required="modalMode === 'create'"
                    minlength="6" placeholder="Minimal 6 karakter"
                    class="akun-form-field block w-full rounded-md border border-slate-300 bg-white px-3 py-2 pr-11 text-sm text-slate-800 shadow-sm focus:border-[#08A9D6] focus:outline-none focus:ring-2 focus:ring-[#08A9D6]/20">
                  <button type="button" @click="passwordVisible = !passwordVisible"
                    :aria-label="passwordVisible ? 'Sembunyikan password' : 'Tampilkan password'"
                    :aria-pressed="passwordVisible"
                    class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-md text-slate-500 transition hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#08A9D6]"
                    :title="passwordVisible ? 'Sembunyikan password' : 'Tampilkan password'">
                    <iconify-icon :icon="passwordVisible ? 'mdi:eye-off' : 'mdi:eye'" width="18"
                      aria-hidden="true"></iconify-icon>
                  </button>
                </div>
                <p x-show="modalMode === 'edit'" class="mt-1 text-[11px] text-slate-500">Kosongkan jika tidak diubah.
                </p>
              </div>
              <div x-show="modalMode === 'create'" class="col-span-full space-y-3">
                <fieldset>
                  <legend class="mb-2 block text-xs font-medium text-slate-700">Pilih Role <span
                      class="text-rose-500">*</span></legend>
                  <div
                    class="grid w-full {{ auth()->user()?->canManageAllAccounts() ? 'grid-cols-3' : 'grid-cols-1' }} gap-2">
                    <template x-for="role in @js(auth()->user()?->canManageAllAccounts() ? ['admin', 'laboran', 'peminjam'] : ['laboran'])" :key="`create-role-${role}`">
                      <label
                        class="flex cursor-pointer w-full items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition hover:border-sky-300 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50 has-[:checked]:font-semibold has-[:checked]:text-sky-800">
                        <input type="radio" name="account-create-role" :value="role"
                          :checked="currentUser.role === role" @change="setCreateRole(role)"
                          class="border-slate-300 text-sky-600 focus:ring-sky-500">
                        <span x-text="role.charAt(0).toUpperCase() + role.slice(1)"></span>
                      </label>
                    </template>
                  </div>
                </fieldset>
              </div>
              <input type="hidden" name="is_active"
                :value="modalMode === 'create' ? '1' : (currentUser.is_active ? '1' : '0')">
            </div>

            <div class="akun-modal-footer flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
              <button type="button" @click="closeAccountModal()"
                class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-400">Batal</button>
              <button type="submit" :aria-busy="accountBusy.toString()" :disabled="accountBusy"
                class="admin-submit-button akun-primary-button inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-[#00E39A] focus:ring-offset-2">
                <iconify-icon x-show="accountBusy" icon="mdi:loading" class="animate-spin text-lg"
                  aria-hidden="true"></iconify-icon>
                <iconify-icon x-show="!accountBusy && modalMode !== 'create'" icon="mdi:content-save-edit-outline"
                  width="18" aria-hidden="true"></iconify-icon>
                <span x-show="!accountBusy"
                  x-text="modalMode === 'create' ? 'Simpan Akun' : 'Simpan Perubahan'"></span>
                <span x-show="accountBusy">Menyimpan...</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </template>
    {{-- ========================================== --}}
    {{-- MODAL: Import Excel --}}
    {{-- ========================================== --}}
    @if (auth()->user()?->canManageAllAccounts())
      <template x-teleport="body">
        <div x-cloak x-show="openImport" x-transition.opacity style="display: none; z-index: 90;"
          class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto overscroll-contain bg-slate-950/90 p-4 sm:p-6"
          role="presentation" @click.self="if (!importBusy) openImport = false">
          <section x-show="openImport" x-transition
            class="my-auto w-full max-w-md overflow-hidden rounded-xl bg-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]"
            role="dialog" aria-modal="true" aria-labelledby="account-import-title">
            <form action="{{ route('admin.akun.import') }}" method="POST" enctype="multipart/form-data"
              @submit.prevent="submitAccountImport($event)">
              @csrf
              <div class="flex items-center justify-between border-b border-slate-100 px-8 py-3">
                <h2 id="account-import-title" class="text-sm font-semibold text-slate-800">
                  Import data akun dari Excel
                </h2>
                <button type="button" @click="openImport = false" :disabled="importBusy"
                  class="rounded-md p-1 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
                  aria-label="Tutup formulir impor">
                  <iconify-icon icon="mdi:close" width="20" aria-hidden="true"></iconify-icon>
                </button>
              </div>

              <div class="space-y-3 px-5 py-3 sm:px-8">
                <input id="akun-import-file" type="file" name="file" x-ref="accountImportFile"
                  @change="setImportFile($event.target.files)" accept=".xlsx,.xls,.csv" :disabled="importBusy"
                  aria-label="File Excel akun" class="hidden">
                <div @dragover.prevent @drop.prevent="handleImportDrop($event)" :aria-disabled="importBusy"
                  class="min-h-[120px] rounded-lg border border-dashed p-3 text-left transition duration-200"
                  :class="importFileName ?
                      'border-emerald-300 bg-emerald-50/70 hover:border-emerald-400 hover:bg-emerald-50' :
                      'border-slate-300 bg-slate-50 text-center hover:border-[#08A9D6] hover:bg-[#F0FDFA]'">
                  <template x-if="!importFileName">
                    <button type="button" @click="openImportFilePicker()" :disabled="importBusy"
                      class="group flex w-full flex-col items-center rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-[#08A9D6] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                      <span class="mb-1 flex h-14 w-14 items-center justify-center text-[#999999]">
                        <iconify-icon icon="eva:file-add-outline" width="40" aria-hidden="true"></iconify-icon>
                      </span>
                      <p class="text-xs font-semibold text-slate-800">Tarik file .xlsx ke sini</p>
                      <p class="text-[11px] leading-4 text-slate-600">
                        atau klik untuk memilih file
                      </p>
                      <p
                        class="mt-1 rounded-md bg-rose-100 px-2 py-0.5 text-[10px] font-medium text-rose-700 ring-1 ring-rose-200">
                        .xlsx, .xls, .csv · Maks. 5 MB
                      </p>
                    </button>
                  </template>

                  <template x-if="importFileName">
                    <div class="flex items-center gap-3">
                      <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-200">
                        <iconify-icon icon="mdi:file-excel" width="26" aria-hidden="true"></iconify-icon>
                      </span>
                      <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-slate-800"
                          x-text="importFileName"></span>
                        <span class="mt-1 block text-xs text-emerald-800">
                          File siap diimpor <span class="text-emerald-700" x-text="importFileSize"></span>
                        </span>
                        <span class="mt-1 block text-xs font-medium text-[#087F70]">Format Excel akun</span>
                      </span>
                      <div class="flex shrink-0 items-center gap-3">
                        <button type="button" @click="openImportFilePicker()" :disabled="importBusy"
                          class="text-xs font-semibold text-[#087F70] transition hover:text-[#05695E] disabled:cursor-not-allowed disabled:opacity-50">
                          Ganti file
                        </button>
                        <button type="button" @click="clearImportFile()" :disabled="importBusy"
                          class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-white hover:text-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-400 disabled:cursor-not-allowed disabled:opacity-50"
                          aria-label="Hapus file yang dipilih">
                          <iconify-icon icon="mdi:close-circle-outline" width="18"
                            aria-hidden="true"></iconify-icon>
                        </button>
                      </div>
                    </div>
                  </template>
                </div>

                <div class="flex flex-wrap justify-center gap-2">
                  <a href="{{ asset('Format%20Import%20Excel/Format%20Import%20Akun.xlsx') }}" download
                    class="inline-flex items-center gap-1 rounded-md border border-transparent bg-[#FAF78E] px-2 py-1 text-[10px] font-semibold text-[#E2783A] transition hover:border-[#E2783A] hover:bg-[#FFF3E8] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#E2783A]">
                    <iconify-icon icon="ci:file-download" width="13" aria-hidden="true"></iconify-icon>
                    Unduh format import akun
                  </a>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                  <button type="button" @click="openImport = false" :disabled="importBusy"
                    class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50">
                    Batal
                  </button>
                  <button type="submit" :aria-busy="importBusy.toString()"
                    class="admin-submit-button admin-primary-action inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold shadow-sm transition focus:outline-none disabled:cursor-not-allowed"
                    :disabled="!importFileName || importBusy">
                    <iconify-icon x-show="importBusy" icon="mdi:loading" class="animate-spin text-lg"
                      aria-hidden="true"></iconify-icon>
                    <iconify-icon x-show="!importBusy" icon="mdi:upload" width="16"
                      aria-hidden="true"></iconify-icon>
                    <span x-show="!importBusy">Simpan Import</span>
                    <span x-show="importBusy">Mengimpor...</span>
                  </button>
                </div>
              </div>
            </form>
          </section>
        </div>
      </template>
    @endif

    <template x-teleport="body">
      <div x-show="passwordRecoveryDialogOpen" x-transition.opacity style="display: none; z-index: 115;"
        class="fixed inset-0 z-[115] flex items-center justify-center overflow-y-auto overscroll-contain p-4 sm:p-6"
        role="dialog" aria-modal="true" aria-labelledby="password-recovery-review-title"
        @click.self="passwordRecoveryDialogOpen = false; passwordRecoveryRequest = null; passwordRecoveryBusy = false">
        <div class="akun-modal-backdrop absolute inset-0"
          @click="passwordRecoveryDialogOpen = false; passwordRecoveryRequest = null; passwordRecoveryBusy = false">
        </div>
        <section x-show="passwordRecoveryDialogOpen" x-transition
          class="akun-modal-panel relative z-10 my-auto w-full max-w-lg overflow-hidden rounded-xl border border-white/15 bg-[#092f46]/95 text-white">
          <header class="flex items-start gap-3 bg-gradient-to-r from-[#00385a] to-[#007f78] px-5 py-4 text-white">
            <span
              class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white ring-1 ring-white/15">
              <iconify-icon icon="mdi:lock-question" class="text-2xl" aria-hidden="true"></iconify-icon>
            </span>
            <div class="min-w-0 flex-1">
              <h2 id="password-recovery-review-title" class="font-semibold">Permintaan ganti password</h2>
              <p class="mt-1 text-sm text-teal-50">Periksa permintaan sebelum menerima atau menolaknya.</p>
            </div>
            <button type="button"
              @click="passwordRecoveryDialogOpen = false; passwordRecoveryRequest = null; passwordRecoveryBusy = false"
              class="rounded-md p-1 text-white/80 transition hover:bg-white/15 hover:text-white"
              aria-label="Tutup pop-up">
              <iconify-icon icon="mdi:close" class="text-xl" aria-hidden="true"></iconify-icon>
            </button>
          </header>

          <div class="space-y-4 px-5 py-5">
            <div class="rounded-lg border border-white/10 bg-white/5 p-4">
              <p class="text-sm font-semibold text-white"
                x-text="[passwordRecoveryRequest?.first_name, passwordRecoveryRequest?.last_name].filter(Boolean).join(' ')">
              </p>
              <p class="mt-1 text-xs text-slate-300">
                Username: <span class="font-semibold text-white" x-text="passwordRecoveryRequest?.username"></span>
              </p>
            </div>
            <p class="text-sm leading-6 text-slate-200">
              Jika diterima, pengguna akan membuat password baru setelah masuk menggunakan password sementara.
            </p>

            <div class="flex flex-col-reverse gap-2 border-t border-white/10 pt-4 sm:flex-row sm:justify-end">
              <form method="POST" x-bind:action="passwordRecoveryRequest?.reject_url"
                @submit="passwordRecoveryBusy = true">
                @csrf
                <button type="submit" :disabled="passwordRecoveryBusy" :aria-busy="passwordRecoveryBusy.toString()"
                  class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-rose-300/50 bg-rose-500/10 px-4 py-2.5 text-sm font-semibold text-rose-100 transition hover:bg-rose-500/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-200 disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                  <iconify-icon x-show="passwordRecoveryBusy" icon="mdi:loading" class="animate-spin text-lg"
                    aria-hidden="true"></iconify-icon>
                  <iconify-icon x-show="!passwordRecoveryBusy" icon="mdi:close-circle-outline" class="text-lg"
                    aria-hidden="true"></iconify-icon>
                  <span x-show="!passwordRecoveryBusy">Tolak Permintaan</span>
                  <span x-show="passwordRecoveryBusy">Memproses...</span>
                </button>
              </form>
              <form method="POST" x-bind:action="passwordRecoveryRequest?.approve_url"
                @submit="passwordRecoveryBusy = true">
                @csrf
                <button type="submit" :disabled="passwordRecoveryBusy" :aria-busy="passwordRecoveryBusy.toString()"
                  class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#007f78] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#006b70] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                  <iconify-icon x-show="passwordRecoveryBusy" icon="mdi:loading" class="animate-spin text-lg"
                    aria-hidden="true"></iconify-icon>
                  <iconify-icon x-show="!passwordRecoveryBusy" icon="mdi:check-circle-outline" class="text-lg"
                    aria-hidden="true"></iconify-icon>
                  <span x-show="!passwordRecoveryBusy">Terima Permintaan</span>
                  <span x-show="passwordRecoveryBusy">Memproses...</span>
                </button>
              </form>
            </div>
          </div>
        </section>
      </div>
    </template>

    <template x-teleport="body">
      <div x-show="recoveryTemporaryPasswordOpen" x-transition.opacity style="display: none; z-index: 125;"
        class="fixed inset-0 z-[125] flex items-center justify-center overflow-y-auto overscroll-contain bg-[#00385a]/70 p-4 backdrop-blur-sm sm:p-6"
        role="dialog" aria-modal="true" aria-labelledby="recovery-temporary-password-title">
        <section x-show="recoveryTemporaryPasswordOpen" x-transition
          class="my-auto w-full max-w-lg overflow-hidden rounded-2xl border border-white/15 bg-[#092f46] text-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]">
          <header
            class="flex items-start gap-4 bg-gradient-to-r from-[#00385a] to-[#007f78] px-5 py-5 text-white sm:px-7">
            <span
              class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">
              <iconify-icon icon="mdi:lock-reset" class="text-2xl" aria-hidden="true"></iconify-icon>
            </span>
            <div class="min-w-0 flex-1">
              <h2 id="recovery-temporary-password-title" class="text-lg font-bold">Permintaan diterima</h2>
              <p class="mt-1 text-sm leading-5 text-teal-50">Sampaikan password sementara ini kepada pemilik akun.</p>
            </div>
            <button type="button" @click="closeRecoveryTemporaryPassword()"
              class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/15 hover:text-white"
              aria-label="Tutup password sementara">
              <iconify-icon icon="mdi:close" class="text-xl" aria-hidden="true"></iconify-icon>
            </button>
          </header>

          <div class="space-y-5 px-5 py-5 sm:px-7 sm:py-6">
            <p class="text-sm leading-6 text-slate-200">
              Password ini hanya ditampilkan sekali. Berikan kepada pengguna yang berkaitan. Setelah login, pengguna
              wajib
              membuat password baru.
            </p>
            <div class="flex flex-col gap-3 sm:flex-row">
              <code
                class="min-w-0 flex-1 break-all rounded-lg border border-white/15 bg-white/10 px-4 py-3 text-center font-mono text-lg font-bold tracking-wider text-white select-all"
                x-text="recoveryTemporaryPassword"></code>
              <button type="button" @click="copyRecoveryTemporaryPassword()"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-[#007f78] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#006b70] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#00385a]">
                <iconify-icon :icon="recoveryPasswordCopied ? 'mdi:check' : 'mdi:content-copy'" class="text-lg"
                  aria-hidden="true"></iconify-icon>
                <span x-text="recoveryPasswordCopied ? 'Tersalin' : 'Salin password'"></span>
              </button>
            </div>
            <div class="flex justify-end border-t border-white/10 pt-4">
              <button type="button" @click="closeRecoveryTemporaryPassword()"
                class="rounded-lg border border-white/20 bg-white/5 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                Selesai
              </button>
            </div>
          </div>
        </section>
      </div>
    </template>

    @if ($passwordResetUser)
      <template x-teleport="body">
        <div x-show="passwordResetOpen" x-transition.opacity style="display: none; z-index: 120;"
          class="fixed inset-0 z-[120] flex items-center justify-center overflow-y-auto overscroll-contain bg-[#00385a]/65 p-4 backdrop-blur-sm sm:p-6"
          role="dialog" aria-modal="true" aria-labelledby="password-reset-title"
          @click.self="closePasswordReset()">
          <section x-show="passwordResetOpen" x-transition
            class="my-auto w-full max-w-lg overflow-hidden rounded-2xl border border-white/70 bg-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]">
            <header
              class="flex items-start gap-4 bg-gradient-to-r from-[#00385a] to-[#007f78] px-5 py-5 text-white sm:px-7">
              <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">
                <iconify-icon icon="mdi:lock-reset" class="text-2xl" aria-hidden="true"></iconify-icon>
              </span>
              <div class="min-w-0 flex-1">
                <h2 id="password-reset-title" class="text-lg font-bold sm:text-xl">Ubah password akun</h2>
                <p class="mt-1 text-sm leading-5 text-teal-50">Selesaikan permintaan reset yang masuk.</p>
              </div>
              <button type="button" @click="closePasswordReset()"
                class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/15 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                aria-label="Tutup pop-up ubah password">
                <iconify-icon icon="mdi:close" class="text-xl" aria-hidden="true"></iconify-icon>
              </button>
            </header>

            <div class="space-y-5 px-5 py-5 sm:px-7 sm:py-6">
              <div class="flex items-center gap-3 rounded-xl border border-[#dce9e6] bg-[#f7fbfa] p-4">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-[#007f78] shadow-sm ring-1 ring-[#dce9e6]">
                  <iconify-icon icon="mdi:account-outline" class="text-xl" aria-hidden="true"></iconify-icon>
                </span>
                <div class="min-w-0">
                  <p class="truncate text-sm font-bold text-[#00385a]">{{ $passwordResetUser?->first_name }}
                    {{ $passwordResetUser?->last_name }}</p>
                  <p class="truncate text-xs text-slate-600">Username: {{ $passwordResetUser?->username }}</p>
                </div>
                <span
                  class="ml-auto inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800">
                  <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                  Menunggu
                </span>
              </div>

              @if ($errors->has('new_password'))
                <div
                  class="flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm text-rose-800"
                  role="alert">
                  <iconify-icon icon="mdi:alert-circle-outline" class="mt-0.5 shrink-0 text-lg"
                    aria-hidden="true"></iconify-icon>
                  <p>{{ $errors->first('new_password') }}</p>
                </div>
              @endif

              <form action="{{ route('admin.akun.password.update', $passwordResetUser?->akun_id) }}" method="POST"
                x-ref="passwordResetForm" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                  <label for="reset-new-password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password
                    baru</label>
                  <input type="password" id="reset-new-password" name="new_password" required minlength="8"
                    autofocus autocomplete="new-password" aria-describedby="reset-password-help"
                    @class([
                        'w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-[#00b19c]/10',
                        'border-rose-400 focus:border-rose-500' => $errors->has('new_password'),
                        'border-slate-300 focus:border-[#007f78]' => !$errors->has('new_password'),
                    ]) placeholder="Minimal 8 karakter">
                  <p id="reset-password-help" class="mt-1.5 text-xs leading-5 text-slate-500">Password ini akan
                    langsung
                    berlaku untuk akun tersebut.</p>
                </div>

                <div>
                  <label for="reset-new-password-confirmation"
                    class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Konfirmasi password baru
                  </label>
                  <input type="password" id="reset-new-password-confirmation" name="new_password_confirmation"
                    required minlength="8" autocomplete="new-password"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#007f78] focus:ring-4 focus:ring-[#00b19c]/10"
                    placeholder="Ketik ulang password baru">
                </div>

                <p
                  class="rounded-lg border-l-4 border-amber-400 bg-amber-50 px-3.5 py-2.5 text-xs leading-5 text-amber-900">
                  Berikan password baru kepada pengguna melalui jalur yang aman.
                </p>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                  <button type="button" @click="closePasswordReset()"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-500">
                    Batal
                  </button>
                  <button type="submit"
                    class="admin-primary-action inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold shadow-sm transition">
                    <iconify-icon icon="mdi:content-save-edit-outline" class="text-lg"
                      aria-hidden="true"></iconify-icon>
                    Simpan password baru
                  </button>
                </div>
              </form>
            </div>
          </section>
        </div>
      </template>
    @endif

    {{-- ========================================== --}}
    {{-- MODAL: Detail Log Import --}}
    {{-- ========================================== --}}
    <template x-teleport="body">
      <div x-show="openLogDetail" x-transition.opacity style="display: none; z-index: 110;"
        class="fixed inset-0 z-[110] flex items-center justify-center overflow-y-auto overscroll-contain p-4 sm:p-6"
        role="dialog" aria-modal="true">
        <div class="akun-modal-backdrop absolute inset-0 backdrop-blur-md" @click="openLogDetail = false"></div>
        <div x-show="openLogDetail" x-transition
          class="akun-modal-panel relative z-10 my-auto w-full max-w-2xl overflow-hidden rounded-xl border-2 border-[#08A9D6] bg-white shadow-[0_24px_80px_rgba(2,25,41,0.4)]">

          <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-800">Detail Log Import</h2>
            <button type="button" @click="openLogDetail = false"
              class="rounded-md p-1 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600">
              <iconify-icon icon="mdi:close" width="20"></iconify-icon>
            </button>
          </div>

          <div class="px-5 py-4 max-h-[60vh] overflow-y-auto">
            <template x-if="logDetailLoading">
              <div class="flex flex-col items-center justify-center py-8 text-slate-500">
                <iconify-icon icon="mdi:loading" class="animate-spin mb-2" width="32"></iconify-icon>
                <p>Memuat detail log...</p>
              </div>
            </template>

            <template x-if="!logDetailLoading && logDetailData">
              <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4 text-sm">
                  <div>
                    <p class="text-xs text-slate-500">Nama File</p>
                    <p class="font-medium text-slate-800" x-text="logDetailData.nama_file"></p>
                  </div>
                  <div>
                    <p class="text-xs text-slate-500">Status</p>
                    <span class="inline-flex rounded-md px-2 py-1 text-xs font-medium"
                      :class="{
                          'bg-emerald-100 text-emerald-800': logDetailData.status === 'selesai',
                          'bg-rose-100 text-rose-800': logDetailData.status === 'gagal',
                          'bg-amber-100 text-amber-800': logDetailData.status === 'sebagian'
                      }"
                      x-text="logDetailData.status.charAt(0).toUpperCase() + logDetailData.status.slice(1)">
                    </span>
                  </div>
                  <div>
                    <p class="text-xs text-slate-500">Total Baris</p>
                    <p class="font-medium text-slate-800" x-text="logDetailData.total_baris"></p>
                  </div>
                  <div>
                    <p class="text-xs text-slate-500">Berhasil / Gagal</p>
                    <p class="font-medium text-slate-800">
                      <span class="text-emerald-600" x-text="logDetailData.baris_berhasil"></span> /
                      <span class="text-rose-600" x-text="logDetailData.baris_gagal"></span>
                    </p>
                  </div>
                </div>

                <template x-if="Number(logDetailData.baris_berhasil ?? 0) > 0">
                  <div class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                    <iconify-icon icon="mdi:check-circle" class="mt-0.5 shrink-0 text-emerald-600" width="20"
                      aria-hidden="true"></iconify-icon>
                    <div class="min-w-0 text-sm text-emerald-800">
                      <p class="font-semibold"
                        x-text="logDetailData.baris_gagal > 0 ? `${logDetailData.baris_berhasil} data berhasil masuk` : `Semua ${logDetailData.baris_berhasil} data berhasil masuk`">
                      </p>
                      <p x-show="Array.isArray(logDetailData.success_excel_rows) && logDetailData.success_excel_rows.length > 0"
                        class="mt-1 break-words"
                        x-text="`Baris Excel: ${logDetailData.success_excel_rows.join(', ')}.`"></p>
                    </div>
                  </div>
                </template>

                <template x-if="logDetailData.detail_error && logDetailData.detail_error[1]">
                  <div class="rounded-md border border-rose-200 bg-rose-50 p-3">
                    <p class="mb-1 text-xs font-semibold text-rose-800">Penyebab Import Gagal</p>
                    <p class="text-xs text-rose-700" x-text="logDetailData.detail_error[1]"></p>
                  </div>
                </template>

                <template x-if="logDetailData.detail_error && logDetailData.detail_error[3]">
                  <div class="rounded-md border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                    <p class="font-semibold">Sheet dan judul yang terdeteksi:</p>
                    <p class="mt-1"
                      x-text="`Sheet ke-${logDetailData.detail_error[3].sheet_number ?? 1}, baris judul ${logDetailData.detail_error[3].row ?? 'tidak diketahui'}`">
                    </p>
                    <p class="mt-1"
                      x-text="`Kolom yang terbaca: ${logDetailData.detail_error[3].columns.join(', ') || 'tidak ada'}`">
                    </p>
                    <p x-show="!String(logDetailData.detail_error[1] ?? '').includes('format Data Barang')"
                      class="mt-1 font-semibold"
                      x-text="`Kolom wajib yang belum ada: ${logDetailData.detail_error[3].missing_columns.join(', ') || 'tidak ada'}`">
                    </p>
                  </div>
                </template>

                <template
                  x-if="logDetailData.detail_error && logDetailData.detail_error[2] && logDetailData.detail_error[2].length > 0">
                  <div class="rounded-md bg-rose-50 border border-rose-200 p-3">
                    <p class="text-xs font-semibold text-rose-800 mb-2">Daftar Error:</p>
                    <ul class="space-y-1 max-h-40 overflow-y-auto text-xs text-rose-700">
                      <template x-for="(err, index) in logDetailData.detail_error[2]" :key="index">
                        <li class="flex gap-2">
                          <span class="font-mono font-bold shrink-0" x-text="`${err[0]}:`"></span>
                          <span x-text="err[1]"></span>
                        </li>
                      </template>
                    </ul>
                  </div>
                </template>
              </div>
            </template>
          </div>

          <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-5 py-3">
            <button type="button" @click="openLogDetail = false"
              class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-400">Tutup</button>
          </div>
        </div>
      </div>
    </template>

  </div>
</x-layout.admin>
