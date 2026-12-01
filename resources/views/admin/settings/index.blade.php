@extends('layouts.admin')
@section('title', 'الإعدادات')
@section('admin')
@if($f = flash())<div class="alert {{ $f[1] === 'err' ? 'err' : 'ok' }}">{{ $f[0] }}</div>@endif

<div class="box" id="social">
  <h2>🔗 وسائل التواصل</h2>
  <p class="muted">تظهر هذه الروابط في تذييل الموقع تلقائيا. <b>اترك الحقل فارغا ثم احفظ لإخفاء الرابط</b> من التذييل. يجب أن يبدأ الرابط بـ <span dir="ltr">https://</span> (يُصحَّح تلقائيا إن نسيته). زر «استرجاع» يعيد القيمة الافتراضية للموقع.</p>
  <form method="post" action="{{ url('admin/settings') }}" id="socialForm">@csrf<input type="hidden" name="action" value="social">
    @foreach($social as $k => [$label, $ph])
      <label>{{ $label }}
        <span class="row"><input type="text" name="{{ $k }}" data-k="{{ $k }}" value="{{ old($k, $vals[$k]) }}" maxlength="255" dir="ltr" placeholder="{{ $ph }}" style="flex:1">
        <button class="btn sm" name="reset" value="{{ $k }}" formnovalidate onclick="return confirm('استرجاع القيمة الافتراضية لـ «{{ $label }}»؟')">استرجاع</button></span>
        <small class="muted">الافتراضي: {{ ($defaults[$k] ?? '') !== '' ? $defaults[$k] : '— (مخفي)' }}</small>
      </label>
    @endforeach
    <label>رقم واتساب الإدارة (يغذي زر «تواصل معنا» العائم وكل روابط الواتساب)
      <span class="row"><input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $vals['whatsapp_number']) }}" maxlength="20" dir="ltr" placeholder="212602203296 أو 0602203296" style="flex:1">
      <button class="btn sm" name="reset" value="whatsapp_number" formnovalidate onclick="return confirm('استرجاع الرقم الافتراضي؟')">استرجاع</button></span>
      <small class="muted">بصيغة دولية بلا + (مثال 212602203296) أو بصيغة 06... فتُحوَّل تلقائيا. الافتراضي: <span dir="ltr">{{ $defaults['whatsapp_number'] ?? '' }}</span></small>
    </label>
    <button class="btn">حفظ وسائل التواصل</button>
  </form>

  <h3>👁 معاينة التذييل</h3>
  <div class="foot-links" id="socialPreview" style="max-width:340px"></div>
  <script>
  (function () {
    var names = {facebook_page: 'صفحتنا على فيسبوك', facebook_group: 'مجموعتنا على فيسبوك', instagram: 'صفحتنا على إنستغرام', tiktok: 'حسابنا على تيك توك', youtube: 'قناتنا على يوتيوب', whatsapp_channel: 'قناتنا على واتساب'};
    var form = document.getElementById('socialForm'), box = document.getElementById('socialPreview');
    function draw() {
      var html = '';
      Object.keys(names).forEach(function (k) {
        var v = form.elements[k].value.trim();
        if (v) { var a = document.createElement('a'); a.textContent = names[k]; a.className = 'fb'; a.href = '#'; a.onclick = function () { return false; }; html += a.outerHTML; }
      });
      box.innerHTML = html || '<span class="muted">لا روابط ظاهرة.</span>';
      box.insertAdjacentHTML('beforeend', '<a href="#" onclick="return false">واتساب الإدارة</a>');
    }
    form.addEventListener('input', draw); draw();
  })();
  </script>
</div>

<div class="box" id="site">
  <h2>🌐 معلومات الموقع و SEO</h2>
  <form method="post" action="{{ url('admin/settings') }}" class="two">@csrf<input type="hidden" name="action" value="site">
    <label style="grid-column:1/-1">الوصف الافتراضي للموقع (meta description)
      <textarea name="seo_description" rows="3" maxlength="300" placeholder="يُستعمل في محركات البحث للصفحات التي لا وصف خاصا لها (اتركه فارغا للنص الافتراضي)">{{ old('seo_description', $seo) }}</textarea>
      <small class="muted">حتى 300 حرف؛ يُفضَّل بين 120 و160.</small></label>
    <label>سعر الاشتراك السنوي (بالدرهم)
      <input type="number" name="subscription_price" min="1" max="100000" step="1" required value="{{ old('subscription_price', $price) }}" style="width:160px">
      <small class="muted">يظهر في صفحات التفعيل ويُسجَّل كمبلغ افتراضي عند التفعيل المدفوع.</small></label>
    <label>الأجهزة المتزامنة المسموحة لكل حساب
      <input type="number" name="max_sessions" min="1" max="10" step="1" required value="{{ old('max_sessions', $maxSessions) }}" style="width:120px">
      <small class="muted">عند تجاوز العدد تُنهى أقدم الجلسات تلقائيا (من 1 إلى 10).</small></label>
    <label>المنطقة الزمنية لعرض التواريخ
      <select name="tz_name">@foreach($tzs as $z => $n)<option value="{{ $z }}" @selected(old('tz_name', $tz) === $z)>{{ $n }}</option>@endforeach</select>
      <small class="muted">تُعرض بها كل التواريخ في لوحة الإدارة.</small></label>
    <button class="btn">حفظ المعلومات</button>
  </form>
</div>
@endsection
