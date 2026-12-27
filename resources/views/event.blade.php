@extends('layout')
@section('office','1')
@section('title',__('قائمة التوزيع'))
@section('content')
<div class="heading"><div><a href="{{ route('distribution') }}">{{ __('فعاليات التوزيع') }}</a><h1>{{ $allocation->campaign->title }}</h1><p>{{ $allocation->camp->name }} · {{ $event->event_date }}</p></div><x-status :value="$event->status"/></div>
<section class="panel" id="scan"><form class="filters" data-scan method="post" action="{{route('records.scan',$event)}}">@csrf
<x-field name="card" :label="__('رمز بطاقة الأسرة')" dir="ltr" maxlength="32" minlength="32" :restore="false" autocomplete="off" required/>
<button class="button">{{__('عرض السجل')}}</button><button class="button ghost" data-camera type="button">{{__('مسح بالكاميرا')}}</button>
<video playsinline muted hidden></video><small role="status"></small></form></section>
@if($total)
<section class="panel">
    <div class="section-title"><h2>{{ __('تقدّم التسليم في الفعالية') }}</h2><strong>{{ $progress }}%</strong></div>
    <progress max="{{ $total }}" value="{{ $delivered }}" aria-label="{{ __('تقدّم التسليم') }}"></progress>
    <div class="delivery-summary">
        <span>{{ __('إجمالي الأسر') }} <strong>{{ $total }}</strong></span>
        <span>{{ __('استلمت') }} <strong>{{ $delivered }}</strong></span>
        <span>{{ __('بانتظار الاستلام') }} <strong>{{ $counts->get('not_received', 0) }}</strong></span>
        <span>{{ __('إيصالات ملغاة') }} <strong>{{ $counts->get('cancelled', 0) }}</strong></span>
    </div>
</section>
@endif
<section class="panel"><div class="info-grid"><div><small>{{ __('وحدات لكل أسرة') }}</small>{{ $allocation->units_per_household }} {{ $allocation->campaign->aidType->unit }}</div><div><small>{{ __('وحدات متبقية من تخصيص المخيم') }}</small>{{ $allocation->planned_units - $used }}</div></div>
@if($role==='admin' && in_array($event->status,['scheduled','ongoing']))
<form class="filters spaced-action" method="post" action="{{ route('events.state',$event) }}">@csrf
@if($event->status==='scheduled')
<h3 class="form-section">{{ __('تحديد الأسر المستحقة') }}</h3>
<div class="span-all"><x-field name="eligible_codes" :label="__('رموز الأسر المؤهلة (اختياري)')" type="textarea" maxlength="16000" :placeholder="__('افصل الرموز بمسافة أو سطر. اترك الحقل فارغًا لإدراج كل الأسر المتحقق منها.')"/></div>
<label class="check"><input type="checkbox" name="confirmed" value="1"> {{ __('راجعت معايير الحملة وأعتمد قائمة الأسر لهذه الفعالية.') }}</label>
<button class="button" name="status" value="ongoing">{{ __('فتح الفعالية') }}</button><button class="button ghost" name="status" value="cancelled">{{ __('إلغاء الفعالية') }}</button>
@else
<button class="button ghost" name="status" value="completed">{{ __('إنهاء الفعالية') }}</button>
@endif
</form>
@endif</section>
<section class="panel"><div class="section-title"><h2>{{ __('الأسر في قائمة الاستلام') }}</h2><a class="button ghost small" href="{{ route('distribution.show',[$event,'status'=>'not_received']) }}">{{ __('بانتظار الاستلام (') }}{{ $counts->get('not_received',0) }})</a></div>
<form class="filters" method="get"><x-field name="code" :label="__('بحث برمز الأسرة')" dir="ltr" maxlength="40" placeholder="HH-…" :value="request()->string('code')->toString()" :restore="false"/><x-field name="status" :label="__('الاستلام')" :options="['delivered'=>__('تم التسليم'),'not_received'=>__('لم يستلم'),'cancelled'=>__('ملغى')]" :value="request('status')" :placeholder="__('كل الحالات')"/><button class="button ghost">{{ __('تصفية') }}</button><a class="button ghost" href="{{ route('distribution.show',$event) }}">{{ __('مسح الفلاتر') }}</a></form>
<div class="table-wrap"><table><thead><tr><th>{{ __('رمز الأسرة') }}</th><th>{{ __('الاسم المرجعي') }}</th><th>{{ __('الوحدات') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الإيصال أو الإجراء') }}</th></tr></thead><tbody>
@forelse($items as $record)
<tr><td><code>{{ $record->household?->household_code ?? '—' }}</code></td><td>{{ $record->household?->reference_name ?? '—' }}</td><td>{{ $record->status==='not_received' ? $allocation->units_per_household : $record->units_received }}</td><td>@if($record->status==='not_received' && $record->units_received)<span class="status amber">{{__('جزئي')}} {{$record->units_received}} / {{$allocation->units_per_household}}</span>@else<x-status :value="$record->status"/>@endif
@if($record->appointment)<bdi>{{$record->appointment}}</bdi>@endif
@if($record->absence) {{__('field.'.$record->absence)}} @endif</td><td>
@if($record->status === 'delivered')
<a href="{{ route('records.receipt',[$event,$record]) }}">{{ __('عرض الإيصال') }}</a><br>
@endif
@if($record->status !== 'not_received')<code>{{ $record->receipt_reference }}</code>@endif
@if($record->status==='not_received' && $role==='distribution' && $event->status==='ongoing')
<details><summary>{{__('الموعد وسبب عدم الاستلام')}}</summary><form method="post" action="{{route('records.plan',[$event,$record])}}">@csrf
<x-field name="appointment" type="time" :label="__('الموعد')" :value="$record->appointment" :restore="false"/>
<x-field name="absence" :label="__('سبب عدم الاستلام')" :value="$record->absence" :restore="false" :options="['absent'=>__('غياب'),'postponed'=>__('تأجيل'),'declined'=>__('رفض'),'other'=>__('أخرى')]"/><button class="button ghost">{{__('حفظ')}}</button></form></details>
<p>{{__('استلمت')}} {{ $record->units_received }} · {{__('المتبقي')}} {{ $allocation->units_per_household - $record->units_received }}</p>
@if($allocation->units_per_household-$record->units_received>1)
<details><summary>{{__('تسليم جزئي')}}</summary><form data-receipt method="post" action="{{route('records.deliver',[$event,$record])}}">@csrf<x-operation/><input type="hidden" name="expected" value="{{$record->units_received}}"><x-field type="number" name="units" :label="__('وحدات الآن')" min="1" :max="$allocation->units_per_household-$record->units_received-1" required/><button class="button">{{__('تأكيد التسليم الجزئي')}}</button></form></details>
@endif
<form data-receipt method="post" action="{{ route('records.deliver',[$event,$record]) }}">@csrf<x-operation/><input type="hidden" name="expected" value="{{$record->units_received}}"><input type="hidden" name="units" value="{{$allocation->units_per_household-$record->units_received}}"><button class="button small" aria-label="{{ __('تأكيد استلام الأسرة') }} {{ $record->household?->household_code }}">{{ $record->units_received?__('تأكيد تسليم المتبقي'):__('تأكيد الاستلام') }}</button></form>
@elseif($record->status==='delivered' && $role==='admin')
<details><summary>{{ __('إلغاء الإيصال') }}</summary><form method="post" action="{{ route('records.cancel',[$event,$record]) }}">@csrf
<x-field name="reason" :label="__('سبب التسوية')" required maxlength="500" :restore="false"/><button class="button danger small">{{ __('تأكيد الإلغاء') }}</button></form></details>
@elseif($record->status==='not_received') —
@endif
</td></tr>
@empty<tr><td colspan="5" class="empty">{{ __('لا توجد أسر في القائمة بهذا الاختيار.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection
