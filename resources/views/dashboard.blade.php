@extends('layout')
@section('office','1')
@section('title',__('لوحة التحكم'))
@section('content')
<section class="heading dashboard-heading">
    <div><h1>{{ __('لوحة التحكم') }}</h1><p>{{ match($role) { 'representative'=>__('تابع بيانات مخيماتك والأسر المسجلة فيها.'), 'distribution'=>__('تابع الفعاليات المسندة إليك وسجّل استلام المساعدات.'), default=>__('تابع تسجيل المخيمات والأسر وتغطية المساعدات من مكان واحد.') } }}</p></div>
    <span class="muted"><bdi>{{ now('Asia/Gaza')->format('Y/m/d') }}</bdi> · {{ __('توقيت غزة') }}</span>
</section>
@if($role === 'representative')
<nav class="actions panel" aria-label="{{ __('مهام المندوب') }}">
<a class="button" href="{{ $items->count() === 1 ? route('camps.show', [$items->first(), 'add'=>'household']).'#add-household' : route('camps') }}">{{ __('إضافة أسرة') }}</a>
<a class="button ghost" href="{{ route('needs',['add'=>'need']) }}#new-need">{{ __('تسجيل احتياج') }}</a>
<a class="button ghost" href="{{ route('stock') }}#movements">{{ __('مراجعة وارد المخيم') }}</a>
</nav>
@elseif($role === 'distribution')
<nav class="actions panel" aria-label="{{ __('مهام التوزيع') }}">
<a class="button" href="{{ route('distribution') }}">{{ __('فعاليات التوزيع') }}</a>
@foreach($activeEvents as $task)
@if($task->status === 'ongoing' || substr((string)$task->event_date,0,10) === now('Asia/Gaza')->toDateString())
<a class="button ghost" href="{{ route('distribution.show',$task) }}#scan">@if(substr((string)$task->event_date,0,10) === now('Asia/Gaza')->toDateString()){{ __('فعالية اليوم') }} · @endif{{ __('مسح رمز الأسرة') }} · {{ $task->allocation->camp->name }} · {{ $task->allocation->campaign->title }}</a>
@endif
@endforeach
</nav>
@endif
<div class="stats">
    @foreach($stats as $stat)
    @php([$label,$value,$icon,$color] = $stat)
    <div @class(['stat','critical'=>$color==='rose' && $value])>
        @if(isset($stat[4]))<a class="stat-link" aria-label="{{ $label }} ({{ $value }})" href="{{ $stat[4] }}"></a>@endif
        <div class="stat-top"><span>{{ $label }}</span><span class="tile {{ $color }}"><x-icon :name="$icon"/></span></div>
        <strong>{{ number_format($value) }}</strong>
    </div>
    @endforeach
</div>
@if($context)
    <nav class="dashboard-links" aria-label="{{ __('متابعة العمل') }}">
        @foreach($context as [$label, $value, $url])
            <a href="{{ $url }}">{{ $label }} <b>{{ number_format($value) }}</b> <x-icon name="arrow"/></a>
        @endforeach
    </nav>
@endif
@if($summary)
    <div class="section-title">
        <h2>{{ __('تغطية الأسر المتحقق منها في كل الحملات') }}</h2>
        <a class="button ghost small" href="{{ route('reports') }}">{{ __('تفاصيل التغطية') }} <x-icon name="arrow"/></a>
    </div>
    <x-coverage-summary :summary="$summary"/>
@endif
@if($role === 'distribution')
    <section class="panel">
        <div class="section-title"><div><h2>{{ __('فعالياتي الجارية والمجدولة') }}</h2><p>{{ __('افتح الفعالية للاطلاع على قائمة التسليم والإيصالات.') }}</p></div><a class="button ghost" href="{{ route('distribution') }}">{{ __('كل الفعاليات') }} <x-icon name="arrow"/></a></div>
        @forelse($activeEvents as $event)
            <a class="activity" href="{{ route('distribution.show', $event) }}">
                <span class="tile teal"><x-icon name="box"/></span>
                <span class="grow"><strong>{{ $event->allocation->campaign->title }}</strong><small>{{ $event->allocation->camp->name }} · <bdi>{{ $event->event_date }}</bdi></small>
                @if($event->records_count)
                    <small>{{ __('استلمت') }} {{ $event->delivered_count }} {{ __('من') }} {{ $event->records_count }} {{ __('أسر') }}</small>
                    <progress value="{{ $event->delivered_count }}" max="{{ $event->records_count }}" aria-label="{{ __('تقدّم التسليم') }}"></progress>
                @endif
                </span>
                <x-status :value="$event->status"/><x-icon name="arrow"/>
            </a>
        @empty<p class="empty">{{ __('لا توجد فعاليات جارية أو مجدولة مسندة إليك.') }}</p>@endforelse
    </section>
@else
<div @class(['duo'=>in_array($role,['admin','registration'])])>
    <section class="panel">
        <div class="section-title"><h2>{{ $role === 'representative' ? __('المخيمات المكلّف بها') : __('أحدث المخيمات المعتمدة') }}</h2><a class="button ghost small" href="{{ route('camps') }}">{{ __('عرض المخيمات') }} <x-icon name="arrow"/></a></div>
        <div class="table-wrap"><table><thead><tr><th>{{ __('المخيم') }}</th><th>{{ __('المنطقة') }}</th><th>{{ __('الأسر') }}</th><th>{{ __('بحاجة للتحقق') }}</th><th>{{ __('الحالة') }}</th></tr></thead><tbody>
        @forelse($items as $item)
            <tr><td><a href="{{ route('camps.show',$item) }}">{{ $item->name }}</a><br><small class="code">{{ $item->camp_code }}</small> @if($role === 'representative' && $item->status === 'active')<a class="button small" href="{{ route('camps.show', [$item, 'add' => 'household']) }}#add-household">{{ __('إضافة أسرة') }}</a>@endif</td>
                <td>{{ \App\Support\Locale::place($item->area->name) }}</td><td>{{ $item->households_count }}</td>
                <td>@if($item->pending_count)
                    <a class="follow-link" href="{{ route('camps.show', [$item,'verification'=>'pending']) }}">{{ $item->pending_count }} <x-icon name="arrow"/></a>
                @else 0 @endif</td>
                <td><x-status :value="$item->status"/></td></tr>
        @empty<tr><td colspan="5" class="empty">{{ __('لا توجد مخيمات لعرضها.') }}</td></tr>@endforelse
        </tbody></table></div>
    </section>
    @if(in_array($role,['admin','registration']))
    <section class="panel">
        <div class="section-title"><h2>{{ __('أحدث الطلبات') }}</h2><a class="button ghost small" href="{{ route('applications') }}">{{ __('كل الطلبات') }} <x-icon name="arrow"/></a></div>
        @forelse($applications as $application)
            <a class="activity" href="{{ route('applications.show',$application) }}"><span class="tile blue"><x-icon name="file"/></span><span class="grow"><strong>{{ $application->camp_name }}</strong><small>{{ $application->created_at->format('Y/m/d') }}</small></span><x-status :value="$application->status"/></a>
        @empty<p class="empty">{{ __('لا توجد طلبات بعد.') }}</p>@endforelse
    </section>
    @endif
</div>
@endif
@endsection
