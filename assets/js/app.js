(function () {
  // Menu geser (mobile)
  const sb = document.getElementById('sidebar'), sc = document.getElementById('scrim'), mb = document.getElementById('menuBtn');
  const toggle = (open) => { if (!sb) return; sb.classList.toggle('open', open); sc.classList.toggle('show', open); };
  if (mb) mb.addEventListener('click', () => toggle(!sb.classList.contains('open')));
  if (sc) sc.addEventListener('click', () => toggle(false));

  // Konfirmasi (hapus, logout)
  document.querySelectorAll('form[data-confirm]').forEach((f) =>
    f.addEventListener('submit', (ev) => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); }));

  // Auto-submit (ubah status)
  document.querySelectorAll('[data-autosubmit]').forEach((s) =>
    s.addEventListener('change', () => s.form.submit()));

  // Modal tambah/edit generik
  document.querySelectorAll('[data-open]').forEach((b) =>
    b.addEventListener('click', () => {
      const d = document.getElementById(b.dataset.open), f = d.querySelector('form');
      f.reset();
      const data = b.dataset.fill ? JSON.parse(b.dataset.fill) : {};
      Object.entries(data).forEach(([k, v]) => { if (f.elements[k]) f.elements[k].value = v; });
      d.querySelector('.modal-title').textContent = b.dataset.title || '';
      d.showModal();
    }));
  document.querySelectorAll('dialog').forEach((d) => {
    d.addEventListener('click', (ev) => { if (ev.target === d) d.close(); });
    d.querySelectorAll('[data-close]').forEach((x) => x.addEventListener('click', () => d.close()));
  });

  // Pencarian tabel
  document.querySelectorAll('[data-filter]').forEach((inp) =>
    inp.addEventListener('input', () => {
      const q = inp.value.toLowerCase();
      document.querySelectorAll(inp.dataset.filter + ' tbody tr').forEach((tr) =>
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none');
    }));

  // Form transaksi: hitung biaya & estimasi selesai
  const paket = document.getElementById('paket');
  if (paket) {
    const berat = document.getElementById('berat'), tglm = document.getElementById('tgl_masuk');
    const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    const hitung = () => {
      const o = paket.selectedOptions[0];
      const harga = o && o.dataset.harga ? +o.dataset.harga : 0;
      const hari = o && o.dataset.hari ? +o.dataset.hari : 0;
      const w = parseFloat((berat.value || '0').replace(',', '.')) || 0;
      document.getElementById('s_harga').textContent = rp(harga);
      document.getElementById('s_berat').textContent = w + ' Kg';
      document.getElementById('s_total').textContent = rp(harga * w);
      if (tglm.value) {
        const d = new Date(tglm.value + 'T00:00:00'); d.setDate(d.getDate() + hari);
        document.getElementById('s_selesai').textContent = d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
      }
    };
    [paket, berat, tglm].forEach((el) => el.addEventListener('input', hitung));
    hitung();
  }

  // Cetak
  document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
})();
