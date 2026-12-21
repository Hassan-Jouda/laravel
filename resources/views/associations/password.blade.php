@extends('layout')
@section('office','1')
@section('title',__('تغيير كلمة المرور'))
@section('content')
<div class="narrow">
    <div class="heading"><div><h1>{{ __('تغيير كلمة المرور') }}</h1>
        @if(auth()->user()->must_change_password)<p>{{ __('عيّن كلمة مرور خاصة بك للمتابعة إلى مساحة العمل.') }}</p>@endif
    </div></div>
    <section class="panel">
        <form method="post" action="{{ route(request()->routeIs('association.*') ? 'association.password.update' : 'profile.password.update') }}" class="form-grid">
            @csrf @method('PUT')
            <div class="span-all"><x-field name="current_password" :label="__('كلمة المرور الحالية')" type="password" dir="ltr" autocomplete="current-password" required/></div>
            <div class="span-all"><x-field name="password" :label="__('كلمة المرور الجديدة (١٢ حرفًا على الأقل)')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/></div>
            <div class="span-all"><x-field name="password_confirmation" :label="__('تأكيد كلمة المرور الجديدة')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/></div>
            <button class="button">{{ __('حفظ كلمة المرور') }}</button>
        </form>
    </section>
</div>
@endsection
