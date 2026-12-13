<div id="sesi" class="bg-white rounded-2xl shadow-sm p-6 space-y-4">
  <div>
    <h2 class="font-extrabold">Keamanan Sesi</h2>
    <p class="text-sm text-gray-600">Perangkat lain akan kembali ke halaman login. Sesi kamu tetap aktif, tetapi semua perangkat lain dikeluarkan dan kamu harus membuat PIN baru lalu mengganti password. Tindakan ini butuh PIN.</p>
  </div>

  @if ($errors->sesi->any())
    <div class="text-sm text-red-600 bg-red-50 rounded-lg p-3">{{ $errors->sesi->first() }}</div>
  @endif

  <ul class="divide-y">
    @foreach ($sesiAktif as $s)
      <li class="py-3 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 shrink-0 rounded-xl bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300 flex items-center justify-center">
            <x-ikon :nama="$s['seluler'] ? 'ponsel' : 'laptop'" class="w-5 h-5" />
          </div>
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
          <button type="button"
                  data-pin-aksi="/pengaturan/sesi/{{ $s['ref'] }}/keluarkan"
                  data-pin-teks="Semua perangkat lain akan dikeluarkan. Kamu tetap di akun ini, tetapi harus membuat PIN baru dan mengganti password. Lanjutkan?"
                  class="text-sm font-semibold text-red-600">Keluarkan</button>
        @endunless
      </li>
    @endforeach
  </ul>

  <div class="border-t pt-4">
    <button type="button"
            data-pin-aksi="/pengaturan/keluar-semua"
            data-pin-teks="Semua perangkat lain akan dikeluarkan. Kamu tetap di akun ini, tetapi harus membuat PIN baru dan mengganti password. Lanjutkan?"
            class="bg-green-800 text-white rounded-lg px-5 py-2 text-sm font-semibold hover:bg-green-900">Amankan Akun & Keluarkan Semua Perangkat Lain</button>
  </div>

  <dialog id="dialog-pin" class="rounded-2xl p-0 w-full max-w-sm shadow-2xl bg-white text-gray-800 backdrop:bg-black/50">
    <form method="POST" action="#" data-memuat="Memproses…" class="p-6 space-y-3">
      @csrf
      <h3 class="font-extrabold text-lg">Konfirmasi dengan PIN</h3>
      <p class="text-sm text-gray-600" data-pin-teks>Masukkan PIN untuk melanjutkan.</p>
      <input type="password" name="pin" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="PIN 6 angka"
             class="w-full border rounded-lg px-3 py-2 text-center text-xl tracking-widest" required>
      <div class="flex gap-2">
        <button type="button" data-pin-batal class="flex-1 border rounded-lg py-2 text-sm text-gray-700">Batal</button>
        <button class="flex-1 bg-green-800 text-white rounded-lg py-2 text-sm font-semibold hover:bg-green-900">Konfirmasi</button>
      </div>
    </form>
  </dialog>
</div>
