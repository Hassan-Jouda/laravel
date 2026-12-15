@extends('layout')
@section('title', ['home'=>'البوابة العامة','apply'=>'طلب تسجيل مخيم','track'=>'متابعة الطلب'][$mode])
@section('content')
@if($mode === 'home')
    <section class="hero portal-hero">
        <div><h1>سند المخيمات</h1><p>بوابة تسجيل المخيمات ومتابعة الطلبات. تدير المؤسسة عبرها سجلات الأسر وحملات المساعدات والتوزيع.</p>
            <div class="actions"><a class="button" href="{{ route('apply') }}">قدّم طلب تسجيل مخيم <x-icon name="arrow"/></a><a class="button ghost" href="{{ route('track') }}">تابع حالة طلبك</a><a class="button ghost" href="{{ route('associations.apply') }}">تسجيل جمعية</a></div>
        </div>
    </section>
    <div class="portal-cards">
        <a class="panel" href="{{ route('apply') }}"><span class="tile teal"><x-icon name="camp"/></span><h2>تسجيل مخيم</h2><p class="muted">أرسل بيانات المخيم وتقديرات الأعداد للمراجعة.</p></a>
        <a class="panel" href="{{ route('track') }}"><span class="tile blue"><x-icon name="search"/></span><h2>متابعة الطلب</h2><p class="muted">استعلم عن الحالة باستخدام رمز المتابعة.</p></a>
        <a class="panel" href="{{ route('login') }}"><span class="tile purple"><x-icon name="users"/></span><h2>تسجيل الدخول</h2><p class="muted">ادخل إلى مساحة العمل المخصصة لدورك.</p></a>
    </div>
@elseif($mode === 'apply')
    <div class="form-page"><div class="heading"><div><h1>طلب تسجيل مخيم</h1><p>تراجع المؤسسة الطلب، ويظهر القرار في صفحة المتابعة.</p></div></div>
    <section class="panel"><form method="post" action="{{ route('apply') }}" class="form-grid">@csrf
        <x-field name="applicant_name" label="اسم مقدم الطلب" required maxlength="150"/>
        <x-field name="applicant_email" label="البريد الإلكتروني" type="email" dir="ltr" autocomplete="email" required maxlength="190"/>
        <x-field name="applicant_phone" label="رقم التواصل" type="tel" dir="ltr" required maxlength="25"/>
        <x-field name="applicant_relation" label="صفة مقدم الطلب" :options="array_combine($relations=['مندوب مفوض','متطوع','عضو لجنة المخيم','أخرى'],$relations)" required/>
        <x-field name="camp_name" label="اسم المخيم" required maxlength="180"/>
        <x-gaza-address-fields :options="$addressOptions"/>
        <x-field name="address_description" label="الحي أو أقرب معلم" required maxlength="500"/>
        <x-field name="estimated_households" label="عدد الأسر التقديري" type="number" min="0" required/>
        <x-field name="estimated_residents" label="عدد السكان التقديري" type="number" min="0" required/>
        <div class="span-all"><x-field name="description" label="ملاحظات عامة" type="textarea" maxlength="1000" placeholder="اذكر معلومات عن المخيم دون تفاصيل شخصية للأسر."/></div>
        <label class="check span-all"><input type="checkbox" name="privacy" value="1" required @checked(old('privacy'))> أوافق على استخدام بيانات الطلب للتواصل والمراجعة داخل المؤسسة.</label>
        <button class="button">إرسال الطلب <x-icon name="arrow"/></button>
    </form></section></div>
@elseif($mode === 'track')
    <div class="narrow"><div class="heading"><div><h1>متابعة الطلب</h1><p>أدخل رمز المتابعة الذي حصلت عليه بعد الإرسال.</p></div></div>
    @if(session('tracking'))<div class="notice success">تم استلام طلبك. احتفظ برمز المتابعة.<code class="tracking">{{ session('tracking') }}</code></div>@endif
    <section class="panel"><form method="post" action="{{ route('track') }}" class="form-grid">@csrf
        <div class="span-all"><x-field name="tracking_code" label="رمز المتابعة" dir="ltr" :value="session('tracking', request()->input('tracking_code'))" placeholder="REQ-…" required maxlength="80" autocomplete="off"/></div>
        <button class="button">عرض الحالة</button>
    </form>
    @if($status)<div class="notice" role="status" style="margin:16px 0 0">@if($status === 'missing') لم نعثر على طلب بهذا الرمز. @else حالة الطلب <x-status :value="$status"/> @endif</div>@endif
    </section></div>
@endif
@endsection
