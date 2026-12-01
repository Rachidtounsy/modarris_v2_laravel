@extends('layouts.app')
@section('title', 'إنشاء حساب')
@section('desc', 'أنشئ حسابك في منصة ' . config('modarris.name') . ' وابدأ التحضير لمباراة التعليم بالمغرب.')
@section('content')
<div class="box form-box">
  <h1>إنشاء حساب</h1>
  <p class="muted">بعد التسجيل، أرسل طلب التفعيل عبر واتساب، وستفعّل الإدارة حسابك لتدخل قسم الاستعداد للمباراة.</p>
  @if($err)<div class="alert err">{{ $err }}@if($dup)<br>إن كان لك حساب فـ<a href="{{ url('login') }}">سجّل الدخول</a>، وإلا فالمرجو التواصل مع الإدارة عبر واتساب: <a target="_blank" rel="noopener" href="{{ wa_link(admin_whatsapp(), 'السلام عليكم، أحاول إنشاء حساب في منصة ' . config('modarris.name') . ' لكن بريدي أو رقمي مسجل مسبقا. أرجو المساعدة.') }}" dir="ltr">0602203296</a>@endif</div>@endif
  <form method="post" action="{{ url('register') }}">
    @csrf
    <label>الاسم الكامل<input name="full_name" value="{{ $d['full_name'] }}" maxlength="40" required></label>
    <label>البريد الإلكتروني<input type="email" name="email" value="{{ $d['email'] }}" required></label>
    <label>رقم واتساب<input name="phone" value="{{ $d['phone'] }}" placeholder="06XXXXXXXX" inputmode="tel" required>
      <small class="muted">يجب أن يكون الرقم <b>صحيحا وعليه واتساب</b>: ستتواصل معك الإدارة عليه لتفعيل حسابك. ولا يمكن استعمال نفس البريد أو الرقم لأكثر من حساب.</small></label>
    @if($specs)
    @php $groups = []; foreach ($specs as $s) $groups[$s['grp'] !== '' ? $s['grp'] : 'أخرى'][] = $s; @endphp
    <label>تخصصك (المباراة التي تحضّر لها)
      <select name="specialty" required>
        <option value="">— اختر تخصصك —</option>
        @foreach($groups as $gn => $items)<optgroup label="{{ $gn }}">
          @foreach($items as $s)<option value="{{ $s['name'] }}" @selected($d['specialty'] === $s['name'])>{{ $s['name'] }}</option>@endforeach
        </optgroup>@endforeach
      </select>
      <small class="muted">تظهر لك الموارد الخاصة بتخصصك والموارد العامة. لتغيير التخصص لاحقا تواصل مع الإدارة.</small>
    </label>
    @endif
    <label>كود الشريك / المؤثر (اختياري)<input name="partner_code" value="{{ $d['partner_code'] }}" maxlength="40" dir="ltr" autocomplete="off" placeholder="مثال: CODE10">
      <small class="muted">إن وصلك كود من أحد شركائنا أو المؤثرين فاكتبه هنا، وإلا اترك الحقل فارغا.</small></label>
    <div class="two">
      <label>كلمة المرور<input type="password" name="password" required minlength="6"></label>
      <label>تأكيد كلمة المرور<input type="password" name="password2" required></label>
    </div>
    <label class="check consent"><input type="checkbox" name="privacy" value="1" required>
      <span>أوافق على <a href="{{ url('privacy') }}" target="_blank">سياسة الخصوصية</a> وأقر بأنني قرأتها.</span></label>
    <button class="btn full">إنشاء الحساب</button>
  </form>
  <p class="center">لديك حساب؟ <a href="{{ url('login') }}">سجّل الدخول</a></p>
</div>
@endsection
