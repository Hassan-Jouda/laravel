@php($language = app()->isLocale('ar') ? 'en' : 'ar')
<form action="{{ route('language', $language) }}" method="post" class="language-switch">
    @csrf
    <button class="button ghost small" lang="{{ $language }}" title="{{ $language === 'en' ? 'Switch to English' : 'التبديل إلى العربية' }}">{{ $language === 'en' ? 'English' : 'العربية' }}</button>
</form>
