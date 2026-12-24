const urlSaatDimuat = new URL(window.location.href);
if (urlSaatDimuat.searchParams.has('_muat_notifikasi')) {
  urlSaatDimuat.searchParams.delete('_muat_notifikasi');
  window.history.replaceState(window.history.state, '', urlSaatDimuat.href);
}

// Simpan isian yang sedang dikirim agar bisa dipulihkan bila unggahan gagal.
const kunciAwalanDrafForm = 'berbagiyuk:draf-form:';
const ambilDrafForm = form => {
  const isian = Array.from(form.elements)
    .filter(el => el.name && el.name !== '_token' && !['file', 'password', 'submit', 'button', 'reset'].includes(el.type))
    .map(el => ({
      nama: el.name,
      tipe: el.type,
      nilai: el.type === 'select-multiple' ? Array.from(el.selectedOptions, option => option.value) : el.value,
      dicentang: el.checked,
    }));
  const lampiran = Array.from(form.querySelectorAll('input[type="file"][name]')).map(input => ({
    nama: input.name,
    berkas: Array.from(input.files || [], file => file.name),
  }));
  return { disimpan: Date.now(), isian, lampiran };
};
const simpanDrafForm = (form, kunci) => {
  try { sessionStorage.setItem(kunci, JSON.stringify(ambilDrafForm(form))); } catch (e) {}
};
const pasangSimpanDrafForm = (form, kunci) => {
  let timer;
  const antrikanSimpan = () => {
    clearTimeout(timer);
    timer = setTimeout(() => simpanDrafForm(form, kunci), 180);
  };
  form.addEventListener('input', antrikanSimpan);
  form.addEventListener('change', antrikanSimpan);
  form.addEventListener('submit', () => {
    clearTimeout(timer);
    simpanDrafForm(form, kunci);
  }, true);
};

document.querySelectorAll('[data-hapus-draf-form]').forEach(elemen => {
  try { sessionStorage.removeItem(kunciAwalanDrafForm + elemen.dataset.hapusDrafForm); } catch (e) {}
});

document.querySelectorAll('form[data-pulihkan-form]').forEach(form => {
  const kunci = kunciAwalanDrafForm + form.dataset.pulihkanForm;
  pasangSimpanDrafForm(form, kunci);
  let draf = null;
  try {
    const tersimpan = sessionStorage.getItem(kunci);
    if (tersimpan) {
      const data = JSON.parse(tersimpan);
      if (Date.now() - data.disimpan < 6 * 60 * 60 * 1000) draf = data;
      else sessionStorage.removeItem(kunci);
    }
  } catch (e) {}
  if (!draf) return;

  // Pulihkan baris barang yang belum sempat diterima server (misalnya unggahan 413).
  const indeksBarang = [...new Set((draf.isian || []).map(item => item.nama.match(/^barang\[(\d+)\]\[/)?.[1]).filter(Boolean).map(Number))];
  const tombolTambah = form.querySelector('[data-aksi="tambah"]');
  const wadahBarang = form.querySelector('#daftarBarang');
  const barisAda = indeks => Boolean(form.querySelector(`[name="barang[${indeks}][judul]"]`));
  while (wadahBarang && tombolTambah && indeksBarang.some(indeks => !barisAda(indeks)) && wadahBarang.children.length < 5) tombolTambah.click();
  if (wadahBarang && indeksBarang.length) {
    const indeksTersimpan = new Set(indeksBarang);
    Array.from(wadahBarang.children).forEach(baris => {
      const nama = baris.querySelector('[name^="barang["][name$="][judul]"]')?.name;
      const indeks = nama?.match(/^barang\[(\d+)\]/)?.[1];
      if (indeks !== undefined && !indeksTersimpan.has(Number(indeks))) baris.remove();
    });
    wadahBarang.querySelectorAll('.baris-barang .no').forEach((nomor, posisi) => { nomor.textContent = posisi + 1; });
  }

  const sasaran = new Map();
  Array.from(form.elements).forEach(el => {
    if (!el.name || el.name === '_token') return;
    const kunciIsian = `${el.name}\u0000${el.type}`;
    if (!sasaran.has(kunciIsian)) sasaran.set(kunciIsian, []);
    sasaran.get(kunciIsian).push(el);
  });
  const urutan = new Map();
  (draf.isian || []).forEach(item => {
    const kunciIsian = `${item.nama}\u0000${item.tipe}`;
    const posisi = urutan.get(kunciIsian) || 0;
    urutan.set(kunciIsian, posisi + 1);
    const el = sasaran.get(kunciIsian)?.[posisi];
    if (!el) return;
    if (item.tipe === 'checkbox' || item.tipe === 'radio') el.checked = Boolean(item.dicentang);
    else if (item.tipe === 'select-multiple') Array.from(el.options).forEach(option => { option.selected = item.nilai.includes(option.value); });
    else el.value = item.nilai;
    el.dispatchEvent(new Event('change', { bubbles: true }));
  });

  let perluPilihUlang = false;
  (draf.lampiran || []).forEach(item => {
    const input = Array.from(form.querySelectorAll('input[type="file"][name]')).find(el => el.name === item.nama);
    if (!input || !item.berkas?.length || input.files?.length) return;
    const info = input.closest('label')?.querySelector('[data-draft-file-info]') || input.parentElement?.querySelector('[data-draft-file-info]');
    if (!info) return;
    info.textContent = `Sebelumnya dipilih: ${item.berkas.join(', ')}. Pilih ulang lampiran ini untuk mengirim.`;
    info.classList.remove('hidden');
    perluPilihUlang = true;
  });
  if (perluPilihUlang) {
    const status = form.querySelector('[data-draft-status]');
    if (status) {
      status.textContent = 'Isian formulir sudah dipulihkan. Pilih ulang lampiran yang namanya tercantum di bawah.';
      status.classList.remove('hidden');
    }
  }

  form.addEventListener('change', event => {
    if (event.target.type !== 'file') return;
    const info = event.target.closest('label')?.querySelector('[data-draft-file-info]') || event.target.parentElement?.querySelector('[data-draft-file-info]');
    if (info) { info.textContent = ''; info.classList.add('hidden'); }
  });
});

const pilihanKampanye = document.querySelector('[data-kebutuhan-campaign]');
if (pilihanKampanye) {
  const penerimaUmum = document.querySelector('[data-syarat-penerima-umum]');
  const penerimaKorban = document.querySelector('[data-syarat-penerima-korban]');
  const inputKorban = document.querySelector('[data-syarat-korban-input]');
  const infoKampanye = document.querySelector('[data-kebutuhan-campaign-info]');

  const aturKampanye = () => {
    const kampanyeDipilih = Boolean(pilihanKampanye.value);
    const kampanye = pilihanKampanye.options[pilihanKampanye.selectedIndex];
    if (penerimaUmum) {
      penerimaUmum.classList.toggle('hidden', kampanyeDipilih);
      penerimaUmum.querySelectorAll('input').forEach(input => { input.disabled = kampanyeDipilih; });
    }
    if (penerimaKorban) penerimaKorban.classList.toggle('hidden', !kampanyeDipilih);
    if (inputKorban) inputKorban.disabled = !kampanyeDipilih;
    if (infoKampanye) {
      infoKampanye.textContent = kampanyeDipilih
        ? `Donasi ditujukan untuk korban bencana. Kebutuhan utama: ${kampanye.dataset.keterangan || 'lihat rincian pada halaman Kebutuhan Mendesak'}.`
        : '';
      infoKampanye.classList.toggle('hidden', !kampanyeDipilih);
    }
  };

  pilihanKampanye.addEventListener('change', aturKampanye);
  aturKampanye();
}

// Kartu barang menyimpan ikon kategori di belakang foto saat browser masih memuatnya.
const pasangFotoKartu = (akar = document) => {
  akar.querySelectorAll('[data-foto-kartu]').forEach(img => {
    if (img.dataset.fotoDipasang) return;
    img.dataset.fotoDipasang = '1';
    const wadah = img.closest('.foto-kartu-wadah');
    const selesaiMuat = () => wadah?.classList.remove('sedang-memuat');
    const sembunyikanFotoRusak = () => { selesaiMuat(); img.remove(); };

    if (!img.complete) {
      wadah?.classList.add('sedang-memuat');
      img.addEventListener('load', selesaiMuat, { once: true });
    }
    img.addEventListener('error', sembunyikanFotoRusak, { once: true });
  });
};

// Pratinjau lampiran lokal sebelum laporan dikirim.
const bersihkanPratinjauLampiran = (form, jenis) => {
  const input = form.querySelector(`[data-pratinjau-lampiran="${jenis}"]`);
  const wadah = form.querySelector(`[data-pratinjau-media="${jenis}"]`);
  if (!input || !wadah) return;

  if (input.dataset.urlPratinjau) URL.revokeObjectURL(input.dataset.urlPratinjau);
  delete input.dataset.urlPratinjau;
  input.value = '';
  wadah.classList.add('hidden');
  wadah.classList.remove('flex');
  wadah.querySelectorAll('img, video, a').forEach(media => {
    media.removeAttribute('src');
    media.removeAttribute('href');
    if (media.tagName === 'VIDEO') media.load();
  });
  const nama = wadah.querySelector('[data-pratinjau-nama]');
  if (nama) nama.textContent = '';
};

document.addEventListener('change', event => {
  const input = event.target.closest('[data-pratinjau-lampiran]');
  if (!input) return;

  const jenis = input.dataset.pratinjauLampiran;
  const form = input.closest('form');
  const wadah = form?.querySelector(`[data-pratinjau-media="${jenis}"]`);
  const file = input.files?.[0];
  if (!form || !wadah) return;

  if (input.dataset.urlPratinjau) URL.revokeObjectURL(input.dataset.urlPratinjau);
  delete input.dataset.urlPratinjau;
  wadah.classList.add('hidden');
  wadah.classList.remove('flex');
  if (!file) return;

  const url = URL.createObjectURL(file);
  input.dataset.urlPratinjau = url;
  const media = wadah.querySelector(jenis === 'foto' ? '[data-pratinjau-gambar]' : '[data-pratinjau-video]');
  const nama = wadah.querySelector('[data-pratinjau-nama]');
  if (!media || !nama) return;

  media.src = url;
  if (jenis === 'video') media.load();
  nama.textContent = `${file.name} · ${(file.size / (1024 * 1024)).toFixed(2)} MB`;
  wadah.classList.remove('hidden');
  wadah.classList.add('flex');
});

document.addEventListener('click', event => {
  const tombol = event.target.closest('[data-hapus-lampiran]');
  if (!tombol) return;
  const form = tombol.closest('form');
  if (form) bersihkanPratinjauLampiran(form, tombol.dataset.hapusLampiran);
});

window.addEventListener('pagehide', event => {
  if (event.persisted) return;
  document.querySelectorAll('[data-pratinjau-lampiran][data-url-pratinjau]').forEach(input => {
    URL.revokeObjectURL(input.dataset.urlPratinjau);
    delete input.dataset.urlPratinjau;
  });
});

// Konfirmasi sebelum kirim form: <form data-konfirmasi="Hapus?">
document.addEventListener('submit', e => {
  const k = e.target.dataset && e.target.dataset.konfirmasi;
  if (k && !confirm(k)) e.preventDefault();
}, true);

// Cegah kirim ganda dan tampilkan keadaan memuat: <form data-memuat="Mengunggah...">
document.addEventListener('submit', e => {
  const f = e.target;
  if (e.defaultPrevented || !f.dataset || !f.dataset.memuat) return;
  if (f.dataset.terkirim) { e.preventDefault(); return; }

  f.dataset.terkirim = '1';
  const tombol = f.querySelector('button:not([type]), button[type="submit"]');
  if (tombol) {
    tombol.disabled = true;
    tombol.setAttribute('aria-busy', 'true');
    tombol.dataset.labelAwal = tombol.innerHTML;
    tombol.classList.add('inline-flex', 'items-center', 'justify-center', 'gap-2');
    const putar = document.createElement('span');
    putar.className = 'spinner-kecil';
    putar.setAttribute('aria-hidden', 'true');
    tombol.textContent = '';
    tombol.append(putar, f.dataset.memuat);
  }
});

// Halaman dari cache browser dipulihkan tanpa reload; pulihkan tombol yang sempat menampilkan spinner.
window.addEventListener('pageshow', e => {
  if (!e.persisted) return;

  document.querySelectorAll('form[data-terkirim="1"]').forEach(form => {
    const tombol = form.querySelector('button:not([type]), button[type="submit"]');
    if (tombol) {
      if (tombol.dataset.labelAwal !== undefined) tombol.innerHTML = tombol.dataset.labelAwal;
      tombol.disabled = false;
      tombol.removeAttribute('aria-busy');
      delete tombol.dataset.labelAwal;
    }
    delete form.dataset.terkirim;
  });
});

document.addEventListener('click', e => {
  const el = e.target.closest('[data-salin],[data-cetak],[data-kembali],[data-tutup],[data-galeri],[data-galeri-slide],[data-galeri-arah]');
  if (!el) return;

  if (el.matches('[data-galeri-slide],[data-galeri-arah]')) {
    const root = el.closest('[data-galeri-root]');
    const utama = root && root.querySelector('[data-galeri-utama]');
    const tombolFoto = root ? [...root.querySelectorAll('[data-galeri-slide]')] : [];
    if (!utama || !tombolFoto.length) return;

    const indeksAktif = Number(utama.dataset.indeks || 0);
    const indeksBaru = el.hasAttribute('data-galeri-arah')
      ? (indeksAktif + Number(el.dataset.galeriArah) + tombolFoto.length) % tombolFoto.length
      : Number(el.dataset.galeriSlide);
    const tombolBaru = tombolFoto[indeksBaru];
    const fotoBaru = tombolBaru && tombolBaru.querySelector('img');
    if (!fotoBaru) return;

    utama.src = fotoBaru.currentSrc || fotoBaru.src;
    utama.classList.remove('galeri-foto-berubah');
    void utama.offsetWidth;
    utama.classList.add('galeri-foto-berubah');
    utama.dataset.indeks = String(indeksBaru);
    utama.alt = fotoBaru.alt || utama.alt;

    const tautanFoto = root.querySelector('[data-galeri-link]');
    if (tautanFoto) tautanFoto.href = utama.src;

    tombolFoto.forEach((tombol, indeks) => {
      const aktif = indeks === indeksBaru;
      tombol.setAttribute('aria-pressed', String(aktif));
      tombol.classList.toggle('border-green-700', aktif);
      tombol.classList.toggle('border-transparent', !aktif);
    });
  } else if (el.dataset.salin !== undefined) {
    navigator.clipboard.writeText(el.dataset.salin);
    el.textContent = '✔ Tersalin';
  } else if (el.hasAttribute('data-cetak')) {
    window.print();
  } else if (el.hasAttribute('data-kembali')) {
    e.preventDefault();
    history.back();
  } else if (el.hasAttribute('data-tutup')) {
    const wadah = el.parentElement;
    if (!wadah) return;
    wadah.classList.add('opacity-0', '-translate-y-2');
    setTimeout(() => wadah.remove(), 500);
  } else if (el.dataset.galeri) {
    const utama = document.getElementById(el.dataset.galeri);
    if (utama) utama.src = el.currentSrc || el.src;
  }
});

document.addEventListener('toggle', e => {
  const detail = e.target;
  if (detail && detail.matches && detail.matches('details[data-video-preview]') && !detail.open) {
    const video = detail.querySelector('video');
    if (video) video.pause();
  }
}, true);

const notifikasiLink = document.querySelector('[data-notifikasi-poll]');
if (notifikasiLink) {
  const lencana = notifikasiLink.querySelector('[data-notifikasi-badge]');
  const toastNotifikasi = document.querySelector('[data-notifikasi-toast]');
  const tombolSuara = document.querySelector('[data-notifikasi-suara-toggle]');
  let jumlahNotifikasi = Number(notifikasiLink.dataset.jumlah || 0);
  let idNotifikasiTerakhir = notifikasiLink.dataset.terbaru || '';
  let suaraAktif = false;
  let konteksSuara = null;
  const kunciPreferensiSuara = `berbagiyuk:notifikasi-suara:${tombolSuara?.dataset.pengguna || 'anonim'}`;
  try { suaraAktif = tombolSuara && localStorage.getItem(kunciPreferensiSuara) === 'aktif'; } catch (error) {}

  const perbaruiTombolSuara = () => {
    if (!tombolSuara) return;
    tombolSuara.setAttribute('aria-pressed', String(suaraAktif));
    tombolSuara.setAttribute('aria-label', suaraAktif ? 'Matikan suara notifikasi' : 'Aktifkan suara notifikasi');
    tombolSuara.title = suaraAktif ? 'Matikan suara notifikasi' : 'Aktifkan suara notifikasi';
    tombolSuara.querySelector('[data-suara-aktif]')?.classList.toggle('hidden', !suaraAktif);
    tombolSuara.querySelector('[data-suara-mati]')?.classList.toggle('hidden', suaraAktif);
    tombolSuara.classList.toggle('bg-blue-50', suaraAktif);
    tombolSuara.classList.toggle('text-blue-700', suaraAktif);
    tombolSuara.classList.toggle('dark:bg-blue-950', suaraAktif);
  };

  const bunyikanNotifikasi = async () => {
    if (!suaraAktif || !tombolSuara) return;
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return;

    try {
      konteksSuara ||= new AudioContext();
      if (konteksSuara.state === 'suspended') await konteksSuara.resume();
      const awal = konteksSuara.currentTime;
      [880, 1174].forEach((frekuensi, indeks) => {
        const osilator = konteksSuara.createOscillator();
        const volume = konteksSuara.createGain();
        const mulai = awal + indeks * 0.13;
        osilator.frequency.setValueAtTime(frekuensi, mulai);
        volume.gain.setValueAtTime(0.0001, mulai);
        volume.gain.exponentialRampToValueAtTime(0.045, mulai + 0.015);
        volume.gain.exponentialRampToValueAtTime(0.0001, mulai + 0.11);
        osilator.connect(volume);
        volume.connect(konteksSuara.destination);
        osilator.start(mulai);
        osilator.stop(mulai + 0.12);
      });
    } catch (error) {
      // Browser mungkin belum mengizinkan audio sampai pengguna menekan tombol suara.
    }
  };

  if (tombolSuara) {
    perbaruiTombolSuara();
    tombolSuara.addEventListener('click', async () => {
      if (suaraAktif && konteksSuara?.state === 'running') {
        suaraAktif = false;
        try { localStorage.setItem(kunciPreferensiSuara, 'mati'); } catch (error) {}
        perbaruiTombolSuara();
        return;
      }

      suaraAktif = true;
      try { localStorage.setItem(kunciPreferensiSuara, 'aktif'); } catch (error) {}
      perbaruiTombolSuara();
      await bunyikanNotifikasi();
    });
  }
  const kunciNotifikasiDiketahui = `berbagiyuk:notifikasi-toast:${notifikasiLink.dataset.pengguna || 'anonim'}`;
  let idTersimpan = [];
  try {
    const dataTersimpan = JSON.parse(localStorage.getItem(kunciNotifikasiDiketahui) || '[]');
    if (Array.isArray(dataTersimpan)) idTersimpan = dataTersimpan.filter(id => typeof id === 'string');
  } catch (error) {}
  const idDiketahui = new Set(idTersimpan);
  const idSudahDitampilkan = new Set(idTersimpan);
  const antreanNotifikasi = [];
  let toastSedangTampil = false;
  let sedangMemuatNotifikasi = false;

  const simpanIdDiketahui = () => {
    while (idSudahDitampilkan.size > 250) idSudahDitampilkan.delete(idSudahDitampilkan.values().next().value);
    try { localStorage.setItem(kunciNotifikasiDiketahui, JSON.stringify([...idSudahDitampilkan])); } catch (error) {}
  };

  const tampilkanBerikutnya = () => {
    if (!toastNotifikasi || toastSedangTampil || antreanNotifikasi.length === 0) return;
    const notifikasi = antreanNotifikasi.shift();
    const link = toastNotifikasi.querySelector('[data-notifikasi-toast-link]');
    const judul = toastNotifikasi.querySelector('[data-notifikasi-toast-judul]');
    const pesan = toastNotifikasi.querySelector('[data-notifikasi-toast-pesan]');
    if (!link || !judul || !pesan) return;

    judul.textContent = notifikasi.judul;
    pesan.textContent = notifikasi.pesan;
    link.href = typeof notifikasi.url === 'string'
      && notifikasi.url.startsWith('/')
      && !notifikasi.url.startsWith('//')
      ? notifikasi.url
      : '/notifikasi';
    toastNotifikasi.classList.remove('hidden');
    toastSedangTampil = true;
    idSudahDitampilkan.add(notifikasi.id);
    simpanIdDiketahui();
    toastNotifikasi.hideTimer = setTimeout(() => {
      toastNotifikasi.classList.add('hidden');
      toastSedangTampil = false;
      tampilkanBerikutnya();
    }, 8000);
  };

  const perbaruiNotifikasi = async () => {
    if (document.hidden || sedangMemuatNotifikasi) return;
    sedangMemuatNotifikasi = true;

    try {
      const response = await fetch(notifikasiLink.dataset.url, {
        cache: 'no-store',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      if (response.redirected && new URL(response.url, window.location.href).pathname === '/masuk') {
        window.location.assign('/masuk');
        return;
      }
      if (!response.ok) throw new Error(`Notifikasi gagal dimuat (${response.status}).`);

      const data = await response.json();
      const jumlahBaru = Number(data.jumlah) || 0;
      const daftar = Array.isArray(data.notifikasi) ? data.notifikasi : [];
      const idTerbaru = typeof data.terbaru === 'string' ? data.terbaru : '';
      if (idTerbaru && idTerbaru !== idNotifikasiTerakhir) bunyikanNotifikasi();
      if (idTerbaru) idNotifikasiTerakhir = idTerbaru;
      daftar.reverse().forEach(notifikasi => {
        if (!notifikasi.id || idDiketahui.has(notifikasi.id) || !notifikasi.belum_dibaca) return;
        idDiketahui.add(notifikasi.id);
        antreanNotifikasi.push(notifikasi);
      });
      while (idDiketahui.size > 250) idDiketahui.delete(idDiketahui.values().next().value);
      tampilkanBerikutnya();
      const jumlahSebelumnya = jumlahNotifikasi;
      jumlahNotifikasi = jumlahBaru;
      if (lencana) {
        lencana.textContent = String(jumlahNotifikasi);
        lencana.classList.toggle('hidden', jumlahNotifikasi === 0);
        if (jumlahBaru > jumlahSebelumnya) {
          lencana.classList.remove('notif-badge-pop');
          void lencana.offsetWidth;
          lencana.classList.add('notif-badge-pop');
        }
      }
      notifikasiLink.setAttribute('aria-label', `Notifikasi, ${jumlahNotifikasi} belum dibaca`);
    } catch (error) {
      console.error('Gagal memperbarui notifikasi.', error);
    } finally {
      sedangMemuatNotifikasi = false;
    }
  };

  const tombolTutupNotifikasi = toastNotifikasi && toastNotifikasi.querySelector('[data-notifikasi-tutup]');
  if (toastNotifikasi) {
    toastNotifikasi.addEventListener('click', event => {
      if (!(event.target instanceof Element)) return;
      const link = event.target.closest('[data-notifikasi-toast-link]');
      if (!link) return;

      const tujuan = new URL(link.href, window.location.href);
      const sekarang = new URL(window.location.href);
      if (tujuan.origin !== sekarang.origin || tujuan.pathname !== sekarang.pathname || tujuan.search !== sekarang.search) return;

      // Tautan seperti /barang-saya#barang-17 hanya menggulir halaman yang sama,
      // sehingga status yang baru berubah di server tidak ikut diperbarui.
      event.preventDefault();
      tujuan.searchParams.set('_muat_notifikasi', String(Date.now()));
      window.location.assign(tujuan.href);
    });
  }
  if (tombolTutupNotifikasi) {
    tombolTutupNotifikasi.addEventListener('click', () => {
      clearTimeout(toastNotifikasi.hideTimer);
      toastNotifikasi.classList.add('hidden');
      toastSedangTampil = false;
      tampilkanBerikutnya();
    });
  }

  notifikasiLink.setAttribute('aria-label', `Notifikasi, ${jumlahNotifikasi} belum dibaca`);
  perbaruiNotifikasi();
  window.setInterval(perbaruiNotifikasi, 5000);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) perbaruiNotifikasi();
  });
}
  
// Ganti tema terang/gelap: ditangani oleh tema.js dan tombol-tema.blade.php
// (kode lama dihapus untuk menghindari konflik)
const pasangAnimasiPlaceholder = akar => {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  akar.querySelectorAll('[data-placeholder-animasi]').forEach(input => {
    if (input.berbagiPlaceholderAktif) return;
    const saran = input.dataset.placeholderAnimasi.split('|').filter(Boolean);
    const bawaan = input.dataset.placeholderAsli || input.placeholder;
    if (!saran.length) return;

    let indeks = 0;
    let posisi = 0;
    let timer;

    const hapusHuruf = () => {
      if (input.value) return;
      posisi -= 1;
      input.placeholder = saran[indeks].slice(0, posisi);
      if (posisi > 0) timer = setTimeout(hapusHuruf, 35);
      else {
        indeks = (indeks + 1) % saran.length;
        timer = setTimeout(tulisHuruf, 250);
      }
    };

    const tulisHuruf = () => {
      if (input.value) return;
      const teks = saran[indeks];
      posisi += 1;
      input.placeholder = teks.slice(0, posisi);
      if (posisi < teks.length) timer = setTimeout(tulisHuruf, 70);
      else timer = setTimeout(hapusHuruf, 1300);
    };

    const saatInput = () => {
      clearTimeout(timer);
      if (input.value) {
        input.placeholder = bawaan;
      } else {
        posisi = 0;
        tulisHuruf();
      }
    };
    input.addEventListener('input', saatInput);
    input.berbagiPlaceholderAktif = true;
    input.berbagiPlaceholderHentikan = () => {
      clearTimeout(timer);
      input.removeEventListener('input', saatInput);
      input.placeholder = bawaan;
      delete input.berbagiPlaceholderAktif;
      delete input.berbagiPlaceholderHentikan;
    };

    tulisHuruf();
  });
};

const hentikanAnimasiPlaceholder = akar => {
  akar.querySelectorAll('[data-placeholder-animasi]').forEach(input => input.berbagiPlaceholderHentikan?.());
};

pasangAnimasiPlaceholder(document);
document.addEventListener('berbagiyuk:beforepagechange', () => {
  const nav = document.querySelector('.site-publik > nav');
  if (nav) hentikanAnimasiPlaceholder(nav);
});
document.addEventListener('berbagiyuk:pagechange', () => {
  const nav = document.querySelector('.site-publik > nav');
  if (nav) pasangAnimasiPlaceholder(nav);
});

let pengamatScrollReveal = null;
let pengamatPenghitung = null;

const pasangScrollReveal = akar => {
  pengamatScrollReveal?.disconnect();
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;

  pengamatScrollReveal = new IntersectionObserver((entri, pengamat) => {
    entri.forEach(item => {
      if (!item.isIntersecting) return;
      item.target.classList.add('is-visible');
      pengamat.unobserve(item.target);
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });

  akar.querySelectorAll('[data-scroll-reveal]').forEach(elemen => {
    elemen.classList.add('scroll-reveal');
    pengamatScrollReveal.observe(elemen);
  });
};

const pasangPenghitung = akar => {
  pengamatPenghitung?.disconnect();
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;

  const formatAngka = new Intl.NumberFormat('id-ID');
  pengamatPenghitung = new IntersectionObserver((entri, pengamat) => {
    entri.forEach(item => {
      if (!item.isIntersecting) return;
      pengamat.unobserve(item.target);

      const angka = Number(item.target.dataset.countUp);
      if (!Number.isFinite(angka) || angka < 0) return;

      const mulai = performance.now();
      const durasi = 850;
      const perbarui = sekarang => {
        const progres = Math.min((sekarang - mulai) / durasi, 1);
        const halus = 1 - Math.pow(1 - progres, 3);
        item.target.textContent = formatAngka.format(Math.round(angka * halus));
        if (progres < 1) requestAnimationFrame(perbarui);
      };
      requestAnimationFrame(perbarui);
    });
  }, { threshold: 0.6 });

  akar.querySelectorAll('[data-count-up]').forEach(elemen => pengamatPenghitung.observe(elemen));
};

const pasangAnimasiGulir = akar => {
  pasangFotoKartu(akar);
  pasangScrollReveal(akar);
  pasangPenghitung(akar);
};

// Input PIN 6 kotak: isi otomatis, lompat fokus, hapus mundur, paste 6 digit, dan tombol lihat/sembunyikan.
const pasangInputPin = (akar = document) => {
  akar.querySelectorAll('[data-pin-group]').forEach(grup => {
    if (grup.dataset.pinAktif) return;
    grup.dataset.pinAktif = '1';

    const kotak = Array.from(grup.querySelectorAll('[data-pin-digit]'));
    const tersembunyi = grup.querySelector('[data-pin-hidden]');
    const tombolToggle = grup.querySelector('[data-pin-toggle]');
    if (!kotak.length || !tersembunyi) return;

    const sinkron = () => {
      tersembunyi.value = kotak.map(el => el.value).join('');
      kotak.forEach(el => el.classList.toggle('terisi', el.value !== ''));
    };

    kotak.forEach((el, idx) => {
      el.addEventListener('focus', () => el.select());

      el.addEventListener('input', () => {
        const angka = el.value.replace(/\D/g, '');
        if (!angka) {
          el.value = '';
          sinkron();
          return;
        }
        if (angka.length > 1) {
          angka.slice(0, kotak.length - idx).split('').forEach((ch, offset) => {
            if (kotak[idx + offset]) kotak[idx + offset].value = ch;
          });
          sinkron();
          const target = Math.min(idx + angka.length, kotak.length - 1);
          kotak[target]?.focus();
          return;
        }
        el.value = angka;
        sinkron();
        if (idx < kotak.length - 1) kotak[idx + 1].focus();
      });

      el.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !el.value && idx > 0) {
          e.preventDefault();
          kotak[idx - 1].value = '';
          sinkron();
          kotak[idx - 1].focus();
        } else if (e.key === 'ArrowLeft' && idx > 0) {
          e.preventDefault();
          kotak[idx - 1].focus();
        } else if (e.key === 'ArrowRight' && idx < kotak.length - 1) {
          e.preventDefault();
          kotak[idx + 1].focus();
        }
      });

      el.addEventListener('paste', e => {
        const teks = (e.clipboardData || window.clipboardData)?.getData('text') || '';
        const angka = teks.replace(/\D/g, '');
        if (!angka) return;
        e.preventDefault();
        const mulai = angka.length >= kotak.length ? 0 : idx;
        angka.slice(0, kotak.length - mulai).split('').forEach((ch, offset) => {
          if (kotak[mulai + offset]) kotak[mulai + offset].value = ch;
        });
        sinkron();
        const fokusBerikutnya = Math.min(mulai + angka.length, kotak.length - 1);
        kotak[fokusBerikutnya]?.focus();
      });
    });

    if (tombolToggle) {
      tombolToggle.addEventListener('click', () => {
        const tampil = tombolToggle.getAttribute('aria-pressed') === 'true';
        const tipeBaru = tampil ? 'password' : 'text';
        kotak.forEach(el => { el.type = tipeBaru; });
        tombolToggle.setAttribute('aria-pressed', tampil ? 'false' : 'true');
        tombolToggle.textContent = tampil ? 'Lihat' : 'Sembunyikan';
      });
    }

    const form = grup.closest('form');
    if (form && !form.dataset.pinValidasi) {
      form.dataset.pinValidasi = '1';
      form.addEventListener('submit', e => {
        for (const g of form.querySelectorAll('[data-pin-group]')) {
          const h = g.querySelector('[data-pin-hidden]');
          const boxes = Array.from(g.querySelectorAll('[data-pin-digit]'));
          if (h && !h.disabled && !/^\d{6}$/.test(h.value)) {
            e.preventDefault();
            const kosong = boxes.find(b => !b.value) || boxes[0];
            kosong?.focus();
            break;
          }
        }
      });
    }

    sinkron();
  });
};
pasangInputPin(document);

pasangAnimasiGulir(document);
document.addEventListener('berbagiyuk:beforepagechange', () => {
  pengamatScrollReveal?.disconnect();
  pengamatPenghitung?.disconnect();
});
document.addEventListener('berbagiyuk:pagechange', () => pasangAnimasiGulir(document));

// Pencarian navbar menggeser terbuka saat diklik dan menutup kembali bila kosong.
(() => {
  const bukaCari = box => {
    if (Date.now() - Number(box.dataset.tutupPada || 0) < 350) return;
    const input = box.querySelector('[data-cari-input]');
    const tombol = box.querySelector('[data-cari-tombol]');
    box.classList.add('is-open');
    box.closest('.by-navbar')?.classList.add('is-search-open');
    tombol?.setAttribute('aria-expanded', 'true');
    if (input) window.setTimeout(() => input.focus(), 60);
  };

  const tutupCari = (box, hapusTeks = false) => {
    const input = box.querySelector('[data-cari-input]');
    const tombol = box.querySelector('[data-cari-tombol]');
    if (hapusTeks && input) input.value = '';
    box.dataset.tutupPada = String(Date.now());
    box.classList.remove('is-open');
    box.closest('.by-navbar')?.classList.remove('is-search-open');
    tombol?.setAttribute('aria-expanded', 'false');
    input?.blur();
  };

  document.addEventListener('click', e => {
    if (!(e.target instanceof Element)) return;

    const btnTutup = e.target.closest('[data-cari-tutup]');
    if (btnTutup) {
      e.preventDefault();
      e.stopPropagation();
      const box = btnTutup.closest('[data-cari-nav]');
      if (box) tutupCari(box, true);
      return;
    }

    const btnBuka = e.target.closest('[data-cari-tombol]');
    if (btnBuka) {
      const box = btnBuka.closest('[data-cari-nav]');
      const input = box?.querySelector('[data-cari-input]');
      if (!box) return;
      if (!box.classList.contains('is-open')) {
        bukaCari(box);
      } else if (input && input.value.trim()) {
        if (box.requestSubmit) box.requestSubmit();
        else box.submit();
      } else {
        tutupCari(box);
      }
      return;
    }

    document.querySelectorAll('[data-cari-nav].is-open').forEach(box => {
      if (box.contains(e.target)) return;
      const input = box.querySelector('[data-cari-input]');
      if (input && !input.value.trim()) tutupCari(box);
    });
  });

  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape' || !(e.target instanceof Element)) return;
    const box = e.target.closest('[data-cari-nav].is-open');
    if (box) tutupCari(box);
  });
})();

// Dialog PIN: <button data-pin-aksi="/url" data-pin-teks="Pertanyaan?"> membuka <dialog id="dialog-pin">
document.addEventListener('click', e => {
  const d = document.getElementById('dialog-pin');
  if (!d) return;

  const tombol = e.target.closest('[data-pin-aksi]');
  if (tombol) {
    d.querySelector('form').action = tombol.dataset.pinAksi;
    d.querySelector('[data-pin-teks]').textContent = tombol.dataset.pinTeks || 'Masukkan PIN untuk melanjutkan.';
    const isian = d.querySelector('input[name="pin"]');
    isian.value = '';
    d.showModal();
    isian.focus();
    return;
  }

  if (e.target.closest('[data-pin-batal]') || e.target === d) d.close();   // Batal, atau klik di luar kotak
});

// Navbar adaptif saat halaman di-scroll & tombol kembali ke atas
(() => {
  const perbaruiScrollUI = () => {
    const y = window.scrollY;
    const nav = document.querySelector('.by-navbar');
    if (nav) nav.classList.toggle('is-scrolled', y > 12);
    const keAtas = document.getElementById('tombol-ke-atas');
    if (keAtas) keAtas.classList.toggle('is-visible', y > 420);
  };
  window.addEventListener('scroll', perbaruiScrollUI, { passive: true });
  document.addEventListener('berbagiyuk:pagechange', perbaruiScrollUI);
  document.addEventListener('click', e => {
    if (!e.target.closest('#tombol-ke-atas')) return;
    const gerakDikurangi = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: gerakDikurangi ? 'auto' : 'smooth' });
  });
  perbaruiScrollUI();
})();

// Tab & filter pill dengan indikator geser di semua halaman (publik, admin, petugas, pengaturan)
(() => {
  const gerakDikurangi = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const posisikanPilTab = (el, posisi, animasi = true) => {
    if (!el) return;
    if (!posisi || !posisi.width) {
      el.style.opacity = '0';
      return;
    }
    if (!animasi || gerakDikurangi()) el.classList.add('tanpa-transisi');
    el.style.width = `${posisi.width}px`;
    el.style.height = `${posisi.height}px`;
    el.style.transform = `translate(${posisi.left}px, ${posisi.top}px)`;
    el.style.opacity = '1';
    if (!animasi || gerakDikurangi()) {
      void el.offsetWidth;
      el.classList.remove('tanpa-transisi');
    }
  };

  const ukurLink = link => link ? ({
    left: link.offsetLeft,
    top: link.offsetTop,
    width: link.offsetWidth,
    height: link.offsetHeight,
  }) : null;

  const kunciMemori = rail => `berbagiyuk:tab-prev:${rail.dataset.tabRail || window.location.pathname}`;

  const pasangTabRail = (akar = document) => {
    akar.querySelectorAll('[data-tab-rail]').forEach(rail => {
      const indikator = rail.querySelector('.by-tab-indikator');
      const hover = rail.querySelector('.by-tab-hover');
      const aktif = rail.querySelector('.by-tab-link.is-active');

      rail.classList.add('has-indikator', 'has-hover');

      if (rail.dataset.tabRailAktif) {
        posisikanPilTab(indikator, ukurLink(aktif), true);
        return;
      }

      let posisiAwal = null;
      try {
        const tersimpan = sessionStorage.getItem(kunciMemori(rail));
        if (tersimpan) {
          sessionStorage.removeItem(kunciMemori(rail));
          posisiAwal = JSON.parse(tersimpan);
        }
      } catch (e) {}

      if (posisiAwal && aktif && !gerakDikurangi()) {
        rail.dataset.tabSedangGeser = '1';
        posisikanPilTab(indikator, posisiAwal, false);
        window.requestAnimationFrame(() => {
          posisikanPilTab(indikator, ukurLink(aktif), true);
          window.setTimeout(() => { delete rail.dataset.tabSedangGeser; }, 360);
        });
      } else {
        posisikanPilTab(indikator, ukurLink(aktif), false);
      }

      if (rail.scrollWidth > rail.clientWidth) {
        aktif?.scrollIntoView({ behavior: 'auto', inline: 'center', block: 'nearest' });
      }

      rail.dataset.tabRailAktif = '1';

      rail.addEventListener('mouseover', e => {
        if (!(e.target instanceof Element)) return;
        const link = e.target.closest('.by-tab-link');
        if (!link || !rail.contains(link)) return;
        posisikanPilTab(hover, ukurLink(link), hover && hover.style.opacity === '1');
      });

      rail.addEventListener('mouseleave', () => {
        if (hover) hover.style.opacity = '0';
      });

      rail.addEventListener('click', e => {
        if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (!(e.target instanceof Element)) return;
        const link = e.target.closest('.by-tab-link');
        if (!link || !rail.contains(link)) return;
        const sedangAktif = rail.querySelector('.by-tab-link.is-active');
        if (sedangAktif && sedangAktif !== link) {
          try { sessionStorage.setItem(kunciMemori(rail), JSON.stringify(ukurLink(sedangAktif))); } catch (err) {}
          sedangAktif.classList.remove('is-active');
          link.classList.add('is-active');
          posisikanPilTab(indikator, ukurLink(link), true);
        }
      });
    });
  };

  pasangTabRail(document);
  document.addEventListener('berbagiyuk:pagechange', () => pasangTabRail(document));
  window.addEventListener('resize', () => {
    document.querySelectorAll('[data-tab-rail]').forEach(rail => {
      const indikator = rail.querySelector('.by-tab-indikator');
      const aktif = rail.querySelector('.by-tab-link.is-active');
      posisikanPilTab(indikator, ukurLink(aktif), false);
    });
  });
  document.fonts?.ready?.then(() => {
    document.querySelectorAll('[data-tab-rail]').forEach(rail => {
      if (rail.dataset.tabSedangGeser) return;
      const indikator = rail.querySelector('.by-tab-indikator');
      const aktif = rail.querySelector('.by-tab-link.is-active');
      posisikanPilTab(indikator, ukurLink(aktif), false);
    });
  });
})();

// Animasi buka & tutup (turun & naik) yang mulus untuk <details class="laporan-accordion">
(() => {
  const animasiAktif = new WeakMap();

  document.addEventListener('click', e => {
    if (!(e.target instanceof Element)) return;
    const summary = e.target.closest('details.laporan-accordion > summary');
    if (!summary) return;
    if (e.target.closest('a, button, input, select, textarea')) return;

    const details = summary.parentElement;
    const content = details?.querySelector(':scope > .laporan-accordion-content');
    if (!details || !content || typeof content.animate !== 'function') return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    e.preventDefault();

    const sedangTutup = details.open && !details.classList.contains('is-closing');
    const animLama = animasiAktif.get(details);
    const tinggiSekarang = animLama ? content.getBoundingClientRect().height : (details.open ? content.offsetHeight : 0);
    const opacitySekarang = animLama ? parseFloat(getComputedStyle(content).opacity) : (details.open ? 1 : 0);
    animLama?.cancel();

    details.classList.add('is-animating');
    content.style.overflow = 'hidden';

    if (sedangTutup) {
      details.classList.add('is-closing');
      const anim = content.animate(
        [
          { height: `${tinggiSekarang}px`, opacity: opacitySekarang },
          { height: '0px', opacity: 0 },
        ],
        { duration: 240, easing: 'cubic-bezier(.22, 1, .36, 1)' }
      );
      animasiAktif.set(details, anim);
      anim.onfinish = () => {
        if (animasiAktif.get(details) !== anim) return;
        animasiAktif.delete(details);
        details.open = false;
        details.classList.remove('is-closing', 'is-animating');
        content.style.overflow = '';
      };
    } else {
      details.classList.remove('is-closing');
      details.open = true;
      const tinggiTarget = content.scrollHeight;
      const anim = content.animate(
        [
          { height: `${tinggiSekarang}px`, opacity: animLama ? opacitySekarang : 0 },
          { height: `${tinggiTarget}px`, opacity: 1 },
        ],
        { duration: 260, easing: 'cubic-bezier(.22, 1, .36, 1)' }
      );
      animasiAktif.set(details, anim);
      anim.onfinish = () => {
        if (animasiAktif.get(details) !== anim) return;
        animasiAktif.delete(details);
        details.classList.remove('is-animating');
        content.style.overflow = '';
      };
    }
  });
})();
