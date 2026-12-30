@extends('admin::layouts.dashboard')
@section('content')
<style>
.nano {direction:rtl;text-align:right;max-width:1450px;margin:auto;color:#20304d}
.nano .card {border:1px solid #dce4ee;padding:1.3rem;margin-bottom:1rem;box-shadow:none}
.nano h2,.nano h3 {color:#15396e;font-size:1.2rem;font-weight:700}
.nano label {display:block;margin-bottom:.85rem;font-weight:500}
.nano .form-control,.nano select {margin-top:.35rem}
.nano summary {cursor:pointer;font-weight:600;color:#214d90;padding:.6rem 0}
.nano .badge {background:#e9f2ff;color:#174784;line-height:1.45}
.nano td,.nano th {text-align:right;vertical-align:middle}
.nano .btn-primary {background:#244f96;border-color:#244f96}
.nano input[type=checkbox] {margin-inline-end:.45rem;accent-color:#244f96;width:16px;height:16px}
.nano .metric {flex:1;min-width:145px;background:#fff;border:1px solid #dce4ee;padding:1rem;border-radius:12px}
.nano .metric strong {display:block;font-size:1.6rem}
</style>
<div class="nano container-fluid py-4" dir="rtl" lang="ar">
    <header class="d-flex flex-wrap align-items-center gap-2 mb-4">
        <div class="flex-grow-1"><h1 class="h3 mb-1">{{ $title }}</h1><small>كلين ستيشن × Smart Fabric</small></div>
        <a class="btn btn-outline-primary" href="{{ route('dashboard.nano.index') }}">طلبات النانو</a>
        <a class="btn btn-outline-primary" href="{{ route('dashboard.nano.settings') }}">الخدمات والإعدادات</a>
    </header>
    @if(session('nano_saved'))<div role="status" class="alert alert-success">{{ session('nano_saved') }}</div>@endif
    @if($errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @yield('nano')
</div>
@endsection
