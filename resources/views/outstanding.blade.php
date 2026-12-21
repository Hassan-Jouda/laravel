@extends('layout')
@section('office','1')
@section('title',__('الأسر التي لم تستلم'))
@section('content')
<div class="heading"><div>
    <a href="{{ route('reports', $filters) }}">{{ __('العودة إلى تقرير التغطية') }}</a>
    <h1>{{ __('الأسر التي لم تستلم') }}</h1>
    <p>{{ $campaign?->title ?? __('كل الحملات') }} · {{ $camp?->name ?? $area?->name ?? __('كل المناطق') }}</p>
</div></div>
<section class="panel">
    <div class="section-title">
        <div><h2>{{ number_format($items->total()) }} {{ __('أسرة') }}</h2>
            <p>{{ $campaign ? __('أسر مدرجة في الحملة دون إيصال مؤكّد فيها. راجع حالة التحقق قبل أي تسليم.') : __('أسر متحقق منها دون إيصال مؤكّد في أي حملة.') }}</p>
        </div>
        @if($camp && $role === 'admin' && $campaign)
            <a class="button ghost" href="{{ route('distribution', ['camp_id'=>$camp->id, 'campaign_id'=>$campaign->id]) }}">{{ __('فعاليات التوزيع') }} <x-icon name="arrow"/></a>
        @endif
    </div>
    @php($scope = $filters + ['camp_id'=>$camp?->id])
    <form method="get" class="filters">
        @foreach($scope as $name => $value)
            @if($value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
        @endforeach
        <x-field name="code" :label="__('بحث برمز الأسرة')" dir="ltr" maxlength="40" placeholder="HH-…" :value="request('code')" :restore="false"/>
        <button class="button">{{ __('بحث') }}</button>
        @if(request()->filled('code'))<a class="button ghost" href="{{ route('reports.outstanding', $scope) }}">{{ __('مسح البحث') }}</a>@endif
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('رمز الأسرة') }}</th><th>{{ __('المخيم') }}</th><th>{{ __('حالة التحقق') }}</th><th>{{ __('السجل') }}</th></tr></thead>
        <tbody>
        @forelse($items as $item)
            <tr><td><code>{{ $item->household_code }}</code></td><td>{{ $item->camp->name }}</td>
                <td><x-status :value="$item->verification_status"/></td>
                <td><a href="{{ route('households.show', $item) }}">{{ __('فتح ملف الأسرة') }} ←</a></td></tr>
        @empty
            <tr><td colspan="4" class="empty">{{ __('لا توجد أسر مطابقة ضمن هذا النطاق.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pager :items="$items"/>
</section>
@endsection
