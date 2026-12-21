@php
    $en = app()->isLocale('en');
    $guideRole = \App\Support\Access::role();
    $pages = ['faq', 'apply', 'track', 'about'];
    if (!$guideRole) {
        $pages = [...$pages, 'login', 'associations.apply'];
    } elseif (!auth()->user()->must_change_password) {
        $pages = [...$pages, 'messages', 'profile','center','preferences','security'];
        if (in_array($guideRole, ['admin','registration','representative'])) $pages = [...$pages, 'camps', 'urgent'];
        if (in_array($guideRole, ['admin','registration'])) $pages[] = 'reports';
        if (in_array($guideRole,['admin','registration','representative'])) $pages[]='map';
        if (in_array($guideRole,['admin','registration','representative','association_manager','association_staff'])) {
            $pages[]='needs';
            if ($guideRole !== 'association_staff' || auth()->user()->insights_access) $pages[]='insights';
        }
        if (in_array($guideRole,['admin','association_manager']) || ($guideRole==='association_staff' && auth()->user()->stock_access)) $pages[]='stock';
        if (in_array($guideRole, ['admin','distribution'])) $pages[] = 'distribution';
        if (in_array($guideRole, ['admin','registration','distribution','representative'])) $pages[] = 'complaints';
        if (in_array($guideRole, ['admin','association_manager','association_staff'])) $pages[] = 'association.workspace';
        if ($guideRole === 'admin') $pages[] = 'campaigns';
        if ($guideRole === 'association_manager') $pages[] = 'association.staff';
    }
    $links = collect($pages)->mapWithKeys(fn($page) => [$page => route($page)]);
    if (!$guideRole) $links['login.portal'] = route('login.portal','representative');
@endphp
<div class="sanad-help" data-help data-context="{{request()->route()?->getName()}}" data-links="{{ json_encode($links) }}">
    <button class="button help-launch" type="button" aria-expanded="false" aria-controls="help-window">
        <x-icon name="chat"/> {{ $en ? 'Ask Sanad' : 'اسأل سند' }}
    </button>
    <section class="help-window" id="help-window" aria-labelledby="help-title" hidden>
        <div class="help-header">
            <h2 id="help-title">{{ $en ? 'Sanad assistant' : 'مساعد سند' }}</h2>
            <button class="button ghost small" type="button" data-clear>{{ $en ? 'Clear' : 'مسح' }}</button>
            <button class="icon-button" type="button" data-close aria-label="{{ $en ? 'Close' : 'إغلاق' }}">×</button>
        </div>
        <div class="help-body" tabindex="0">
            <p class="help-intro">{{ $en ? 'Ask how to use Sanad. I only use the site guide, and cannot view your records. Do not enter personal details.' : 'اسألني كيف تستخدم المنصة. أجيب من دليل سند فقط ولا أستطيع الاطلاع على سجلاتك. لا تكتب بيانات شخصية.' }}</p>
            <div role="log" aria-live="polite" data-replies></div>
            <div class="help-suggestions" data-suggestions></div>
        </div>
        <form class="help-form" autocomplete="off">
            <input dir="auto" maxlength="220" aria-label="{{ $en ? 'Your question' : 'سؤالك' }}" placeholder="{{ $en ? 'How do I track an application?' : 'كيف أتابع طلبي؟' }}" required>
            <button class="button">{{ __('إرسال') }}</button>
        </form>
        <div class="help-footer">
            <button type="button" class="button small ghost" hidden data-voice>{{ $en ? 'On-device dictation' : 'إملاء محلي' }}</button>
            @if(isset($links['center']) && !in_array($guideRole,['admin','support']))<a href="{{ $links['center'] }}#ticket">{{ __('فتح تذكرة') }}</a>@endif
            <a href="{{ route('faq') }}">{{ __('الأسئلة الشائعة') }}</a>
            @if(isset($links['messages']))<a href="{{ $links['messages'] }}">{{ __('الدعم الفني') }}</a>@endif
        </div>
    </section>
</div>
