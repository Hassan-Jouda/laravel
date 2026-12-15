<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'سند المخيمات') | سند المخيمات</title>
    <link rel="stylesheet" href="/sanad.css">
    <script src="/sanad.js" defer></script>
</head>
<body class="@hasSection('office') internal @else portal @endif">
@hasSection('office')
@php
    $role = \App\Support\Access::role();
    $navigation = [
        ['dashboard','home','لوحة التحكم',['admin','registration','representative','distribution']],
        ['association.workspace','camp','سجل المخيمات المشترك',['admin','association_manager','association_staff']],
        ['admin.associations','users','إدارة الجمعيات',['admin']],
        ['association.staff','users','موظفو الجمعية',['association_manager']],
        ['association.password','users','كلمة المرور',['association_manager','association_staff']],
        ['applications','file','طلبات التسجيل',['admin','registration']],
        ['camps','camp','المخيمات والأسر',['admin','registration','representative']],
        ['campaigns','box','حملات المساعدات',['admin']],
        ['distribution','truck','فعاليات التوزيع',['admin','distribution']],
        ['reports','reports','التقارير',['admin','registration']],
        ['complaints','chat','الشكاوى والتصحيحات',['admin','registration','representative','distribution']],
        ['users','users','الحسابات والصلاحيات',['admin']],
        ['audit','audit','سجل التدقيق',['admin']],
    ];
@endphp
<aside class="sidebar" id="sidebar">
    <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">س</span><span><strong>سند المخيمات</strong><small>إدارة المخيمات والمساعدات</small></span></a>
    <nav aria-label="التنقل الرئيسي">
        <div class="nav-label">مساحة العمل</div>
        @foreach($navigation as [$route, $icon, $label, $roles])
            @if(in_array($role, $roles))
                @php($active = request()->routeIs($route, $route.'.*') || ($route === 'camps' && request()->routeIs('households.*','assignments*')))
                <a href="{{ route($route) }}" @class(['nav-link','selected'=>$active]) @if($active) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}</a>
            @endif
        @endforeach
    </nav>
    <div class="sidebar-foot">
        @if(config('sanad.demo'))<span class="demo"><i></i> بيئة تجريبية</span>@endif
        <a href="{{ route('apply') }}" class="external-link"><x-icon name="out"/> بوابة التسجيل</a>
    </div>
</aside>
<div class="shell">
    <header class="topbar">
        <div class="top-context"><button class="menu-toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="فتح القائمة"><x-icon name="menu"/></button><span>نظام سند المخيمات</span><span class="slash">/</span><strong>@yield('title')</strong></div>
        <div class="account"><span class="avatar">{{ mb_substr(auth()->user()->full_name, 0, 1) }}</span><div><strong>{{ auth()->user()->full_name }}</strong><small>{{ auth()->user()->role->title_ar }}</small></div>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="logout" title="تسجيل الخروج" aria-label="تسجيل الخروج">خروج</button></form>
        </div>
    </header>
@else
    <header class="publicbar"><div>
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">س</span><span><strong>سند المخيمات</strong><small>إدارة المخيمات والمساعدات</small></span></a>
        <nav aria-label="البوابة العامة"><a href="{{ route('apply') }}">طلب تسجيل</a><a href="{{ route('track') }}">متابعة الطلب</a><a class="button ghost small" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'لوحة التحكم' : 'تسجيل الدخول' }}</a></nav>
    </div></header>
@endif
<main id="content">
    @if(session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="notice error" role="alert"><strong>تحقق من البيانات المدخلة</strong><ul>@foreach($errors->unique() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer class="footer">سند المخيمات <span>·</span> إدارة المخيمات والمساعدات</footer>
@hasSection('office')
</div>
@endif
</body>
</html>
