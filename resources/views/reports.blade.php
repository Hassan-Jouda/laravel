@extends('layout')
@section('office','1')
@section('title',__('تقارير التغطية'))
@section('content')
<div class="heading">
    <div><h1>{{ __('تقارير التغطية') }}</h1><p>{{ __('تغطي الأرقام جميع المخيمات المطابقة لاختياراتك في كل الصفحات.') }}</p></div>
</div>
<section class="panel report-filters">
    <form method="get" class="filters">
        <x-field name="area_id" :label="__('المنطقة')" :value="request('area_id')" :options="$areas" :placeholder="__('كل المناطق')" :restore="false"/>
        <x-field name="campaign_id" :label="__('الحملة')" :value="request('campaign_id')" :options="$campaigns" :placeholder="__('كل الحملات')" :restore="false"/>
        <button class="button">{{ __('تطبيق') }}</button>
        <a class="button ghost" href="{{ route('reports') }}">{{ __('مسح الفلاتر') }}</a>
        @unless($exports)<button class="button ghost" name="format" value="csv"><x-icon name="download"/> {{ __('تنزيل CSV') }}</button>@endunless
    </form>
    @if($exports)
        @php($arabic = app()->isLocale('ar'))
        <form method="post" action="{{ route('exports.store') }}" class="actions spaced-action">
            @csrf
            @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <button class="button ghost">{{ $arabic ? 'تجهيز CSV للنتائج المعروضة' : 'Prepare CSV for applied filters' }}</button>
            <a class="button ghost" href="{{ route('reports', $filters) }}">{{ $arabic ? 'تحديث حالة الملفات' : 'Refresh files' }}</a>
        </form>
        @foreach($exports as $export)
            <div class="actions">
                <span>{{ $areas[$export->area_id] ?? __('كل المناطق') }} · {{ $campaigns[$export->campaign_id] ?? __('كل الحملات') }}</span>
                @if($export->state === 'ready')
                    <a class="button small" href="{{ route('exports.download',$export->id) }}">{{ __('تنزيل CSV') }}</a>
                @elseif($export->state === 'failed')
                    <span role="alert">{{ $arabic ? 'تعذّر التجهيز. أعد تقديم الطلب.' : 'Preparation failed. Request another file.' }}</span>
                @else
                    <span>{{ $arabic ? 'قيد التجهيز' : 'Preparing' }}</span>
                @endif
                <small>{{ $arabic ? 'ينتهي بتوقيت غزة' : 'Expires in Gaza time' }} <bdi>{{ \Carbon\Carbon::parse($export->expires_at)->tz('Asia/Gaza')->format('Y-m-d H:i') }}</bdi></small>
            </div>
        @endforeach
    @endif
    <p class="muted">{{ $campaign ? __('تشمل التغطية كل أسرة مدرجة في قوائم الحملة مرة واحدة، حتى لو تغيّرت حالة التحقق بعد إدراجها.') : __('تشمل التغطية الأسر المتحقق منها حاليًا. تُعدّ الأسرة مستلمة إذا كان لديها إيصال مؤكّد في أي حملة.') }}</p>
</section>
<x-coverage-summary :summary="$summary" :filters="$filters"/>
<section class="panel">
    <div class="section-title">
        <div><h2>{{ __('التغطية حسب المخيم') }}</h2><p>{{ __('تظهر أولًا المخيمات التي تضم أكبر عدد من الأسر التي لم تستلم.') }}</p></div>
        <span class="muted">{{ number_format($items->total()) }} {{ __('مخيم') }}</span>
    </div>
    <div class="table-wrap"><table class="coverage-table">
        <thead><tr><th>{{ __('المخيم') }}</th><th>{{ __('التغطية') }}</th><th>{{ __('مؤهلة') }}</th><th>{{ __('استلمت') }}</th><th>{{ __('لم تستلم') }}</th><th>{{ __('أسر مسجلة') }}</th><th>{{ __('أفراد مسجلون') }}</th><th>{{ __('أسر تقديرية') }}</th><th>{{ __('أفراد تقديريون') }}</th></tr></thead>
        <tbody>
        @forelse($items as $item)
            @php($coverage = \App\Support\CoverageReport::percentage($item->received, $item->eligible))
            <tr>
                <td><a href="{{ route('camps.show', $item) }}">{{ $item->name }}</a><br><code>{{ $item->camp_code }}</code></td>
                <td>
                    @if($coverage !== null)
                        <bdi>{{ $coverage }}%</bdi>
                        <progress aria-label="{{ __('تغطية') }} {{ $item->name }}" value="{{ $item->received }}" max="{{ $item->eligible }}"></progress>
                    @else — @endif
                </td>
                <td>{{ $item->eligible }}</td><td>{{ $item->received }}</td>
                <td>
                    @if($item->outstanding)
                        <a class="follow-link" href="{{ route('reports.outstanding', $filters + ['camp_id'=>$item->id]) }}" aria-label="{{ __('عرض الأسر التي لم تستلم في') }} {{ $item->name }}">{{ $item->outstanding }} <x-icon name="arrow"/></a>
                    @else 0 @endif
                </td>
                <td>{{ $item->households_count }}</td><td>{{ $item->people_count }}</td>
                <td>{{ $item->estimated_households }}</td><td>{{ $item->estimated_residents }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="empty">{{ __('لا توجد مخيمات مطابقة.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pager :items="$items"/>
</section>
@endsection
