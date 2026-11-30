@php
  $currentUser = auth()->user();
  $userInitial = $currentUser
      ? mb_strtoupper(mb_substr($currentUser->first_name ?: $currentUser->username, 0, 1))
      : 'A';
@endphp

<header
  x-data="{
    isScrolled: window.scrollY > 10,
    init() {
      this.handleScroll();
    },
    handleScroll() {
      this.isScrolled = window.scrollY > 10;
    }
  }"
  @scroll.window.passive="handleScroll()"
  :class="[
    isScrolled ? 'shadow-md' : 'shadow-none',
  ]"
  :style="isScrolled ? 'background: linear-gradient(90deg, #008b7a, #00d5a0)' : 'background: transparent'"
  class="user-navbar fixed inset-x-0 top-0 z-50 text-white shadow-none transition-[height,transform,background-color,box-shadow] duration-300 ease-out"
>
  <nav class="flex w-full items-center justify-between gap-2 px-3 transition-[height] duration-300 sm:gap-5 sm:px-8 lg:px-10"
    :class="isScrolled ? 'h-20' : 'h-[88px]'">
    <a data-user-navigation-link href="{{ route('user.beranda') }}" class="flex min-w-0 shrink items-center gap-2 sm:gap-3" aria-label="InvenTrack, Sistem Inventaris Jurusan">
      <span class="flex shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#a7f3e8] to-[#00bfa5] shadow-inner transition-[width,height] duration-300"
        :class="isScrolled ? 'h-[54px] w-[54px]' : 'h-14 w-14'">
        <img src="{{ asset('assets/icon.svg') }}" alt="" class="translate-x-0.5 object-contain transition-[width,height] duration-300"
          :class="isScrolled ? 'h-[42px] w-[42px]' : 'h-10 w-10'" aria-hidden="true">
      </span>
      <span class="min-w-0 leading-tight">
        <span class="block truncate text-[11px] font-bold tracking-wide min-[380px]:text-xs sm:text-sm md:text-base">InvenTrack</span>
        <span class="block max-w-[9rem] text-[8px] font-medium leading-tight text-white/85 min-[380px]:max-w-[12rem] min-[380px]:text-[9px] sm:max-w-none sm:text-[10px] md:text-xs">SISTEM INVENTARIS JURUSAN</span>
      </span>
    </a>

    <div class="hidden items-center gap-1 text-sm font-semibold md:flex lg:gap-6 lg:text-base">
      <a data-user-navigation-link href="{{ route('user.beranda') }}" class="rounded-md px-2 py-2 transition hover:bg-white/10">Beranda</a>
      <a data-user-navigation-link href="{{ route('user.catalog') }}" class="rounded-md px-2 py-2 transition hover:bg-white/10">Katalog</a>
      <a data-user-navigation-link href="{{ route('user.history', ['status' => 'active']) }}" class="rounded-md px-2 py-2 transition hover:bg-white/10">Riwayat Saya</a>
    </div>

    <div class="flex shrink-0 items-center gap-1 min-[380px]:gap-1.5 sm:gap-3">
      <button type="button" @click="openCart()" class="relative flex h-10 w-10 items-center justify-center rounded-full bg-[#c6e7f2] text-[#064765] transition hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:h-12 sm:w-12" aria-label="Buka keranjang">
        <iconify-icon icon="mdi:cart" class="text-xl sm:text-2xl" aria-hidden="true"></iconify-icon>
        <span x-show="itemCount > 0" x-text="itemCount" class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white"></span>
      </button>
      <x-user.notifikasi />
      <div class="relative" x-data="{ profileOpen: false }" @keydown.escape.window="profileOpen = false">
        <button type="button" @click.stop="profileOpen = !profileOpen" :aria-expanded="profileOpen.toString()" aria-haspopup="menu" class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-[#73f0bf] bg-gradient-to-br from-[#20c997] to-[#008b72] text-sm font-bold text-white shadow-[0_0_0_3px_rgba(0,177,156,0.18)] transition duration-200 hover:scale-105 hover:border-[#b4ffdc] hover:shadow-[0_0_0_4px_rgba(0,227,154,0.22)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:h-12 sm:w-12 sm:text-base" aria-label="Buka profil">
          {{ $userInitial }}
        </button>
        <div x-cloak x-show="profileOpen" @click.outside="profileOpen = false" x-transition.origin.top.right role="menu" class="absolute right-0 top-10 z-[60] w-[min(14rem,calc(100vw-1.5rem))] rounded-xl border border-slate-200 bg-white p-2 text-slate-700 shadow-xl sm:top-12">
          <div class="border-b border-slate-100 px-3 py-2">
            <p class="truncate text-sm font-semibold text-slate-900">{{ $currentUser?->first_name ? trim($currentUser->first_name.' '.$currentUser->last_name) : ($currentUser?->username ?? 'Pengguna') }}</p>
            <p class="mt-0.5 text-xs capitalize text-slate-500">{{ $currentUser?->role ?? 'Pengunjung' }}</p>
          </div>
          @auth
            <form action="{{ route('logout') }}" method="POST" data-logout-form>
              @csrf
              <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-600 transition hover:bg-rose-50"><iconify-icon icon="mdi:logout" aria-hidden="true"></iconify-icon> Keluar</button>
            </form>
          @else
            <a href="{{ route('login.index') }}" class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition hover:bg-slate-50">Masuk</a>
          @endauth
        </div>
      </div>
    </div>
  </nav>
</header>

<nav aria-label="Navigasi utama" class="user-mobile-tabs fixed inset-x-0 bottom-0 z-50 px-4 pb-[max(env(safe-area-inset-bottom),0.65rem)] pt-2 md:hidden">
  <div class="user-mobile-tabs-inner mx-auto grid max-w-md grid-cols-3 gap-1.5 rounded-[1.4rem] border border-white/80 bg-white/95 p-1.5 shadow-[0_-4px_30px_rgba(0,77,62,0.16),0_8px_24px_rgba(0,77,62,0.10)] backdrop-blur-xl">
    <a data-user-navigation-link href="{{ route('user.beranda') }}" @class(['user-mobile-tab', 'is-active' => request()->routeIs('user.beranda')]) @if(request()->routeIs('user.beranda')) aria-current="page" @endif>
      <span class="user-mobile-tab-icon"><iconify-icon icon="mdi:home" class="text-[22px]" aria-hidden="true"></iconify-icon></span><span>Home</span>
    </a>
    <a data-user-navigation-link href="{{ route('user.catalog') }}" @class(['user-mobile-tab', 'is-active' => request()->routeIs('user.catalog')]) @if(request()->routeIs('user.catalog')) aria-current="page" @endif>
      <span class="user-mobile-tab-icon"><iconify-icon icon="mdi:archive-outline" class="text-[22px]" aria-hidden="true"></iconify-icon></span><span>Katalog</span>
    </a>
    <a data-user-navigation-link href="{{ route('user.history', ['status' => 'active']) }}" @class(['user-mobile-tab', 'is-active' => request()->routeIs('user.history')]) @if(request()->routeIs('user.history')) aria-current="page" @endif>
      <span class="user-mobile-tab-icon"><iconify-icon icon="mdi:history" class="text-[22px]" aria-hidden="true"></iconify-icon></span><span>History</span>
    </a>
  </div>
</nav>
