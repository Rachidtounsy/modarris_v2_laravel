@extends('layouts.admin')
@section('title', 'تتبع الإعلانات')
@section('admin')
<div class="box">
  <h2>📈 Meta Pixel (فيسبوك وإنستغرام)</h2>
  <p>الحالة: <b>{{ $cur_id !== '' ? '🟢 مفعّل (' . $cur_id . ')' : '⚪ غير مفعّل' }}</b></p>
  <form method="post">@csrf
    <label>معرّف Pixel (أرقام فقط)<input name="pixel_id" value="{{ $cur_id }}" inputmode="numeric" dir="ltr" placeholder="مثال: 123456789012345"></label>
    <button class="btn sm">حفظ</button>
  </form>
  <p class="muted">يُرسل الحدث <b>PageView</b> لكل الصفحات، والحدث <b>CompleteRegistration</b> عند إنشاء حساب جديد (هذا هو هدف الحملة). لا يُرسل شيء لحسابات المدير. اترك الخانة فارغة لإيقافه. يظهر سطر عنه في سياسة الخصوصية تلقائيا.</p>
  <p class="muted">من أين أجيب المعرّف؟ Meta Events Manager ← Data sources ← Pixels ← أنشئ Pixel ← انسخ الرقم (Dataset ID).</p>
</div>
@endsection
