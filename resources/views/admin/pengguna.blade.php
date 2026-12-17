@extends('admin.layout')
@section('judul', 'Kelola Pengguna')
@section('isi')
  @php
    $warnaRole = ['admin' => 'bg-purple-100 text-purple-800', 'petugas' => 'bg-blue-100 text-blue-800', 'donatur' => 'bg-green-100 text-green-800', 'penerima' => 'bg-orange-100 text-orange-800'];
    $tabAktif = request()->query('tab') === 'petugas' ? 'petugas' : 'daftar';
  @endphp

  @if ($errors->any())
    <div class="mb-4 bg-red-50 text-red-700 text-sm rounded-lg p-3">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
  @endif

  <nav aria-label="Bagian kelola pengguna" class="mb-5 flex gap-2 border-b border-gray-200 dark:border-gray-700">
    <a href="/admin/pengguna?tab=daftar"
       @if ($tabAktif === 'daftar') aria-current="page" @endif
       class="border-b-2 px-4 py-2 text-sm font-semibold {{ $tabAktif === 'daftar' ? 'border-green-700 text-green-800 dark:border-green-400 dark:text-green-300' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}">
      Daftar Pengguna
    </a>
    <a href="/admin/pengguna?tab=petugas"
       @if ($tabAktif === 'petugas') aria-current="page" @endif
       class="border-b-2 px-4 py-2 text-sm font-semibold {{ $tabAktif === 'petugas' ? 'border-green-700 text-green-800 dark:border-green-400 dark:text-green-300' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}">
      Tambah Petugas
    </a>
  </nav>

  @if ($tabAktif === 'petugas')
    <section id="tambah-petugas" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
      <h2 class="mb-1 font-bold text-gray-900 dark:text-gray-100">Tambah akun petugas</h2>
      <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Buat akun baru untuk petugas BerbagiYuk.</p>
      <form method="POST" action="/admin/pengguna/petugas?tab=petugas" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-2">
      @csrf
        <input name="name" value="{{ old('name') }}" placeholder="Nama lengkap" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100" required>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100" required>
        <input name="no_hp" value="{{ old('no_hp') }}" placeholder="No. HP" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100" required>
        <input type="password" name="password" placeholder="Password awal" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100" required>
        <label class="text-sm text-gray-600 dark:text-gray-300 md:col-span-2">
          Foto profil petugas (opsional, JPG/PNG/WEBP, maks. 2 MB)
          <input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm">
        </label>
        <button class="rounded-xl bg-green-800 py-2.5 text-sm font-semibold text-white transition hover:bg-green-900 md:col-span-2">Buat Akun Petugas</button>
      </form>
    </section>
  @else
  <form method="GET" action="/admin/pengguna" class="mb-5 grid gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-4 dark:border-gray-700 dark:bg-gray-800">
    <input type="hidden" name="tab" value="daftar">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email..." class="sm:col-span-2 border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200">
    <select name="role" class="border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200">
      <option value="">Semua peran</option>
      @foreach (['donatur', 'penerima', 'petugas', 'admin'] as $rl)
        <option value="{{ $rl }}" @selected(request('role') == $rl)>{{ ucfirst($rl) }}</option>
      @endforeach
    </select>
    <button class="bg-green-800 text-white rounded-xl px-4 py-2.5 text-sm font-semibold hover:bg-green-900 transition">Terapkan</button>
  </form>

  <div id="daftar-pengguna" class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-200">
    <table class="w-full text-sm">
      <thead class="text-left text-xs text-gray-500 border-b border-gray-200 bg-gray-50">
        <tr>
          <th class="p-3 font-semibold">Pengguna</th>
          <th class="p-3 font-semibold">Peran</th>
          <th class="p-3 font-semibold">Status</th>
          <th class="p-3 font-semibold">Aksi</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($pengguna as $p)
          @php
            $boleh = $p->role !== 'admin' && $p->id !== auth()->id();
            $pendaftaranBelumSelesai = $p->role === 'penerima'
              && $p->status_penerima === 'menunggu'
              && (! $p->hasVerifiedEmail() || ! $p->foto_verifikasi || ! $p->foto_ktp_verifikasi);
          @endphp
          <tr class="border-b border-gray-200 last:border-0 align-top hover:bg-gray-50">
            <td class="p-3">
              <div class="font-semibold text-gray-900">{{ $p->name }}</div>
              <div class="text-xs text-gray-500 mt-1">{{ $p->email }}</div>
            </td>
            <td class="p-3"><span class="inline-block text-xs px-2.5 py-1 rounded-full {{ $warnaRole[$p->role] ?? 'bg-gray-100' }}">{{ ucfirst($p->role) }}</span></td>
            <td class="p-3">
              @if (! $p->aktif)
                <span class="inline-block text-xs px-2.5 py-1 rounded-full bg-red-100 text-red-700">Nonaktif</span>
                @if ($p->alasan_nonaktif)
                  <div class="text-xs text-red-600 mt-1">{{ $p->alasan_nonaktif }}</div>
                @endif
              @elseif ($pendaftaranBelumSelesai)
                <span class="inline-block text-xs px-2.5 py-1 rounded-full bg-amber-50 text-amber-800">Pendaftaran belum selesai</span>
                @if (! $p->hasVerifiedEmail() && (! $p->foto_verifikasi || ! $p->foto_ktp_verifikasi))
                  <div class="mt-1 text-xs text-gray-500">Email belum diverifikasi · Foto belum dikirim</div>
                @elseif (! $p->hasVerifiedEmail())
                  <div class="mt-1 text-xs text-gray-500">Email belum diverifikasi</div>
                @else
                  <div class="mt-1 text-xs text-gray-500">Foto KTP atau foto wajah bersama KTP belum dikirim</div>
                @endif
              @elseif ($p->sedang_online)
                <span class="inline-block text-xs px-2.5 py-1 rounded-full bg-green-50 text-green-800">Online</span>
              @else
                <span class="inline-block text-xs px-2.5 py-1 rounded-full bg-gray-100 text-gray-600">Offline</span>
              @endif
              @if ($p->terakhir_online)
                <div class="mt-1 text-xs text-gray-400">Aktif {{ $p->terakhir_online->locale('id')->diffForHumans() }}</div>
              @endif
            </td>
            <td class="p-3">
              @if (! $boleh)
                <span class="text-xs text-gray-400">Diatur atasan</span>
              @else
                <div class="flex flex-wrap items-center gap-2">
                  @if ($p->aktif && ! $pendaftaranBelumSelesai)
                    <form method="POST" action="/admin/pengguna/{{ $p->id }}/nonaktifkan" class="flex gap-2" data-konfirmasi="Nonaktifkan akun ini?">
                      @csrf
                      <input name="alasan_nonaktif" required maxlength="200" placeholder="Alasan" class="border border-gray-200 rounded-lg px-2 py-1.5 text-xs w-40 focus:outline-none focus:ring-2 focus:ring-red-200">
                      <button class="bg-red-600 text-white rounded-lg px-3 py-1.5 text-xs font-semibold hover:bg-red-700 transition">Nonaktifkan</button>
                    </form>
                  @elseif (! $p->aktif)
                    <form method="POST" action="/admin/pengguna/{{ $p->id }}/aktifkan">
                      @csrf
                      <button class="bg-green-700 text-white rounded-lg px-3 py-1.5 text-xs font-semibold hover:bg-green-800 transition">Aktifkan</button>
                    </form>
                  @endif

                  <form method="POST" action="/admin/pengguna/{{ $p->id }}"
                        data-konfirmasi="Hapus akun {{ $p->name }} secara permanen beserta data terkait? Tindakan ini tidak dapat dibatalkan.">
                    @csrf
                    @method('DELETE')
                    <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:border-red-600 hover:bg-red-50">Hapus Akun</button>
                  </form>
                </div>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="mt-4">{{ $pengguna->links() }}</div>
  @endif
@endsection
