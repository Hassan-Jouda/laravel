@props(['summary', 'filters' => []])
<section class="panel coverage-summary" aria-label="{{ __('ملخص التغطية') }}">
    <div class="coverage-meter">
        <div><strong>{{ __('نسبة التغطية') }}</strong><bdi>{{ $summary->coverage === null ? '—' : $summary->coverage.'%' }}</bdi></div>
        @if($summary->eligible)
            <progress aria-label="{{ __('الأسر المستلمة من إجمالي المؤهلة') }}" value="{{ $summary->received }}" max="{{ $summary->eligible }}"></progress>
        @else
            <small>{{ __('لا توجد أسر مؤهلة ضمن هذا النطاق.') }}</small>
        @endif
    </div>
    <div><span>{{ __('أسر مؤهلة') }}</span><strong>{{ number_format($summary->eligible) }}</strong></div>
    <div><span>{{ __('استلمت') }}</span><strong>{{ number_format($summary->received) }}</strong></div>
    <div class="remaining"><span>{{ __('لم تستلم') }}</span><strong>{{ number_format($summary->outstanding) }}</strong></div>
    @if($summary->outstanding)
        <a class="button" href="{{ route('reports.outstanding', $filters) }}">{{ __('متابعة الأسر') }} <x-icon name="arrow"/></a>
    @endif
</section>
