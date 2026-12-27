<!doctype html>
<html data-scale="{{session('ui.scale',100)}}" data-contrast="{{session('ui.contrast',0)}}" data-field="{{session('ui.field',0)}}" data-saver="{{session('ui.saver',0)}}" data-idle="{{session('ui.idle',0)}}" lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" sizes="32x32" href="/brand/emblem-32.png">
    <link rel="icon" type="image/png" sizes="64x64" href="/brand/emblem-64.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/brand/emblem-180.png">
    <title>@yield('title', __('سند المخيمات')) | {{ __('سند المخيمات') }}</title>
    <link rel="manifest" href="/sanad.webmanifest">
    <meta name="theme-color" content="#0f766e">

    <script src="/field.js?v=3" defer></script>
    @if(request()->routeIs('distribution.show'))<script src="/scan.js" defer></script>@endif
    <script src="/theme.js"></script>
    <link rel="stylesheet" href="/sanad.css?v=1.3">
    <link rel="stylesheet" href="/workspace.css?v=1.7">
    <link rel="stylesheet" href="/field.css?v=2">
    <script src="/sanad.js?v=2" defer></script>
    @hasSection('office')<script src="/inbox.js?v=2" defer></script>@endif
    @if(request()->routeIs('profile'))<script src="/profile.js?v=1.5" defer></script>@endif
    @if(auth()->check() && !auth()->user()->must_change_password)
    <meta name="field-vault" content="{{ base64_encode(hash_hmac('sha256', 'field-offline-v1:'.auth()->id().':'.auth()->user()->created_at, config('app.key'), true)) }}" data-owner="{{ auth()->id() }}" data-token="{{ csrf_token() }}">
    <script src="/field-queue.js?v=1" defer></script>
    @endif
    @if(request()->routeIs('camps.show','association.camp','distribution.show','needs'))<script src="/submission.js?v=1.7" defer></script>@endif
</head>
<body class="@hasSection('office') internal @else portal @endif">
<a class="skip-content" href="#content">{{ app()->isLocale('ar') ? 'انتقل إلى المحتوى' : 'Skip to content' }}</a>
@hasSection('office')
@php
    $role = \App\Support\Access::role();
    $locked = auth()->user()->must_change_password;
    $unread = $unread ?? 0;
    $navigation = [
        ['dashboard','home',__('لوحة التحكم'),['admin','registration','representative','distribution']],
        ['urgent','alert',__('الاحتياجات العاجلة'),['admin','registration','representative']],
        ['association.workspace','camp',__('سجل المخيمات المشترك'),['admin','association_manager','association_staff']],
        ['admin.associations','users',__('إدارة الجمعيات'),['admin']],
        ['association.staff','users',__('موظفو الجمعية'),['association_manager']],
        ['applications','file',__('طلبات التسجيل'),['admin','registration']],
        ['camps','camp',__('المخيمات والأسر'),['admin','registration','representative']],
        ['campaigns','box',__('حملات المساعدات'),['admin']],
        ['distribution','truck',__('فعاليات التوزيع'),['admin','distribution']],
        ['reports','reports',__('التقارير'),['admin','registration']],
        ['complaints','chat',__('الشكاوى والتصحيحات'),['admin','registration','representative','distribution']],
        ['users','users',__('الحسابات والصلاحيات'),['admin']],
        ['audit','audit',__('سجل التدقيق'),['admin']],
        ['needs','needs',__('تنسيق الاحتياجات'),['admin','registration','representative','association_manager','association_staff']],
        ['stock','warehouse',__('المستودعات'),['representative','admin','association_manager','association_staff']],
        ['map','camp',__('مخطط المخيمات'),['admin','registration','representative']],
        ['center','bell',__('الإشعارات والدعم'),[$role]],
        ['insights','reports',__('تحليل الفترات'),['admin','registration','association_manager','association_staff','representative']],
        ['security','person',__('أمان الحساب'),[$role]],
        ['preferences','file',__('تخصيص الواجهة'),[$role]],
        ['messages','chat',__('المحادثات'),[$role]],
        ['profile','person',__('ملفي الشخصي'),[$role]],
    ];
@endphp
<aside class="sidebar" id="sidebar">
    <a class="brand" href="{{ route('dashboard') }}"><img class="sanad-emblem" src="/brand/emblem-128.png" width="44" height="44" alt=""><span><strong>{{ __('سند المخيمات') }}</strong><small>{{ __('إدارة المخيمات والمساعدات') }}</small></span></a>
    <nav aria-label="{{ __('التنقل الرئيسي') }}">
        <div class="nav-label">{{ __('مساحة العمل') }}</div>
        @php($navigation=collect($navigation)->sortByDesc(fn($entry)=>in_array($entry[0],session('ui.favorites',[]),true)))
        @foreach($navigation as [$route, $icon, $label, $roles])
            @if(!$locked && in_array($role, $roles) && !($role==='association_staff' && (($route==='stock' && !auth()->user()->stock_access) || ($route==='insights' && !auth()->user()->insights_access))))
                @php($active = request()->routeIs($route, $route.'.*') || ($route === 'camps' && request()->routeIs('households.*','assignments*')) || ($route === 'association.workspace' && request()->routeIs('association.camp')))
                <a data-page="{{$route}}" href="{{ route($route) }}" @class(['nav-link','selected'=>$active]) @if($active) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }} @if(in_array($route,session('ui.favorites',[]))) ★ @endif</a>
            @endif
        @endforeach
    </nav>
    <div class="sidebar-foot">
        @if(config('sanad.demo'))<span class="demo"><i></i> {{ __('بيئة تجريبية') }}</span>@endif
        <a href="{{ route('about') }}" class="external-link"><x-icon name="out"/> {{ __('عن سند') }}</a>
        <a href="{{ route('faq') }}" class="external-link"><x-icon name="file"/> {{ __('الأسئلة الشائعة') }}</a>
        <a href="{{ route('apply') }}" class="external-link"><x-icon name="out"/> {{ __('بوابة التسجيل') }}</a>
    </div>
</aside>
<button class="menu-backdrop" type="button" aria-label="{{ __('إغلاق القائمة') }}" tabindex="-1"></button>
<div class="shell">
    <header class="topbar">
        <button class="menu-toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="{{ __('فتح القائمة') }}"><x-icon name="menu"/></button>
        @if(!$locked && $role !== 'support')<x-workspace :role="$role" :choices="$choices" :organizations="$organizations" :current="$current" :shared="$shared"/>@else<strong>@yield('title')</strong>@endif
        <div class="account">
            <x-language-switch/>
            <x-theme-toggle/>
            @unless($locked)
                <a class="icon-button inbox" href="{{ route('messages') }}" aria-label="{{ __('المحادثات') }}" title="{{ __('المحادثات') }}"><x-icon name="chat"/><span class="counter" data-unread-count="{{ route('messages.unread') }}" @if(!$unread) hidden @endif>{{ $unread }}</span></a>
                <a class="profile-link" href="{{ route('profile') }}" aria-label="{{ __('ملفي الشخصي') }}"><x-avatar :user="auth()->user()"/><div><strong>{{ auth()->user()->full_name }}</strong><small>{{ __(auth()->user()->role->title_ar) }}</small></div></a>
            @endunless
            <form data-activity="{{ route('preferences.activity') }}" method="post" action="{{ route('logout') }}">@csrf<button class="logout" title="{{ __('تسجيل الخروج') }}" aria-label="{{ __('تسجيل الخروج') }}">{{ __('خروج') }}</button></form>
        </div>
    </header>
@else
    <header class="publicbar"><div>
        <a class="brand" href="{{ route('home') }}">
            @if(app()->isLocale('ar'))
                <img class="sanad-wordmark" src="/brand/sanad-540.webp" width="192" height="64" alt="{{ __('سند المخيمات') }}">
            @else
                <img class="sanad-emblem" src="/brand/emblem-128.png" width="44" height="44" alt="">
                <strong>{{ __('سند المخيمات') }}</strong>
            @endif
        </a>
        <nav aria-label="{{ __('البوابة العامة') }}"><a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>{{ __('عن سند') }}</a><a href="{{ route('faq') }}" @if(request()->routeIs('faq')) aria-current="page" @endif>{{ __('الأسئلة الشائعة') }}</a><a href="{{ route('apply') }}" @if(request()->routeIs('apply')) aria-current="page" @endif>{{ __('طلب تسجيل') }}</a><a href="{{ route('track') }}" @if(request()->routeIs('track')) aria-current="page" @endif>{{ __('متابعة الطلب') }}</a><a class="button ghost small" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? __('لوحة التحكم') : __('تسجيل الدخول') }}</a><x-language-switch/><x-theme-toggle/></nav>
    </div></header>
@endif
<main id="content" tabindex="-1">
    @if(session('new_device'))<a class="notice" href="{{route('security')}}">{{__('دخول من متصفح غير مألوف. راجع جلساتك.')}}</a>@endif
    <div class="notice error" data-offline role="status" hidden>{{ app()->isLocale('ar') ? 'الاتصال مقطوع. راجع حالة الحفظ عند إرسال النموذج. تُحدّث سجلات المنصة بعد تأكيد المزامنة.' : 'Offline. Check the form status after submitting. Platform records update after sync is confirmed.' }}</div>
    @if(session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="notice error" role="alert"><strong>{{ __('تحقق من البيانات المدخلة') }}</strong><ul>@foreach($errors->unique() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer class="footer">{{ __('سند المخيمات') }} <span>·</span> {{ __('إدارة المخيمات والمساعدات') }}</footer>
@hasSection('office')
</div>
@endif
@hasSection('office')
@if(!$locked)
<dialog data-tour @if(session('show_tour')) data-start @endif><form method="dialog"><h2>{{__('مرحبًا بك في سند')}}</h2><p data-step></p><div class="actions"><button type="button" data-next class="button">{{__('التالي')}}</button><button class="button ghost">{{__('إغلاق')}}</button></div></form></dialog>
@endif
@endif
<x-guide/>
</body>
</html>
