<x-layout.user
  title="{{ match ($page) {'catalog' => 'Katalog Barang','apply' => 'Ajukan Peminjaman','history' => 'Riwayat Peminjaman',default => 'Beranda'} }} - InvenTrack">
  @if ($page === 'home')
    <style>
      @keyframes home-card-enter {
        from {
          opacity: 0;
          transform: translate3d(0, 12px, 0);
        }

        to {
          opacity: 1;
          transform: translate3d(0, 0, 0);
        }
      }

      @keyframes home-hero-arrive {
        from {
          opacity: 0;
          transform: translate3d(0, 12px, 0);
        }

        to {
          opacity: 1;
          transform: translate3d(0, 0, 0);
        }
      }

      .home-hero-content {
        animation: home-hero-arrive 560ms both cubic-bezier(.16, 1, .3, 1);
      }

      html.home-reveal-enabled .home-scroll-reveal:not(.home-revealed):not(.is-visible) {
        animation: none !important;
        opacity: 0;
        transform: translate3d(0, 12px, 0);
      }

      .home-scroll-reveal.is-visible {
        animation: home-card-enter 420ms both cubic-bezier(.16, 1, .3, 1);
        animation-delay: var(--product-card-delay, var(--home-card-delay, 0ms));
      }

      .home-scroll-reveal.home-revealed {
        opacity: 1;
        transform: none;
      }

      html.home-reveal-enabled .home-scroll-reveal.home-revealed {
        animation: none !important;
      }

      .home-card-interaction {
        transform: translate3d(0, 0, 0);
        transform-style: preserve-3d;
        transform-origin: center bottom;
        transition: transform 260ms cubic-bezier(.2, .75, .25, 1), box-shadow 260ms ease, border-color 260ms ease;
      }

      .home-card-interaction:focus-within {
        border-color: #00b19c;
        box-shadow: 0 0 0 2px rgb(0 177 156 / 18%), 0 10px 24px rgb(20 55 48 / 12%);
      }

      .home-card-interaction[data-stock-card] {
        border-top-color: #00b19c;
        border-top-width: 5px;
      }

      .home-card-interaction:active {
        transform: scale(.985);
      }

      @media (hover: hover) and (pointer: fine) {
        .home-card-interaction:hover {
          transform: perspective(1000px) rotateX(var(--home-tilt-y, 0deg)) rotateY(var(--home-tilt-x, 0deg)) translate3d(0, -5px, 0) scale(1.015);
          border-top: 5px solid #00b19c;
          box-shadow: 0 0 0 2px rgb(0 177 156 / 16%), 0 24px 42px -16px rgb(0 111 98 / 38%);
          will-change: transform;
        }

        .home-card-interaction:hover::after {
          position: absolute;
          z-index: 1;
          inset: 5px 0 auto;
          height: 42%;
          border-radius: inherit;
          background: linear-gradient(180deg, rgb(0 227 154 / 12%), transparent);
          content: '';
          pointer-events: none;
        }
      }

      .home-pressable {
        transition: transform 150ms cubic-bezier(.2, .75, .25, 1), box-shadow 150ms ease, filter 150ms ease;
      }

      .home-pressable:hover {
        filter: brightness(1.04);
      }

      .home-pressable:active {
        transform: scale(.96);
      }

      .home-stat-card {
        border: 0;
        border-top: 5px solid transparent;
        min-height: clamp(76px, 12vw, 156px);
        padding: clamp(0.65rem, 2vw, 1.25rem);
        transform: translateY(0);
        transition: min-height 220ms ease, transform 220ms ease, border-color 220ms ease, background-color 220ms ease, color 220ms ease, box-shadow 220ms ease;
      }

      @media (hover: hover) and (pointer: fine) {
        .home-stat-card:hover {
          min-height: calc(clamp(76px, 12vw, 156px) + 15.2px);
          transform: translateY(-3px);
          align-items: center;
          text-align: center;
          background-color: #00b19c;
          color: #ffffff;
          border-top-color: #00e39a;
          box-shadow: 0 12px 28px rgb(0 111 98 / 24%);
        }
      }

      @media (max-width: 639px) {
        .home-stat-card {
          min-height: 90px;
          padding: 0.75rem;
          border-radius: 1rem;
        }

        @media (hover: hover) and (pointer: fine) {
          .home-stat-card:hover {
            min-height: 105.2px;
          }
        }
      }

      @media (max-width: 639px) and (hover: none) {
        .home-stat-card:active {
          transform: translateY(-2px);
          border-top-color: #00e39a;
          background-color: #00a98f;
          color: #ffffff;
          box-shadow: 0 12px 28px rgb(0 111 98 / 24%);
        }

        .home-stat-card:active iconify-icon {
          color: #00e39a;
        }
      }

      .home-popular-list {
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
      }

      .home-popular-list::-webkit-scrollbar {
        display: none;
      }

      @media (prefers-reduced-motion: reduce) {
        .home-hero-content {
          animation: none;
        }

        .home-scroll-reveal,
        .home-scroll-reveal.is-visible,
        .home-scroll-reveal.home-revealed {
          animation: none;
          opacity: 1;
          filter: none;
          transform: none;
        }

        .home-card-interaction,
        .home-pressable {
          transition: none;
        }

        .home-card-interaction:hover {
          animation: none;
          transform: none;
        }

        .home-card-interaction:hover::after {
          display: none;
        }
      }
    </style>
    <script data-user-page-script="home-reveals">
      if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.classList.add('home-reveal-enabled');
      }

      const initHomeReveals = () => {
        const home = document.getElementById('beranda');
        if (!home) {
          return;
        }

        const categoryMarquee = home.querySelector('.category-marquee');
        const categoryTrack = categoryMarquee?.querySelector('.category-track');
        const categoryLoop = categoryTrack?.firstElementChild;
        if (categoryMarquee && categoryTrack && categoryLoop && categoryMarquee.dataset.loopReady !== 'true') {
          categoryMarquee.dataset.loopReady = 'true';
          if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            let previousFrame = 0;
            let scrollPosition = 0;
            let loopWidth = categoryLoop.getBoundingClientRect().width;
            const scrollCategories = (timestamp) => {
              if (previousFrame > 0 && !categoryMarquee.matches(':hover, :focus-within')) {
                scrollPosition = (scrollPosition + (timestamp - previousFrame) * 0.08) % loopWidth;
                categoryMarquee.scrollLeft = scrollPosition;
              }
              previousFrame = timestamp;
              window.requestAnimationFrame(scrollCategories);
            };
            new ResizeObserver(() => {
              loopWidth = categoryLoop.getBoundingClientRect().width;
              scrollPosition %= Math.max(loopWidth, 1);
            }).observe(categoryLoop);
            window.requestAnimationFrame(scrollCategories);
          }
        }

        const canTiltCards = window.matchMedia('(hover: hover) and (pointer: fine)').matches
          && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (canTiltCards) {
          home.querySelectorAll('.home-card-interaction[data-stock-card]').forEach((card) => {
            if (card.dataset.homeTiltReady === 'true') {
              return;
            }

            card.dataset.homeTiltReady = 'true';
            card.addEventListener('pointermove', (event) => {
              if (event.pointerType !== 'mouse' && event.pointerType !== 'pen') {
                return;
              }

              const bounds = card.getBoundingClientRect();
              const horizontalPosition = (event.clientX - bounds.left) / bounds.width - 0.5;
              const verticalPosition = (event.clientY - bounds.top) / bounds.height - 0.5;
              card.style.setProperty('--home-tilt-x', `${(horizontalPosition * 10).toFixed(2)}deg`);
              card.style.setProperty('--home-tilt-y', `${(verticalPosition * -8).toFixed(2)}deg`);
            });
            card.addEventListener('pointerleave', () => {
              card.style.setProperty('--home-tilt-x', '0deg');
              card.style.setProperty('--home-tilt-y', '0deg');
            });
            card.addEventListener('pointercancel', () => {
              card.style.setProperty('--home-tilt-x', '0deg');
              card.style.setProperty('--home-tilt-y', '0deg');
            });
          });
        }

        const revealItems = home.querySelectorAll('.home-scroll-reveal');
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (!('IntersectionObserver' in window) || prefersReducedMotion) {
          revealItems.forEach((item) => item.classList.add('home-revealed'));
          return;
        }

        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            if (!entry.isIntersecting) {
              return;
            }

            const item = entry.target;
            observer.unobserve(item);
            item.classList.add('is-visible');
            item.addEventListener('animationend', () => {
              item.classList.remove('is-visible');
              item.classList.add('home-revealed');
            }, {
              once: true
            });
          });
        }, {
          threshold: 0.04,
          rootMargin: '0px 0px 72px 0px'
        });

        revealItems.forEach((item) => {
          if (item.classList.contains('home-revealed') || item.classList.contains('is-visible')) {
            return;
          }

          if (item.closest('[aria-hidden="true"]')) {
            item.classList.add('home-revealed');
            return;
          }

          observer.observe(item);
        });
      };

      window.addEventListener('user:page-updated', initHomeReveals);
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHomeReveals, {
          once: true
        });
      }
    </script>
    <main id="beranda" class="pb-14">
      <section
        class="relative isolate overflow-hidden bg-gradient-to-r from-[#004e48] via-[#008b7a] to-[#00d5a0] px-5 pb-0 pt-[88px] text-white sm:px-10 sm:pb-0 sm:pt-[calc(88px+0.5rem)] lg:px-16 lg:pb-4">
        <span
          class="pointer-events-none absolute -right-10 -top-20 -z-10 h-64 w-64 rounded-full bg-[#00e3aa]/20 sm:right-[10%] sm:h-80 sm:w-80"
          aria-hidden="true"></span>
        <span class="pointer-events-none absolute right-[8%] top-[56%] -z-10 h-20 w-20 rounded-full bg-[#00e3aa]/20"
          aria-hidden="true"></span>
        <div class="home-hero-content flex w-full flex-col justify-between gap-7 pb-8 pt-3 md:flex-row md:items-end md:pb-9">
          <div class="min-w-0 max-w-2xl">
            <h1 class="mt-2 max-w-xl text-[clamp(2rem,6vw,3rem)] font-bold leading-tight tracking-tight">Pinjam
              barang<br class="hidden sm:block"> jurusan, tanpa ribet.</h1>
            <p class="mt-4 max-w-xl text-sm leading-relaxed text-white/90 sm:text-base">Pilih barang dari katalog,
              masukkan ke keranjang, lalu ajukan. Semua status peminjamanmu bisa dipantau di satu tempat.</p>
            <div class="mt-7 flex flex-wrap items-center gap-3 sm:mt-8 sm:gap-4">
              <a href="{{ route('user.catalog') }}"
                class="home-pressable inline-flex min-h-11 items-center justify-center rounded-xl bg-[#00e39a] px-5 py-3 text-sm font-semibold text-[#004f46] shadow-[0_6px_18px_rgba(0,49,43,0.16)] transition hover:bg-[#43efb4]">Jelajahi
                Katalog</a>
              <a href="{{ route('user.history') }}"
                class="home-pressable inline-flex min-h-11 items-center justify-center rounded-xl bg-white/15 px-5 py-3 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/25">Riwayat
                Saya</a>
            </div>
          </div>
        </div>
      </section>

      <section class="w-full bg-[#c9f1e8] px-[clamp(1rem,3vw,2rem)] py-[clamp(1.25rem,3vw,1.75rem)]"
        aria-labelledby="steps-heading">
        <h2 id="steps-heading" class="text-center text-[clamp(1.25rem,2.2vw,1.5rem)] font-bold text-[#134b41]">Cara
          Peminjaman</h2>
        <p class="mt-1 text-center text-sm text-[#527c72]">4 langkah, tanpa antre</p>
        <div
          class="relative mx-auto mt-4 max-w-6xl rounded-xl bg-white px-[clamp(0.75rem,2vw,1.5rem)] py-[clamp(1rem,2.5vw,1.5rem)] shadow-[0_2px_6px_rgba(20,55,48,0.12)]">
          <div
            class="absolute left-[13%] right-[13%] top-12 hidden border-t-2 border-dashed border-[#00B19C] min-[1024px]:block"
            aria-hidden="true"></div>
          <ol
            class="relative grid grid-cols-2 gap-x-[clamp(0.75rem,2vw,1.5rem)] gap-y-[clamp(1rem,3vw,2rem)] min-[1024px]:grid-cols-4">
            @foreach ([['number' => 1, 'title' => 'Pilih Barang', 'description' => 'Cari di katalog, lalu masukkan ke keranjang atau pinjam langsung.'], ['number' => 2, 'title' => 'Ajukan', 'description' => 'Isi keperluan dan tanggal rencana kembali.'], ['number' => 3, 'title' => 'Tunggu Konfirmasi', 'description' => 'QR akan terbit setelah pengajuan.'], ['number' => 4, 'title' => 'Ambil & Kembalikan', 'description' => 'Tunjukkan QR saat mengambil. Kembalikan secara utuh.']] as $step)
              <li class="home-scroll-reveal flex min-w-0 flex-col items-center text-center"
                style="--home-card-delay: {{ min($loop->index * 40, 160) }}ms">
                <span
                  class="flex h-[clamp(2.5rem,5vw,3rem)] w-[clamp(2.5rem,5vw,3rem)] shrink-0 items-center justify-center rounded-full bg-[linear-gradient(180deg,#00E39A_59%,#006E77_100%)] text-base font-bold text-white shadow-sm">{{ $step['number'] }}</span>
                <h3 class="mt-2 text-[clamp(0.875rem,1.5vw,1rem)] font-bold leading-tight text-[#000000]">
                  {{ $step['title'] }}</h3>
                <p
                  class="mt-1.5 max-w-[min(100%,18ch)] text-[clamp(0.75rem,1.3vw,0.875rem)] leading-relaxed text-slate-600">
                  {{ $step['description'] }}</p>
              </li>
            @endforeach
          </ol>
        </div>
      </section>

      <section id="riwayat" class="w-full bg-[#e8f8f3] px-4 pb-[clamp(2rem,3.5vw,3rem)] pt-6 sm:px-5"
        aria-labelledby="loan-stats-heading">
        <h2 id="loan-stats-heading" class="mb-[21px] text-center text-xl font-bold text-[#134b41] sm:text-2xl">Statistik
          Peminjaman</h2>
        <div
          class="grid w-full grid-cols-2 items-end gap-x-[clamp(0.125rem,0.35vw,0.25rem)] gap-y-2 min-[560px]:grid-cols-4">
          @foreach ([['count' => $loanCounts['dipinjam'], 'label' => 'Sedang dipinjam', 'icon' => 'flowbite:gift-box-outline'], ['count' => $loanCounts['pending'], 'label' => 'Menunggu Konfirmasi', 'icon' => 'carbon:array-date-time'], ['count' => $loanCounts['dikembalikan'], 'label' => 'Selesai dipinjam', 'icon' => 'boxicons:clipboard-check'], ['count' => $loanCounts['closed'], 'label' => 'Ditolak', 'icon' => 'uix-sharp:donation-box-books']] as $summary)
          <article
              class="home-stat-card group relative flex min-w-0 flex-col justify-center rounded-xl bg-white text-left text-[#000000] shadow-[0_1px_2px_rgba(20,55,48,0.16)] hover:items-center hover:bg-[#00a98f] hover:text-center hover:text-white sm:px-6 lg:px-8">
              <iconify-icon icon="{{ $summary['icon'] }}"
                class="absolute right-3 top-3 text-[clamp(1.75rem,3.5vw,2.75rem)] text-[#00a98f] transition-all duration-300 group-hover:right-3 group-hover:top-3 group-hover:text-[clamp(2.5rem,5.5vw,4.25rem)] group-hover:text-[#00e39a] sm:right-5 sm:top-5 lg:right-6 lg:group-hover:right-3 lg:group-hover:top-3"
                aria-hidden="true"></iconify-icon>
              <span class="inline-flex items-baseline gap-1">
                <strong
                  class="text-[clamp(1.25rem,3vw,2.5rem)] font-bold leading-none transition-[font-size] duration-300 group-hover:text-[clamp(1.875rem,4.6vw,3.75rem)]">{{ number_format($summary['count']) }}</strong>
                <span
                  class="text-[clamp(0.625rem,1.3vw,1.125rem)] font-medium transition-[font-size] duration-300 group-hover:text-[clamp(0.75rem,1.9vw,1.5rem)]">barang</span>
              </span>
              <span
                class="mt-1 max-w-full text-[clamp(0.625rem,1.5vw,1.25rem)] font-semibold leading-tight transition-[font-size] duration-300 group-hover:text-[clamp(0.75rem,2vw,1.5rem)]">{{ $summary['label'] }}</span>
            </article>
          @endforeach
        </div>
      </section>

      <section class="category-marquee bg-[#007b63] py-[calc(1.5rem+1.5px)] sm:py-[calc(1.75rem+1.5px)]"
        role="region" aria-label="Kategori barang">
        @if ($categories->isNotEmpty())
          <div class="category-track"
            aria-label="Kategori barang bergerak. Arahkan kursor atau fokus untuk menghentikan gerakan.">
            @foreach ([0, 1] as $copy)
              <div
                class="flex min-w-[100vw] shrink-0 items-center gap-[clamp(1rem,2.5vw,2rem)] pr-[clamp(1rem,2.5vw,2rem)]"
                @if ($copy > 0) aria-hidden="true" @endif>
                @foreach (range(1, 12) as $repeat)
                  @foreach ($categories as $category)
                    <a href="{{ route('user.catalog', ['category' => $category->kategori_id]) }}"
                      tabindex="{{ $copy > 0 ? '-1' : '0' }}"
                      class="shrink-0 whitespace-nowrap text-[clamp(1rem,1.5vw,1.25rem)] font-bold text-white transition-colors hover:text-[#bff8e9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                      {{ $category->nama_kategori }}
                    </a>
                    <span class="text-[clamp(1rem,1.5vw,1.25rem)] font-bold text-white/80" aria-hidden="true">•</span>
                  @endforeach
                @endforeach
              </div>
            @endforeach
          </div>
        @else
          <p class="px-5 text-center text-sm font-semibold text-white">Belum ada kategori barang.</p>
        @endif
      </section>

      @if ($featuredItems->isNotEmpty())
      <section id="katalog" x-data="{}"
        class="w-full bg-[#e8f8f3] px-5 pb-6 pt-[clamp(2rem,3.5vw,3rem)] sm:px-8 lg:px-12"
        aria-labelledby="featured-heading">
        <div class="mx-auto max-w-none">
          <h2 id="featured-heading"
            class="mb-8 text-center text-[clamp(1.25rem,2.2vw,1.5rem)] font-bold text-[#134b41]">Sering dipinjam</h2>
            <div class="relative">
              <div x-ref="popularItems"
                class="home-popular-list grid grid-cols-2 items-stretch gap-3 px-0.5 pb-3 lg:flex lg:snap-x lg:snap-mandatory lg:overflow-x-auto">
                @foreach ($featuredItems as $item)
                  <article
                    class="user-card-enter home-scroll-reveal home-card-interaction group relative flex h-full min-h-[clamp(22rem,28vw,24rem)] min-w-0 flex-col overflow-hidden rounded-xl border border-[#c7e4dc] border-t-[5px] border-t-[#00b19c] bg-white shadow-[0_2px_4px_rgba(20,55,48,0.14)] lg:basis-[calc((100%-2.25rem)/4)] lg:shrink-0 lg:snap-start"
                    data-stock-card="{{ $item->barang_id }}" data-stock-available="{{ (int) $item->stok_tersedia }}"
                    data-stock-total="{{ (int) $item->stok_total }}"
                    style="--home-card-delay: {{ min($loop->index * 40, 160) }}ms">
                    <a data-user-navigation-link
                      href="{{ route('user.barang.detail', ['barang' => $item->barang_id]) }}"
                      class="absolute inset-0 z-20 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#008b7a]"
                      aria-label="Lihat detail {{ $item->nama_barang }}"></a>
                    <div
                      class="pointer-events-none relative z-10 aspect-[16/10] w-full overflow-hidden bg-gradient-to-br from-[#dff7ef] to-[#f2fbf8]"
                      @if ($item->image_url) x-data="{ imageLoaded: false, imageFailed: false }"
                    x-init="$nextTick(() => { if ($refs.productImage.complete) { imageLoaded = $refs.productImage.naturalWidth > 0; imageFailed = !imageLoaded; } })" @endif>
                      @if ($item->image_url)
                        <div x-cloak x-show="!imageLoaded && !imageFailed" class="home-image-skeleton absolute inset-0"
                          aria-hidden="true"></div>
                        <img x-ref="productImage" src="{{ $item->image_url }}" alt="Foto {{ $item->nama_barang }}"
                          loading="lazy" decoding="async" :class="imageLoaded ? 'opacity-100' : 'opacity-0'"
                          x-on:load="imageLoaded = true" x-on:error="imageFailed = true"
                          class="h-full w-full object-cover object-center transition-[opacity,transform] duration-300 group-hover:scale-[1.035] motion-reduce:transition-none">
                        <div x-cloak x-show="imageFailed" class="flex h-full items-center justify-center text-[#538b7d]"
                          role="img" aria-label="Foto {{ $item->nama_barang }} belum tersedia">
                          <iconify-icon icon="mdi:image-outline" class="text-4xl" aria-hidden="true"></iconify-icon>
                        </div>
                      @else
                        <div class="flex h-full items-center justify-center text-[#538b7d]" role="img"
                          aria-label="Foto {{ $item->nama_barang }} belum tersedia">
                          <iconify-icon icon="mdi:image-outline" class="text-4xl" aria-hidden="true"></iconify-icon>
                        </div>
                      @endif
                    </div>
                    <div class="pointer-events-none relative z-30 flex flex-1 flex-col p-3.5">
                      <div class="flex min-w-0 items-center justify-between gap-2">
                        <span
                          class="min-w-0 flex-1 truncate rounded-full bg-slate-100 px-2 py-1 text-[10px] font-medium text-slate-700">{{ $item->kategori?->nama_kategori ?? 'Tanpa kategori' }}</span>
                        <span data-stock-label
                          class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $item->stok_tersedia > 10 ? 'bg-[#d5f7ec] text-[#16745e]' : ($item->stok_tersedia > 0 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">{{ $item->stok_tersedia > 10 ? 'Tersedia' : ($item->stok_tersedia > 0 ? 'Terbatas' : 'Tidak tersedia') }}</span>
                      </div>
                      <h3 class="mt-2 line-clamp-2 text-base font-bold text-slate-900 sm:text-lg" title="{{ $item->nama_barang }}">
                        {{ $item->nama_barang }}</h3>
                      <p class="mt-2 line-clamp-2 text-sm text-slate-600 sm:text-base">
                        {{ $item->spesifikasi ?: $item->satuan . ' / ' . $item->kondisi }}</p>
                      <p class="mt-2 flex min-w-0 flex-wrap items-baseline gap-x-1.5 gap-y-0.5"><strong data-stock-count
                          class="text-sm font-extrabold text-[#006f62] sm:text-base">{{ number_format($item->stok_tersedia) }}</strong><span
                          class="text-xs text-slate-500 sm:text-sm">/ {{ number_format($item->stok_total) }}
                          {{ $item->satuan }}
                          tersedia</span></p>
                      <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar"
                        aria-label="Stok tersedia {{ $item->nama_barang }}"
                        aria-valuenow="{{ $item->stok_tersedia }}" data-stock-progress aria-valuemin="0"
                        aria-valuemax="{{ max($item->stok_total, 1) }}">
                        <span data-stock-fill class="block h-full rounded-full bg-[#00b19c]"
                          style="width: {{ min(100, (int) round(($item->stok_tersedia / max($item->stok_total, 1)) * 100)) }}%"></span>
                      </div>
                      {{-- ASVS V1.2.3: @js safely serializes database values into Alpine expressions. --}}
                      <div class="mt-auto flex flex-col items-stretch gap-2 pt-3 2xl:flex-row 2xl:items-center 2xl:gap-3">
                        <button type="button" data-stock-action
                          data-stock-available="{{ (int) $item->stok_tersedia }}"
                          @click="addToCart({ id: @js($item->barang_id), name: @js($item->nama_barang), stock: Number($el.dataset.stockAvailable), category: @js($item->kategori?->nama_kategori ?? 'Tanpa kategori') })"
                          class="home-pressable pointer-events-auto inline-flex min-h-11 w-full flex-none items-center justify-center rounded-lg bg-[#00d69f] px-2.5 py-1.5 text-xs font-bold leading-tight text-[#003f38] transition hover:bg-[#36e9b3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm 2xl:w-[43%]">+
                          Keranjang</button>
                        <button type="button" data-stock-action
                          data-stock-available="{{ (int) $item->stok_tersedia }}"
                          @click="openLoanModal({ id: @js($item->barang_id), name: @js($item->nama_barang), stock: Number($el.dataset.stockAvailable), category: @js($item->kategori?->nama_kategori ?? 'Tanpa kategori') })"
                          class="home-pressable pointer-events-auto min-h-11 w-full flex-none rounded-lg border border-slate-300 px-2 py-1.5 text-xs font-semibold leading-tight text-slate-800 transition hover:border-[#00a88f] hover:text-[#007f70] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm 2xl:w-auto 2xl:flex-1">Pinjam
                          Sekarang</button>
                      </div>
                    </div>
                  </article>
                @endforeach
              </div>
              <div aria-hidden="true"
                class="pointer-events-none absolute inset-y-0 right-0 z-30 hidden w-24 bg-gradient-to-l from-[#e8f8f3] via-[#e8f8f3]/95 to-transparent lg:block">
              </div>
              <a data-user-navigation-link href="{{ route('user.catalog') }}"
                class="group absolute right-2 top-1/2 z-40 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-[15px] border border-[#b8e4d8] bg-white text-[#087f70] shadow-[0_2px_8px_rgba(20,55,48,0.2)] transition-[transform,background-color,border-color,box-shadow,color] duration-200 ease-out hover:scale-110 hover:border-[#00b19c] hover:bg-[#e1f8f0] hover:text-[#006f62] hover:shadow-[0_8px_20px_rgba(0,177,156,0.32)] active:scale-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008b7a] motion-reduce:hover:scale-100 motion-reduce:active:scale-100 lg:flex"
                aria-label="Lihat semua barang di katalog">
                <iconify-icon icon="mdi:chevron-right"
                  class="text-2xl transition-transform duration-200 group-hover:translate-x-0.5 group-hover:scale-110 motion-reduce:transition-none motion-reduce:group-hover:translate-x-0 motion-reduce:group-hover:scale-100"
                  aria-hidden="true"></iconify-icon>
              </a>
            </div>
        </div>
      </section>
      @endif

    </main>
  @elseif ($page === 'catalog')
    @include('pages.user.katalog')
  @elseif ($page === 'apply')
    @include('pages.user.ajukan-peminjaman')
  @else
    @include('pages.user.riwayat')
  @endif
</x-layout.user>
