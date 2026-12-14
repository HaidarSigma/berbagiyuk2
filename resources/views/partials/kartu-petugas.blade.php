@php
  $nomorWhatsapp = preg_replace('/\D/', '', (string) $petugas->no_hp);
  if (str_starts_with($nomorWhatsapp, '0')) {
    $nomorWhatsapp = '62'.substr($nomorWhatsapp, 1);
  }
@endphp
<section class="overflow-hidden rounded-2xl border border-blue-200 bg-gradient-to-br from-blue-50 via-white to-emerald-50 p-4 shadow-sm">
  <div class="mb-3 flex items-center justify-between gap-2">
    <div class="flex items-center gap-2 text-blue-900">
      <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white shadow-sm">
        <x-ikon nama="pesan" class="h-4 w-4 text-blue-700" />
      </span>
      <div>
        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Kontak petugas</p>
        <p class="text-sm font-bold">{{ $judul }}</p>
      </div>
    </div>
    <span class="rounded-full bg-white/80 px-2.5 py-1 text-[10px] font-semibold text-blue-700">Petugas BerbagiYuk</span>
  </div>
  <div class="flex flex-col gap-3 rounded-xl border border-white/80 bg-white/80 p-3 sm:flex-row sm:items-center">
    @if ($petugas->foto_profil)
      <img src="{{ \App\Support\Gambar::url($petugas->foto_profil) }}" alt="Foto profil {{ $petugas->name }}" class="h-16 w-16 shrink-0 rounded-full border-4 border-white object-cover shadow-md">
    @else
      <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border-4 border-white bg-blue-700 text-xl font-bold text-white shadow-md" aria-hidden="true">{{ strtoupper(substr($petugas->name, 0, 1)) }}</div>
    @endif
    <div class="min-w-0 flex-1">
      <p class="truncate text-base font-bold text-gray-900">{{ $petugas->name }}</p>
      <a href="tel:{{ $petugas->no_hp }}" class="mt-1 inline-flex items-center gap-1.5 text-sm text-gray-600 hover:text-blue-800">
        <x-ikon nama="telepon" class="h-4 w-4 shrink-0 text-gray-400" />
        <span>{{ $petugas->no_hp }}</span>
      </a>
    </div>
    <a href="https://wa.me/{{ $nomorWhatsapp }}" target="_blank" rel="noopener" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-green-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2">
      <x-ikon nama="pesan" class="h-4 w-4" />
      Hubungi via WhatsApp
    </a>
  </div>
</section>
