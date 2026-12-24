<div id="byFotoLightbox" class="by-lightbox hidden" role="dialog" aria-modal="true" aria-label="Pratinjau foto barang">
  <button type="button" class="by-lightbox-close" data-lightbox-close aria-label="Tutup pratinjau">
    <svg aria-hidden="true" viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
  </button>
  <img id="byFotoLightboxImg" src="" alt="Pratinjau foto barang">
</div>

<script nonce="{{ $cspNonce ?? '' }}">
  const MAKS_FOTO_MB = 2, MAKS_VIDEO_MB = 20, MAKS_DETIK = 60;

  const lightbox = document.getElementById('byFotoLightbox');
  const lightboxImg = document.getElementById('byFotoLightboxImg');
  const tutupLightbox = () => {
    if (!lightbox) return;
    lightbox.classList.add('hidden');
    if (lightboxImg) lightboxImg.src = '';
    document.body.classList.remove('overflow-hidden');
  };

  const resetVideoSlot = slotVideo => {
    if (!slotVideo) return;
    const input = slotVideo.querySelector('.in-video');
    const wrap = slotVideo.querySelector('[data-video-preview-wrap]');
    const player = slotVideo.querySelector('.video-preview');
    const label = slotVideo.querySelector('[data-video-label]');
    const info = slotVideo.querySelector('.info-video');
    if (input) input.value = '';
    if (player && player.dataset.blobUrl) {
      URL.revokeObjectURL(player.dataset.blobUrl);
      delete player.dataset.blobUrl;
    }
    if (player) { player.pause(); player.removeAttribute('src'); player.load(); }
    if (wrap) wrap.classList.add('hidden');
    if (label) label.textContent = 'Pilih Video Barang';
    if (info) info.textContent = '';
  };

  document.addEventListener('click', e => {
    if (e.target.closest('[data-lightbox-close]') || e.target === lightbox) {
      tutupLightbox();
      return;
    }

    const zoomImg = e.target.closest('[data-slot-zoom]');
    if (zoomImg && zoomImg.src && !zoomImg.classList.contains('hidden') && lightbox && lightboxImg) {
      e.preventDefault();
      e.stopPropagation();
      lightboxImg.src = zoomImg.src;
      lightboxImg.alt = zoomImg.alt || 'Pratinjau foto barang';
      lightbox.classList.remove('hidden');
      document.body.classList.add('overflow-hidden');
      return;
    }

    const clearBtn = e.target.closest('[data-slot-clear]');
    if (clearBtn) {
      e.preventDefault();
      e.stopPropagation();
      const slot = clearBtn.closest('.slot-foto');
      const input = slot?.querySelector('.in-foto');
      const gambar = slot?.querySelector('img');
      if (input) input.value = '';
      if (gambar) { gambar.src = ''; gambar.classList.add('hidden'); }
      slot?.classList.remove('has-file');
      clearBtn.classList.add('hidden');
      return;
    }

    const clearVideoBtn = e.target.closest('[data-video-clear]');
    if (clearVideoBtn) {
      e.preventDefault();
      e.stopPropagation();
      resetVideoSlot(clearVideoBtn.closest('.slot-video'));
    }
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && lightbox && !lightbox.classList.contains('hidden')) {
      tutupLightbox();
    }
  });

  document.addEventListener('change', e => {
    const el = e.target;

    if (el.matches('.in-foto')) {
      const slot = el.closest('.slot-foto');
      const gambar = slot.querySelector('img');
      const clearBtn = slot.querySelector('[data-slot-clear]');
      const f = el.files[0];
      if (!f) {
        gambar.classList.add('hidden');
        clearBtn?.classList.add('hidden');
        slot.classList.remove('has-file');
        return;
      }
      if (f.size > MAKS_FOTO_MB * 1048576) {
        alert('Ukuran tiap foto maksimal ' + MAKS_FOTO_MB + ' MB.');
        el.value = '';
        gambar.classList.add('hidden');
        clearBtn?.classList.add('hidden');
        slot.classList.remove('has-file');
        return;
      }
      gambar.src = URL.createObjectURL(f);
      gambar.classList.remove('hidden');
      clearBtn?.classList.remove('hidden');
      slot.classList.add('has-file');
    }

    if (el.matches('.in-video')) {
      const slotVideo = el.closest('.slot-video');
      const info = slotVideo.querySelector('.info-video');
      const wrap = slotVideo.querySelector('[data-video-preview-wrap]');
      const player = slotVideo.querySelector('.video-preview');
      const label = slotVideo.querySelector('[data-video-label]');
      const f = el.files[0];
      if (!f) { resetVideoSlot(slotVideo); return; }
      if (f.size > MAKS_VIDEO_MB * 1048576) {
        alert('Ukuran video maksimal ' + MAKS_VIDEO_MB + ' MB. Pendekkan atau kompres videonya.');
        resetVideoSlot(slotVideo);
        return;
      }
      const blobUrl = URL.createObjectURL(f);
      const tampilkanPreview = durasiTeks => {
        if (player) {
          if (player.dataset.blobUrl) URL.revokeObjectURL(player.dataset.blobUrl);
          player.dataset.blobUrl = blobUrl;
          player.src = blobUrl;
        }
        wrap?.classList.remove('hidden');
        if (label) label.textContent = 'Ganti Video Barang';
        info.textContent = durasiTeks;
      };
      const v = document.createElement('video');
      v.preload = 'metadata';
      v.onloadedmetadata = () => {
        if (v.duration > MAKS_DETIK) {
          URL.revokeObjectURL(blobUrl);
          alert('Video maksimal ' + MAKS_DETIK + ' detik. Videomu ' + Math.round(v.duration) + ' detik.');
          resetVideoSlot(slotVideo);
        } else {
          tampilkanPreview('Siap · ' + Math.round(v.duration) + ' detik · ' + (f.size / 1048576).toFixed(1) + ' MB');
        }
      };
      v.onerror = () => {
        tampilkanPreview((f.size / 1048576).toFixed(1) + ' MB');
      };
      v.src = blobUrl;
    }
  });
</script>
