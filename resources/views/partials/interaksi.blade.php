<script nonce="{{ $cspNonce ?? '' }}">
  (() => {
    document.addEventListener('pointerdown', event => {
      const elemen = event.target.closest('button, a');
      if (!elemen) return;
      const rect = elemen.getBoundingClientRect();
      const riak = document.createElement('span');
      const ukuran = Math.max(rect.width, rect.height);
      riak.className = 'riak';
      riak.style.width = riak.style.height = ukuran + 'px';
      riak.style.left = (event.clientX - ukuran / 2) + 'px';
      riak.style.top = (event.clientY - ukuran / 2) + 'px';
      document.body.appendChild(riak);
      setTimeout(() => riak.remove(), 520);
    });

    document.querySelectorAll('details').forEach(detail => {
      detail.addEventListener('toggle', () => {
        if (detail.open) detail.classList.add('sedang-terbuka');
        else detail.classList.remove('sedang-terbuka');
      });
    });
  })();
</script>
