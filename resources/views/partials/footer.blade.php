<footer class="by-footer">
  <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
    <div class="by-footer-grid text-sm">
      <div class="space-y-2.5">
        <a href="{{ auth()->check() && in_array(auth()->user()->role, ['admin', 'petugas'], true) ? '/?lihat=1' : '/' }}" class="inline-flex items-center gap-2.5">
          <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="" class="h-10 w-10 object-contain">
          <span>
            <span class="block text-lg font-extrabold text-green-800 leading-none">BerbagiYuk</span>
            <span class="block text-[11px] font-medium text-gray-500 mt-0.5">Berbagi Sedikit, Berarti Banyak.</span>
          </span>
        </a>
        <p class="text-xs leading-relaxed text-gray-500 max-w-xs">
          Barang yang sudah tak terpakai di rumahmu bisa jadi harapan baru bagi orang lain. Yuk, salurkan kembali agar manfaatnya terus berlanjut untuk sesama.
        </p>
      </div>

      <div class="grid grid-cols-2 gap-4 text-xs">
        <div class="space-y-2">
          <div class="font-bold uppercase tracking-wide text-gray-700">Jelajahi</div>
          <ul class="space-y-1.5 text-gray-500">
            <li><a href="/cari" class="hover:text-green-800">Cari Barang</a></li>
            @if (! auth()->check() || auth()->user()->role === 'donatur')
              <li><a href="/berbagi" class="hover:text-green-800">Bagikan Barang</a></li>
            @endif
            <li><a href="/kebutuhan" class="hover:text-green-800">Kebutuhan Mendesak</a></li>
            <li><a href="/berita" class="hover:text-green-800">Berita &amp; Kabar</a></li>
          </ul>
        </div>
        <div class="space-y-2">
          <div class="font-bold uppercase tracking-wide text-gray-700">Panduan</div>
          <ul class="space-y-1.5 text-gray-500">
            <li><a href="/tentang" class="hover:text-green-800">Tentang Kami</a></li>
            <li><a href="/aturan" class="hover:text-green-800">Aturan Barang</a></li>
            <li><a href="/bantuan" class="hover:text-green-800">Pusat Bantuan</a></li>
            <li><a href="/privasi" class="hover:text-green-800">Privasi &amp; Data</a></li>
          </ul>
        </div>
      </div>

      <div class="space-y-2 text-xs">
        <div class="font-bold uppercase tracking-wide text-gray-700">Layanan &amp; Kontak</div>
        <div class="space-y-1.5 text-gray-500">
          <div class="flex items-center gap-2">
            <x-ikon nama="lokasi" class="w-3.5 h-3.5 text-green-700 shrink-0" />
            <span>Area layanan: {{ config('wilayah.nama') }}</span>
          </div>
          <div class="flex items-center gap-2">
            <x-ikon nama="surat" class="w-3.5 h-3.5 text-green-700 shrink-0" />
            <a href="mailto:ajhaidar92@gmail.com" class="hover:text-green-800">ajhaidar92@gmail.com</a>
          </div>
          <div class="flex items-center gap-2">
            <x-ikon nama="perisai" class="w-3.5 h-3.5 text-green-700 shrink-0" />
            <span>100% gratis · Tanpa biaya perantara</span>
          </div>
        </div>
      </div>
    </div>

    <div class="border-t border-green-100 pt-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500">
      <div>© {{ date('Y') }} <span class="font-semibold text-green-800">BerbagiYuk</span> · Untuk sesama.</div>
      <div>Dibangun untuk berbagi barang layak pakai secara aman dan transparan.</div>
    </div>
  </div>
</footer>

@if (! auth()->check() || ! in_array(auth()->user()->role, ['admin', 'petugas'], true))
<a href="https://wa.me/6282187904342?text=Halo%20BerbagiYuk%2C%20saya%20ingin%20bertanya."
   target="_blank" rel="noopener noreferrer"
   aria-label="Tanya melalui WhatsApp"
   class="by-wa-float fixed bottom-5 right-5 z-40 inline-flex items-center gap-2 rounded-full bg-green-600 p-3.5 sm:px-4 sm:py-3 text-white shadow-lg transition hover:bg-green-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-800">
  <svg aria-hidden="true" viewBox="0 0 24 24" class="h-6 w-6 fill-current">
    <path d="M20.52 3.48A11.82 11.82 0 0 0 12.08 0C5.52 0 .18 5.34.18 11.9c0 2.1.55 4.14 1.59 5.95L.08 24l6.3-1.66a11.9 11.9 0 0 0 5.7 1.45h.01c6.56 0 11.9-5.34 11.91-11.9a11.83 11.83 0 0 0-3.48-8.41ZM12.09 21.77h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.85 9.85 0 0 1-1.51-5.26c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.98 2.9a9.83 9.83 0 0 1 2.9 6.99c-.01 5.45-4.45 9.89-9.89 9.89Zm5.43-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.65.08-.3-.15-1.25-.47-2.39-1.48-.88-.79-1.48-1.76-1.65-2.06-.18-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.91-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.06 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
  </svg>
  <span class="hidden sm:inline text-sm font-semibold">Tanya via WhatsApp</span>
</a>
@endif

<button type="button" id="tombol-ke-atas" aria-label="Kembali ke atas" title="Kembali ke atas"
        class="by-back-top flex h-10 w-10 items-center justify-center rounded-full bg-white/95 text-green-800 shadow-lg ring-1 ring-green-900/10 backdrop-blur hover:bg-green-50 dark:bg-slate-800/95 dark:text-emerald-300 dark:ring-slate-700 dark:hover:bg-slate-700">
  <svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
</button>

@php
  $urlBerandaBawah = auth()->check() && in_array(auth()->user()->role, ['admin', 'petugas'], true) ? '/?lihat=1' : '/';
  $bisaBerbagi = ! auth()->check() || auth()->user()->role === 'donatur';
@endphp
<nav aria-label="Navigasi seluler" class="by-bottom-nav">
  <a href="{{ $urlBerandaBawah }}" class="by-bottom-item {{ request()->is('/') ? 'is-active' : '' }}">
    <x-ikon nama="rumah" class="w-5 h-5" />
    <span>Beranda</span>
  </a>
  <a href="/cari" class="by-bottom-item {{ request()->is('cari*', 'barang/*') ? 'is-active' : '' }}">
    <x-ikon nama="cari" class="w-5 h-5" />
    <span>Cari</span>
  </a>
  @if ($bisaBerbagi)
    <a href="/berbagi" class="by-bottom-item by-bottom-item-cta {{ request()->is('berbagi*') ? 'is-active' : '' }}">
      <span class="by-bottom-cta-pill"><x-ikon nama="hadiah" class="w-5 h-5" /></span>
      <span>Berbagi</span>
    </a>
  @endif
  <a href="/kebutuhan" class="by-bottom-item {{ request()->is('kebutuhan*') ? 'is-active' : '' }}">
    <x-ikon nama="paket" class="w-5 h-5" />
    <span>Mendesak</span>
  </a>
  <a href="/berita" class="by-bottom-item {{ request()->is('berita*') ? 'is-active' : '' }}">
    <x-ikon nama="berita" class="w-5 h-5" />
    <span>Berita</span>
  </a>
</nav>
