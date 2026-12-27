@extends('layout')
@section('title', ['home'=>__('البوابة العامة'),'apply'=>__('طلب تسجيل مخيم'),'track'=>__('متابعة الطلب')][$mode])
@section('content')
@if($mode === 'home')
    <section class="hero portal-hero">
        <div class="portal-copy">
            <h1>{{ __('سند المخيمات') }}</h1>
            <p>{{ __('سجّل مخيمك وتابع طلبك، أو انضمّ بصفتك جمعية لتنسيق المساعدات ومراجعة سجل التوزيع.') }}</p>
            <div class="actions">
                <a class="button" href="{{ route('apply') }}">{{ __('قدّم طلب تسجيل مخيم') }} <x-icon name="arrow"/></a>
                <a class="button ghost" href="{{ route('track') }}"><x-icon name="search"/> {{ __('تابع حالة طلبك') }}</a>
            </div>
        </div>
        <x-coast/>
    </section>
    <div class="section-title"><h2>{{ __('خدمات البوابة') }}</h2></div>
<p><a class="button ghost" href="{{ route('community.campaigns') }}">{{ __('إعلانات حملات الجمعيات') }}</a></p>
    <div class="portal-cards">
        <a class="panel" href="{{ route('apply') }}"><span class="tile teal"><x-icon name="camp"/></span><h3>{{ __('تسجيل مخيم') }}</h3><p class="muted">{{ __('أرسل بيانات الموقع وتقديرات أعداد الأسر والسكان للمراجعة.') }}</p><x-icon name="arrow"/></a>
        <a class="panel" href="{{ route('associations.apply') }}"><span class="tile blue"><x-icon name="building"/></span><h3>{{ __('تسجيل جمعية') }}</h3><p class="muted">{{ __('قدّم بيانات الجمعية ومسؤول الحساب للوصول إلى سجل المخيمات المشترك.') }}</p><x-icon name="arrow"/></a>
        <a class="panel" href="{{ route('login') }}"><span class="tile purple"><x-icon name="users"/></span><h3>{{ __('تسجيل الدخول') }}</h3><p class="muted">{{ __('افتح مساحة العمل المخصّصة لموظفي الجمعيات أو مناديب المخيمات.') }}</p><x-icon name="arrow"/></a>
    </div>
    <section class="portal-help" aria-label="{{ __('أسئلة شائعة') }}">
        <div class="section-title"><h2>{{ __('أسئلة شائعة') }}</h2><a href="{{ route('faq') }}">{{ __('كل الأسئلة') }} ←</a></div>
        <details><summary>{{ __('ماذا أحتاج لتسجيل مخيم؟') }}</summary><p>{{ __('جهّز بريدك ورقم التواصل وصفتك في المخيم، واسم المخيم وموقعه وأعداد الأسر والسكان التقديرية. تجنّب إدخال أسماء الأسر أو أرقام هوياتها في الملاحظات.') }}</p></details>
        <details><summary>{{ __('كيف أعرف حالة طلب المخيم؟') }}</summary><p>{{ __('انسخ رمز المتابعة الذي يظهر بعد الإرسال واحتفظ به في مكان خاص. أدخله في') }} <a href="{{ route('track') }}">{{ __('صفحة المتابعة') }}</a> {{ __('لعرض الحالة دون بياناتك الشخصية.') }}</p></details>
        <details><summary>{{ __('متى يمكنني الدخول بحساب الجمعية؟') }}</summary><p>{{ __('بعد اعتماد إدارة النظام للطلب، استخدم بريد مدير الحساب وكلمة المرور التي اخترتها في') }} <a href="{{ route('login.portal','association') }}">{{ __('بوابة الجمعية') }}</a>.</p></details>
    </section>
@elseif($mode === 'apply')
    <div class="form-page"><div class="heading"><div><h1>{{ __('طلب تسجيل مخيم') }}</h1><p>{{ __('تراجع المؤسسة الطلب، ويظهر القرار في صفحة المتابعة.') }}</p></div></div>
    <section class="panel"><form method="post" action="{{ route('apply') }}" class="form-grid">@csrf
        <h2 class="form-section">{{ __('بيانات مقدم الطلب') }}</h2>
        <x-field name="applicant_name" :label="__('اسم مقدم الطلب')" required maxlength="150"/>
        <x-field name="applicant_email" :label="__('البريد الإلكتروني')" type="email" dir="ltr" autocomplete="email" required maxlength="190"/>
        <x-field name="applicant_phone" :label="__('رقم التواصل')" type="tel" dir="ltr" required maxlength="25"/>
        <x-field name="applicant_relation" :label="__('صفة مقدم الطلب')" :options="\App\Support\Locale::relations()" required/>
        <h2 class="form-section">{{ __('المخيم والموقع') }}</h2>
        <x-field name="camp_name" :label="__('اسم المخيم')" required maxlength="180"/>
        <x-gaza-address-fields :options="$addressOptions"/>
        <x-field name="address_description" :label="__('الحي أو أقرب معلم')" required maxlength="500"/>
        <h2 class="form-section">{{ __('الأسر والسكان') }}</h2>
        <x-field name="estimated_households" :label="__('عدد الأسر التقديري')" type="number" min="0" required/>
        <x-field name="estimated_residents" :label="__('عدد السكان التقديري')" type="number" min="0" required/>
        <div class="span-all"><x-field name="description" :label="__('ملاحظات عامة')" type="textarea" maxlength="1000" :placeholder="__('اذكر معلومات عن المخيم دون تفاصيل شخصية للأسر.')"/></div>
        <label class="check span-all"><input type="checkbox" name="privacy" value="1" required @checked(old('privacy'))> {{ __('أوافق على استخدام بيانات الطلب للتواصل والمراجعة داخل المؤسسة.') }}</label>
        <button class="button">{{ __('إرسال الطلب') }} <x-icon name="arrow"/></button>
    </form></section></div>
@elseif($mode === 'track')
    <div class="narrow"><div class="heading"><div><h1>{{ __('متابعة الطلب') }}</h1><p>{{ __('أدخل رمز المتابعة الذي حصلت عليه بعد الإرسال.') }}</p></div></div>
    @if(session('tracking'))
        <div class="notice success">{{ __('تم استلام طلبك. احتفظ برمز المتابعة في مكان خاص.') }}
            <code class="tracking" id="tracking-code">{{ session('tracking') }}</code>
            <button type="button" class="button ghost small" data-copy-tracking hidden><x-icon name="copy"/> {{ __('نسخ الرمز') }}</button>
            <span role="status" id="copy-status"></span>
        </div>
    @endif
    <section class="panel"><form method="post" action="{{ route('track') }}" class="form-grid">@csrf
        <div class="span-all"><x-field name="tracking_code" :label="__('رمز المتابعة')" dir="ltr" :value="session('tracking', request()->input('tracking_code'))" placeholder="REQ-…" required maxlength="80" autocomplete="off"/></div>
        <button class="button">{{ __('عرض الحالة') }}</button>
    </form>
    @if($status)<div class="notice spaced-action" role="status">@if($status === 'missing') {{ __('لم نعثر على طلب بهذا الرمز.') }} @else {{ __('حالة الطلب') }} <x-status :value="$status"/> @endif</div>@endif
    </section></div>
@endif
@endsection
