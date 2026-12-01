@extends('layouts.app')
@section('title', $d['title'])
@section('noindex', '1')
@section('content')
<div class="row-between" style="margin-bottom:10px">
  <h1 style="font-size:1.3rem;margin:0">{{ $d['title'] }}</h1>
  <span class="row">
    @if(!$viewOnly)<a class="btn sm" href="{{ $src }}?dl=1">⬇ تحميل</a>@endif
    <a class="btn sm ghost" href="{{ $back }}">← رجوع</a>
  </span>
</div>
@if($viewOnly)
<style>.vo{user-select:none;-webkit-user-select:none}@@media print{body{display:none!important}}</style>
<div class="alert info">👁 تفعيل مؤقت: المشاهدة فقط (التحميل والطباعة متاحان بعد التفعيل الكامل).</div>
<script>document.addEventListener('contextmenu',function(e){e.preventDefault()});document.addEventListener('keydown',function(e){if((e.ctrlKey||e.metaKey)&&['s','p','u'].indexOf(e.key.toLowerCase())>-1)e.preventDefault()});</script>
@endif
<div class="{{ $viewOnly ? 'vo' : '' }}">
@if($isPdf)
<div class="pdfbar"><span id="pg">…</span>
  <span class="row"><button type="button" class="btn sm ghost" id="zo">−</button><button type="button" class="btn sm ghost" id="zi">+</button></span></div>
<div id="pages" class="pdfpages"><p class="muted center" id="loading">⏳ جارٍ تحميل الكتاب…</p></div>
@if(!$viewOnly)<noscript><iframe src="{{ $src }}" title="{{ $d['title'] }}" style="width:100%;height:80vh;border:1px solid var(--line);border-radius:12px"></iframe></noscript>@endif
@if($viewOnly)<p class="muted small" id="fb" hidden>تعذّر عرض الملف في هذه الصفحة، حدّث الصفحة أو جرّب متصفحا آخر.</p>@else<p class="muted small" id="fb" hidden>تعذّر عرض الملف في هذه الصفحة. اضغط «تحميل» وافتحه من جهازك، أو <a href="{{ $src }}" target="_blank" rel="noopener">افتحه في تبويب جديد</a>.</p>@endif
<style>
.pdfbar{position:sticky;top:68px;z-index:5;background:var(--bg);display:flex;justify-content:space-between;align-items:center;padding:6px 0;margin-bottom:8px}
.pdfpages{display:flex;flex-direction:column;align-items:center;gap:10px}
.pdfpages .pg{background:#fff;box-shadow:0 1px 6px rgba(0,0,0,.18);max-width:100%}
.pdfpages canvas{display:block;width:100%;height:auto}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
(function () {
  var url = {!! json_encode($src) !!}, box = document.getElementById('pages'), lab = document.getElementById('pg');
  function fail() { var l = document.getElementById('loading'); if (l) l.remove(); document.getElementById('fb').hidden = false; }
  if (!window.pdfjsLib) { fail(); return; }
  pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  var zoom = 1, doc = null, holders = [], done = {};
  function width() { return Math.min(box.clientWidth, 1000) * zoom; }
  function render(i) {
    if (done[i] === width()) return; done[i] = width();
    doc.getPage(i + 1).then(function (page) {
      var v1 = page.getViewport({ scale: 1 }), w = width(), dpr = Math.max(2, Math.min(window.devicePixelRatio || 1, 3));
      var scale = w / v1.width, vp = page.getViewport({ scale: scale * dpr });
      var c = holders[i].canvas; c.width = vp.width; c.height = vp.height;
      holders[i].el.style.width = w + 'px';
      page.render({ canvasContext: c.getContext('2d'), viewport: vp });
    });
  }
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (e) { if (e.isIntersecting) render(+e.target.dataset.i); });
    var vis = es.filter(function (e) { return e.isIntersecting; })[0];
    if (vis) lab.textContent = 'صفحة ' + (+vis.target.dataset.i + 1) + ' / ' + doc.numPages;
  }, { rootMargin: '600px 0px' }) : null;
  function build() {
    box.innerHTML = ''; holders = []; done = {};
    doc.getPage(1).then(function (p1) {
      var v = p1.getViewport({ scale: 1 }), ratio = v.height / v.width;
      for (var i = 0; i < doc.numPages; i++) {
        var el = document.createElement('div'); el.className = 'pg'; el.dataset.i = i;
        var c = document.createElement('canvas'); c.width = 10; c.height = Math.round(10 * ratio); el.appendChild(c);
        el.style.width = width() + 'px'; box.appendChild(el); holders.push({ el: el, canvas: c });
        if (io) io.observe(el); else render(i);
      }
      lab.textContent = 'صفحة 1 / ' + doc.numPages;
    });
  }
  pdfjsLib.getDocument({ url: url, withCredentials: true, disableFontFace: true, useSystemFonts: false, cMapUrl: 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/cmaps/', cMapPacked: true, standardFontDataUrl: 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/standard_fonts/' }).promise.then(function (d) { doc = d; build(); }, fail);
  function setZoom(z) { zoom = Math.max(0.6, Math.min(2.5, z)); if (doc) build(); }
  document.getElementById('zi').onclick = function () { setZoom(zoom + 0.2); };
  document.getElementById('zo').onclick = function () { setZoom(zoom - 0.2); };
})();
</script>
@elseif($viewOnly)
<img src="{{ $src }}" alt="{{ $d['title'] }}" style="max-width:100%;display:block;margin:0 auto;border-radius:12px" draggable="false">
@else
<iframe src="{{ $src }}" title="{{ $d['title'] }}" style="width:100%;height:80vh;min-height:520px;border:1px solid var(--line);border-radius:12px;background:#fff"></iframe>
@endif
</div>
@endsection
