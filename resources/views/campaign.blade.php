@extends('layout')
@section('office','1')
@section('title',__('تفاصيل الحملة'))
@section('content')
<div class="heading"><div><a href="{{ route('campaigns') }}">{{ __('حملات المساعدات') }}</a><h1>{{ $campaign->title }}</h1><p>{{ $campaign->planned_start }} — {{ $campaign->planned_end }}</p></div><x-status :value="$campaign->status"/></div>
<section class="panel"><div class="info-grid">
<div><small>{{ __('النوع والوحدة') }}</small>{{ $campaign->aidType->name }} · {{ $campaign->aidType->unit }}</div>
<div><small>{{ __('الوحدات المخصصة / المتاحة إجمالًا') }}</small>{{ $allocated }} / {{ $campaign->unit_budget }}</div>
<div><small>{{ __('معايير الاستحقاق') }}</small>{{ $campaign->eligibility_notes }}</div>
</div>
@if($next = ['draft'=>['planned',__('اعتماد التخطيط')],'planned'=>['active',__('تفعيل الحملة')],'active'=>['closed',__('إغلاق الحملة')]][$campaign->status] ?? null)
<form class="spaced-action" method="post" action="{{ route('campaigns.state',$campaign) }}">@csrf<input type="hidden" name="status" value="{{ $next[0] }}"><button class="button ghost">{{ $next[1] }}</button></form>
@endif
</section>
@if($campaign->status !== 'closed')
<details class="panel"><summary>{{ __('تخصيص مساعدة لمخيم') }}</summary><form method="post" class="form-grid" action="{{ route('allocations.create',$campaign) }}">@csrf
<x-field name="camp_id" :label="__('المخيم')" :options="$camps" required/>
<x-field name="assigned_staff_id" :label="__('موظف التوزيع')" :options="$staff" required/>
<x-field name="planned_households" :label="__('الأسر المخططة')" type="number" min="1" required/>
<x-field name="planned_units" :label="__('الوحدات المخصصة')" type="number" min="1" required/>
<x-field name="units_per_household" :label="__('وحدات لكل أسرة')" type="number" min="1" :value="1" required/>
<button class="button">{{ __('حفظ التخصيص') }}</button></form></details>
@endif
<section class="panel"><div class="section-title"><h2>{{ __('تخصيصات المخيمات') }}</h2></div><div class="table-wrap"><table><thead><tr><th>{{ __('المخيم') }}</th><th>{{ __('الأسر') }}</th><th>{{ __('الوحدات') }}</th><th>{{ __('لكل أسرة') }}</th><th>{{ __('الموظف') }}</th><th>{{ __('الإجراءات') }}</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->camp?->name ?? '—' }}</td><td>{{ $item->planned_households }}</td><td>{{ $item->planned_units }}</td><td>{{ $item->units_per_household }}</td><td>{{ $item->staff?->full_name ?? '—' }}</td>
<td>
@php($choices = $announcements->get($item->camp_id, collect()))
@if($linked = $choices->firstWhere('allocation_id', $item->id))
<a href="{{ route('community.progress',$linked->id) }}">{{ __('متابعة حملة الجمعية') }}</a>
@elseif($choices->whereNull('allocation_id')->isNotEmpty())
<details><summary>{{ __('ربط بإعلان جمعية') }}</summary><form method="post" action="{{ route('admin.campaign-link',$item->id) }}">@csrf
<x-field name="announcement" :label="__('الحملة')" :options="$choices->whereNull('allocation_id')->mapWithKeys(fn($n)=>[$n->id=>$n->organizer.' · '.$n->title.' · '.$n->scheduled_on])" required/>
<button class="button small">{{ __('تأكيد الربط') }}</button></form></details>
@endif
<a href="{{ route('distribution',['camp_id'=>$item->camp_id,'campaign_id'=>$campaign->id]) }}">{{ __('الفعاليات (') }}{{ $item->events_count }})</a>
@if(in_array($campaign->status,['planned','active']))
<details><summary>{{ __('جدولة فعالية') }}</summary><form method="post" action="{{ route('events.create',$item) }}">@csrf
<x-field name="event_date" :label="__('تاريخ الفعالية')" type="date" :min="$campaign->planned_start" :max="$campaign->planned_end" required/>
<x-field name="location_note" :label="__('ملاحظة داخلية عن الموقع')" maxlength="255"/>
<button class="button small">{{ __('جدولة') }}</button></form></details>
@endif
@if($campaign->status !== 'closed')
<details><summary>{{ __('تعديل التكليف') }}</summary><form method="post" action="{{ route('allocations.staff',$item) }}">@csrf
<x-field name="assigned_staff_id" :label="__('موظف التوزيع')" :value="$item->assigned_staff_id" :options="$staff" :placeholder="__('إلغاء التكليف')" :restore="false"/>
<button class="button small">{{ __('حفظ التكليف') }}</button></form></details>
@endif
</td></tr>
@empty<tr><td colspan="6" class="empty">{{ __('لا توجد تخصيصات لهذه الحملة.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection
