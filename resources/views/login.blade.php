@extends('layout')
@section('title', isset($portal) ? $portal->label() : __('تسجيل الدخول'))
@section('content')
<section class="login-shell" aria-labelledby="login-heading">
    <header class="login-intro">
        <img class="sanad-path" src="/brand/path-480.webp" srcset="/brand/path-480.webp 480w, /brand/path-900.webp 900w"
             sizes="(max-width: 700px) 100vw, 410px" width="1122" height="1402" alt="">
        <div class="login-intro-content">
            <h1 id="login-heading">{{ __('تسجيل الدخول') }}</h1>
            <p>{{ isset($portal) ? $portal->description() : __('اختر بوابة العمل المناسبة لحسابك.') }}</p>
        </div>
    </header>

    <div class="login-content">
        @isset($portal)
            <a class="login-back" href="{{ route('login') }}"><span aria-hidden="true">→</span> {{ __('جميع بوابات الدخول') }}</a>
            <h2 class="login-title">{{ $portal->label() }}</h2>
            <form method="post" action="{{ route('login.portal', $portal->value) }}" class="login-form">
                @csrf
                <x-field name="email" :label="__('البريد الإلكتروني')" type="email" dir="ltr" required maxlength="190" autocomplete="username"/>
                <x-field name="password" :label="__('كلمة المرور')" type="password" dir="ltr" required maxlength="255" autocomplete="current-password"/>
                <x-field name="otp" :label="__('رمز المصادقة أو الاسترداد عند تفعيلها')" dir="ltr" maxlength="24" autocomplete="one-time-code" :restore="false"/>
                <button class="button login-submit">{{ __('تسجيل الدخول') }} <span aria-hidden="true">←</span></button>
            </form>
        @else
            <h2 class="login-title">{{ __('بوابات الدخول') }}</h2>
            <nav class="login-portals" aria-label="{{ __('بوابات تسجيل الدخول') }}">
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
            <span>{{ __('جمعيتك غير مسجّلة؟') }}</span>
            <a href="{{ route('associations.apply') }}">{{ __('تسجيل جمعية جديدة') }} <span aria-hidden="true">←</span></a>
        </div>
    </div>
</section>
@endsection
