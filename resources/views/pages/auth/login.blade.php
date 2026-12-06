<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#006b70">
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/icon.svg') }}">
  <title>Login - InvenTrack</title>
  @fonts('poppins')
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <style>
    .login-page--transitioning {
      visibility: hidden;
      pointer-events: none;
    }

    @keyframes login-content-arrive {
      from {
        opacity: 0;
        transform: translateY(18px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes login-device-float {

      0%,
      100% {
        transform: translateY(0);
      }

      50% {
        transform: translateY(-7px);
      }
    }

    @keyframes login-light-drift {

      0%,
      100% {
        transform: scale(1.08);
        opacity: 1;
      }

      50% {
        transform: scale(0.88);
        opacity: 0.9;
      }
    }

    @keyframes login-mobile-watermark-drift {

      0%,
      100% {
        transform: translate(-50%, -50%) scale(1.08);
        opacity: 1;
      }

      50% {
        transform: translate(-50%, -50%) scale(0.88);
        opacity: 0.9;
      }
    }

    .login-brand-panel {
      background:
        radial-gradient(ellipse at 20% 12%, rgb(0 177 156 / 45%), transparent 42%),
        linear-gradient(148deg, #00b19c 0%, #007f78 42%, #00385a 100%);
      isolation: isolate;
    }

    .login-brand-content {
      position: relative;
      z-index: 1;
      gap: 0;
    }

    .login-watermark {
      position: absolute;
      top: calc(17% + 5px);
      left: calc(-0.08em + 5px);
      z-index: 0;
      width: max-content;
      pointer-events: none;
      user-select: none;
      color: #45b2a5;
      -webkit-text-fill-color: #45b2a5;
      background: linear-gradient(115deg, rgb(120 239 197 / 82%), rgb(48 157 147 / 82%) 48%, rgb(101 225 191 / 82%));
      background-clip: text;
      -webkit-background-clip: text;
      -webkit-text-stroke: 1.25px rgb(194 247 226 / 52%);
      filter: drop-shadow(0 4px 8.8px rgb(0 56 90 / 22%));
      font-size: calc(clamp(7.5rem, 16vw, 14rem) + 2px);
      font-weight: 700;
      letter-spacing: -0.09em;
      line-height: calc(0.72em + 5px);
      animation: login-light-drift 9s cubic-bezier(0.45, 0, 0.25, 1) infinite;
    }

    .login-hero-copy {
      position: relative;
      z-index: 2;
      max-width: clamp(20rem, 30vw, 26rem);
      animation: login-content-arrive 360ms both cubic-bezier(0.2, 0.7, 0.2, 1);
    }

    .login-hero-copy h1 {
      font-size: clamp(1.7rem, 3.4vw, 2.7rem);
      white-space: nowrap;
    }

    .login-hero-icon img {
      width: clamp(12rem, 24vw, 27rem);
      max-width: 100%;
      height: auto;
      object-fit: contain;
      filter: brightness(0) invert(1) drop-shadow(0 10px 7px rgb(0 0 0 / 18%));
      animation: login-device-float 5.5s ease-in-out infinite;
      will-change: transform;
    }

    .login-form-card {
      animation: login-content-arrive 320ms 40ms both cubic-bezier(0.2, 0.7, 0.2, 1);
    }

    .login-forgot-link {
      text-decoration: none;
    }

    .login-forgot-link iconify-icon {
      transition: transform 220ms cubic-bezier(.22, 1, .36, 1);
    }

    .login-forgot-link:hover iconify-icon {
      transform: translateX(3px);
    }

    .login-forgot-link:focus-visible {
      text-decoration: underline;
      text-underline-offset: 4px;
    }

    .login-mobile-logo {
      display: none;
    }

    .login-mobile-brand {
      display: none;
    }

    .login-heading-mobile {
      display: none;
    }

    @media (max-width: 1023px) {
      html {
        width: 100%;
        overflow-x: clip;
      }

      body {
        height: auto;
        width: 100%;
        max-width: 100%;
        min-height: 100dvh;
        padding: 0;
        overflow-x: clip;
        overflow-y: auto;
        background: #006b70;
      }

      .login-page {
        display: block;
        width: 100%;
        max-width: 100%;
        height: auto;
        min-height: 100dvh;
        overflow-x: clip;
        overflow-y: visible;
        border-radius: 0;
        box-shadow: none;
        background: #006b70;
      }

      .login-brand-panel {
        display: none;
        position: absolute;
        inset: 0 0 auto;
        min-height: 0;
        height: clamp(13rem, 34dvh, 16rem);
        border-radius: 0 0 2rem 2rem;
      }

      .login-watermark {
        top: 1.5rem;
        left: 50%;
        font-size: clamp(5.5rem, 19vw, 7.5rem);
        opacity: 0.3;
        transform: translateX(-50%);
        animation: none;
      }

      .login-brand-content {
        display: none;
      }

      .login-divider {
        display: none;
      }

      .login-form-section {
        position: relative;
        inset: auto;
        z-index: 1;
        width: 100%;
        max-width: 100%;
        flex-direction: column;
        height: auto;
        min-height: 100dvh;
        align-items: center;
        justify-content: center;
        gap: 0;
        overflow: visible;
        padding: 0;
      }

      .login-mobile-brand {
        position: relative;
        isolation: isolate;
        display: flex;
        width: 100%;
        flex: 0 0 auto;
        flex-direction: column;
        align-items: center;
        gap: 0;
        text-align: center;
        transform: translateY(-3rem);
      }

      .login-mobile-watermark {
        position: absolute;
        top: 50%;
        left: calc(50% - 12.5mm);
        z-index: 0;
        display: block;
        width: calc(100vw - 30mm);
        pointer-events: none;
        user-select: none;
        color: #45b2a5;
        -webkit-text-fill-color: #45b2a5;
        background: linear-gradient(115deg, rgb(120 239 197 / 82%), rgb(48 157 147 / 82%) 48%, rgb(101 225 191 / 82%));
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-stroke: 1px rgb(194 247 226 / 42%);
        filter: drop-shadow(0 4px 8px rgb(0 56 90 / 22%));
        font-size: clamp(3.5rem, 30vw, 11rem);
        font-weight: 700;
        letter-spacing: -0.09em;
        line-height: calc(0.72em + 1mm);
        text-align: left;
        animation: login-mobile-watermark-drift 9s cubic-bezier(0.45, 0, 0.25, 1) infinite;
      }

      .login-mobile-brand h1 {
        display: none;
        color: #fff;
        font-size: 1.8rem;
        font-weight: 750;
        letter-spacing: 0.02em;
        line-height: 1;
      }

      .login-mobile-brand p {
        display: none;
        margin-top: 0.35rem;
        color: rgb(255 255 255 / 82%);
        font-size: 0.875rem;
        line-height: 1.25rem;
      }

      .login-mobile-brand-mark {
        position: relative;
        z-index: 1;
        height: clamp(9rem, 32vw, 12rem);
        width: min(100%, 20rem);
        flex: 0 0 auto;
        border: 0;
        border-radius: 0;
        background: transparent;
        transform: translateX(0.3rem);
      }

      .login-mobile-brand-mark img {
        display: block;
        width: clamp(12rem, 50vw, 20rem);
        height: auto;
        filter: brightness(0) invert(1);
      }

      .login-mobile-brand-mark::before {
        content: none;
      }

      .login-form-card {
        max-height: none;
        width: 100%;
        max-width: none;
        margin-top: 0;
        overflow: visible;
        display: flex;
        min-height: 100dvh;
        flex-direction: column;
        justify-content: center;
        border: 0;
        border-radius: 0;
        background: transparent;
        padding: clamp(1.4rem, 6dvh, 2.5rem) clamp(1.15rem, 6vw, 2rem);
        box-shadow: none;
      }

      .login-form-heading {
        margin-bottom: 1.5rem;
        border-bottom: 0;
        padding-bottom: 0;
        text-align: center;
      }

      .login-form-heading h2 {
        display: none;
        color: #7cf0d2;
        font-size: 1.7rem;
        font-weight: 750;
        letter-spacing: -0.025em;
      }

      .login-heading-desktop {
        display: inline;
      }

      .login-heading-mobile {
        display: none;
      }

      .login-form-heading p {
        display: block;
        margin-top: 0.5rem;
        color: #83a4a2;
        font-size: 0.875rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        line-height: 1.4;
      }

      .login-mobile-logo {
        display: none;
      }

      .login-form-fields {
        gap: 1.25rem;
      }

      .login-form-fields label {
        color: rgb(255 255 255 / 92%);
      }

      .login-form-fields input::placeholder {
        color: #688681;
      }

      .login-forgot-link {
        color: #d3fff3;
      }

      .login-form-fields #loginBtn {
        max-width: none;
        background: #00d9a1;
        color: #fff;
        color: #003f38;
        box-shadow: 0 3px 8px rgb(0 63 56 / 20%);
      }

      .login-form-fields #loginBtn:hover {
        background: #00c894;
      }

      .login-mobile-footer {
        width: 100%;
        color: rgb(255 255 255 / 68%);
        font-size: 0.75rem;
        text-align: center;
      }
    }

    @media (min-width: 1024px) {
      .login-brand-panel {
        clip-path: polygon(0 0, 100% 0, 82% 100%, 0 100%);
      }

      .login-brand-content {
        padding-top: 0;
        padding-bottom: 0;
        transform: translateX(clamp(1rem, 2.5vw, 2.5rem));
      }

      .login-divider {
        position: absolute;
        z-index: 5;
        top: -2%;
        bottom: -2%;
        left: 0;
        width: 100%;
        filter: drop-shadow(0 4px 7px rgb(0 56 90 / 20%));
        pointer-events: none;
      }

      .login-divider::before {
        position: absolute;
        inset: 0;
        background: #00385a;
        clip-path: polygon(51.3% 0, 54.9% 0, 45.4% 100%, 41.8% 100%);
        content: "";
      }

      .login-divider::after {
        position: absolute;
        inset: 0;
        background: #0098b1;
        clip-path: polygon(54.9% 0, 56.5% 0, 47% 100%, 45.4% 100%);
        content: "";
      }

      .login-divider-accent {
        position: absolute;
        inset: 0;
        background: #00B19C;
        clip-path: polygon(49.7% 0, 51.3% 0, 41.8% 100%, 40.2% 100%);
      }
    }

    .login-modal {
      opacity: 0;
      visibility: hidden;
      pointer-events: none;
      transition: opacity 180ms ease, visibility 180ms ease;
    }

    .login-modal.active {
      opacity: 1;
      visibility: visible;
      pointer-events: auto;
    }

    .login-modal-card {
      transform: translateY(8px);
      transition: transform 180ms ease;
    }

    .login-modal.active .login-modal-card {
      transform: translateY(0);
    }

    @keyframes login-error-countdown {
      to {
        transform: scaleX(0);
      }
    }

    .login-error-countdown {
      animation: login-error-countdown 4000ms linear forwards;
    }

    @media (max-height: 680px) and (min-width: 1024px) {
      .login-form-card {
        padding-top: 1.25rem;
        padding-bottom: 1.25rem;
      }

      .login-form-heading {
        margin-bottom: 1.25rem;
      }

      .login-form-fields {
        gap: 1rem;
      }
    }

    @media (max-width: 1023px) and (max-height: 620px) {
      body {
        padding: 0;
      }

      .login-page,
      .login-form-section {
        min-height: 100dvh;
      }

      .login-form-section {
        gap: 0.75rem;
        padding: 0;
      }

      .login-mobile-brand {
        gap: 0.4rem;
      }

      .login-mobile-brand-mark {
        height: 5.5rem;
        width: min(100%, 12rem);
      }

      .login-mobile-brand-mark img {
        width: clamp(10rem, 40vw, 15rem);
      }

      .login-mobile-brand {
        transform: translateY(-1.5rem);
      }

      .login-mobile-brand p,
      .login-mobile-footer {
        display: none;
      }

      .login-mobile-brand h1 {
        font-size: 1.55rem;
      }

      .login-form-heading {
        margin-bottom: 1rem;
      }

      .login-form-card {
        min-height: 100dvh;
        padding: 1rem 1.1rem;
      }

      .login-form-heading h2 {
        font-size: 1.65rem;
      }

      .login-form-fields {
        gap: 0.75rem;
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
        will-change: auto !important;
      }

      .login-page {
        opacity: 1;
        transform: none;
        animation: none;
      }

      .login-error-countdown {
        animation: none;
        transform: scaleX(1);
      }
    }
  </style>
</head>

<body class="h-dvh min-h-dvh overflow-hidden bg-white font-sans antialiased text-slate-900">
  <x-auth.session-notice />
  <x-auth.door-transition variant="submit" />
  <main class="login-page relative isolate h-dvh min-h-dvh overflow-hidden lg:grid lg:grid-cols-2">
    <section
      class="login-brand-panel absolute inset-0 z-0 flex h-full min-h-0 flex-col justify-between overflow-hidden px-6 py-6 text-white sm:px-12 sm:py-8 lg:relative lg:inset-auto lg:z-auto lg:h-dvh lg:px-10 lg:py-7 xl:px-14"
      aria-label="Tentang InvenTrack">
      <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
        <span class="login-watermark">INVENT<br>TRACK</span>
        <span class="absolute inset-0 opacity-[0.08]"
          style="background-image: linear-gradient(rgb(255 255 255 / 35%) 1px, transparent 1px), linear-gradient(90deg, rgb(255 255 255 / 35%) 1px, transparent 1px); background-size: 44px 44px;"></span>
      </div>

      <div class="login-brand-content mx-auto flex min-h-0 w-full max-w-xl flex-1 flex-col justify-center lg:mx-0">
        <div class="login-hero-icon flex w-full shrink-0 items-center justify-center" aria-hidden="true">
          <img src="{{ asset('assets/icon.svg') }}" alt="">
        </div>
        <div class="login-hero-copy">
          <h1 class="text-4xl font-semibold tracking-tight xl:text-[clamp(2.5rem,4.2vw,3.25rem)]">Halo, Pengguna...</h1>
          <p class="mt-3 max-w-lg text-base leading-7 text-white/85 xl:text-lg xl:leading-[1.55]">
            Masuk ke InvenTrack untuk mencatat barang, ruangan, rak, dan peminjaman jurusan secara terpusat dan
            tertelusuri.
          </p>
        </div>
      </div>

      <footer
        class="relative z-10 hidden border-t border-white/25 pt-3 text-center text-xs text-white/90 sm:text-sm lg:block">
        © {{ date('Y') }} InvenTrack · Sistem Inventaris Jurusan
      </footer>
    </section>

    <div class="login-divider hidden lg:block" aria-hidden="true">
      <span class="login-divider-accent"></span>
    </div>

    <section
      class="login-form-section absolute inset-0 z-10 flex h-full items-center justify-center overflow-y-auto px-4 py-4 sm:px-8 lg:relative lg:inset-auto lg:z-10 lg:h-dvh lg:px-8 lg:py-6 xl:px-12"
      aria-label="Form masuk">
      <div
        class="login-form-card relative z-10 max-h-full w-full max-w-[27rem] overflow-y-auto rounded-[1.6rem] border border-slate-100 bg-white px-5 py-6 shadow-[0_18px_60px_rgba(0,56,90,0.12)] sm:rounded-none sm:border-0 sm:bg-transparent sm:px-8 sm:py-7 sm:shadow-none sm:backdrop-blur-none lg:max-h-[calc(100dvh-3rem)]">
        <div class="login-mobile-brand flex-col items-center lg:hidden">
          <span class="login-mobile-watermark" aria-hidden="true">INVENT<br>TRACK</span>
          <span class="login-mobile-brand-mark flex items-center justify-center" aria-hidden="true">
            <img src="{{ asset('assets/icon.svg') }}" alt="" class="h-9 w-9 object-contain">
          </span>
        </div>
        <header class="login-form-heading mb-5 border-b border-[#d8e2e0] pb-4 text-center">
          <h2 class="text-[2.4rem] font-bold leading-none tracking-tight text-[#00385a] sm:text-[2.6rem]">
            <span class="login-heading-desktop">InvenTrack</span>
            <span class="login-heading-mobile">Masuk ke akun</span>
          </h2>
          <p class="mt-2 text-sm font-semibold tracking-[0.04em] text-[#83a4a2]">Masukkan username dan password Anda.
          </p>
        </header>

        @if (session('info'))
          <div x-data="{ visible: true }">
            <template x-teleport="body">
              <div x-show="visible" x-transition.opacity
                class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/45 p-4"
                @click.self="visible = false" role="presentation">
                <section x-show="visible" x-transition
                  class="w-full max-w-lg rounded-2xl border border-amber-200 bg-gradient-to-br from-white to-amber-50 p-5 shadow-[0_24px_70px_rgba(180,83,9,0.18)] sm:p-6"
                  role="dialog" aria-modal="true" aria-labelledby="login-info-title">
                  <div class="flex items-start gap-3">
                    <span
                      class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                      <iconify-icon icon="mdi:information-variant-circle" width="25"
                        aria-hidden="true"></iconify-icon>
                    </span>
                    <div class="min-w-0 flex-1 pt-0.5">
                      <p id="login-info-title" class="text-base font-extrabold text-amber-950">Informasi akun</p>
                      <p class="mt-1 text-sm leading-6 text-amber-900">{{ session('info') }}</p>
                    </div>
                    <button type="button" @click="visible = false" aria-label="Tutup informasi"
                      class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-amber-700/60 transition hover:bg-amber-100 hover:text-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-500">
                      <iconify-icon icon="mdi:close" width="18" aria-hidden="true"></iconify-icon>
                    </button>
                  </div>
                </section>
              </div>
            </template>
          </div>
        @endif

        @if ($errors->any())
          <div x-data="{ visible: true }" x-init="window.setTimeout(() => visible = false, 4000)">
            <template x-teleport="body">
              <div x-show="visible" x-transition:enter="transition ease-out duration-500"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/45 p-4 backdrop-blur-sm"
                @click.self="visible = false" role="presentation">
                <section x-show="visible" x-transition:enter="transition ease-out duration-500"
                  x-transition:enter-start="translate-y-6 scale-95 opacity-0"
                  x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                  x-transition:leave="transition ease-in duration-300"
                  x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                  x-transition:leave-end="translate-y-4 scale-95 opacity-0"
                  class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-rose-200 bg-gradient-to-br from-white via-rose-50 to-orange-50 p-5 shadow-[0_24px_70px_rgba(190,24,93,0.18)] sm:p-6"
                  role="dialog" aria-modal="true" aria-labelledby="login-error-title">
                  <div class="absolute inset-x-0 top-0 h-1 overflow-hidden bg-rose-100" aria-hidden="true">
                    <span
                      class="login-error-countdown block h-full origin-left bg-gradient-to-r from-rose-500 to-orange-400"></span>
                  </div>
                  <div class="flex items-start gap-3">
                    <span
                      class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                      <iconify-icon icon="mdi:alert-circle" width="25" aria-hidden="true"></iconify-icon>
                    </span>
                    <div class="min-w-0 flex-1 pt-0.5">
                      <p id="login-error-title" class="text-base font-extrabold text-rose-950">
                        {{ $errors->has('role') ? 'Akses akun tidak tersedia' : ($errors->has('service') ? 'Login sementara tidak tersedia' : 'Periksa username dan password') }}
                      </p>
                      <p class="mt-1 text-sm leading-6 text-rose-900/80">
                        @if ($errors->has('service'))
                          Layanan login sedang mengalami gangguan. Silakan coba lagi nanti.
                        @elseif ($errors->has('role'))
                          Silakan hubungi administrator untuk memastikan hak akses akun Anda.
                        @else
                          Informasi login belum cocok. Periksa kembali username dan password Anda.
                        @endif
                      </p>
                      @if ($errors->has('service'))
                        <ul class="mt-3 space-y-2">
                          @foreach ($errors->get('service') as $error)
                            <li
                              class="rounded-xl border border-rose-100 bg-white/80 px-3 py-2 text-sm leading-5 text-rose-800">
                              {{ $error }}
                            </li>
                          @endforeach
                        </ul>
                      @elseif ($errors->has('role'))
                        <ul class="mt-3 space-y-2">
                          @foreach ($errors->get('role') as $error)
                            <li
                              class="flex items-start gap-2 rounded-xl border border-rose-100 bg-white/80 px-3 py-2 text-sm leading-5 text-rose-800">
                              <iconify-icon icon="mdi:alert-circle-outline" class="mt-0.5 shrink-0" width="16"
                                aria-hidden="true"></iconify-icon>
                              <span>{{ $error }}</span>
                            </li>
                          @endforeach
                        </ul>
                      @endif
                    </div>
                    <button type="button" @click="visible = false" aria-label="Tutup pesan kesalahan"
                      class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-rose-700/60 transition hover:bg-rose-100 hover:text-rose-900 focus:outline-none focus:ring-2 focus:ring-rose-500">
                      <iconify-icon icon="mdi:close" width="18" aria-hidden="true"></iconify-icon>
                    </button>
                  </div>
                </section>
              </div>
            </template>
          </div>
        @endif

        <p id="loginFeedback"
          class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert"
          aria-live="assertive" tabindex="-1"></p>

        <form action="{{ route('login') }}" method="POST" class="login-form-fields flex flex-col gap-4"
          id="loginForm">
          @csrf

          <div>
            <label for="username" class="mb-2 block text-sm font-semibold text-[#607471]">Username</label>
            <div class="group relative">
              <iconify-icon icon="mdi:account-outline"
                class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors group-focus-within:text-[#008f82]"
                aria-hidden="true"></iconify-icon>
              <input type="text" id="username" name="username" value="{{ old('username') }}" required
                maxlength="255" autocomplete="username" placeholder="Masukkan Username" @class([
                    'min-h-12 w-full rounded-xl border bg-white py-3 pl-11 pr-4 text-slate-900 outline-none transition placeholder:text-[#83a4a2] focus:ring-2',
                    'border-rose-300 focus:border-rose-400 focus:ring-rose-500/10' => $errors->has(
                        'username'),
                    'border-[#c9d8d6] focus:border-[#00a995] focus:ring-[#00a995]/10' => !$errors->has(
                        'username'),
                ])
                @if ($errors->has('username')) aria-invalid="true" aria-describedby="username-error" @endif>
            </div>
            @error('username')
              <p id="username-error" class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
            @enderror
          </div>

          <div>
            <label for="password" class="mb-2 block text-sm font-semibold text-[#607471]">Password</label>
            <div class="group relative">
              <iconify-icon icon="mdi:lock-outline"
                class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors group-focus-within:text-[#008f82]"
                aria-hidden="true"></iconify-icon>
              <input type="password" id="password" name="password" required autocomplete="current-password"
                placeholder="Masukkan Password" @class([
                    'min-h-12 w-full rounded-xl border bg-white py-3 pl-11 pr-14 text-slate-900 outline-none transition placeholder:text-[#83a4a2] focus:ring-2',
                    'border-rose-300 focus:border-rose-400 focus:ring-rose-500/10' => $errors->has(
                        'password'),
                    'border-[#c9d8d6] focus:border-[#00a995] focus:ring-[#00a995]/10' => !$errors->has(
                        'password'),
                ])
                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
              <button type="button" id="togglePassword"
                class="absolute inset-y-0 right-0 my-auto flex h-11 w-11 items-center justify-center rounded-lg text-slate-400 transition hover:text-[#00385a] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#008f82] hidden"
                aria-label="Tampilkan password">
                <iconify-icon icon="mdi:eye-outline" id="eyeIcon" class="text-xl"
                  aria-hidden="true"></iconify-icon>
              </button>
            </div>
            @error('password')
              <p id="password-error" class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
            @enderror
          </div>

          {{-- <div class="flex justify-end">
            <a href="{{ route('password.request') }}" id="forgotPasswordLink"
              class="login-forgot-link inline-flex min-h-11 items-center gap-1.5 py-2 text-sm font-semibold text-[#007f78] transition-colors duration-200 hover:text-[#005d54]">
              Lupa password?
              <iconify-icon icon="mdi:arrow-right" aria-hidden="true"></iconify-icon>
            </a>
          </div> --}}

          <button type="submit" id="loginBtn" aria-busy="false"
            class="relative mx-auto flex min-h-4 w-full max-w-none items-center justify-center gap-2 rounded-lg bg-[#00d9a1] px-2 py-2 text-lg font-bold text-[#003f38] shadow-[0_3px_8px_rgba(0,63,56,0.2)] transition hover:bg-[#00c894] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#00385a] disabled:cursor-wait disabled:opacity-70 sm:max-w-44">
            <span class="btn-text">Masuk</span>
            <iconify-icon id="loginSpinner" icon="mdi:loading" class="hidden animate-spin text-base"
              aria-hidden="true"></iconify-icon>
          </button>
        </form>
        <footer class="login-mobile-footer mt-5 lg:hidden">
          © {{ date('Y') }} InvenTrack · Sistem Inventaris Jurusan
        </footer>
      </div>
    </section>
  </main>

  <script>
    (() => {
      const togglePassword = document.getElementById('togglePassword');
      const passwordInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eyeIcon');

      const updatePasswordToggleVisibility = () => {
        const hasPassword = passwordInput.value.length > 0;
        togglePassword.classList.toggle('hidden', !hasPassword);

        if (!hasPassword && passwordInput.type === 'text') {
          passwordInput.type = 'password';
          togglePassword.setAttribute('aria-label', 'Tampilkan password');
          eyeIcon.setAttribute('icon', 'mdi:eye-outline');
        }
      };

      passwordInput.addEventListener('input', updatePasswordToggleVisibility);
      passwordInput.addEventListener('change', updatePasswordToggleVisibility);
      updatePasswordToggleVisibility();

      togglePassword.addEventListener('click', () => {
        const isVisible = passwordInput.type === 'text';
        passwordInput.type = isVisible ? 'password' : 'text';
        togglePassword.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
        eyeIcon.setAttribute('icon', isVisible ? 'mdi:eye-outline' : 'mdi:eye-off-outline');
      });

      const loginForm = document.getElementById('loginForm');
      const loginBtn = document.getElementById('loginBtn');
      const loginFeedback = document.getElementById('loginFeedback');
      const loginButtonText = loginBtn.querySelector('.btn-text');
      const loginSpinner = document.getElementById('loginSpinner');
      let loginTransitionStarted = false;

      loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (loginTransitionStarted || loginBtn.disabled) return;

        let safeResponseErrorMessage = null;
        loginBtn.disabled = true;
        loginBtn.setAttribute('aria-busy', 'true');
        loginSpinner.classList.remove('hidden');
        loginFeedback.textContent = '';
        loginFeedback.classList.add('hidden');

        try {
          const response = await fetch(loginForm.action, {
            method: 'POST',
            headers: {
              Accept: 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(loginForm),
            credentials: 'same-origin',
          });
          let responseData;

          try {
            responseData = await response.json();
          } catch {
            throw new Error('Respons login tidak dapat diproses. Silakan coba lagi.');
          }

          if (!response.ok) {
            const validationErrors = responseData.errors && typeof responseData.errors === 'object' ?
              Object.values(responseData.errors).flat() : [];
            const firstValidationError = validationErrors.find((message) => typeof message === 'string');

            if (response.status === 422) {
              // ASVS 16.5.1: Keep credential failures generic to avoid revealing account state.
              safeResponseErrorMessage = firstValidationError || responseData.message ||
                'Username atau password salah. Periksa kembali lalu coba lagi.';
            }

            throw new Error(safeResponseErrorMessage || responseData.message || 'Login gagal. Silakan coba lagi.');
          }

          if (typeof responseData.redirect_url !== 'string') {
            throw new Error('Tujuan login tidak tersedia. Silakan coba lagi.');
          }

          const redirectUrl = new URL(responseData.redirect_url, window.location.origin);
          if (redirectUrl.origin !== window.location.origin) {
            throw new Error('Tujuan login tidak valid. Silakan coba lagi.');
          }

          const destinationPageRequest = fetch(redirectUrl.href, {
            headers: {
              Accept: 'text/html'
            },
            credentials: 'same-origin',
            cache: 'no-store',
          }).then(async (pageResponse) => {
            const pageUrl = new URL(pageResponse.url, redirectUrl.href);
            const contentType = pageResponse.headers.get('content-type') || '';
            if (!pageResponse.ok || pageUrl.origin !== window.location.origin || !contentType.includes(
                'text/html')) {
              throw new Error('Halaman tujuan login tidak dapat dimuat.');
            }

            return {
              html: await pageResponse.text(),
              url: pageUrl.href
            };
          });

          const showDestinationPage = async () => {
            try {
              const destinationPage = await destinationPageRequest;
              window.history.replaceState(window.history.state, '', destinationPage.url);
              document.open();
              document.write(destinationPage.html);
              document.close();
            } catch (error) {
              console.error('Unable to display the authenticated page without a full navigation.', error);
              window.location.assign(redirectUrl.href);
            }
          };

          loginTransitionStarted = true;
          loginSpinner.classList.add('hidden');
          loginBtn.setAttribute('aria-busy', 'false');

          const loginPage = document.querySelector('.login-page');
          const submitTransition = document.querySelector('.login-door-transition--submit');
          const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

          if (!submitTransition || reducedMotion) {
            await showDestinationPage();
            return;
          }

          loginPage?.setAttribute('inert', '');
          loginPage?.classList.add('login-page--transitioning');
          const leftDoor = submitTransition.querySelector('.login-door-panel--left');
          submitTransition.classList.add('is-active');
          submitTransition.removeAttribute('aria-hidden');

          let redirected = false;
          const redirectAfterOpening = () => {
            if (redirected) return;
            redirected = true;
            showDestinationPage();
          };

          leftDoor?.addEventListener('animationend', (animationEvent) => {
            if (animationEvent.target === leftDoor && animationEvent.animationName ===
              'login-door-open-left') {
              redirectAfterOpening();
            }
          }, {
            once: true
          });

          window.setTimeout(redirectAfterOpening, 1000);
        } catch (error) {
          loginBtn.disabled = false;
          loginBtn.setAttribute('aria-busy', 'false');
          loginButtonText.textContent = 'Masuk';
          loginSpinner.classList.add('hidden');
          loginFeedback.textContent = error instanceof TypeError ?
            'Koneksi ke server terputus. Periksa jaringan, lalu coba lagi.' :
            safeResponseErrorMessage ||
            (error instanceof Error && error.message === 'Layanan login sedang tidak tersedia. Silakan coba lagi nanti.' ?
              error.message : 'Login gagal. Silakan coba lagi.');
          loginFeedback.classList.remove('hidden');
          loginFeedback.focus();
        }
      });
    })();
  </script>
</body>

</html>
