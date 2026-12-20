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
