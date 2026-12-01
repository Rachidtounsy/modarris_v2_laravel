@extends('layouts.admin')
@section('title', 'تخصيص الموارد')
@section('admin')
<div class="box">
  <h2>🔗 تخصيص الموارد حسب التخصص</h2>
  <p class="muted">كل مورد «مشترك» (يراه الجميع) إلى أن تخصصه لتخصص أو أكثر. تخصيص قسم يسري على فروعه وملفاته ما لم يكن لها تخصيص خاص بها.
    المرحلة الحالية لا تغيّر ما يراه المستخدمون؛ هي لتحضير التخصيص قبل التفعيل.</p>
  <div class="chips">
    @foreach($tabs as $k => $tb)<a href="?t={{ $k }}" class="{{ $t === $k ? 'on' : '' }}">{{ $tb[0] }}</a>@endforeach
  </div>
  <div class="chips" style="margin-top:8px">
    <a href="?t={{ $t }}&f=all" class="{{ $f === 'all' ? 'on' : '' }}">الكل ({{ count($view) }})</a>
    <a href="?t={{ $t }}&f=shared" class="{{ $f === 'shared' ? 'on' : '' }}">مشترك ({{ $nShared }})</a>
    <a href="?t={{ $t }}&f=assigned" class="{{ $f === 'assigned' ? 'on' : '' }}">مخصَّص ({{ $nAssigned }})</a>
    <a href="?t={{ $t }}&f=suggest" class="{{ $f === 'suggest' ? 'on' : '' }}">له اقتراح ({{ $nSug }})</a>
  </div>
  @if($t === 'library')
  <form method="post" style="margin-top:10px">@csrf<input type="hidden" name="t" value="library">
    <button name="mode" value="auto_library" class="btn" onclick="return confirm('تخصيص كتب وملخصات المكتبة تلقائيا حسب عناوينها؟ (لا يمسّ ما خصصتَه سابقا، وعلوم التربية والمستجدات تبقى مشتركة)')">✨ تخصيص المكتبة تلقائيا حسب العناوين</button>
    <small class="muted">الإسلامية، الابتدائي، العربية، الاجتماعيات، الفلسفة، المعلوميات، التربية البدنية، الاقتصاد، الأمازيغية، التكنولوجيا.</small>
  </form>
  @endif
  <form class="search" style="margin-top:10px"><input type="hidden" name="t" value="{{ $t }}"><input type="hidden" name="f" value="{{ $f }}"><input name="s" value="{{ $s }}" placeholder="بحث في الأسماء"><button class="btn sm">بحث</button></form>
</div>

<form method="post">@csrf<input type="hidden" name="t" value="{{ $t }}"><input type="hidden" name="qs" value="{{ $qs }}">
  <div class="box">
    <b>للمحدّدين ({{ $total }} مورد في هذا العرض):</b>
    <div class="chips" style="gap:8px;flex-wrap:wrap;margin:8px 0">
      @foreach($specs as $r)<label class="check"><input type="checkbox" name="specs[]" value="{{ $r['name'] }}"> {{ $r['name'] }}</label>@endforeach
    </div>
    <button name="mode" value="replace" class="btn sm">تخصيص (يستبدل)</button>
    <button name="mode" value="add" class="btn sm ghost">إضافة تخصص</button>
    <button name="mode" value="clear" class="btn sm ghost" onclick="return confirm('جعل المحدّدين مشتركين؟')">جعله مشتركا</button>
    <button name="mode" value="suggest" class="btn sm ghost" title="يطبّق الاقتراح الآلي (من الاسم) على المحدّدين">✨ تطبيق الاقتراح</button>
  </div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.sel').forEach(c=>c.checked=this.checked)"></th><th>المورد</th><th>التخصص الحالي</th><th>اقتراح</th></tr></thead>
    <tbody>
    @foreach($list as $id => $r)
      <tr>
        <td><input type="checkbox" class="sel" name="ids[]" value="{{ $id }}"></td>
        <td style="padding-right:{{ 8 + $r['depth'] * 18 }}px">{{ $r['depth'] ? '↳ ' : '' }}<b>{{ $r['label'] }}</b>
          @if($r['note'])<small class="muted"> {{ $r['note'] }}</small>@endif</td>
        <td>@if($r['own'])@foreach($r['own'] as $x)<span class="tag">{{ $x }}</span> @endforeach
            @elseif($r['inh'])<small class="muted">موروث من «{{ $r['inh']['by'] }}»: {{ implode('، ', $r['inh']['specs']) }}</small>
            @else<span class="muted">مشترك</span>@endif</td>
        <td>@foreach($r['sg'] as $x)<small class="muted">✨ {{ $x }}</small> @endforeach</td>
      </tr>
    @endforeach
    @if(!$list)<tr><td colspan="4" class="center muted">لا توجد موارد</td></tr>@endif
    </tbody>
  </table></div>
</form>
@if($total > $per)
  <div class="chips" style="margin:10px 0">
    @for($i = 1; $i <= ceil($total / $per); $i++)
      <a href="?t={{ $t }}&f={{ $f }}&s={{ urlencode($s) }}&p={{ $i }}" class="{{ $i === $page ? 'on' : '' }}">{{ $i }}</a>
    @endfor
  </div>
@endif
@endsection
