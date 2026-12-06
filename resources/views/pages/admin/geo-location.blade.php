<x-layout.admin title="Pengaturan Lokasi - InvenTrack">
  <div class="-mx-8 -mt-8 -mb-8 min-h-[calc(100vh-10rem)] bg-[#E5FCF6] p-4 sm:p-6">
    <section class="mx-auto max-w-3xl rounded-2xl border border-[#DFECE8] bg-white p-5 shadow-sm sm:p-7"
      aria-labelledby="geo-location-title">
      <div class="flex items-start gap-4">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#C3F7EA] text-[#00785F]">
          <iconify-icon icon="mdi:map-marker-radius" width="26" aria-hidden="true"></iconify-icon>
        </span>
        <div>
          <h2 id="geo-location-title" class="text-lg font-bold text-[#064E3B]">Titik pusat area</h2>
          <p class="mt-1 text-sm leading-6 text-slate-600">
            Tekan tombol untuk mengambil lokasi perangkat ini. Titik tersebut akan menjadi pusat area akses dengan
            radius 100 meter.
          </p>
        </div>
      </div>

      <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <h3 class="text-sm font-semibold text-slate-800">Titik yang tersimpan</h3>
        @if ($location)
          <p class="mt-2 break-all font-mono text-sm text-slate-700">
            {{ $location->latitude }}, {{ $location->longitude }}
          </p>
        @else
          <p class="mt-2 text-sm text-slate-600">Belum ada titik pusat yang disimpan.</p>
        @endif
      </div>

      @if ($errors->any())
        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
          <p class="font-semibold">Lokasi belum berhasil disimpan.</p>
          <ul class="mt-2 list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form method="POST" action="{{ route('admin.geo-location.store') }}" class="mt-6"
        data-admin-location-form>
        @csrf
        <input type="hidden" name="latitude" value="">
        <input type="hidden" name="longitude" value="">
        <button type="submit"
          class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#008F7E] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#00785F] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008F7E] disabled:cursor-wait disabled:opacity-60 sm:w-auto">
          <iconify-icon icon="mdi:map-marker-radius" width="20" aria-hidden="true"></iconify-icon>
          Gunakan lokasi perangkat ini
        </button>
        <p class="mt-3 min-h-6 text-sm text-slate-600" role="status" aria-live="polite" data-location-status>
          Lokasi hanya diambil setelah tombol ditekan. Browser perlu mengizinkan akses lokasi.
        </p>
      </form>

      <p class="mt-4 border-t border-slate-100 pt-4 text-xs leading-5 text-slate-500">
        Pastikan perangkat berada di lokasi yang benar. Akurasi bergantung pada perangkat dan browser, dan lokasi
        browser bukan bukti anti-pemalsuan.
      </p>
    </section>
  </div>
</x-layout.admin>
