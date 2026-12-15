@extends('layout')
@section('title', 'تسجيل جمعية')
@section('content')
<div class="form-page">
    <div class="heading"><div><h1>تسجيل جمعية</h1><p>تراجع إدارة النظام بيانات الجمعية وتفويض مسؤولها قبل فتح الحساب.</p></div></div>
    <section class="panel">
        <form method="post" action="{{ route('associations.apply') }}" class="form-grid">
            @csrf
            <x-field name="name" label="الاسم الرسمي للجمعية" maxlength="180" required/>
            <x-field name="registration_number" label="رقم التسجيل الرسمي" maxlength="80" required/>
            <div class="span-all"><x-field name="office_address" label="عنوان مقر الجمعية" maxlength="300" required/></div>
            <x-field name="full_name" label="الاسم الكامل لمدير حساب الجمعية" maxlength="150" autocomplete="name" required/>
            <x-field name="phone" label="رقم الجوال للتواصل" type="tel" dir="ltr" maxlength="25" autocomplete="tel" required/>
            <div class="span-all"><x-field name="email" label="بريد مدير حساب الجمعية" type="email" dir="ltr" maxlength="190" autocomplete="email" required/></div>
            <x-field name="password" label="كلمة المرور (١٢ حرفًا على الأقل)" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/>
            <x-field name="password_confirmation" label="تأكيد كلمة المرور" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/>
            <label class="check span-all"><input type="checkbox" name="confirmed" value="1" required @checked(old('confirmed'))> أنا مفوّض بتسجيل الجمعية وأوافق على استخدام بيانات التواصل لمراجعة الطلب.</label>
            <button class="button">إرسال طلب التسجيل</button>
        </form>
    </section>
</div>
@endsection
