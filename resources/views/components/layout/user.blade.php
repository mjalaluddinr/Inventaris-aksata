@props(['title' => 'InvenTrack'])

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#00b19c">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/icon.svg') }}">
  <title>{{ $title }}</title>
  @fonts('poppins')
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <style>
    [x-cloak] {
      display: none !important;
    }

    @view-transition {
      navigation: none;
    }

    ::view-transition {
      background-color: #e9faf5;
    }

    ::view-transition-old(root),
    ::view-transition-new(root) {
      animation: none;
    }

    .user-navbar {
      view-transition-name: user-navbar;
    }

    ::view-transition-group(user-navbar) {
      animation: none;
    }

    ::view-transition-old(user-navbar) {
      visibility: hidden;
    }

    ::view-transition-new(user-navbar) {
      animation: none;
      mix-blend-mode: normal;
    }

    html {
      scroll-padding-top: 5rem;
      scroll-padding-bottom: 6rem;
    }

    #user-page-content main:focus {
      outline: none;
    }

    @keyframes user-card-enter {
      from {
        opacity: 0;
        transform: translate3d(0, 12px, 0);
      }

      to {
        opacity: 1;
        transform: translate3d(0, 0, 0);
      }
    }

    .user-card-enter {
      animation: user-card-enter 420ms both cubic-bezier(.16, 1, .3, 1);
      transition: box-shadow 220ms ease, filter 220ms ease;
    }

    .user-navigation-progress {
      position: fixed;
      z-index: 60;
      inset: 0 0 auto;
      height: 3px;
      pointer-events: none;
      opacity: 0;
      transition: opacity 140ms ease;
    }

    .user-navigation-progress[data-loading="true"] {
      opacity: 1;
    }

    .user-navigation-progress > span {
      display: block;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, #00b19c, #00e3a8);
      box-shadow: 0 0 8px rgb(0 177 156 / 40%);
      transform: scaleX(0);
      transform-origin: left center;
    }

    .user-navigation-progress[data-loading="true"] > span {
      animation: user-navigation-progress 500ms ease-in-out infinite alternate;
    }

    .user-navigation-progress[data-complete="true"] > span {
      animation: none;
      transform: scaleX(1);
      transition: transform 120ms ease-out;
    }

    @keyframes user-navigation-progress {
      from {
        transform: scaleX(0.12);
      }

      to {
        transform: scaleX(0.82);
      }
    }

    .user-card-enter:hover {
      filter: saturate(1.04);
      box-shadow: 0 12px 28px rgb(20 55 48 / 13%);
    }

    .category-track {
      display: flex;
      width: max-content;
    }

    .category-marquee {
      overflow-x: auto;
      overflow-y: hidden;
      scrollbar-width: none;
      -webkit-overflow-scrolling: touch;
    }

    .category-marquee::-webkit-scrollbar {
      display: none;
    }

    .user-mobile-tab {
      display: flex;
      min-height: 3.65rem;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 0.18rem;
      border-radius: 1.05rem;
      color: #66847c;
      font-size: 0.7rem;
      font-weight: 700;
      transition: color 180ms ease, background-color 180ms ease, transform 180ms ease, box-shadow 180ms ease;
    }

    .user-mobile-tab:active {
      transform: scale(0.96);
    }

    .user-mobile-tab.is-active {
      transform: translateY(-5px);
      color: #007d68;
    }

    .user-mobile-tab-icon {
      display: flex;
      width: 2.5rem;
      height: 2.5rem;
      align-items: center;
      justify-content: center;
      border-radius: 9999px;
      transition: background-color 180ms ease, box-shadow 180ms ease, color 180ms ease;
    }

    .user-mobile-tab.is-active .user-mobile-tab-icon {
      background: linear-gradient(145deg, #d9fbef, #effff8);
      box-shadow: 0 4px 12px rgb(0 125 104 / 18%), inset 0 0 0 1px rgb(0 177 156 / 14%);
    }

    .user-mobile-tabs-inner {
      -webkit-backdrop-filter: blur(18px);
    }

    .user-mobile-tab:focus-visible {
      outline: 2px solid #00a98f;
      outline-offset: 2px;
    }

    @media (min-width: 768px) {
      html {
        scroll-padding-bottom: 0;
      }
    }

    @media (max-width: 767px) {
      body {
        padding-bottom: 5.75rem;
      }
    }

    @media (max-width: 639px) {
      .category-marquee:active .category-track {
        animation-play-state: paused;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      *,
      *::before,
      *::after {
        scroll-behavior: auto !important;
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
      }

      .user-navigation-progress[data-loading="true"] > span {
        animation: none;
        transform: scaleX(0.65);
      }

    }
  </style>
</head>

<body x-data="userPortal()" x-init="initCart(); initCatalogAjax(); initHistoryAjax(); initStockRealtime(); @if(session('success')) window.showToast(@js(session('success')), 'success'); @elseif(session('error')) window.showToast(@js(session('error')), 'error'); @endif @foreach($errors->all() as $error) window.showToast(@js($error), 'error'); @endforeach @if (session('cart_cleared')) clearCart() @elseif (session('cart_items_submitted')) removeSubmittedItems(@js(session('cart_items_submitted'))) @endif"
@user-page-updated.window="cartOpen = false; initHistoryAjax()"
  @user-page-navigating.window="window.clearTimeout(catalogSearchTimer); window.clearTimeout(historySearchTimer); catalogRequestController?.abort(); historyRequestController?.abort()"
  class="min-h-screen bg-[#e9faf5] font-sans text-[#153c36] antialiased">
  <div id="user-navigation-progress" class="user-navigation-progress" aria-hidden="true"><span></span></div>
  <x-auth.session-notice />
  <x-auth.door-transition variant="logout" />
  <div x-data="globalToast" x-cloak x-show="visible"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="translate-x-4 opacity-0"
    x-transition:enter-end="translate-x-0 opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="translate-x-4 opacity-0"
    class="pointer-events-none fixed left-3 right-3 top-[5.5rem] z-[120] w-auto sm:left-auto sm:right-6 sm:top-24 sm:w-[calc(100%-3rem)] sm:max-w-md"
    :role="type === 'error' ? 'alert' : 'status'"
    :aria-live="type === 'error' ? 'assertive' : 'polite'" aria-atomic="true">
    <div class="pointer-events-auto relative flex min-w-0 items-start gap-3 overflow-hidden rounded-xl border p-3 pb-5 text-white shadow-[0_16px_48px_rgba(2,25,41,0.24)] sm:p-4 sm:pb-5"
      :class="{
        'border-rose-700 bg-rose-600': type === 'error',
        'border-emerald-700 bg-emerald-600': type === 'success',
        'border-sky-700 bg-sky-600': type === 'info',
        'border-amber-700 bg-amber-500': type === 'warning'
      }">
      <iconify-icon
        :icon="type === 'error' ? 'mdi:close-circle' : (type === 'warning' ? 'mdi:alert-circle' : (type === 'info' ? 'mdi:information' : 'mdi:check-circle'))"
        class="mt-0.5 shrink-0 text-white"
        width="22" aria-hidden="true"></iconify-icon>
      <div class="min-w-0 flex-1">
        <p class="font-semibold" x-text="title"></p>
        <p class="mt-1 break-words text-sm text-white/90">
          <template x-for="(part, index) in message" :key="index">
            <span :class="part.bold ? 'font-bold text-white' : ''" x-text="part.text"></span>
          </template>
        </p>
        <button x-cloak x-show="actionLabel && onAction" type="button" @click="activateAction()"
          class="mt-3 inline-flex items-center gap-1 rounded-md bg-white/15 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-white/25 focus:outline-none focus:ring-2 focus:ring-white/80"
          x-text="actionLabel"></button>
      </div>
      <button type="button" @click="dismiss()"
        class="-mr-1 -mt-1 shrink-0 rounded-md p-1 text-white/80 transition hover:bg-white/15 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/80"
        aria-label="Tutup notifikasi">
        <iconify-icon icon="mdi:close" width="18" aria-hidden="true"></iconify-icon>
      </button>
      <span x-ref="progress" class="absolute inset-x-0 bottom-0 h-1 origin-left bg-white/70"
        aria-hidden="true"></span>
    </div>
  </div>
  <x-user.navbar />
  <div id="user-page-content" data-user-page-content
    data-user-paths="{{ parse_url(route('user.beranda'), PHP_URL_PATH) }}|{{ parse_url(route('user.catalog'), PHP_URL_PATH) }}|{{ parse_url(route('user.apply'), PHP_URL_PATH) }}|{{ parse_url(route('user.history'), PHP_URL_PATH) }}|{{ parse_url(route('user.barang.detail'), PHP_URL_PATH) }}|{{ parse_url(route('notifications.detail'), PHP_URL_PATH) }}">
    {{ $slot }}
  </div>
  <x-user.keranjang />
  <div
    x-cloak
    x-show="loanModalOpen"
    x-transition.opacity
    class="fixed inset-0 z-[80] flex items-center justify-center overflow-y-auto bg-slate-950/55 p-4"
    role="presentation"
    @click.self="loanModalOpen = false"
    @keydown.escape.window="loanModalOpen = false"
  >
    <section
      x-show="loanModalOpen"
      x-transition
      class="relative my-auto w-full max-w-xl overflow-hidden rounded-2xl border border-[#00c99c] bg-white shadow-[0_28px_90px_rgba(0,30,26,0.35)]"
      role="dialog"
      aria-modal="true"
      aria-labelledby="quick-loan-title"
    >
      <div class="h-1.5 bg-gradient-to-r from-[#007b6d] via-[#00b99a] to-[#00e3a8]" aria-hidden="true"></div>
      <form method="POST" action="{{ route('user.peminjaman.store', absolute: false) }}" class="p-5 sm:p-7"
        @submit.prevent="submitLoanForm($event)"
        :aria-busy="loanSubmitting">
        @csrf
        <input type="hidden" name="items[0][barang_id]" :value="selectedLoanItem?.id">
        <input type="hidden" name="items[0][quantity]" :value="loanQuantity">
        <input type="hidden" name="preserve_cart" value="1">

        <header class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
          <div>
            <p class="text-xs font-semibold text-[#008b7a]">Pengajuan barang</p>
            <h2 id="quick-loan-title" class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Pinjam sekarang</h2>
          </div>
          <button type="button" @click="loanModalOpen = false" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a]" aria-label="Tutup formulir pengajuan">
            <iconify-icon icon="mdi:close" class="text-xl" aria-hidden="true"></iconify-icon>
          </button>
        </header>

        <div class="mt-4 rounded-xl border border-slate-200 bg-[#f7fbfa] px-4 py-3">
          <p class="text-sm font-semibold text-slate-900" x-text="selectedLoanItem?.name"></p>
          <p class="mt-1 text-xs text-slate-500" x-text="selectedLoanItem?.category"></p>
          <p class="mt-2 text-sm font-semibold text-[#007b6d]">Stok tersedia: <span x-text="selectedLoanItem?.stock"></span></p>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
          <label class="block text-xs font-semibold text-slate-700">
            Jumlah
            <input
              type="number"
              min="1"
              :max="selectedLoanItem?.stock"
              x-model.number="loanQuantity"
              required
              class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-[#f7fbfa] px-3 py-2.5 text-sm font-normal text-slate-800 outline-none transition focus:border-[#00a88f] focus:ring-2 focus:ring-[#00a88f]/20"
            >
          </label>
          <label class="block text-xs font-semibold text-slate-700">
            Tanggal rencana kembali
            <input
              type="date"
              name="tanggal_rencana_kembali"
              min="{{ now()->toDateString() }}"
              value="{{ now()->toDateString() }}"
              required
              class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-[#f7fbfa] px-3 py-2.5 text-sm font-normal text-slate-700 outline-none transition focus:border-[#00a88f] focus:ring-2 focus:ring-[#00a88f]/20"
            >
          </label>
          <label class="block text-xs font-semibold text-slate-700">
            Jenis peminjaman
            <select
              name="jenis_peminjaman"
              required
              class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-[#f7fbfa] px-3 py-2.5 text-sm font-normal text-slate-800 outline-none transition focus:border-[#00a88f] focus:ring-2 focus:ring-[#00a88f]/20"
            >
              <option value="harian">Harian</option>
              <option value="mingguan">Mingguan</option>
              <option value="bulanan">Bulanan</option>
              <option value="semesteran">Semesteran</option>
            </select>
          </label>
        </div>

        <label class="mt-4 block text-xs font-semibold text-slate-700">
          Keperluan
          <textarea
            name="keperluan"
            maxlength="255"
            required
            rows="2"
            placeholder="Jelaskan keperluan peminjaman"
            class="mt-1.5 block w-full resize-y rounded-lg border border-slate-200 bg-[#f7fbfa] px-3 py-2.5 text-sm font-normal text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#00a88f] focus:ring-2 focus:ring-[#00a88f]/20"
          ></textarea>
        </label>
        <footer class="mt-5 flex flex-col-reverse justify-end gap-2 sm:flex-row">
          <button type="button" @click="loanModalOpen = false" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">Batal</button>
          <button type="submit" :disabled="loanSubmitting || !selectedLoanItem?.stock"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#00d69f] px-5 py-2.5 text-sm font-bold text-[#004d43] shadow-[0_5px_14px_rgba(0,190,144,0.2)] transition hover:bg-[#36e9b3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-70">
            <iconify-icon x-show="!loanSubmitting" icon="mdi:check-circle-outline" class="text-lg" aria-hidden="true"></iconify-icon>
            <iconify-icon x-show="loanSubmitting" icon="mdi:loading" class="animate-spin text-lg" aria-hidden="true"></iconify-icon>
            <span x-text="loanSubmitting ? 'Mengirim pengajuan...' : 'Ajukan Peminjaman'"></span>
          </button>
        </footer>
      </form>
    </section>
  </div>
  <script>
    function userPortal() {
      return {
        cart: [],
        selectedCartItemIds: [],
        cartOpen: false,
        loanModalOpen: false,
        selectedLoanItem: null,
        loanQuantity: 1,
        loanSubmitting: false,
        isOpeningApply: false,
        cartSyncPromise: null,
        notice: '',
        noticeTimer: null,
        cartStorageKey: 'inventrack-user-cart-v1',
        catalogRequestController: null,
        catalogSearchTimer: null,
        historySearchTimer: null,
        historyPollTimer: null,
        historyRequestController: null,
        stockPollTimer: null,
        stockRequestController: null,
        stockVisibilityListener: null,
        stockPageUpdatedListener: null,
        stockRefreshFailed: false,
        applyUrl: @js(route('user.apply')),
        cartItemsUrl: @js(route('user.cart.items')),
        catalogPath: @js(parse_url(route('user.catalog'), PHP_URL_PATH)),
        historyPath: @js(parse_url(route('user.history'), PHP_URL_PATH)),
        async cancelLoan(event) {
          const form = event.currentTarget;
          const submitButton = form.querySelector('[type="submit"]');

          if (submitButton) {
            submitButton.disabled = true;
          }

          try {
            const response = await fetch(form.action, {
              method: 'POST',
              body: new FormData(form),
              headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
              },
              credentials: 'same-origin',
              cache: 'no-store',
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
              const validationMessage = Object.values(payload.errors || {})
                .flatMap(messages => Array.isArray(messages) ? messages : [])
                .find(message => typeof message === 'string');
              window.showToast(validationMessage || payload.message || 'Peminjaman gagal dibatalkan.', 'error');
              return;
            }

            const card = form.closest('[data-loan-state]');
            if (card) {
              card.classList.add('opacity-0', 'scale-[0.99]', 'transition', 'duration-300');
              window.setTimeout(() => card.remove(), 280);
            }
            window.showToast(payload.message || 'Peminjaman berhasil dibatalkan.', 'success');
          } catch (error) {
            console.error('Failed to cancel borrower loan.', error);
            window.showToast('Peminjaman gagal dibatalkan. Periksa koneksi lalu coba lagi.', 'error');
          } finally {
            if (submitButton) {
              submitButton.disabled = false;
            }
          }
        },
        async submitLoanForm(event) {
          if (this.loanSubmitting) {
            return;
          }

          const form = event.currentTarget;
          const formUrl = new URL(form.action, window.location.href);
          if (formUrl.origin !== window.location.origin) {
            this.showNotice('Alamat pengajuan tidak valid. Muat ulang halaman lalu coba lagi.');
            return;
          }

          this.loanSubmitting = true;
          try {
            const isCartSubmission = form.hasAttribute('data-cart-submission');
            const quickLoanItemId = isCartSubmission ? null : this.selectedLoanItem?.id;
            if (isCartSubmission) {
              await this.refreshCartItems();
              if (this.selectedCartItems.length === 0) {
                this.showNotice('Pilih setidaknya satu barang yang masih tersedia untuk diajukan.');
                return;
              }
            } else if (
              !(await this.refreshSelectedLoanItem(quickLoanItemId))
              || this.selectedLoanItem?.id !== quickLoanItemId
            ) {
              return;
            }

            const submittedItems = isCartSubmission
              ? this.selectedCartItems
              : (this.selectedLoanItem ? [this.selectedLoanItem] : []);
            const formData = new FormData(form);
            if (isCartSubmission) {
              for (const fieldName of [...formData.keys()]) {
                if (/^items\[\d+\]\[(barang_id|quantity)\]$/.test(fieldName)) {
                  formData.delete(fieldName);
                }
              }
              this.selectedCartItems.forEach((item, index) => {
                formData.append(`items[${index}][barang_id]`, item.id);
                formData.append(`items[${index}][quantity]`, String(item.quantity));
              });
            }

            // ASVS V2.2.2: AJAX improves feedback; server-side validation remains authoritative.
            const response = await fetch(formUrl, {
              method: 'POST',
              body: formData,
              headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
              },
              credentials: 'same-origin',
              cache: 'no-store',
            });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
              throw new Error(`Loan request returned an unexpected content type (${response.status}).`);
            }

            const payload = await response.json();
            if (response.status === 409 && payload.stock && typeof payload.stock === 'object' && !Array.isArray(payload.stock)) {
              this.syncCartStock(payload.stock);
              this.refreshPageStocks();
              this.showNotice(payload.message || 'Stok barang berubah. Periksa jumlah dan kirim ulang pengajuan.');
              return;
            }

            if (!response.ok) {
              const invalidItemIndexes = Object.keys(payload.errors || {})
                .flatMap(field => {
                  const match = field.match(/^items\.(\d+)\.barang_id$/);
                  return match ? [Number(match[1])] : [];
                });
              const invalidItems = [...new Map(invalidItemIndexes
                .map(index => submittedItems[index])
                .filter(item => item && typeof item.id === 'string')
                .map(item => [item.id, item])).values()];

              if (invalidItems.length > 0) {
                invalidItems.forEach(item => this.removeFromCart(item.id));
                if (this.selectedLoanItem && invalidItems.some(item => item.id === this.selectedLoanItem.id)) {
                  this.selectedLoanItem = null;
                  this.loanModalOpen = false;
                }
                const itemNames = invalidItems.map(item => item.name).join(', ');
                this.showNotice(`${itemNames} sudah tidak tercatat di katalog dan dihapus dari pengajuan. Jika stok masih ada, pilih kembali barangnya dari katalog.`);
                return;
              }

              const validationMessage = Object.values(payload.errors || {})
                .flatMap(messages => Array.isArray(messages) ? messages : [])
                .find(message => typeof message === 'string');
              this.showNotice(validationMessage || payload.message || 'Pengajuan gagal diproses. Periksa kembali data Anda.');
              return;
            }

            if (typeof payload.message !== 'string' || !Array.isArray(payload.submitted_item_ids)) {
              throw new Error('Loan response did not contain the expected success data.');
            }

            this.removeSubmittedItems(payload.submitted_item_ids);
            this.loanModalOpen = false;
            this.refreshPageStocks();
            window.showToast(payload.message, 'success', 3500, 'Pengajuan berhasil');
            if (typeof payload.redirect_url === 'string') {
              const destination = new URL(payload.redirect_url, window.location.href);
              if (destination.origin === window.location.origin) {
                window.sessionStorage.setItem(
                  'inventrack-loan-success',
                  JSON.stringify({ message: payload.message, expiresAt: Date.now() + 10000 }),
                );
                window.location.assign(destination.href);
              }
            }
          } catch (error) {
            console.error('Failed to submit borrower loan.', error);
            this.showNotice('Pengajuan gagal dikirim. Periksa koneksi lalu coba lagi.');
          } finally {
            this.loanSubmitting = false;
          }
        },
        async refreshSelectedLoanItem(itemId = this.selectedLoanItem?.id) {
          const selectedItem = this.selectedLoanItem;
          if (!selectedItem?.id || selectedItem.id !== itemId) {
            this.showNotice('Pilih barang yang masih tersedia dari katalog.');
            return false;
          }

          // ASVS 2.2.2: refresh client selections, while the server remains authoritative for loan validation.
          const url = new URL(this.cartItemsUrl, window.location.href);
          if (url.origin !== window.location.origin) {
            throw new Error('Cart item endpoint must use the current origin.');
          }
          url.searchParams.append('ids[]', itemId);

          const response = await fetch(url, {
            headers: {
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            cache: 'no-store',
          });
          const contentType = response.headers.get('content-type') || '';
          if (!response.ok || response.redirected || !contentType.includes('application/json')) {
            throw new Error(`Selected item refresh failed with status ${response.status}.`);
          }

          const payload = await response.json();
          if (!Array.isArray(payload.items)) {
            throw new Error('Selected item refresh returned an invalid response.');
          }

          if (this.selectedLoanItem?.id !== itemId) {
            return false;
          }
          const currentItem = payload.items.find(item => item?.id === itemId);
          if (!currentItem) {
            const deletedItemName = selectedItem.name;
            this.removeFromCart(itemId);
            this.selectedLoanItem = null;
            this.loanModalOpen = false;
            this.showNotice(`${deletedItemName} sudah dihapus dari katalog dan tidak dapat diajukan.`);
            return false;
          }
          if (
            typeof currentItem.name !== 'string'
            || typeof currentItem.category !== 'string'
            || !Number.isInteger(currentItem.stock)
            || currentItem.stock < 0
          ) {
            throw new Error('Selected item refresh returned invalid item data.');
          }

          this.selectedLoanItem = { ...this.selectedLoanItem, ...currentItem };
          if (currentItem.stock < 1) {
            this.showNotice(`${currentItem.name} sedang tidak memiliki stok tersedia.`);
            return false;
          }

          this.loanQuantity = Math.min(this.loanQuantity, currentItem.stock);
          const cartItem = this.cart.find(item => item.id === currentItem.id);
          if (cartItem) {
            Object.assign(cartItem, currentItem, {
              quantity: Math.min(cartItem.quantity, currentItem.stock),
            });
            this.persistCart();
          }

          return true;
        },
        syncCartStock(stockById) {
          const syncedCart = [];
          for (const item of this.cart) {
            const currentStock = stockById[item.id];
            if (!Number.isInteger(currentStock) || currentStock < 0) {
              syncedCart.push(item);
              continue;
            }
            if (currentStock === 0) {
              continue;
            }

            item.stock = currentStock;
            item.quantity = Math.min(item.quantity, currentStock);
            syncedCart.push(item);
          }

          this.cart = syncedCart;
          this.selectedCartItemIds = this.selectedCartItemIds.filter(itemId => this.cart.some(item => item.id === itemId));
          this.persistCart();
          this.persistCartSelection();

          if (this.selectedLoanItem && Number.isInteger(stockById[this.selectedLoanItem.id])) {
            this.selectedLoanItem.stock = stockById[this.selectedLoanItem.id];
            this.loanQuantity = this.selectedLoanItem.stock > 0
              ? Math.min(this.loanQuantity, this.selectedLoanItem.stock)
              : 1;
          }
        },
        initStockRealtime() {
          if (this.stockPollTimer !== null) {
            return;
          }

          this.stockVisibilityListener = () => {
            if (document.visibilityState === 'visible') {
              this.refreshPageStocks();
            }
          };
          document.addEventListener('visibilitychange', this.stockVisibilityListener);
          this.stockPageUpdatedListener = () => this.refreshPageStocks();
          window.addEventListener('user:page-updated', this.stockPageUpdatedListener);
          window.addEventListener('catalog:updated', this.stockPageUpdatedListener);
          this.stockPollTimer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
              this.refreshPageStocks();
            }
          }, 2000);
          this.refreshPageStocks();
        },
        setStockRefreshStatus(message, isError = false) {
          document.querySelectorAll('[data-stock-refresh-status]').forEach(status => {
            status.textContent = message;
            status.classList.remove('text-slate-500', 'text-emerald-700', 'text-amber-800');
            status.classList.add(isError ? 'text-amber-800' : 'text-emerald-700');
          });
        },
        reportStockRefreshError(error) {
          if (!this.stockRefreshFailed) {
            console.error('Failed to refresh user-facing inventory stock.', error);
          }
          this.stockRefreshFailed = true;
          this.setStockRefreshStatus('Stok belum berhasil diperbarui. Akan dicoba lagi.', true);
        },
        updateStockCard(card, stock) {
          const total = Number(card.dataset.stockTotal);
          const progressMaximum = Number.isInteger(total) && total > 0 ? total : 0;
          const progressPercent = progressMaximum > 0
            ? Math.min(100, Math.round((stock / progressMaximum) * 100))
            : 0;
          const stockCount = card.querySelector('[data-stock-count]');
          const stockLabel = card.querySelector('[data-stock-label]');
          const stockProgress = card.querySelector('[data-stock-progress]');
          const stockFill = card.querySelector('[data-stock-fill]');
          const isAvailable = stock > 0;
          const isLimitedStock = isAvailable && stock <= 10;
          const isRegularStock = stock > 10;
          const isUnavailable = !isAvailable;

          card.dataset.stockAvailable = String(stock);
          if (stockCount) {
            stockCount.textContent = new Intl.NumberFormat('id-ID').format(stock);
          }
          if (stockLabel) {
            stockLabel.textContent = !isAvailable ? 'Tidak tersedia' : (isRegularStock ? 'Tersedia' : 'Terbatas');
            stockLabel.classList.toggle('bg-[#d5f7ec]', isRegularStock);
            stockLabel.classList.toggle('text-[#16745e]', isRegularStock);
            stockLabel.classList.toggle('bg-amber-100', isLimitedStock);
            stockLabel.classList.toggle('text-amber-800', isLimitedStock);
            stockLabel.classList.toggle('bg-red-100', isUnavailable);
            stockLabel.classList.toggle('text-red-800', isUnavailable);
          }
          if (stockProgress) {
            stockProgress.setAttribute('aria-valuenow', String(stock));
          }
          if (stockFill) {
            stockFill.style.width = `${progressPercent}%`;
          }
          card.querySelectorAll('[data-stock-action]').forEach(button => {
            button.dataset.stockAvailable = String(stock);
            button.disabled = !isAvailable;
            button.setAttribute('aria-disabled', String(!isAvailable));
          });
        },
        async refreshPageStocks() {
          const cards = Array.from(document.querySelectorAll('[data-stock-card]'));
          const itemIds = [...new Set(cards.map(card => card.dataset.stockCard).filter(Boolean))];
          if (itemIds.length === 0 || this.stockRequestController) {
            return;
          }

          const endpoint = new URL(this.cartItemsUrl, window.location.href);
          if (endpoint.origin !== window.location.origin) {
            this.reportStockRefreshError(new Error('Stock endpoint must use the current origin.'));
            return;
          }
          itemIds.forEach(itemId => endpoint.searchParams.append('ids[]', itemId));

          const controller = new AbortController();
          this.stockRequestController = controller;
          try {
            // ASVS V2.2.2: the authenticated stock endpoint validates IDs and remains the source of truth.
            const response = await fetch(endpoint, {
              headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
              },
              credentials: 'same-origin',
              cache: 'no-store',
              signal: controller.signal,
            });
            const responseUrl = new URL(response.url, window.location.href);
            if (
              !response.ok
              || response.redirected
              || responseUrl.origin !== window.location.origin
              || responseUrl.pathname !== endpoint.pathname
              || !response.headers.get('content-type')?.includes('application/json')
            ) {
              throw new Error(`Stock refresh failed with status ${response.status}.`);
            }

            const payload = await response.json();
            if (!Array.isArray(payload.items)) {
              throw new Error('Stock refresh returned an invalid response.');
            }

            const requestedIds = new Set(itemIds);
            const stockById = new Map();
            payload.items.forEach(item => {
              if (
                !item
                || typeof item.id !== 'string'
                || !requestedIds.has(item.id)
                || !Number.isInteger(item.stock)
                || item.stock < 0
              ) {
                throw new Error('Stock refresh returned invalid item data.');
              }
              stockById.set(item.id, item.stock);
            });

            const currentStockById = {};
            cards.forEach(card => {
              const itemId = card.dataset.stockCard;
              const stock = stockById.get(itemId) ?? 0;
              currentStockById[itemId] = stock;
              this.updateStockCard(card, stock);
            });
            this.syncCartStock(currentStockById);
            this.stockRefreshFailed = false;
            this.setStockRefreshStatus('Stok diperbarui otomatis.', false);
          } catch (error) {
            if (error.name !== 'AbortError') {
              this.reportStockRefreshError(error);
            }
          } finally {
            if (this.stockRequestController === controller) {
              this.stockRequestController = null;
            }
          }
        },
        initHistoryAjax() {
          if (!document.getElementById('history-content') || this.historyPollTimer !== null) {
            return;
          }

          document.addEventListener('click', event => {
            const link = event.target.closest('a[href]');
            const history = document.getElementById('history-content');
            if (
              !link
              || !history?.contains(link)
              || (!link.hasAttribute('data-history-ajax') && !link.closest('nav[role="navigation"]'))
              || event.button !== 0
              || event.metaKey
              || event.ctrlKey
              || event.shiftKey
              || event.altKey
              || link.target
            ) {
              return;
            }

            const destination = new URL(link.href, window.location.href);
            if (
              destination.origin !== window.location.origin
              || destination.pathname !== this.historyPath
            ) {
              return;
            }

            event.preventDefault();
            window.clearTimeout(this.historySearchTimer);
            this.historySearchTimer = null;
            this.loadHistory(destination, { updateHistory: true, animate: false });
          });
          document.addEventListener('submit', event => {
            const form = event.target;
            const history = document.getElementById('history-content');
            if (
              !(form instanceof HTMLFormElement)
              || !form.matches('form[data-history-search]')
              || !history?.contains(form)
            ) {
              return;
            }

            event.preventDefault();
            window.clearTimeout(this.historySearchTimer);
            this.historySearchTimer = null;
            const destination = new URL(form.action, window.location.href);
            destination.search = new URLSearchParams(new FormData(form)).toString();
            if (destination.href !== window.location.href) {
              this.loadHistory(destination, { updateHistory: true, animate: false, abortPrevious: true });
            }
          });
          document.addEventListener('input', event => {
            const input = event.target instanceof HTMLInputElement ? event.target : null;
            const form = input?.form;
            if (!input || input.name !== 'q' || !form?.matches('form[data-history-search]')) {
              return;
            }

            window.clearTimeout(this.historySearchTimer);
            this.historySearchTimer = window.setTimeout(() => {
              this.historySearchTimer = null;
              const destination = new URL(form.action, window.location.href);
              destination.search = new URLSearchParams(new FormData(form)).toString();
              this.loadHistory(destination, {
                updateHistory: true,
                animate: false,
                abortPrevious: true,
                replaceHistory: true,
              });
            }, 300);
          });
          window.addEventListener('popstate', () => {
            window.clearTimeout(this.historySearchTimer);
            this.historySearchTimer = null;
            const url = new URL(window.location.href);
            if (
              document.getElementById('history-content')
              && url.origin === window.location.origin
              && url.pathname === this.historyPath
            ) {
              this.loadHistory(url, { animate: false, abortPrevious: true });
            }
          });

          this.historyPollTimer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
              this.refreshHistory();
            }
          }, 2000);
        },
        async refreshHistory() {
          const url = new URL(window.location.href);
          if (
            !document.getElementById('history-content')
            || this.historyRequestController
            || url.origin !== window.location.origin
            || url.pathname !== this.historyPath
          ) {
            return;
          }

          await this.loadHistory(url, { onlyIfChanged: true });
        },
        async loadHistory(destination, { updateHistory = false, animate = false, onlyIfChanged = false, abortPrevious = false, replaceHistory = false } = {}) {
          const currentHistory = document.getElementById('history-content');
          const url = new URL(destination, window.location.href);
          if (
            !currentHistory
            || url.origin !== window.location.origin
            || url.pathname !== this.historyPath
          ) {
            return;
          }

          if (this.historyRequestController) {
            if (!updateHistory && !abortPrevious) {
              return;
            }
            this.historyRequestController.abort();
          }

          const controller = new AbortController();
          this.historyRequestController = controller;
          currentHistory.setAttribute('aria-busy', 'true');
          try {
            // ASVS V8.2.2: refresh the authenticated borrower page so its owner-scoped query remains authoritative.
            const response = await fetch(url, {
              headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
              credentials: 'same-origin',
              cache: 'no-store',
              signal: controller.signal,
            });
            const responseUrl = new URL(response.url);
            if (
              !response.ok
              || responseUrl.origin !== window.location.origin
              || responseUrl.pathname !== this.historyPath
              || !response.headers.get('content-type')?.includes('text/html')
            ) {
              throw new Error(`History refresh failed with status ${response.status}.`);
            }

            const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextHistory = responseDocument.querySelector('#history-content');
            if (!nextHistory) {
              throw new Error('History response did not contain the expected content.');
            }

            const loanStates = history => Array.from(history.querySelectorAll('[data-loan-state]'), loan => loan.dataset.loanState).join('|');
            if (onlyIfChanged && loanStates(currentHistory) === loanStates(nextHistory)) {
              return;
            }

            const activeSearch = document.activeElement?.matches('#history-content input[name="q"]') === true;
            const searchSelection = activeSearch && document.activeElement instanceof HTMLInputElement
              ? [document.activeElement.selectionStart, document.activeElement.selectionEnd]
              : null;
            const scrollPosition = window.scrollY;
            const horizontalScrollPosition = window.scrollX;
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (animate && !reduceMotion) {
              const exitAnimation = currentHistory.animate(
                [{ opacity: 1, transform: 'translateY(0)' }, { opacity: 0.82, transform: 'translateY(4px)' }],
                { duration: 100, easing: 'ease-in', fill: 'forwards' },
              );
              await exitAnimation.finished;
              exitAnimation.cancel();
              if (controller.signal.aborted) {
                return;
              }
            }

            currentHistory.replaceWith(nextHistory);
            window.Alpine.initTree(nextHistory);
            if (activeSearch) {
              const nextSearch = nextHistory.querySelector('input[name="q"]');
              nextSearch?.focus({ preventScroll: true });
              if (nextSearch && searchSelection && searchSelection[0] !== null && searchSelection[1] !== null) {
                nextSearch.setSelectionRange(searchSelection[0], searchSelection[1]);
              }
            }
            window.scrollTo(horizontalScrollPosition, scrollPosition);
            if (updateHistory) {
              window.history[replaceHistory ? 'replaceState' : 'pushState']({ history: true }, '', url);
            }

            if (animate && !reduceMotion) {
              const entranceAnimation = nextHistory.animate(
                [{ opacity: 0.82, transform: 'translateY(4px)' }, { opacity: 1, transform: 'translateY(0)' }],
                { duration: 180, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)' },
              );
              await entranceAnimation.finished;
              entranceAnimation.cancel();
            }
          } catch (error) {
            if (error.name !== 'AbortError') {
              console.error('Failed to load borrower loan history.', error);
              if (updateHistory) {
                this.showNotice('Riwayat gagal dimuat. Periksa koneksi lalu coba lagi.');
              }
            }
          } finally {
            if (this.historyRequestController === controller) {
              this.historyRequestController = null;
              document.getElementById('history-content')?.removeAttribute('aria-busy');
            }
          }
        },
        initCatalogAjax() {
          document.addEventListener('click', event => {
            const link = event.target.closest('a[data-catalog-ajax]');
            if (!link || !document.getElementById('catalog-content')?.contains(link)) {
              return;
            }

            event.preventDefault();
            this.loadCatalog(link.href);
          });
          document.addEventListener('input', event => {
            const input = event.target instanceof HTMLInputElement ? event.target : null;
            const form = input?.form;
            if (!input || input.name !== 'q' || !form?.matches('form[data-catalog-filter]')) {
              return;
            }

            window.clearTimeout(this.catalogSearchTimer);
            this.catalogSearchTimer = window.setTimeout(() => {
              this.catalogSearchTimer = null;
              this.loadCatalog(this.catalogUrl(form), true, true);
            }, 300);
          });
          document.addEventListener('submit', event => {
            const form = event.target.closest('form[data-catalog-filter]');
            if (!form) {
              return;
            }

            event.preventDefault();
            window.clearTimeout(this.catalogSearchTimer);
            this.catalogSearchTimer = null;
            this.loadCatalog(this.catalogUrl(form));
          });
          window.addEventListener('popstate', () => {
            if (document.getElementById('catalog-content')) {
              if (new URL(window.location.href).pathname === this.catalogPath) {
                this.loadCatalog(window.location.href, false);
              }
            }
          });
        },
        catalogUrl(form) {
          const url = new URL(form.action, window.location.href);
          for (const [key, value] of new FormData(form).entries()) {
            if (value !== '') {
              url.searchParams.set(key, value);
            } else {
              url.searchParams.delete(key);
            }
          }
          url.searchParams.delete('page');
          url.searchParams.delete('catalog_page');
          return url;
        },
        async loadCatalog(destination, updateHistory = true, replaceHistory = false) {
          window.clearTimeout(this.catalogSearchTimer);
          this.catalogSearchTimer = null;
          const url = new URL(destination, window.location.href);
          const catalog = document.getElementById('catalog-content');
          if (!catalog) {
            return;
          }

          // ASVS 1.2.2: only request same-origin catalog URLs.
          if (url.origin !== window.location.origin || url.pathname !== this.catalogPath) {
            this.showNotice('Alamat katalog tidak valid. Muat ulang halaman dan coba lagi.');
            return;
          }

          this.catalogRequestController?.abort();
          const controller = new AbortController();
          this.catalogRequestController = controller;
          catalog.setAttribute('aria-busy', 'true');
          try {
            const response = await fetch(url, {
              headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
              credentials: 'same-origin',
              signal: controller.signal,
            });
            const responseUrl = new URL(response.url);
            if (!response.ok || responseUrl.origin !== window.location.origin || responseUrl.pathname !== this.catalogPath) {
              throw new Error(`Catalog request failed with status ${response.status}.`);
            }

            const documentContent = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextCatalog = documentContent.querySelector('#catalog-content');
            if (!nextCatalog) {
              throw new Error('Catalog response did not contain the expected content.');
            }

            const activeSearch = document.activeElement?.matches('input[name="q"]') === true;
            const searchSelection = activeSearch
              ? [document.activeElement.selectionStart, document.activeElement.selectionEnd]
              : null;
            const scrollPosition = window.scrollY;
            const horizontalScrollPosition = window.scrollX;
            const categoryStripScrollPosition = catalog.querySelector('[x-ref="catalogCategoryStrip"]')?.scrollLeft ?? 0;
            const replaceCatalog = () => {
              catalog.replaceWith(nextCatalog);
              window.Alpine.initTree(nextCatalog);
              window.dispatchEvent(new CustomEvent('catalog:updated', { detail: { root: nextCatalog } }));
              const nextCategoryStrip = nextCatalog.querySelector('[x-ref="catalogCategoryStrip"]');
              if (nextCategoryStrip) {
                nextCategoryStrip.scrollLeft = categoryStripScrollPosition;
              }
            };
            const supportsViewTransition = typeof document.startViewTransition === 'function'
              && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (supportsViewTransition) {
              await document.startViewTransition(replaceCatalog).updateCallbackDone;
            } else {
              replaceCatalog();
            }
            if (updateHistory) {
              const method = replaceHistory ? 'replaceState' : 'pushState';
              window.history[method]({ catalog: true }, '', url);
            }
            if (activeSearch) {
              const nextSearch = nextCatalog.querySelector('input[name="q"]');
              nextSearch?.focus({ preventScroll: true });
              if (nextSearch && searchSelection[0] !== null && searchSelection[1] !== null) {
                nextSearch.setSelectionRange(searchSelection[0], searchSelection[1]);
              }
            }
            window.scrollTo(horizontalScrollPosition, scrollPosition);
          } catch (error) {
            if (error.name !== 'AbortError') {
              console.error('Failed to update the catalog.', error);
              this.showNotice('Katalog gagal diperbarui. Periksa koneksi lalu coba lagi.');
            }
          } finally {
            if (this.catalogRequestController === controller) {
              this.catalogRequestController = null;
              document.getElementById('catalog-content')?.removeAttribute('aria-busy');
            }
          }
        },
        initCart() {
          try {
            const successNotice = JSON.parse(
              sessionStorage.getItem('inventrack-loan-success') || 'null'
            );
            if (
              successNotice
              && typeof successNotice.message === 'string'
              && Number.isFinite(successNotice.expiresAt)
              && successNotice.expiresAt >= Date.now()
            ) {
              window.showToast(successNotice.message, 'success', 3500, 'Pengajuan berhasil');
            }
          } catch {}
          sessionStorage.removeItem('inventrack-loan-success');

          try {
            const savedCart = JSON.parse(localStorage.getItem(this.cartStorageKey) || '[]');
            this.cart = Array.isArray(savedCart)
              ? savedCart.filter(item => item && typeof item.id === 'string' && /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(item.id) && Number.isInteger(item.quantity) && item.quantity > 0)
              : [];
          } catch {
            this.cart = [];
          }
          try {
            const savedSelection = JSON.parse(sessionStorage.getItem(`${this.cartStorageKey}-selection`) || 'null');
            this.selectedCartItemIds = Array.isArray(savedSelection)
              ? savedSelection.filter(id => typeof id === 'string' && this.cart.some(item => item.id === id))
              : this.cart.map(item => item.id);
          } catch {
            this.selectedCartItemIds = this.cart.map(item => item.id);
          }
          if (document.querySelector('form[data-cart-submission]') && this.cart.length > 0) {
            this.refreshCartItems().catch(error => {
              console.error('Failed to refresh borrower cart items.', error);
              this.showNotice('Keranjang belum dapat diperbarui. Periksa koneksi lalu coba lagi.');
            });
          }
        },
        openCart() {
          this.cartOpen = true;
          this.refreshCartItems().catch(error => {
            console.error('Failed to refresh borrower cart items.', error);
            this.showNotice('Keranjang belum dapat diperbarui. Periksa koneksi lalu coba lagi.');
          });
        },
        async refreshCartItems() {
          if (this.cartSyncPromise) {
            return this.cartSyncPromise;
          }
          if (this.cart.length === 0) {
            return;
          }

          const request = (async () => {
            const itemsById = new Map();
            const ids = [...new Set(this.cart.map(item => item.id))];
            const endpoint = new URL(this.cartItemsUrl, window.location.href);
            if (endpoint.origin !== window.location.origin) {
              throw new Error('Cart item endpoint must use the current origin.');
            }

            for (let offset = 0; offset < ids.length; offset += 50) {
              const url = new URL(endpoint);
              ids.slice(offset, offset + 50).forEach(id => url.searchParams.append('ids[]', id));
              const response = await fetch(url, {
                headers: {
                  'Accept': 'application/json',
                  'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                cache: 'no-store',
              });
              const contentType = response.headers.get('content-type') || '';
              if (!response.ok || response.redirected || !contentType.includes('application/json')) {
                throw new Error(`Cart item refresh failed with status ${response.status}.`);
              }

              const payload = await response.json();
              if (!Array.isArray(payload.items)) {
                throw new Error('Cart item refresh returned an invalid response.');
              }
              payload.items.forEach(item => {
                if (
                  !item
                  || typeof item.id !== 'string'
                  || typeof item.name !== 'string'
                  || typeof item.category !== 'string'
                  || !Number.isInteger(item.stock)
                  || item.stock < 0
                ) {
                  throw new Error('Cart item refresh returned invalid item data.');
                }
                itemsById.set(item.id, item);
              });
            }

            const deletedItems = [];
            const refreshedCart = [];
            const availableIds = new Set();
            for (const savedItem of this.cart) {
              const currentItem = itemsById.get(savedItem.id);
              if (!currentItem) {
                deletedItems.push(savedItem);
                continue;
              }

              refreshedCart.push({
                ...savedItem,
                ...currentItem,
                quantity: currentItem.stock > 0
                  ? Math.min(savedItem.quantity, currentItem.stock)
                  : savedItem.quantity,
              });
              if (currentItem.stock > 0) {
                availableIds.add(savedItem.id);
              }
            }

            this.cart = refreshedCart;
            this.selectedCartItemIds = this.selectedCartItemIds.filter(id => availableIds.has(id));
            this.persistCart();
            this.persistCartSelection();

            if (deletedItems.length > 0) {
              const names = deletedItems.map(item => item.name).join(', ');
              window.showToast(`${names} sudah dihapus dari katalog dan dikeluarkan dari keranjang.`, 'warning');
            }
          })();

          this.cartSyncPromise = request;
          try {
            await request;
          } finally {
            if (this.cartSyncPromise === request) {
              this.cartSyncPromise = null;
            }
          }
        },
        persistCart() {
          localStorage.setItem(this.cartStorageKey, JSON.stringify(this.cart));
        },
        addToCart(item) {
          if (!Number.isInteger(item.stock) || item.stock < 1) {
            this.showNotice(`${item.name} sedang tidak memiliki stok tersedia.`);
            return;
          }

          const existingItem = this.cart.find(cartItem => cartItem.id === item.id);
          if (existingItem) {
            if (existingItem.quantity >= item.stock) {
              this.showNotice('Jumlah di keranjang sudah mencapai stok yang tersedia.');
              return;
            }
            existingItem.quantity += 1;
          } else {
            this.cart.push({ ...item, quantity: 1 });
          }
          if (!this.selectedCartItemIds.includes(item.id)) {
            this.selectedCartItemIds.push(item.id);
            this.persistCartSelection();
          }
          this.persistCart();
          window.showToast(`${item.name} ditambahkan ke keranjang.`, 'success', 2500, 'Ditambahkan ke keranjang');
        },
        openLoanModal(item) {
          if (!Number.isInteger(item.stock) || item.stock < 1) {
            this.showNotice(`${item.name} sedang tidak memiliki stok tersedia.`);
            return;
          }

          this.selectedLoanItem = item;
          this.loanQuantity = 1;
          this.loanModalOpen = true;
        },
        updateQuantity(item, quantity) {
          const nextQuantity = Number.parseInt(quantity, 10);
          if (!Number.isInteger(nextQuantity) || nextQuantity < 1) {
            this.removeFromCart(item.id);
            return;
          }
          item.quantity = Math.min(nextQuantity, item.stock);
          this.persistCart();
        },
        removeFromCart(itemId) {
          this.cart = this.cart.filter(item => item.id !== itemId);
          this.selectedCartItemIds = this.selectedCartItemIds.filter(id => id !== itemId);
          this.persistCart();
          this.persistCartSelection();
        },
        toggleCartItem(itemId, selected) {
          this.selectedCartItemIds = selected
            ? [...new Set([...this.selectedCartItemIds, itemId])]
            : this.selectedCartItemIds.filter(id => id !== itemId);
          this.persistCartSelection();
        },
        isCartItemSelected(itemId) {
          return this.selectedCartItemIds.includes(itemId);
        },
        persistCartSelection() {
          // ASVS V14.3.3: session storage contains only selected inventory IDs, not user or loan data.
          sessionStorage.setItem(`${this.cartStorageKey}-selection`, JSON.stringify(this.selectedCartItemIds));
        },
        removeSubmittedItems(itemIds) {
          const submittedIds = Array.isArray(itemIds) ? itemIds.filter(id => typeof id === 'string') : [];
          this.cart = this.cart.filter(item => !submittedIds.includes(item.id));
          this.selectedCartItemIds = this.selectedCartItemIds.filter(id => !submittedIds.includes(id));
          this.persistCart();
          this.persistCartSelection();
        },
        clearCart() {
          this.cart = [];
          this.selectedCartItemIds = [];
          localStorage.removeItem(this.cartStorageKey);
          sessionStorage.removeItem(`${this.cartStorageKey}-selection`);
        },
        get itemCount() {
          return this.cart.length;
        },
        get selectedCartItems() {
          return this.cart.filter(item => this.selectedCartItemIds.includes(item.id));
        },
        showNotice(message) {
          window.showToast(message, 'error');
        },
        goToApply() {
          if (this.isOpeningApply) {
            return;
          }
          this.isOpeningApply = true;
          this.refreshCartItems()
            .then(() => {
              if (this.selectedCartItems.length === 0) {
                this.showNotice('Pilih setidaknya satu barang yang masih tersedia untuk diajukan.');
                return;
              }

              const destination = new URL(this.applyUrl, window.location.href);
              if (destination.origin !== window.location.origin) {
                throw new Error('Loan application URL must use the current origin.');
              }
              this.cartOpen = false;
              window.dispatchEvent(new CustomEvent('user:page-navigation-requested', {
                detail: { url: destination.href },
              }));
            })
            .catch(error => {
              console.error('Failed to refresh borrower cart before applying.', error);
              this.showNotice('Keranjang belum dapat diperbarui. Periksa koneksi lalu coba lagi.');
            })
            .finally(() => {
              this.isOpeningApply = false;
            });
        },
      };
    }
  </script>
</body>

</html>
