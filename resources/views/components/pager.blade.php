@props(['items'])
@if($items->hasPages())
<nav class="pager" aria-label="{{ __('الصفحات') }}">
    @if($items->previousPageUrl())<a class="button ghost small" href="{{ $items->previousPageUrl() }}">{{ __('السابق') }}</a>@endif
    <span>{{ __('الصفحة') }} {{ $items->currentPage() }} {{ __('من') }} {{ $items->lastPage() }}</span>
    @if($items->nextPageUrl())<a class="button ghost small" href="{{ $items->nextPageUrl() }}">{{ __('التالي') }}</a>@endif
</nav>
@endif
