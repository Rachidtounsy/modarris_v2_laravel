@extends('layouts.admin')
@section('title', 'استيراد أسئلة من Excel')
@section('admin')
<div class="box">
  <h2>📥 استيراد أسئلة من Excel</h2>
  <p class="muted">ارفع ملف <b>.xlsx</b> (أو .csv) بالأعمدة: المسار · السؤال · الاختيار 1–5 · الجواب (A–E) · التفسير · السلك · التخصص · المدة. الأقسام الناقصة تُنشأ تلقائيا، والأسئلة المكررة في نفس القسم تُتجاوز، فيمكن تكرار الاستيراد بأمان.</p>
  <form method="post" action="{{ url('admin/import-xlsx') }}" enctype="multipart/form-data">@csrf
    <label>ملف الأسئلة<input type="file" name="file" accept=".xlsx,.csv" required></label>
    <button class="btn">استيراد</button>
  </form>
  @if($report)
    <div class="alert ok">✅ أُضيف <b>{{ $report['added'] }}</b> سؤال · أقسام جديدة: <b>{{ $report['secs'] }}</b> · مكرر متجاوز: {{ $report['dups'] }} · صفوف غير صالحة: {{ $report['bad'] }}{{ $report['errs'] ? ' (' . implode('، ', $report['errs']) . ')' : '' }}</div>
  @endif
</div>
@endsection
