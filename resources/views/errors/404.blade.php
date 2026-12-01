@extends('layouts.app')
@section('title', 'الصفحة غير موجودة')
@section('noindex', '1')
@section('content')
<div class="box center">
  <h1>404</h1>
  <p>الصفحة التي تبحث عنها غير موجودة أو تم نقلها.</p>
  <a class="btn" href="{{ url('/') }}">الرجوع للرئيسية</a>
</div>
@endsection
