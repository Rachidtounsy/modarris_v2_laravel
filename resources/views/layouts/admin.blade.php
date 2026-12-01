@extends('layouts.app')
@section('noindex', '1')
@section('content')
    @include('partials.admin-nav')
    @yield('admin')
@endsection
