@props(['items'])
@if($items->hasPages())
<nav class="pager" aria-label="الصفحات">
    @if($items->previousPageUrl())<a class="button ghost small" href="{{ $items->previousPageUrl() }}">السابق</a>@endif
    <span>الصفحة {{ $items->currentPage() }} من {{ $items->lastPage() }}</span>
    @if($items->nextPageUrl())<a class="button ghost small" href="{{ $items->nextPageUrl() }}">التالي</a>@endif
</nav>
@endif
