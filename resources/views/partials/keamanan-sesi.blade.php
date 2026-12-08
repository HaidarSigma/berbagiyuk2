<div id="sesi" class="bg-white rounded-2xl shadow-sm p-6 space-y-4">
  <div>
    <h2 class="font-extrabold">Keamanan Sesi</h2>
    <p class="text-sm text-gray-600">Ini perangkat yang sedang masuk ke akunmu. Kalau ada yang tidak kamu kenali, keluarkan lalu ganti password.</p>
  </div>

  <ul class="divide-y">
    @foreach ($sesiAktif as $s)
      <li class="py-3 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 shrink-0 rounded-xl bg-gray-100 flex items-center justify-center text-lg">{{ $s['seluler'] ? '📱' : '💻' }}</div>
          <div class="min-w-0">
            <div class="font-semibold text-sm">
              {{ $s['perangkat'] }}
              @if ($s['ini'])<span class="ml-1 text-[11px] bg-green-100 text-green-800 px-2 py-0.5 rounded-full">Perangkat ini</span>@endif
            </div>
            <div class="text-xs text-gray-500" title="{{ $s['terakhir']->locale('id')->translatedFormat('d M Y, H:i') }}">
              IP {{ $s['ip'] }} · aktif {{ $s['terakhir']->locale('id')->diffForHumans() }}
            </div>
          </div>
        </div>

        @unless ($s['ini'])
          <form method="POST" action="/pengaturan/sesi/{{ $s['ref'] }}/keluarkan" data-konfirmasi="Keluarkan perangkat ini dari akunmu?">
            @csrf
            <button class="text-sm font-semibold text-red-600">Keluarkan</button>
          </form>
        @endunless
      </li>
    @endforeach
  </ul>

  <form method="POST" action="/pengaturan/keluar-semua" class="space-y-2 border-t pt-4" data-konfirmasi="Keluarkan semua perangkat lain dari akunmu?">
    @csrf
    <label class="text-sm font-semibold" for="alasan-sesi">Alasan <span class="font-normal text-gray-500">(opsional, tercatat di riwayat akunmu)</span></label>
    <select id="alasan-sesi" name="alasan" class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
      <option value="">Pilih alasan…</option>
      @foreach ($alasanSesi as $kode => $teks)
        <option value="{{ $kode }}">{{ $teks }}</option>
      @endforeach
    </select>
    <button class="bg-green-800 text-white rounded-lg px-5 py-2 text-sm font-semibold hover:bg-green-900">Keluar dari Semua Perangkat Lain</button>
  </form>

  <details class="text-sm text-gray-600">
    <summary class="cursor-pointer font-semibold">Kapan sebaiknya keluar dari perangkat lain?</summary>
    <ul class="list-disc ml-5 mt-2 space-y-1">
      <li>Kamu memakai perangkat umum atau pinjaman (warnet, komputer sekolah) dan lupa keluar.</li>
      <li>HP atau laptopmu hilang atau dicuri.</li>
      <li>Ada perangkat di daftar ini yang tidak kamu kenali, atau kamu menerima email "Login baru" yang bukan kamu.</li>
      <li>Setelah mengganti password atau PIN. Perangkat lain otomatis keluar, tapi daftarnya bagus untuk dicek ulang.</li>
    </ul>
  </details>
</div>