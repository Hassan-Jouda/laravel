@extends('layout')
@section('office','1')
@section('title',__('المستودعات'))
@section('content')
<div class="heading"><h1>{{ __('المستودعات') }}</h1></div>
@php($write=$role!=='association_staff')
@php($types=['out'=>__('صرف'),'transfer'=>__('تحويل'),'count'=>__('جرد فعلي'),'lost'=>__('فاقد'),'damaged'=>__('تالف')])
@if($write)
<details class="panel"><summary>{{__('إضافة مستودع')}}</summary><form class="filters" method="post" action="{{route('stock.store')}}">@csrf<input type="hidden" name="kind" value="depot"><x-field name="name" :label="__('اسم المستودع')" required/><button class="button">{{__('حفظ')}}</button></form></details>
@if(count($depots))
<details class="panel"><summary>{{__('تسجيل دفعة واردة')}}</summary>
<form class="form-grid" method="post" action="{{route('stock.store')}}">@csrf<x-operation/><input type="hidden" name="kind" value="in">
<x-field name="depot" :label="__('المستودع')" :options="$depots" required/><x-field name="item" :label="__('الصنف')" required/><x-field name="unit" :label="__('الوحدة')" required/><x-field name="quantity" :label="__('الكمية')" type="number" min="1" required/><x-field name="expires" :label="__('انتهاء الصلاحية')" type="date"/><button class="button">{{__('حفظ')}}</button></form></details>
@endif
@endif
<section class="panel"><div class="section-title"><h2>{{__('أرصدة الدفعات')}}</h2><span class="status {{$alerts?'amber':'green'}}">{{__('منتهية أو تنتهي خلال 30 يومًا')}} · {{$alerts}}</span></div>
<form class="filters"><x-field name="depot" :value="request('depot')" :label="__('المستودع')" :options="$depots" :placeholder="__('الكل')"/><button class="button ghost">{{__('تطبيق')}}</button></form>
@forelse($items as $lot)
<details><summary>#{{$lot->id}} · {{$depots[$lot->depot_id]}} · {{$lot->item}} · <b>{{$lot->balance}} {{$lot->unit}}</b> @if($lot->expires)<span class="status {{$lot->expires<today()->toDateString()?'red':($lot->expires<=today()->addDays(30)->toDateString()?'amber':'green')}}">{{$lot->expires}}</span>@endif</summary>
@if($write)
<form method="post" action="{{route('stock.store')}}" class="form-grid">@csrf<x-operation/><input type="hidden" name="lot" value="{{$lot->id}}">
<x-field name="kind" :options="$types" :label="__('الحركة')" required/><x-field name="quantity" :label="__('الكمية أو الرصيد الفعلي عند الجرد')" type="number" min="0" required/>
<x-field name="depot" :options="$depots->except($lot->depot_id)" :label="__('وجهة التحويل فقط')"/>
@if(count($campaigns))<x-field name="campaign_id" :options="$campaigns" :label="__('حملة الصرف فقط')"/>@endif
<button class="button">{{__('تسجيل الحركة')}}</button></form>
@else {{__('عرض فقط')}} @endif
</details>
@empty<p>{{__('لا توجد دفعات.')}}</p>@endforelse
<x-pager :items="$items"/></section>
<section class="panel"><h2>{{__('سجل الحركات')}}</h2><div class="table-wrap"><table><thead><tr>@foreach(['التاريخ','المستودع','الصنف','الحركة','التغير','الرصيد','الحملة'] as $h)<th>{{__($h)}}</th>@endforeach</tr></thead><tbody>
@foreach($history as $h)<tr><td dir="ltr">{{$h->created_at}}</td><td>{{$depots[$h->depot_id]}} @if($h->destination) ← {{$depots[$h->destination]}} @endif</td><td>{{$h->item}} #{{$h->lot_id}}</td><td>{{$types[$h->kind]??__('وارد')}}</td><td dir="ltr">{{$h->delta}}</td><td>{{$h->balance}} {{$h->unit}}</td><td>{{$h->campaign_id??'—'}}</td></tr>@endforeach
</tbody></table></div><x-pager :items="$history"/></section>
@endsection
