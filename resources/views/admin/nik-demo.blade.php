@extends('admin.layout')

@section('judul', 'Data NIK')

@section('isi')
<div class="mx-auto max-w-6xl space-y-6">
  @if ($errors->any())
    <div class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/30 dark:text-red-200" role="alert">
      @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
  @endif

  <section class="grid gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold">Impor dari CSV atau Excel</h2>
          <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Unduh template kosong, isi datanya, lalu unggah untuk diperiksa sebelum diimpor.</p>
        </div>
        <div class="flex flex-wrap gap-2">
          <a href="/admin/nik-demo/template?format=xlsx" class="rounded-lg bg-green-800 px-3 py-2 text-sm font-semibold text-white hover:bg-green-900">Template Excel (.xlsx)</a>
          <a href="/admin/nik-demo/template" class="rounded-lg border border-green-700 px-3 py-2 text-sm font-semibold text-green-800 hover:bg-green-50 dark:border-green-500 dark:text-green-300 dark:hover:bg-gray-700">Template CSV</a>
        </div>
      </div>
      <form method="POST" action="/admin/nik-demo/pratinjau" enctype="multipart/form-data" class="mt-4 space-y-3">
        @csrf
        <label for="csvNikDemo" class="block text-sm font-semibold">File CSV atau Excel (.xlsx) (maks. 5 MB, 2.000 data)</label>
        <input id="csvNikDemo" type="file" name="csv" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required class="block w-full text-sm text-gray-700 dark:text-gray-200">
        <p class="text-xs text-gray-500 dark:text-gray-400">Urutan kolom: nik, nama, tanggal_lahir, alamat, kecamatan, desa_kelurahan. Isi tanggal dengan format <code>YYYY-MM-DD</code>, contoh <code>1990-05-12</code>. Tanggal lahir harus sesuai dengan bagian tanggal pada NIK. Untuk NIK perempuan, angka hari pada NIK ditambah 40; kolom tanggal_lahir tetap memakai tanggal normal.</p>
        <button class="rounded-lg bg-green-800 px-4 py-2 text-sm font-semibold text-white hover:bg-green-900">Periksa dan tampilkan pratinjau</button>
      </form>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
      <h2 class="text-lg font-bold">Tambah data manual</h2>
      <form method="POST" action="/admin/nik-demo" class="js-pilih-wilayah-demo mt-4 grid gap-3 sm:grid-cols-2">
        @csrf
        <label class="text-sm font-semibold sm:col-span-2">NIK
          <input name="nik" inputmode="numeric" maxlength="16" required placeholder="16 digit NIK" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm font-semibold sm:col-span-2">Nama
          <input name="nama" maxlength="100" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm font-semibold sm:col-span-2">Tanggal lahir
          <input type="date" name="tanggal_lahir" max="{{ now()->format('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm font-semibold sm:col-span-2">Alamat
          <input name="alamat" maxlength="255" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
        </label>
        <label class="text-sm font-semibold">Kecamatan
          <select name="kecamatan" required class="js-kecamatan-demo mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
            <option value="">Pilih kecamatan</option>
            @foreach (config('wilayah.kecamatan') as $kecamatan)
              <option value="{{ $kecamatan }}">{{ $kecamatan }}</option>
            @endforeach
          </select>
        </label>
        <label class="text-sm font-semibold">Desa/Kelurahan
          <select name="desa_kelurahan" required class="js-desa-demo mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
            <option value="">Pilih desa/kelurahan</option>
          </select>
        </label>
        <button class="rounded-lg bg-green-800 px-4 py-2 text-sm font-semibold text-white hover:bg-green-900 sm:col-span-2">Tambah data</button>
      </form>
    </div>
  </section>

  @if ($pratinjau)
    <section class="rounded-xl border border-blue-200 bg-white p-5 shadow-sm dark:border-blue-900 dark:bg-gray-800">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold">Pratinjau impor</h2>
          <p class="text-sm text-gray-600 dark:text-gray-300">{{ $jumlahPratinjau }} baris lolos pemeriksaan. Ditampilkan maksimal 20 baris pertama.</p>
        </div>
        <div class="flex gap-2">
          <form method="POST" action="/admin/nik-demo/impor">
            @csrf
            <input type="hidden" name="token" value="{{ $tokenPratinjau }}">
            <button class="rounded-lg bg-green-800 px-4 py-2 text-sm font-semibold text-white hover:bg-green-900">Konfirmasi impor</button>
          </form>
          <form method="POST" action="/admin/nik-demo/batal-pratinjau">
            @csrf
            <button class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">Batalkan</button>
          </form>
        </div>
      </div>
      <div class="mt-4 overflow-x-auto">
        <table class="w-full min-w-[900px] text-left text-sm">
          <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700 dark:text-gray-400">
            <tr><th class="px-3 py-2">Baris</th><th class="px-3 py-2">NIK</th><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Tanggal lahir</th><th class="px-3 py-2">Alamat</th><th class="px-3 py-2">Kecamatan</th><th class="px-3 py-2">Desa/Kelurahan</th></tr>
          </thead>
          <tbody>
            @foreach ($pratinjau as $item)
              <tr class="border-b border-gray-100 dark:border-gray-700">
                <td class="px-3 py-2">{{ $item['baris'] }}</td><td class="px-3 py-2 font-mono">{{ $item['nik'] }}</td><td class="px-3 py-2">{{ $item['nama'] }}</td><td class="px-3 py-2">{{ $item['tanggal_lahir'] }}</td><td class="px-3 py-2">{{ $item['alamat'] }}</td><td class="px-3 py-2">{{ $item['kecamatan'] }}</td><td class="px-3 py-2">{{ $item['desa_kelurahan'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif

  <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
      <div><h2 class="text-lg font-bold">Data tersimpan</h2><p class="text-sm text-gray-600 dark:text-gray-300">{{ $jumlahData }} data</p></div>
    </div>
    @if ($daftar->isEmpty())
      <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600 dark:bg-gray-900 dark:text-gray-300">Belum ada data NIK. Tambahkan manual atau impor melalui CSV.</p>
    @else
      <div class="space-y-3">
        @foreach ($daftar as $identitas)
          <article class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div>
                <p class="font-semibold">{{ $identitas->nama }} <span class="ml-1 font-mono text-sm font-normal text-gray-500">{{ $identitas->nik }}</span></p>
                <p class="text-sm text-gray-600 dark:text-gray-300">Tanggal lahir: {{ $identitas->tanggal_lahir?->format('d-m-Y') ?? 'belum diisi' }}</p>
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ $identitas->alamat }}, {{ $identitas->desa_kelurahan }}, {{ $identitas->kecamatan }}</p>
              </div>
              <div class="flex shrink-0 items-center gap-3">
                <details class="relative">
                  <summary class="list-none cursor-pointer text-sm font-semibold leading-5 text-green-800 dark:text-green-300">Ubah</summary>
                  <form method="POST" action="/admin/nik-demo/{{ $identitas->id }}" class="js-pilih-wilayah-demo mt-3 grid w-full gap-3 border-t border-gray-200 pt-3 sm:grid-cols-2 dark:border-gray-700">
                    @csrf @method('PUT')
                    <label class="text-sm font-semibold sm:col-span-2">NIK
                      <input name="nik" value="{{ $identitas->nik }}" inputmode="numeric" maxlength="16" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
                    </label>
                    <label class="text-sm font-semibold sm:col-span-2">Nama
                      <input name="nama" value="{{ $identitas->nama }}" maxlength="100" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
                    </label>
                    <label class="text-sm font-semibold sm:col-span-2">Tanggal lahir
                      <input type="date" name="tanggal_lahir" value="{{ $identitas->tanggal_lahir?->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
                    </label>
                    <label class="text-sm font-semibold sm:col-span-2">Alamat
                      <input name="alamat" value="{{ $identitas->alamat }}" maxlength="255" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
                    </label>
                    <label class="text-sm font-semibold">Kecamatan
                      <select name="kecamatan" required data-awal="{{ $identitas->kecamatan }}" class="js-kecamatan-demo mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900">
                        <option value="">Pilih kecamatan</option>
                        @foreach (config('wilayah.kecamatan') as $kecamatan)
                          <option value="{{ $kecamatan }}" @selected($identitas->kecamatan === $kecamatan)>{{ $kecamatan }}</option>
                        @endforeach
                      </select>
                    </label>
                    <label class="text-sm font-semibold">Desa/Kelurahan
                      <select name="desa_kelurahan" required data-awal="{{ $identitas->desa_kelurahan }}" class="js-desa-demo mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-gray-600 dark:bg-gray-900"></select>
                    </label>
                    <button class="rounded-lg bg-green-800 px-4 py-2 text-sm font-semibold text-white hover:bg-green-900 sm:col-span-2">Simpan perubahan</button>
                  </form>
                </details>
                <form method="POST" action="/admin/nik-demo/{{ $identitas->id }}" class="flex items-center" onsubmit="return confirm('Hapus data NIK ini?')">
                  @csrf @method('DELETE')
                  <button class="text-sm font-semibold leading-5 text-red-700 hover:underline dark:text-red-400">Hapus</button>
                </form>
              </div>
            </div>
          </article>
        @endforeach
      </div>
      <div class="mt-4">{{ $daftar->links() }}</div>
    @endif
  </section>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
  (() => {
    const wilayah = @json(config('wilayah.desa_kelurahan'));
    document.querySelectorAll('.js-pilih-wilayah-demo').forEach(form => {
      const kecamatan = form.querySelector('.js-kecamatan-demo');
      const desa = form.querySelector('.js-desa-demo');
      const perbaruiDesa = (desaAwal = '') => {
        const pilihan = wilayah[kecamatan.value] || [];
        desa.replaceChildren(new Option('Pilih desa/kelurahan', ''));
        pilihan.forEach(nama => desa.add(new Option(nama, nama)));
        desa.value = pilihan.includes(desaAwal) ? desaAwal : '';
      };
      kecamatan.addEventListener('change', () => perbaruiDesa());
      perbaruiDesa(desa.dataset.awal || '');
    });
  })();
</script>
@endsection
