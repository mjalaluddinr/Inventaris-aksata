<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Verifikasi Lokasi - InvenTrack</title>
  @fonts('poppins')
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center bg-[#E5FCF6] p-4 font-sans text-slate-800"
  data-geo-gate-page data-geo-check-url="{{ route('location.check') }}">
  <main class="w-full max-w-lg rounded-2xl border border-[#DFECE8] bg-white p-6 shadow-lg sm:p-8">
    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#C3F7EA] text-[#00785F]">
      <iconify-icon icon="mdi:map-marker-radius" width="30" aria-hidden="true"></iconify-icon>
    </span>
    <h1 class="mt-5 text-xl font-bold text-[#064E3B]">Verifikasi area akses</h1>
    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $message }}</p>
    <p class="mt-3 text-sm leading-6 text-slate-600">
      Izinkan browser membaca lokasi perangkat. Akses hanya tersedia dalam radius 100 meter dari titik pusat.
    </p>

    <button type="button" data-location-verify
      class="mt-6 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#008F7E] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#00785F] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#008F7E] disabled:cursor-wait disabled:opacity-60">
      <iconify-icon icon="mdi:map-marker-radius" width="20" aria-hidden="true"></iconify-icon>
      Verifikasi lokasi saya
    </button>
    <p class="mt-3 min-h-6 text-sm text-slate-600" role="status" aria-live="polite" data-location-status>
      Lokasi diminta hanya setelah tombol ditekan. Browser memerlukan koneksi aman (HTTPS) di luar localhost.
    </p>

    @if (auth()->user()?->role === 'admin')
      <a href="{{ route('admin.geo-location.index') }}"
        class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-[#00785F] underline decoration-[#9BCFC4] underline-offset-4 hover:text-[#005C4B]">
        Buka pengaturan titik pusat
      </a>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-slate-100 pt-4">
      @csrf
      <button type="submit"
        class="inline-flex min-h-11 items-center text-sm font-semibold text-slate-600 underline underline-offset-4 hover:text-slate-900">
        Keluar
      </button>
    </form>
  </main>
</body>

</html>
