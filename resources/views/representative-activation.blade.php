@extends('layout')
@section('title', __('تفعيل حساب المندوب'))
@section('content')
<div class="narrow">
    <div class="heading"><div><h1>{{ __('تفعيل حساب المندوب') }}</h1><p>{{ $camp->name }}</p></div></div>
    <section class="panel">
        <form class="form-grid" method="post" action="{{ route('representative.activation', $token) }}">
            @csrf
            <div class="span-all"><x-field name="password" :label="__('كلمة المرور (١٢ حرفًا على الأقل)')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/></div>
            <div class="span-all"><x-field name="password_confirmation" :label="__('تأكيد كلمة المرور')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/></div>
            <button class="button">{{ __('تفعيل الحساب') }}</button>
        </form>
    </section>
</div>
@endsection
