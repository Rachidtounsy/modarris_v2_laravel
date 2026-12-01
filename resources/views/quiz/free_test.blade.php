@extends('layouts.app')
@section('title', 'اختبار مجاني في علوم التربية والديداكتيك العام')
@section('desc', $desc)
@push('head')@foreach($ld as $d)@include('site.jsonld', ['data' => $d])@endforeach @endpush
@section('content')
<div class="box center narrow" style="margin:0 auto">
  <div class="big" style="font-size:3rem" aria-hidden="true">🎁</div>
  <h1>الاختبار المجاني</h1>
  <p class="muted">علوم التربية والديداكتيك العام</p>
  <ul class="ticks" style="text-align:right;display:inline-block;margin:10px 0;line-height:2">
    <li><b>{{ (int)$n }}</b> سؤالا من بنك الأسئلة، مع التصحيح والتفسير والنقطة على 20.</li>
    <li>مدة الاختبار <b>{{ $minutes }}</b> دقيقة.</li>
    <li>متاح لكل من له حساب في المنصة، ولا يحتاج إلى اشتراك.</li>
  </ul>
  @if(!$USER)
    <p>لاجتياز الاختبار، أنشئ حسابا مجانيا أو سجّل الدخول.</p>
    <div class="row center-row">
      <a class="btn" href="{{ url('register') }}">إنشاء حساب</a>
      <a class="btn ghost" href="{{ url('login') }}">دخول</a>
    </div>
  @elseif($USER['status'] === 'disabled')
    <p class="bad">هذا الحساب معطّل، تواصل مع الإدارة.</p>
  @else
    @if(!empty($best['c']))<p class="muted small">اجتزت هذا الاختبار {{ (int)$best['c'] }} مرة · أفضل نتيجة {{ (int)$best['p'] }}%</p>@endif
    <a class="btn big" href="{{ url('quiz?mode=free') }}">{{ !empty($best['c']) ? 'إعادة الاختبار' : 'ابدأ الاختبار' }} ←</a>
  @endif
</div>
@endsection
