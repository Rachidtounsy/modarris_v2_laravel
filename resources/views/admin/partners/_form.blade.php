{{-- حقول نموذج الشريك (مشتركة بين الإضافة والتعديل). $p = الشريك أو null --}}
@php $v = fn($k, $d = '') => old($k, $p[$k] ?? $d); @endphp
<label>اسم الشريك / المؤثر <input name="name" required maxlength="120" value="{{ $v('name') }}"></label>
<label>الكود (حروف إنجليزية وأرقام، يُحوَّل لأحرف كبيرة) <input name="code" required maxlength="40" pattern="[A-Za-z0-9]{3,40}" dir="ltr" style="text-transform:uppercase" value="{{ $v('code') }}"></label>
<label>الهاتف <input name="phone" maxlength="30" dir="ltr" value="{{ $v('phone') }}"></label>
<label>بريد الدخول إلى بوابة الشريك (اختياري) <input type="email" name="email" maxlength="150" dir="ltr" value="{{ $v('email') }}"></label>
<label>نسبة العمولة % <input type="number" name="commission_pct" min="0" max="100" step="0.01" value="{{ $v('commission_pct', 0) }}" style="width:120px"></label>
<label>نسبة تخفيض المشترك % <input type="number" name="discount_pct" min="0" max="100" step="0.01" value="{{ $v('discount_pct', 0) }}" style="width:120px">
  <small class="muted">معلومة تُذكَّر عند التفعيل؛ الدفع يدوي.</small></label>
<label style="grid-column:1/-1">ملاحظة (داخلية) <input name="note" maxlength="255" value="{{ $v('note') }}"></label>
<label class="check" style="grid-column:1/-1"><input type="checkbox" name="show_phone" value="1" @checked((bool)(int)$v('show_phone', 0))> <b>إظهار أرقام هواتف المسجّلين للشريك</b>
  <small class="muted" style="display:block">⚠️ إظهار أرقام الهواتف للشريك مشاركة لبيانات شخصية مع طرف ثالث؛ فعّلها فقط إن وافق المستخدمون عليها في سياسة الخصوصية.</small></label>
