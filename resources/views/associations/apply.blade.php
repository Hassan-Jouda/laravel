@extends('layout')
@section('title', __('تسجيل جمعية'))
@section('content')
<div class="form-page">
    <div class="heading"><div><h1>{{ __('تسجيل جمعية') }}</h1><p>{{ __('تراجع إدارة النظام بيانات الجمعية وتفويض مسؤولها قبل فتح الحساب.') }}</p></div></div>
    <section class="panel">
        <form method="post" action="{{ route('associations.apply') }}" class="form-grid">
            @csrf
            <h2 class="form-section">{{ __('بيانات الجمعية') }}</h2>
            <x-field name="name" :label="__('الاسم الرسمي للجمعية')" maxlength="180" required/>
            <x-field name="registration_number" :label="__('رقم التسجيل الرسمي')" maxlength="80" required/>
            <div class="span-all"><x-field name="office_address" :label="__('عنوان مقر الجمعية')" maxlength="300" required/></div>
            <h2 class="form-section">{{ __('مدير الحساب والتواصل') }}</h2>
            <x-field name="full_name" :label="__('الاسم الكامل لمدير حساب الجمعية')" maxlength="150" autocomplete="name" required/>
            <x-field name="phone" :label="__('رقم الجوال للتواصل')" type="tel" dir="ltr" maxlength="25" autocomplete="tel" required/>
            <div class="span-all"><x-field name="email" :label="__('بريد مدير حساب الجمعية')" type="email" dir="ltr" maxlength="190" autocomplete="email" required/></div>
            <h2 class="form-section">{{ __('بيانات الدخول') }}</h2>
            <x-field name="password" :label="__('كلمة المرور (١٢ حرفًا على الأقل)')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/>
            <x-field name="password_confirmation" :label="__('تأكيد كلمة المرور')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/>
            <label class="check span-all"><input type="checkbox" name="confirmed" value="1" required @checked(old('confirmed'))> {{ __('أنا مفوّض بتسجيل الجمعية وأوافق على استخدام بيانات التواصل لمراجعة الطلب.') }}</label>
            <button class="button">{{ __('إرسال طلب التسجيل') }}</button>
        </form>
    </section>
</div>
@endsection
