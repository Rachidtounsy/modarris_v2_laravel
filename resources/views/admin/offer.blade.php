@extends('layouts.admin')
@section('title', 'العرض المحدود')
@section('admin')
@php $dur = fn($sec) => (intdiv($sec, 3600) ? intdiv($sec, 3600) . ' س ' : '') . intdiv($sec % 3600, 60) . ' د'; @endphp
<div class="box">
  <h2>⚡ العرض المحدود <a class="btn sm" href="{{ url('admin/offers-report') }}">📊 تحليل العروض</a></h2>
  <p class="muted">تفتح «نافذة» لوقت محدد (مثلا ساعتان). كل حساب <b>في الانتظار</b> يدخل إلى المنصة خلالها يتدرب لمدة معينة (مثلا 40 دقيقة) تُحسب من <b>أول دخول له لقسم محمي</b>، ولا تتجاوز نهاية العرض.
    الافتراضي: <b>تدريب فقط</b> (الأسئلة والامتحانات والاختبارات) بلا فتح أي كتاب أو ملف؛ وبخيار «السماح بمشاهدة الكتب» يشاهدونها بلا تحميل. لا حاجة لإرسال أي رسالة. لا يستفيد الحساب من العرض نفسه مرتين، ومن لم يدخل قبل نهاية العرض لا يدخل.</p>
  @if($o)
    <div class="alert info">🟢 <b>العرض جارٍ</b> · يتبقى <b>{{ $dur($o['left']) }}</b> · مدة كل مستخدم <b>{{ (int)$o['minutes'] }} دقيقة</b></div>
    <form method="post" onsubmit="return confirm('إيقاف العرض الآن؟ سيُنهى تفعيل كل من هو داخل العرض.')">@csrf<input type="hidden" name="action" value="stop"><button class="btn danger">⏹ إيقاف العرض الآن</button></form>
  @else
    <div class="alert">⚪ لا يوجد عرض جارٍ.</div>
  @endif
</div>

<div class="stats">
  <div class="stat"><b>{{ $waiting }}</b><span>حسابات في الانتظار الآن</span></div>
  <div class="stat ok"><b>{{ $inside }}</b><span>داخل العرض الآن</span></div>
  <div class="stat warn"><b>{{ $claimed }}</b><span>استفادوا من آخر عرض</span></div>
</div>

<div class="box">
  <h3>🚀 بدء عرض جديد</h3>
  <form method="post" class="two" style="align-items:end">@csrf<input type="hidden" name="action" value="start">
    <label>مدة العرض (النافذة)
      <span class="row"><input type="number" name="window" min="1" value="2" style="width:110px"><select name="unit" style="width:110px"><option value="h">ساعات</option><option value="m">دقائق</option></select></span></label>
    <label>مدة كل مستخدم (بالدقائق) <input type="number" name="per_user" min="1" max="1440" value="40" style="width:140px"></label>
    <label style="grid-column:1/-1">ملاحظة (اختيارية، للتحليل فقط) <input name="note" maxlength="255" placeholder="مثال: عرض ما قبل المباراة"></label>
    <label class="check" style="grid-column:1/-1"><input type="checkbox" name="files" value="1"> <b>السماح بمشاهدة الكتب والملفات (بلا تحميل)</b> خلال العرض. بدونها: أسئلة وامتحانات واختبارات فقط، والكتب للمشتركين.</label>
    <button class="btn" @if($o) onclick="return confirm('يوجد عرض جارٍ. بدء عرض جديد يسمح لمن استفاد من العرض السابق بالاستفادة مجددا. متابعة؟')" @endif>▶ بدء العرض</button>
  </form>
  <p class="muted" style="margin-top:8px">مثال: أبدأ العرض الساعة 9 مساء بمدة نافذة ساعتين ومدة 40 دقيقة لكل مستخدم: من يدخل في 9:30 يُفعَّل حتى 10:10، ومن يدخل في 10:50 يُفعَّل حتى 11:00 فقط (نهاية العرض).</p>
</div>
@endsection
