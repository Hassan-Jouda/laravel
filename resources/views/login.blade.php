@extends('layout')
@section('title', isset($portal) ? $portal->label() : 'تسجيل الدخول')
@section('content')
<section class="login-shell" aria-labelledby="login-heading">
    <header class="login-intro">
        <div class="login-intro-content">
            <span class="brand-mark" aria-hidden="true">س</span>
            <h1 id="login-heading">تسجيل الدخول</h1>
            <p>{{ isset($portal) ? $portal->description() : 'اختر بوابة العمل المناسبة لحسابك.' }}</p>
        </div>
    </header>

    <div class="login-content">
        @isset($portal)
            <a class="login-back" href="{{ route('login') }}"><span aria-hidden="true">→</span> جميع بوابات الدخول</a>
            <h2 class="login-title">{{ $portal->label() }}</h2>
            <form method="post" action="{{ route('login.portal', $portal->value) }}" class="login-form">
                @csrf
                <x-field name="email" label="البريد الإلكتروني" type="email" dir="ltr" required maxlength="190" autocomplete="username"/>
                <x-field name="password" label="كلمة المرور" type="password" dir="ltr" required maxlength="255" autocomplete="current-password"/>
                <button class="button login-submit">تسجيل الدخول <span aria-hidden="true">←</span></button>
            </form>
        @else
            <h2 class="login-title">بوابات الدخول</h2>
            <nav class="login-portals" aria-label="بوابات تسجيل الدخول">
                @foreach(\App\Support\LoginPortal::cases() as $option)
                    <a class="login-portal" href="{{ route('login.portal', $option->value) }}">
                        <span class="login-portal-icon {{ $option->value === 'association' ? 'login-icon-association' : 'login-icon-camp' }}"
                            aria-hidden="true"></span>
                        <span class="login-portal-copy">
                            <strong>{{ $option->label() }}</strong>
                            <span>{{ $option->description() }}</span>
                        </span>
                        <span class="login-portal-arrow" aria-hidden="true">←</span>
                    </a>
                @endforeach
            </nav>
        @endisset

        <div class="login-registration">
            <span>جمعيتك غير مسجّلة؟</span>
            <a href="{{ route('associations.apply') }}">تسجيل جمعية جديدة <span aria-hidden="true">←</span></a>
        </div>
    </div>
</section>
@endsection
