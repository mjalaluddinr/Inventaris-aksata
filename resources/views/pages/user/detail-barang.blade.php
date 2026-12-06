@php
  $categoryName = $barang->kategori?->nama_kategori ?? 'Tanpa kategori';
  $unitName = $barang->satuan ?: 'unit';
@endphp

<x-layout.user :title="$barang->nama_barang.' - Detail Barang | InvenTrack'">
  <main id="product-detail-content" class="min-h-[calc(100vh-5rem)] w-full pb-12">
    <x-user.hero-section
      title="Detail Barang"
      description="Lihat kategori, spesifikasi, kondisi, dan ketersediaan barang sebelum menambahkannya ke keranjang atau mengajukan peminjaman."
    />

    <section class="mx-auto w-full max-w-7xl px-5 py-6 sm:px-8 sm:py-8 lg:px-10" aria-label="Detail barang">
      <nav aria-label="Breadcrumb" class="mb-5 text-sm">
        <ol class="flex flex-wrap items-center gap-2">
          <li><a data-user-navigation-link href="{{ route('user.beranda') }}" class="rounded-sm font-medium text-slate-600 transition-colors hover:text-[#006f62] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#008b7a]">Beranda</a></li>
          <li aria-hidden="true" class="text-slate-400">/</li>
          <li><a data-user-navigation-link href="{{ route('user.catalog') }}" class="rounded-sm font-medium text-slate-600 transition-colors hover:text-[#006f62] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#008b7a]">Katalog</a></li>
          <li aria-hidden="true" class="text-slate-400">/</li>
          <li aria-current="page" class="max-w-[16rem] truncate font-medium text-[#006f62] sm:max-w-sm">{{ $barang->nama_barang }}</li>
        </ol>
      </nav>

      <div class="grid overflow-hidden rounded-2xl border border-[#c7e4dc] bg-white shadow-[0_8px_28px_rgba(20,55,48,0.1)] lg:grid-cols-[minmax(0,1.08fr)_minmax(22rem,0.92fr)]">
        <div class="group relative aspect-square overflow-hidden bg-[#e6f8f3] lg:aspect-auto lg:min-h-[36rem]">
          @if ($barang->image_url)
            <img
              src="{{ $barang->image_url }}"
              alt="Foto {{ $barang->nama_barang }}"
              loading="eager"
              fetchpriority="high"
              decoding="async"
              class="absolute inset-0 h-full w-full object-cover object-center transition-transform duration-500 group-hover:scale-[1.03] motion-reduce:transition-none"
            >
          @else
            <div class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-[#538b7d]" role="img" aria-label="Foto {{ $barang->nama_barang }} belum tersedia">
              <iconify-icon icon="mdi:image-outline" class="text-6xl" aria-hidden="true"></iconify-icon>
              <span class="text-sm font-medium">Foto belum tersedia</span>
            </div>
          @endif
        </div>

        <div class="flex min-w-0 flex-col gap-5 p-5 sm:p-7 lg:p-8">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="max-w-full truncate rounded-full bg-[#e6f8f3] px-3 py-1.5 text-xs font-semibold text-[#007f70]">{{ $categoryName }}</span>
            <span class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold {{ $barang->stok_tersedia > 10 ? 'bg-[#d5f7ec] text-[#16745e]' : ($barang->stok_tersedia > 0 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
              <span class="h-2 w-2 rounded-full {{ $barang->stok_tersedia > 10 ? 'bg-emerald-500' : ($barang->stok_tersedia > 0 ? 'bg-amber-500' : 'bg-red-500') }}" aria-hidden="true"></span>
              {{ $barang->stok_tersedia > 10 ? 'Tersedia' : ($barang->stok_tersedia > 0 ? 'Terbatas' : 'Stok habis') }}
            </span>
          </div>

          <div>
            <h2 class="text-lg font-bold text-slate-900">Ketersediaan barang</h2>
            <p class="mt-2 flex items-baseline gap-2 text-slate-600">
              <strong class="text-3xl font-extrabold leading-none text-[#006f62]">{{ number_format($barang->stok_tersedia) }}</strong>
              <span class="text-sm">{{ $unitName }} tersedia dari {{ number_format($barang->stok_total) }}</span>
            </p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar"
              aria-label="Stok tersedia {{ $barang->nama_barang }}" aria-valuenow="{{ $barang->stok_tersedia }}"
              aria-valuemin="0" aria-valuemax="{{ max($barang->stok_total, 1) }}">
              <span class="block h-full rounded-full bg-[#00b19c]"
                style="width: {{ min(100, (int) round(($barang->stok_tersedia / max($barang->stok_total, 1)) * 100)) }}%"></span>
            </div>
          </div>

          <dl class="grid gap-4 border-y border-slate-100 py-5 sm:grid-cols-2">
            <div>
              <dt class="text-xs font-semibold text-slate-500">Kondisi</dt>
              <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $barang->kondisi ? ucfirst($barang->kondisi) : 'Belum dicatat' }}</dd>
            </div>
            <div>
              <dt class="text-xs font-semibold text-slate-500">Satuan</dt>
              <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $unitName }}</dd>
            </div>
          </dl>

          <div>
            <h3 class="text-sm font-bold text-slate-900">Spesifikasi</h3>
            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $barang->spesifikasi ?: 'Spesifikasi barang belum dicatat.' }}</p>
          </div>

          {{-- ASVS V1.2.3: @js safely encodes database values used in Alpine expressions. --}}
          <div class="mt-auto grid gap-2 pt-2 sm:grid-cols-2">
            <button type="button"
              @click="addToCart({ id: @js($barang->barang_id), name: @js($barang->nama_barang), stock: {{ (int) $barang->stok_tersedia }}, category: @js($categoryName) })"
              :disabled="!{{ (int) $barang->stok_tersedia }}"
              class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-[#00d69f] px-4 py-2.5 text-sm font-bold text-[#003f38] transition hover:bg-[#36e9b3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
              <iconify-icon icon="mdi:cart-plus" aria-hidden="true"></iconify-icon>
              Tambah ke keranjang
            </button>
            <button type="button"
              @click="openLoanModal({ id: @js($barang->barang_id), name: @js($barang->nama_barang), stock: {{ (int) $barang->stok_tersedia }}, category: @js($categoryName) })"
              :disabled="!{{ (int) $barang->stok_tersedia }}"
              class="min-h-11 rounded-full border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-[#00a88f] hover:text-[#007f70] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
              Pinjam sekarang
            </button>
          </div>
        </div>
      </div>
    </section>

    <section class="mx-auto w-full max-w-7xl px-5 pb-8 sm:px-8 lg:px-10" aria-labelledby="related-products-heading">
      <div class="mb-4 flex items-center justify-between gap-4">
        <div>
          <h2 id="related-products-heading" class="text-lg font-bold text-slate-900">Produk lainnya</h2>
          @if ($relatedProducts->count() > 1)
            <p class="mt-1 text-xs text-slate-500 md:hidden">Geser untuk melihat produk lainnya</p>
          @endif
        </div>
        <a data-user-navigation-link href="{{ route('user.catalog') }}"
          class="shrink-0 rounded-md text-sm font-semibold text-[#007f70] transition hover:text-[#005d52] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2">
          Lihat semua
        </a>
      </div>

      @if ($relatedProducts->isNotEmpty())
        <div
          class="flex snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain pb-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:grid md:grid-cols-3 md:gap-4 md:overflow-visible md:pb-0"
          role="region" aria-label="Produk lainnya, geser horizontal untuk melihat produk" tabindex="0">
          @foreach ($relatedProducts as $item)
            <article data-stock-card="{{ $item->barang_id }}" data-stock-available="{{ (int) $item->stok_tersedia }}"
              data-stock-total="{{ (int) $item->stok_total }}"
              class="user-card-enter flex min-w-0 basis-[min(78%,18rem)] shrink-0 snap-start flex-col overflow-hidden rounded-xl border border-[#c7e4dc] bg-white shadow-[0_2px_4px_rgba(20,55,48,0.12)] md:basis-auto md:shrink">
              <a data-user-navigation-link href="{{ route('user.barang.detail', ['barang' => $item->barang_id]) }}"
                class="group flex min-w-0 flex-1 flex-col focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#008b7a]">
                <div class="relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-[#dff7ef] to-[#f2fbf8]">
                  @if ($item->image_url)
                    <img src="{{ $item->image_url }}" alt="Foto {{ $item->nama_barang }}" loading="lazy" decoding="async"
                      width="800" height="500"
                      class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04] motion-reduce:transition-none">
                  @else
                    <div class="absolute inset-0 flex items-center justify-center text-[#538b7d]" role="img" aria-label="Foto {{ $item->nama_barang }} belum tersedia">
                      <iconify-icon icon="mdi:image-outline" class="text-4xl" aria-hidden="true"></iconify-icon>
                    </div>
                  @endif
                </div>
                <div class="flex min-w-0 flex-1 flex-col p-3 sm:p-4">
                  <div class="flex min-w-0 items-center justify-between gap-2">
                    <span class="min-w-0 truncate rounded-full bg-[#e6f8f3] px-2.5 py-1 text-[10px] font-semibold text-[#007f70]">{{ $item->kategori?->nama_kategori ?? 'Tanpa kategori' }}</span>
                    <span data-stock-label
                      class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $item->stok_tersedia > 10 ? 'bg-[#d5f7ec] text-[#16745e]' : ($item->stok_tersedia > 0 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">{{ $item->stok_tersedia > 10 ? 'Tersedia' : ($item->stok_tersedia > 0 ? 'Terbatas' : 'Tidak tersedia') }}</span>
                  </div>
                  <h3 class="mt-2 line-clamp-2 text-sm font-bold text-slate-900 sm:text-base">{{ $item->nama_barang }}</h3>
                  <p class="mt-1 text-xs text-slate-600">Stok: <span data-stock-count>{{ number_format($item->stok_tersedia) }}</span> {{ $item->satuan ?: 'unit' }}</p>
                </div>
              </a>
              {{-- ASVS V1.2.3: @js safely encodes database values used in Alpine expressions. --}}
              <button type="button"
                data-stock-action data-stock-available="{{ (int) $item->stok_tersedia }}"
                @click="addToCart({ id: @js($item->barang_id), name: @js($item->nama_barang), stock: {{ (int) $item->stok_tersedia }}, category: @js($item->kategori?->nama_kategori ?? 'Tanpa kategori') })"
                @disabled($item->stok_tersedia < 1)
                aria-label="Tambah {{ $item->nama_barang }} ke keranjang"
                class="mx-3 mb-3 mt-2 inline-flex min-h-11 w-[calc(100%-1.5rem)] items-center justify-center gap-2 rounded-lg bg-[#00d69f] px-3 py-2 text-xs font-bold text-[#003f38] transition hover:bg-[#36e9b3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#008b7a] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm">
                <iconify-icon icon="mdi:cart-plus" aria-hidden="true"></iconify-icon>
                <span>Tambah ke keranjang</span>
              </button>
            </article>
          @endforeach
        </div>
      @else
        <p class="rounded-xl border border-[#c7e4dc] bg-white p-5 text-sm text-slate-500">Belum ada barang lain yang tersedia.</p>
      @endif
    </section>
  </main>
</x-layout.user>
