@extends('layouts.admin')
@section('title', 'الفترة التجريبية')
@section('admin')
@php $lt = fn($s) => \App\Services\Admin\Activation::leftTxt($s); @endphp
<div class="box">
  <h2>🎁 الفترة التجريبية قبل التفعيل</h2>
  <p class="muted">المستخدم الجديد (في الانتظار) يتدرّب على الأسئلة والامتحانات في تخصصه خلال المدة التي تحددها، <b>دون أن يفتح أو يحمّل أي ملف</b>
    (PDF، كتب، ملخصات). عند انتهاء المدة يُحجب إلى أن تفعّل حسابه بعد الدفع. إن لم يدفع يبقى محجوبا ولا يُفعَّل أبدا.</p>
  <form method="post" class="two" style="align-items:end">@csrf<input type="hidden" name="action" value="settings">
    <label class="check" style="display:inline-flex;width:auto;gap:8px"><input type="checkbox" name="enabled" value="1" {{ $en ? 'checked' : '' }}> <b>تفعيل الفترة التجريبية للحسابات الجديدة</b></label>
    <label>المدة بالدقائق <input type="number" name="minutes" min="1" max="525600" value="{{ $mins }}" style="width:140px">
      <small class="muted">60 = ساعة · 1440 = يوم · 10080 = أسبوع</small></label>
    <button class="btn sm">حفظ</button>
  </form>
  <p class="muted" style="margin-top:8px">تبدأ مدة كل حساب عند أول دخول لقسم الاستعداد (لا يخسر وقته). الحسابات التي تسجّل الآن لن تحصل على فترة إن كانت الميزة مطفأة، لكن يمكنك منحها فترة يدويا من الجدول.</p>
</div>

<div class="stats">
  <div class="stat ok"><b>{{ (int)$c['now'] }}</b><span>🎁 في فترة التجربة الآن</span></div>
  <div class="stat warn"><b>{{ (int)$c['expired'] }}</b><span>انتهت تجربتهم ولم يُفعَّلوا</span></div>
  <div class="stat"><b>{{ (int)$c['never'] }}</b><span>في الانتظار (لم تبدأ تجربتهم)</span></div>
  <div class="stat"><b>{{ $active }}</b><span>حسابات مفعّلة (مشتركون)</span></div>
</div>

<div class="box">
  <div class="chips">
    @foreach(['now' => 'في التجربة الآن', 'expired' => 'انتهت تجربتهم', 'never' => 'لم تبدأ', 'all' => 'كل المنتظرين'] as $k => $l)
      <a href="?f={{ $k }}" class="{{ $f === $k ? 'on' : '' }}">{{ $l }}</a>
    @endforeach
  </div>
  <form class="search" style="margin-top:10px"><input type="hidden" name="f" value="{{ $f }}"><input name="s" value="{{ $s }}" placeholder="اسم، بريد، هاتف أو #رقم"><button class="btn sm">بحث</button></form>
</div>

<div class="table-wrap"><table class="table">
  <thead><tr><th>#</th><th>المستخدم</th><th>التسجيل</th><th>التجربة</th><th>إجراءات</th></tr></thead>
  <tbody>
  @foreach($rows as $u) @php $lf = $u['left_s'] === null ? null : (int)$u['left_s']; @endphp
    <tr>
      <td>{{ $u['id'] }}</td>
      <td><b>{{ $u['full_name'] }}</b><br><small class="muted" dir="ltr">{{ $u['email'] }}</small><br>
        <a target="_blank" rel="noopener" href="{{ wa_link($u['phone'], 'مرحبا ' . $u['full_name']) }}">💬 {{ $u['phone'] }}</a></td>
      <td class="muted">{{ fdate($u['created_at']) }}</td>
      <td>@if($u['status'] === 'active' && $u['active_until']) @php $as = (int)$u['act_s']; @endphp<span class="status active">⏱ تفعيل مؤقت: {{ $as > 0 ? 'متبقي ' . $lt($as) : 'انتهى' }}</span><br><small class="muted">{{ date('Y/m/d H:i', strtotime($u['active_until'])) }}</small>
          @elseif($u['status'] !== 'pending')<span class="status {{ $u['status'] }}">{{ $u['status'] === 'active' ? 'مفعّل' : 'معطّل' }}</span><br>
          @endif
          @if($lf === null)<span class="muted">لم تبدأ</span>
          @elseif($lf > 0)<span class="status active">🎁 متبقي {{ $lt($lf) }}</span><br><small class="muted">تنتهي {{ date('Y/m/d H:i', strtotime($u['trial_until'])) }}</small>
          @else<span class="status disabled">انتهت</span><br><small class="muted">{{ date('Y/m/d H:i', strtotime($u['trial_until'])) }}</small>@endif</td>
      <td>
        <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">@csrf<input type="hidden" name="id" value="{{ $u['id'] }}"><input type="hidden" name="qs" value="{{ $qs }}">
          <input type="number" name="minutes" value="{{ $mins }}" min="1" style="width:84px" title="الدقائق">
          <button name="action" value="grant" class="btn sm ghost" title="يبدأ المدة من الآن">🎁 منح</button>
          <button name="action" value="extend" class="btn sm ghost" title="يضيف الدقائق إلى ما تبقى">➕ تمديد</button>
          @if($lf !== null && $lf > 0)<button name="action" value="end" class="btn sm ghost">⏹ إنهاء</button>@endif
          @if($lf !== null)<button name="action" value="reset" class="btn sm ghost" title="تبدأ من جديد عند أول دخول">↺ إعادة</button>@endif
          <input type="number" name="amount" value="30" min="1" style="width:72px" title="المدة"><select name="unit" title="الوحدة"><option value="m">دقيقة</option><option value="h">ساعة</option><option value="d">يوم</option></select>
          <button name="action" value="activate_temp" class="btn sm" title="تفعيل كامل (مع الملفات) للمدة التي تحددها ثم يُحجب تلقائيا" onclick="return confirm('تفعيل كامل مؤقت لهذا الحساب للمدة المحددة؟')">⏱ تفعيل مؤقت</button>
          <button name="action" value="activate" class="btn sm" onclick="return confirm('تفعيل الحساب لمدة سنة (مدفوع)؟')">✅ تفعيل سنة</button>
        </form>
      </td>
    </tr>
  @endforeach
  @if(!$rows)<tr><td colspan="5" class="center muted">لا يوجد مستخدمون في هذا العرض</td></tr>@endif
  </tbody>
</table></div>
@endsection
