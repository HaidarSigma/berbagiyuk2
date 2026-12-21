<!DOCTYPE html>
<html lang="id" class="overflow-y-scroll">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BerbagiYuk — Berbagi Sedikit, Berarti Banyak</title>
  @include('partials.head-asset')
  @if (auth()->check() && auth()->user()->foto_profil && auth()->user()->hasVerifiedEmail() && session('pin_ok'))
    <link rel="preload" as="image" href="{{ \App\Support\Gambar::url(auth()->user()->foto_profil) }}" fetchpriority="high">
  @endif
</head>
<body class="site-publik flex min-h-screen flex-col bg-gray-50 text-gray-800 font-sans">

@php
  $ikon  = ['pakaian','buku','furnitur','rumah','sekolah','laptop','makanan','lainnya'];
  $warna = ['bg-green-100 text-green-700','bg-blue-100 text-blue-700','bg-orange-100 text-orange-700','bg-purple-100 text-purple-700','bg-rose-100 text-rose-700','bg-cyan-100 text-cyan-700','bg-red-100 text-red-700','bg-gray-100 text-gray-600'];
@endphp

@include('partials.navbar-publik', ['sembunyikanCari' => false])

<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 space-y-10">

{{-- Hero + Berita --}}
@php
  $dataBerita = $berita->map(fn ($b) => [
      'id'        => $b->id,
      'judul'     => $b->judul,
      'tanggal'   => $b->tanggal->locale('id')->translatedFormat('l, d F Y'),
      'ringkasan' => $b->ringkasan,
      'isi'       => $b->isi,
      'foto'      => $b->foto ? \App\Support\Gambar::url($b->foto) : null,
  ])->values();

  $slides = collect();
  if ($hero) { $slides->push(['idx' => null, 'foto' => $hero]); }
  foreach ($berita as $k => $b) {
      if ($b->foto) { $slides->push(['idx' => $k, 'foto' => \App\Support\Gambar::url($b->foto), 'judul' => $b->judul]); }
  }
@endphp

<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-100 via-sky-50 to-amber-50">

  @if ($slides->isNotEmpty())
    <div id="hero-stage" class="by-hero-stage absolute inset-y-0 right-0 w-full md:w-[58%]">
      {{-- Gambar: memudar ke kiri supaya teks tetap terbaca --}}
      <div class="absolute inset-0 opacity-30 md:opacity-100"
           style="-webkit-mask-image: linear-gradient(to right, transparent 0%, #000 38%); mask-image: linear-gradient(to right, transparent 0%, #000 38%);">
        @foreach ($slides as $n => $sl)
          <div class="hero-slide absolute inset-0 transition-opacity duration-700 {{ $n === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' }}"
               @if ($sl['idx'] !== null) data-berita="{{ $sl['idx'] }}" role="button" tabindex="0" aria-label="Baca berita: {{ $sl['judul'] }}" @endif>
            <img src="{{ $sl['foto'] }}" alt="" draggable="false" @if ($n > 0) loading="lazy" @endif
                 class="w-full h-full object-cover" style="object-position: 50% 30%;">
          </div>
        @endforeach
      </div>
      <div class="by-hero-scrim" aria-hidden="true"></div>

      {{-- Chip judul berita (hanya tampil di slide berita) --}}
      <button id="hero-chip" type="button" class="hidden absolute top-4 right-4 z-20 inline-flex items-center gap-1.5 max-w-[85%] bg-white/90 hover:bg-white shadow rounded-full px-4 py-2 text-xs font-semibold text-green-800">
        <x-ikon nama="berita" class="w-3.5 h-3.5" />
        <span id="hero-chip-teks" class="truncate"></span>
        <span>→</span>
      </button>

      @if ($slides->count() > 1)
        <div id="hero-dots" class="by-hero-dots absolute bottom-4 right-4 z-20" role="tablist" aria-label="Pilih slide">
          @foreach ($slides as $n => $sl)
            <button type="button" data-hero-dot="{{ $n }}"
                    aria-label="Slide {{ $n + 1 }}"
                    aria-current="{{ $n === 0 ? 'true' : 'false' }}"
                    class="by-hero-dot {{ $n === 0 ? 'is-active' : '' }}"></button>
          @endforeach
        </div>
      @endif
    </div>
  @else
    {{-- Hiasan bawaan bila tidak ada gambar sama sekali --}}
    <div class="absolute -top-10 -right-16 w-72 h-72 rounded-full bg-green-200/60"></div>
    <div class="absolute -bottom-24 right-32 w-64 h-64 rounded-full bg-green-200/60"></div>
    <div class="hidden md:flex absolute top-10 right-10 items-start gap-3">
      <div class="by-hero-float w-28 h-28 bg-white rounded-2xl shadow-lg flex items-center justify-center text-green-700 -rotate-6"><x-ikon nama="pakaian" class="w-12 h-12" /></div>
      <div class="by-hero-float by-hero-float-delay w-28 h-28 bg-white rounded-2xl shadow-lg flex items-center justify-center text-green-700 mt-5"><x-ikon nama="paket" class="w-12 h-12" /></div>
      <div class="by-hero-float w-28 h-28 bg-white rounded-2xl shadow-lg flex items-center justify-center text-green-700 rotate-6"><x-ikon nama="buku" class="w-12 h-12" /></div>
    </div>
    <div class="hidden md:block absolute bottom-10 right-12 text-right text-2xl text-green-800 -rotate-6" style="font-family: 'Segoe Script', 'Comic Sans MS', cursive;">
      Sedikit berbagi,<br>banyak kebahagiaan
    </div>
  @endif

  {{-- Teks hero: tetap diam --}}
  <div class="by-hero-masuk relative z-10 px-5 py-9 md:px-14 md:py-20 md:max-w-[52%] space-y-4 md:space-y-5">
    <span class="inline-flex items-center gap-1.5 bg-white text-green-800 text-xs font-semibold px-3 py-1 rounded-full shadow-sm"><x-ikon nama="tunas" class="w-3.5 h-3.5" /> Berbagi barang, tanpa biaya</span>
    <h1 class="text-3xl md:text-5xl font-extrabold leading-tight text-gray-900">Barang tak terpakai, <span class="text-green-700">manfaat bagi sesama.</span></h1>
    <p class="text-gray-600 max-w-md">Cari barang yang sedang dibutuhkan atau salurkan barang layak pakai Anda kepada sesama.</p>

    <div class="flex flex-wrap gap-3 pt-1">
      @if (! auth()->check() || auth()->user()->role === 'donatur')
        <a href="/berbagi" class="bg-green-800 text-white px-6 py-3 rounded-xl font-semibold shadow hover:bg-green-900 transition">+ Bagikan Barang</a>
      @endif
      <a href="/cari" class="inline-flex items-center gap-2 bg-white/80 border-2 border-green-800 text-green-800 px-6 py-3 rounded-xl font-semibold hover:bg-white transition"><x-ikon nama="cari" class="w-4 h-4" /> Cari Barang</a>
    </div>

    <div class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-gray-600">
      <span class="inline-flex items-center gap-1"><x-ikon nama="cek" class="w-3.5 h-3.5 text-green-700" /> Barang layak dibagikan</span>
      <span class="inline-flex items-center gap-1"><x-ikon nama="cek" class="w-3.5 h-3.5 text-green-700" /> Penjemputan dibantu petugas</span>
      <span class="inline-flex items-center gap-1"><x-ikon nama="cek" class="w-3.5 h-3.5 text-green-700" /> 100% gratis</span>
    </div>
  </div>
</section>

@if ($slides->isNotEmpty())
  {{-- Jendela berita --}}
  <div id="modal-berita" class="hidden fixed inset-0 z-50 bg-black/60 items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
      <button type="button" id="mb-tutup" aria-label="Tutup" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/90 shadow text-gray-600 z-10 flex items-center justify-center"><x-ikon nama="tutup" class="w-4 h-4" /></button>
      <img id="mb-foto" class="hidden w-full max-h-72 object-cover rounded-t-2xl" alt="">
      <div class="p-6 space-y-3">
        <div id="mb-tanggal" class="text-xs text-gray-500"></div>
        <h3 id="mb-judul" class="text-2xl font-extrabold leading-snug"></h3>
        <p id="mb-ringkasan" class="text-gray-600"></p>
        <div id="mb-isi" class="text-gray-800 leading-relaxed whitespace-pre-line"></div>
        <a id="mb-link" href="#" class="inline-block text-sm font-semibold text-green-800">Buka halaman berita →</a>
      </div>
    </div>
  </div>

  <script nonce="{{ $cspNonce ?? '' }}">
    (() => {
      const data  = @json($dataBerita);
      const stage = document.getElementById('hero-stage');
      const s     = [...document.querySelectorAll('.hero-slide')];
      const dots  = [...document.querySelectorAll('[data-hero-dot]')];
      const chip  = document.getElementById('hero-chip');
      const modal = document.getElementById('modal-berita');
      let i = 0, t, chipIdx = null, baruGeser = false;

      const tampil = n => {
        i = (n + s.length) % s.length;
        s.forEach((x, k) => {
          x.classList.toggle('opacity-100', k === i);
          x.classList.toggle('opacity-0', k !== i);
          x.classList.toggle('pointer-events-none', k !== i);
        });
        dots.forEach((d, k) => {
          d.classList.toggle('is-active', k === i);
          d.setAttribute('aria-current', k === i ? 'true' : 'false');
        });
        const idx = s[i].dataset.berita;
        chipIdx = idx === undefined ? null : +idx;
        if (chipIdx === null) {
          chip.classList.add('hidden');
        } else {
          document.getElementById('hero-chip-teks').textContent = data[chipIdx].judul;
          chip.classList.remove('hidden');
        }
      };
      const mulai = () => { clearInterval(t); if (s.length > 1) t = setInterval(() => tampil(i + 1), 3000); };

      const buka = k => {
        const b = data[k];
        document.getElementById('mb-tanggal').textContent   = b.tanggal;
        document.getElementById('mb-judul').textContent     = b.judul;
        document.getElementById('mb-ringkasan').textContent = b.ringkasan;
        document.getElementById('mb-isi').textContent       = b.isi || '';
        document.getElementById('mb-link').href             = '/berita/' + b.id;

        const f = document.getElementById('mb-foto');
        if (b.foto) { f.src = b.foto; f.alt = b.judul; f.classList.remove('hidden'); } else { f.classList.add('hidden'); }

        modal.classList.remove('hidden'); modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        clearInterval(t);
      };
      const tutup = () => {
        modal.classList.add('hidden'); modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        mulai();
      };
      const hentikanSaatPindahHalaman = () => {
        clearInterval(t);
        document.removeEventListener('keydown', tekanTombol);
        document.body.classList.remove('overflow-hidden');
      };
      const tekanTombol = e => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutup();
      };

      s.forEach(x => {
        if (x.dataset.berita === undefined) return;
        x.onclick = () => { if (!baruGeser) buka(+x.dataset.berita); };
        x.onkeydown = e => { if (e.key === 'Enter') buka(+x.dataset.berita); };
      });
      chip.onclick = () => { if (chipIdx !== null) buka(chipIdx); };

      document.getElementById('mb-tutup').onclick = tutup;
      modal.onclick = e => { if (e.target === modal) tutup(); };
      document.addEventListener('keydown', tekanTombol);
      document.addEventListener('berbagiyuk:beforepagechange', hentikanSaatPindahHalaman, { once: true });

      if (s.length > 1) {
        dots.forEach(dot => {
          dot.onclick = () => { tampil(+dot.dataset.heroDot); mulai(); };
        });

        let mulaiX = null;
        stage?.addEventListener('pointerdown', e => {
          if (e.button !== 0 || e.target.closest('button')) return;
          mulaiX = e.clientX;
          stage.classList.add('is-dragging');
        });
        const selesaiGeser = e => {
          if (mulaiX === null) return;
          const jarak = e.clientX - mulaiX;
          mulaiX = null;
          stage.classList.remove('is-dragging');
          if (Math.abs(jarak) < 36) return;
          baruGeser = true;
          window.setTimeout(() => { baruGeser = false; }, 140);
          tampil(jarak < 0 ? i + 1 : i - 1);
          mulai();
        };
        stage?.addEventListener('pointerup', selesaiGeser);
        stage?.addEventListener('pointercancel', () => {
          mulaiX = null;
          stage.classList.remove('is-dragging');
        });
      }
      tampil(0);
      mulai();
    })();
  </script>
@endif

{{-- Kategori --}}
<section class="space-y-4">
  <div class="flex items-end justify-between gap-4">
    <div>
      <span class="text-xs font-bold uppercase tracking-wider text-green-700">Kategori Barang</span>
      <h2 class="text-xl font-extrabold text-gray-900">Temukan Sesuai Kebutuhan</h2>
    </div>
    <a href="/cari" class="text-xs font-semibold text-green-800 hover:underline">Jelajahi katalog →</a>
  </div>
  <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
    @foreach ($kategori as $i => $k)
      <a href="/cari?kategori={{ $k->id }}" data-scroll-reveal style="--reveal-delay: {{ min($loop->index * 40, 240) }}ms" class="by-kategori-tile group p-3.5 text-center">
        <div class="w-12 h-12 mx-auto rounded-2xl {{ $warna[$i] ?? 'bg-gray-100 text-gray-600' }} flex items-center justify-center group-hover:scale-110 transition">
          <x-ikon :nama="$ikon[$i] ?? 'paket'" class="w-6 h-6" />
        </div>
        <div class="text-xs font-semibold mt-2.5 leading-tight text-gray-800">{{ $k->nama }}</div>
      </a>
    @endforeach
  </div>
</section>

<div class="grid lg:grid-cols-3 gap-6 items-start">

  {{-- Barang Gratis Terbaru --}}
  <section class="lg:col-span-2 space-y-4">
    <div class="flex justify-between items-end gap-4">
      <div>
        <span class="text-xs font-bold uppercase tracking-wider text-green-700">Katalog Terbaru</span>
        <h2 class="text-xl font-extrabold flex items-center gap-2 text-gray-900">
          <x-ikon nama="pengumuman" class="w-5 h-5 text-green-700" />
          <span>Barang Gratis Terbaru</span>
        </h2>
      </div>
      <a href="/cari" class="text-sm text-green-800 font-semibold hover:underline">Lihat Semua →</a>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      @forelse ($barang as $b)
        @include('partials.kartu-barang', ['b' => $b])
      @empty
        <div class="col-span-full by-surface-card p-8 text-center text-sm text-gray-500">
          Belum ada barang yang tersedia saat ini. Jadilah yang pertama berbagi!
        </div>
      @endforelse
    </div>
  </section>

  {{-- Sidebar --}}
  <aside class="space-y-5">
    <div class="by-mendesak-panel p-5">
      <div class="flex justify-between items-center mb-3.5">
        <h2 class="font-extrabold flex items-center gap-2 text-gray-900">
          <x-ikon nama="paket" class="w-4 h-4 text-green-800" />
          <span>Kebutuhan Mendesak</span>
        </h2>
        <a href="/kebutuhan" class="text-xs text-green-800 font-semibold hover:underline">Lihat Semua →</a>
      </div>
      <div class="space-y-2.5">
        @forelse ($mendesak as $m)
          @php
            $tujuanKebutuhan = (! auth()->check() || auth()->user()->role === 'donatur')
                ? '/berbagi?kebutuhan='.$m->id
                : '/kebutuhan?fokus='.$m->id.'#kebutuhan-'.$m->id;
          @endphp
          <a href="{{ $tujuanKebutuhan }}" data-scroll-reveal style="--reveal-delay: {{ min($loop->index * 55, 165) }}ms" class="by-mendesak-item p-3.5 flex justify-between items-start gap-2.5 cursor-pointer">
            <div class="min-w-0">
              <div class="text-sm font-bold text-gray-900 leading-snug">{{ $m->judul }}</div>
              <div class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ $m->keterangan }}</div>
              <div class="flex items-center gap-1 text-xs text-gray-400 mt-1.5"><x-ikon nama="lokasi" class="w-3.5 h-3.5 shrink-0" /> <span class="truncate">{{ $m->lokasi }}</span></div>
            </div>
            <span class="shrink-0 text-[11px] bg-green-100 text-green-800 font-semibold px-2.5 py-0.5 rounded-full">Mendukung</span>
          </a>
        @empty
          <div class="by-mendesak-item p-4 text-xs text-gray-500 text-center">
            Belum ada kampanye kebutuhan mendesak saat ini.
          </div>
        @endforelse
      </div>
    </div>

    <div class="by-invite-card p-5" data-scroll-reveal>
      <x-ikon nama="hati-tangan" class="absolute -right-4 -bottom-4 w-32 h-32 text-green-700/15 pointer-events-none" />
      <span class="inline-block text-[11px] font-bold uppercase tracking-wider text-green-800 mb-1">Aksi Kebaikan</span>
      <h3 class="relative font-extrabold text-lg text-gray-900 leading-snug">Yuk, jadi bagian dari kebaikan ini!</h3>
      <p class="relative text-sm text-gray-600 mt-1.5 leading-relaxed">Setiap barang yang kamu bagikan bisa menjadi harapan baru bagi orang lain.</p>
      @if (! auth()->check() || auth()->user()->role === 'donatur')
        <a href="/berbagi" class="by-cta-primary relative mt-4 text-xs px-4 py-2.5">Mulai Berbagi Sekarang →</a>
      @endif
    </div>

    <div class="by-surface-card p-4 grid grid-cols-2 gap-4" data-scroll-reveal style="--reveal-delay: 80ms">
      <div class="by-stat-box">
        <div class="w-9 h-9 rounded-lg bg-green-100 text-green-700 flex items-center justify-center mb-2">
          <x-ikon nama="hadiah" class="w-5 h-5" />
        </div>
        <div data-count-up="{{ $stat['barang'] }}" class="text-xl font-extrabold text-green-800">{{ number_format($stat['barang'], 0, ',', '.') }}</div>
        <div class="text-[11px] font-medium text-gray-500">Barang Dibagikan</div>
      </div>
      <div class="by-stat-box">
        <div class="w-9 h-9 rounded-lg bg-green-100 text-green-700 flex items-center justify-center mb-2">
          <x-ikon nama="pengguna" class="w-5 h-5" />
        </div>
        <div data-count-up="{{ $stat['penerima'] }}" class="text-xl font-extrabold text-green-800">{{ number_format($stat['penerima'], 0, ',', '.') }}</div>
        <div class="text-[11px] font-medium text-gray-500">Penerima Manfaat</div>
      </div>
    </div>
  </aside>
</div>

{{-- Alur Berbagi --}}
@php
  $alur = [
    ['hadiah', 'Bagikan Barangmu', 'Ceritakan barang yang ingin kamu bagikan, tambahkan foto dan video, lalu tentukan lokasi penjemputannya.'],
    ['centang-lingkaran', 'Kami Periksa Dulu', 'Tim kami akan mengecek barangnya agar sesuai aturan dan aman untuk dibagikan.'],
    ['truk', 'Petugas Menjemput', 'Petugas akan membantu menjemput barang dan mencatat prosesnya.'],
    ['hati-tangan', 'Sampai ke Penerima', 'Barangmu akan diteruskan kepada penerima yang sudah diverifikasi dan membutuhkannya.'],
  ];
@endphp
<section class="space-y-4">
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
    <div>
      <span class="text-xs font-bold uppercase tracking-wider text-green-700">Alur Berbagi</span>
      <h2 class="text-xl font-extrabold text-gray-900">Begini cara berbagi di BerbagiYuk</h2>
    </div>
    <a href="/aturan" class="text-xs font-semibold text-green-800 hover:underline">Pelajari aturan &amp; panduan →</a>
  </div>
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ($alur as $idx => [$ic, $judulAlur, $ketAlur])
      <div class="by-step-card space-y-3" data-scroll-reveal style="--reveal-delay: {{ min($idx * 60, 180) }}ms">
        <div class="flex items-center justify-between">
          <div class="w-10 h-10 rounded-xl bg-green-100 text-green-700 flex items-center justify-center">
            <x-ikon :nama="$ic" class="w-5 h-5" />
          </div>
          <span class="by-step-num">{{ $idx + 1 }}</span>
        </div>
        <div>
          <h3 class="font-bold text-sm text-gray-900">{{ $judulAlur }}</h3>
          <p class="text-xs text-gray-500 mt-1 leading-relaxed">{{ $ketAlur }}</p>
        </div>
      </div>
    @endforeach
  </div>
</section>

{{-- Nilai-nilai --}}
@php
  $nilai = [
    ['perisai', 'Aman & Terpercaya', 'Profil penerima diverifikasi dan alamat pribadi tidak dibuka ke publik.'],
    ['daun', 'Ramah Lingkungan', 'Memperpanjang usia pakai barang layak dan mengurangi limbah rumah tangga.'],
    ['pengguna', 'Untuk Semua', 'Siapa pun bisa berbagi kebaikan dan membantu keluarga yang membutuhkan.'],
    ['hati', 'Bersama Lebih Baik', 'Kebaikan kecil yang dilakukan bersama menciptakan dampak besar.'],
  ];
@endphp
<section class="by-nilai-wrap p-6 md:p-8 space-y-5">
  <div class="text-center max-w-xl mx-auto space-y-1">
    <span class="text-xs font-bold uppercase tracking-wider text-green-700">Komitmen Kami</span>
    <h2 class="text-xl font-extrabold text-gray-900">Mengapa Berbagi lewat BerbagiYuk?</h2>
  </div>
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ($nilai as $idx => [$ic, $jd, $ket])
      <div class="by-surface-card p-4 flex gap-3.5 items-start" data-scroll-reveal style="--reveal-delay: {{ min($idx * 55, 165) }}ms">
        <div class="w-10 h-10 shrink-0 rounded-xl bg-green-700 text-white flex items-center justify-center shadow-sm"><x-ikon :nama="$ic" class="w-5 h-5" /></div>
        <div class="text-sm">
          <b class="text-gray-900">{{ $jd }}</b>
          <p class="text-gray-500 text-xs mt-1 leading-relaxed">{{ $ket }}</p>
        </div>
      </div>
    @endforeach
  </div>
</section>
</main>

@include('partials.footer')
@include('partials.toast')
@include('partials.sukses')
@include('partials.interaksi')
@include('partials.notifikasi-toast')
</body>
</html>
