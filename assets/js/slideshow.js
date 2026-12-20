// Slideshow: putar otomatis, jeda, sebelumnya/berikutnya, kecepatan, layar penuh, keyboard
(function () {
  var el = document.getElementById('show');
  if (!el) return;
  var daftar = JSON.parse(el.getAttribute('data-foto'));
  var img = el.querySelector('img');
  var cap = document.getElementById('sh-cap');
  var btnPlay = document.getElementById('sh-play');
  var speed = document.getElementById('sh-speed');
  var idx = 0, timer = null;

  function tampil(i) {
    idx = (i + daftar.length) % daftar.length;
    img.src = 'image.php?id=' + daftar[idx].id;
    cap.textContent = daftar[idx].cap + '  (' + (idx + 1) + '/' + daftar.length + ')';
    var nxt = new Image();                         // muat foto berikutnya lebih dulu
    nxt.src = 'image.php?id=' + daftar[(idx + 1) % daftar.length].id;
  }
  function berhenti() {
    if (timer) { clearInterval(timer); timer = null; }
    btnPlay.textContent = '▶ Putar';
  }
  function mulai() {
    berhenti();
    timer = setInterval(function () { tampil(idx + 1); }, parseInt(speed.value, 10) * 1000);
    btnPlay.textContent = '⏸ Jeda';
  }
  function toggle() { if (timer) berhenti(); else mulai(); }

  document.getElementById('sh-prev').addEventListener('click', function () { tampil(idx - 1); if (timer) mulai(); });
  document.getElementById('sh-next').addEventListener('click', function () { tampil(idx + 1); if (timer) mulai(); });
  btnPlay.addEventListener('click', toggle);
  speed.addEventListener('change', function () { if (timer) mulai(); });
  document.getElementById('sh-full').addEventListener('click', function () {
    if (document.fullscreenElement) document.exitFullscreen();
    else if (el.requestFullscreen) el.requestFullscreen();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowLeft') { tampil(idx - 1); if (timer) mulai(); }
    if (e.key === 'ArrowRight') { tampil(idx + 1); if (timer) mulai(); }
    if (e.key === ' ') { e.preventDefault(); toggle(); }
  });

  tampil(0);
  mulai();
})();
