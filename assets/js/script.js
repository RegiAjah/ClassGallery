// 1) Konfirmasi sebelum menghapus: <form data-confirm="pesan">
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
  });
});

// 2) Pratinjau foto sebelum upload + cek ukuran di sisi klien (server tetap memvalidasi ulang)
var input = document.getElementById('photos');
var box = document.getElementById('preview');
if (input && box) {
  input.addEventListener('change', function () {
    box.innerHTML = '';
    Array.prototype.forEach.call(input.files, function (file) {
      var item = document.createElement('div');
      if (file.size > 5 * 1024 * 1024) {
        item.textContent = file.name + ' (> 5 MB, akan ditolak)';
        item.style.color = '#dc2626';
      } else if (/^image\//.test(file.type)) {
        var img = document.createElement('img');
        img.alt = file.name;
        img.src = URL.createObjectURL(file);
        img.onload = function () { URL.revokeObjectURL(img.src); };
        item.appendChild(img);
      }
      box.appendChild(item);
    });
  });
}

// 3) Teks watermark aktif hanya jika kotak watermark dicentang
var wmCek = document.getElementById('wm-cek');
var wmTeks = document.getElementById('wm-teks');
if (wmCek && wmTeks) {
  var sinkron = function () { wmTeks.disabled = !wmCek.checked; };
  wmCek.addEventListener('change', sinkron);
  sinkron();
}

// 4) Lightbox dengan tombol sebelumnya/berikutnya (juga panah keyboard dan geser jari)
var items = [];
document.querySelectorAll('a[data-lightbox]').forEach(function (a) {
  if (!items.some(function (i) { return i.href === a.href; })) {
    items.push({ href: a.href, caption: a.getAttribute('data-caption') || '' });
  }
});
if (items.length) {
  var lb = document.createElement('div');
  lb.id = 'lightbox';
  lb.innerHTML = '<button class="lb-close" aria-label="Tutup">&times;</button>' +
    '<button class="lb-btn lb-prev" aria-label="Sebelumnya">&#8249;</button>' +
    '<img alt=""><p></p>' +
    '<button class="lb-btn lb-next" aria-label="Berikutnya">&#8250;</button>';
  document.body.appendChild(lb);
  var idx = 0, startX = null;
  var tampil = function (i) {
    idx = (i + items.length) % items.length;
    lb.querySelector('img').src = items[idx].href;
    lb.querySelector('p').textContent = items[idx].caption + ' (' + (idx + 1) + '/' + items.length + ')';
    lb.classList.add('open');
  };
  var tutup = function () { lb.classList.remove('open'); lb.querySelector('img').src = ''; };
  document.querySelectorAll('a[data-lightbox]').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      ev.preventDefault();
      for (var i = 0; i < items.length; i++) { if (items[i].href === a.href) { tampil(i); break; } }
    });
  });
  lb.querySelector('.lb-prev').addEventListener('click', function (e) { e.stopPropagation(); tampil(idx - 1); });
  lb.querySelector('.lb-next').addEventListener('click', function (e) { e.stopPropagation(); tampil(idx + 1); });
  lb.querySelector('.lb-close').addEventListener('click', tutup);
  lb.addEventListener('click', function (e) { if (e.target === lb) tutup(); });
  lb.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', function (e) {
    if (startX === null) return;
    var dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 50) tampil(dx < 0 ? idx + 1 : idx - 1);
    startX = null;
  });
  document.addEventListener('keydown', function (e) {
    if (!lb.classList.contains('open')) return;
    if (e.key === 'Escape') tutup();
    if (e.key === 'ArrowLeft') tampil(idx - 1);
    if (e.key === 'ArrowRight') tampil(idx + 1);
  });
}

// 5) Tombol mata: tampilkan / sembunyikan password di semua kolom password
document.querySelectorAll('input[type=password]').forEach(function (inp) {
  var wrap = document.createElement('span');
  wrap.className = 'pw-wrap';
  inp.parentNode.insertBefore(wrap, inp);
  wrap.appendChild(inp);
  var btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'pw-toggle';
  btn.textContent = '👁';
  btn.setAttribute('aria-label', 'Tampilkan password');
  btn.addEventListener('click', function () {
    var tampil = inp.type === 'password';
    inp.type = tampil ? 'text' : 'password';
    btn.textContent = tampil ? '🙈' : '👁';
    btn.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
  });
  wrap.appendChild(btn);
});

// 6) Pratinjau crop pada gambar upload (rasio dan posisi fokus mengikuti pilihan)
var cropRasio = document.getElementById('crop-rasio');
var cropPosisi = document.getElementById('crop-posisi');
if (cropRasio && cropPosisi && box) {
  var posisiCss = { tengah: 'center', atas: 'center top', bawah: 'center bottom', kiri: 'left center', kanan: 'right center' };
  var terapkanCrop = function () {
    var r = cropRasio.value;
    cropPosisi.disabled = (r === '');
    box.querySelectorAll('img').forEach(function (img) {
      if (r) {
        var p = r.split(':');
        img.style.height = 'auto';
        img.style.aspectRatio = p[0] + ' / ' + p[1];
        img.style.objectFit = 'cover';
        img.style.objectPosition = posisiCss[cropPosisi.value] || 'center';
      } else {
        img.style.height = '';
        img.style.aspectRatio = '';
        img.style.objectFit = '';
        img.style.objectPosition = '';
      }
    });
  };
  cropRasio.addEventListener('change', terapkanCrop);
  cropPosisi.addEventListener('change', terapkanCrop);
  if (input) input.addEventListener('change', terapkanCrop);   // dipasang setelah pembuat pratinjau
  terapkanCrop();
}

// 7) Animasi kecil: like meletup, konfeti setelah upload, kerangka kilau foto
(function () {
  var kurangiGerak = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  // foto: hentikan efek kilau setelah gambar selesai dimuat
  document.querySelectorAll('.card img').forEach(function (img) {
    var siap = function () { img.classList.add('siap'); };
    if (img.complete) siap(); else { img.addEventListener('load', siap); img.addEventListener('error', siap); }
  });

  // ingat foto yang baru di-like agar tombolnya bisa meletup setelah halaman dimuat ulang
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (!f.matches || !f.matches('form[action="aksi_foto.php"]')) return;
    var aksi = f.querySelector('[name=aksi]'), id = f.querySelector('[name=id]');
    if (aksi && aksi.value === 'like' && id) { try { sessionStorage.setItem('pop', id.value); } catch (e) {} }
  });

  function letupan(btn) {
    var r = btn.getBoundingClientRect(), warna = ['#e11d48', '#f43f5e', '#fb7185', '#e07a5f'];
    for (var i = 0; i < 7; i++) {
      var h = document.createElement('span');
      h.className = 'hati';
      h.textContent = '\u2764';
      h.style.left = (r.left + r.width / 2 + window.scrollX) + 'px';
      h.style.top = (r.top + window.scrollY) + 'px';
      h.style.color = warna[i % warna.length];
      h.style.setProperty('--dx', (Math.random() * 90 - 45) + 'px');
      h.style.setProperty('--dy', (-(30 + Math.random() * 55)) + 'px');
      document.body.appendChild(h);
      (function (el) { setTimeout(function () { el.remove(); }, 950); })(h);
    }
  }

  function konfeti() {
    var warna = ['#e07a5f', '#f2cc8f', '#81b29a', '#3d405b', '#f4a261', '#e9c46a'];
    var wadah = document.createElement('div');
    wadah.className = 'konfeti';
    for (var i = 0; i < 46; i++) {
      var p = document.createElement('i');
      p.style.left = (Math.random() * 100) + 'vw';
      p.style.background = warna[i % warna.length];
      p.style.animationDelay = (Math.random() * 0.6) + 's';
      p.style.animationDuration = (1.8 + Math.random() * 1.4) + 's';
      wadah.appendChild(p);
    }
    document.body.appendChild(wadah);
    setTimeout(function () { wadah.remove(); }, 4200);
  }

  window.addEventListener('load', function () {
    if (kurangiGerak) return;
    var pid = null;
    try { pid = sessionStorage.getItem('pop'); sessionStorage.removeItem('pop'); } catch (e) {}
    if (pid) {
      var lingkup = document.getElementById('f' + pid) || document;
      var tombol = lingkup.querySelector('.btn-like.on');
      if (tombol) { tombol.classList.add('pop'); setTimeout(function () { letupan(tombol); }, 250); }
    }
    var ok = document.querySelector('.alert-success');
    if (ok && /berhasil diunggah/.test(ok.textContent) && document.getElementById('form-upload')) konfeti();
  });
})();
