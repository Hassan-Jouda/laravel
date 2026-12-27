@props(['items'])
@if($items->hasPages())
<nav class="pager" aria-label="{{ __('الصفحات') }}">
    @if($items->previousPageUrl())<a class="button ghost small" href="{{ $items->previousPageUrl() }}">{{ __('السابق') }}</a>@endif
    @if($items->lastPage() > 2)
        @php($pages = collect([1, $items->currentPage()-1, $items->currentPage(), $items->currentPage()+1, $items->lastPage()])->filter(fn($n) => $n >= 1 && $n <= $items->lastPage())->unique()->sort()->values())
        <div class="page-numbers">
            @foreach($pages as $index => $page)
                @if($index && $page > $pages[$index-1] + 1)<span aria-hidden="true">…</span>@endif
                <a href="{{ $items->url($page) }}" aria-label="{{ __('الصفحة') }} {{ $page }}" @if($page === $items->currentPage()) aria-current="page" @endif>{{ $page }}</a>
            @endforeach
        </div>
    @endif
    <span>{{ __('الصفحة') }} {{ $items->currentPage() }} {{ __('من') }} {{ $items->lastPage() }}</span>
    @if($items->nextPageUrl())<a class="button ghost small" href="{{ $items->nextPageUrl() }}">{{ __('التالي') }}</a>@endif
</nav>
@endif
