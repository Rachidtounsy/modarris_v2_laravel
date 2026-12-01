@extends('layouts.app')
@section('title', 'تفعيل الحساب')
@section('noindex', '1')
@section('content')
@php
    $name = config('modarris.name');
    $wa = fn($t) => wa_link(admin_whatsapp(), $t . "\nالاسم: {$USER['full_name']}\nالبريد: {$USER['email']}");   // رسائل غير الاشتراك (تعطيل...)
    $price = price_for(); $disc = user_discount();
@endphp
@if($state === 'expired')
  <div class="box center pending">
    <div class="big">⌛</div>
    <h1>انتهى اشتراكك</h1>
    <p>انتهى اشتراكك السنوي بتاريخ <b>{{ fdate($USER['expires_at']) }}</b>. لتجديده سنة كاملة تواصل مع الإدارة.</p>
    <p>الاشتراك السنوي: <b>{{ $price }} درهم</b>@if($disc) <small class="muted">(بعد تخفيض {{ $disc['pct'] + 0 }}% بكود {{ $disc['code'] }})</small>@endif</p>
    <a class="btn wa" target="_blank" href="{{ activation_link('السلام عليكم، أرغب في تجديد اشتراكي السنوي في منصة') }}">تجديد الاشتراك عبر واتساب ({{ $price }} درهم)</a>
  </div>
@elseif($state === 'disabled')
  <div class="box center pending">
    <div class="big">⛔</div>
    <h1>هذا الحساب معطّل</h1>
    <p>للاستفسار، تواصل مع الإدارة عبر واتساب.</p>
    <a class="btn wa" target="_blank" href="{{ $wa("السلام عليكم، حسابي في منصة {$name} معطل.") }}">تواصل عبر واتساب</a>
  </div>
@else
  <div class="box center pending">
    <div class="big">⏳</div>
    @if($offerClaimed)<h1>انتهت مدة العرض المحدود</h1><p>نأمل أن تكون التجربة أعجبتك! لمتابعة التدرب على الأسئلة والامتحانات وفتح الملفات، فعّل اشتراكك بالتواصل مع الإدارة.</p>
    @elseif($trialExpired)<h1>انتهت فترتك التجريبية</h1><p>نأمل أن تكون التجربة أعجبتك! لمتابعة التدرب على الأسئلة والامتحانات وفتح الملفات، فعّل اشتراكك بالتواصل مع الإدارة.</p>
    @else<h1>حسابك في انتظار التفعيل</h1>@endif
    <p>مرحبا <b>{{ $USER['full_name'] }}</b>، تم تسجيل حسابك بالبريد <span class="tag" dir="ltr">{{ $USER['email'] }}</span></p>
    <ol class="steps">
      <li>اضغط على الزر أسفله لإرسال طلب التفعيل إلى الإدارة عبر واتساب.</li>
      <li>تتحقق الإدارة من الطلب وتفعّل حسابك من لوحة التحكم.</li>
      <li>بعد التفعيل، حدّث هذه الصفحة لتدخل إلى بنك الأسئلة والاختبارات.</li>
    </ol>
    <a class="btn wa" target="_blank" href="{{ activation_link('السلام عليكم، أرجو تفعيل حسابي في منصة') }}">إرسال طلب التفعيل عبر واتساب</a>
    <p class="muted small">ملاحظة: إرسال الرسالة لا يفعّل الحساب تلقائيا، التفعيل يتم من طرف الإدارة.</p>
  </div>
@endif
@endsection
