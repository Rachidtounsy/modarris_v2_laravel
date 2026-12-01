@php $v = fn($k, $d = '') => old($k, $c[$k] ?? $d); @endphp
<label>اسم الحملة <input name="label" required maxlength="120" value="{{ $v('label') }}" placeholder="مثال: عرض رمضان"></label>
<label>الكود (حروف إنجليزية وأرقام) <input name="code" required maxlength="40" pattern="[A-Za-z0-9]{3,40}" dir="ltr" style="text-transform:uppercase" value="{{ $v('code') }}"></label>
<label>نسبة التخفيض % <input type="number" name="discount_pct" required min="1" max="100" step="0.01" value="{{ $v('discount_pct', 10) }}" style="width:120px"></label>
<label>أقصى عدد استعمالات (اختياري) <input type="number" name="max_uses" min="1" step="1" value="{{ $v('max_uses') }}" style="width:140px"></label>
<label>صالح إلى تاريخ (اختياري) <input type="date" name="valid_until" value="{{ $v('valid_until') }}" style="width:180px"></label>
<label style="grid-column:1/-1">ملاحظة (داخلية) <input name="note" maxlength="255" value="{{ $v('note') }}"></label>
