@extends('layout')
@section('office','1')
@section('title',__('تنسيق الاحتياجات'))
@section('content')
<div class="heading"><h1>{{ __('تنسيق الاحتياجات') }}</h1></div>
@php($local = in_array($role,['admin','registration','representative']))
@if($local)
<details id="new-need" class="panel" @if(request('add')==='need') open @endif><summary>{{ __('نشر احتياج للمخيم') }}</summary>
<p>{{ __('تظهر هذه البيانات للجمعيات المعتمدة. لا تكتب معلومات شخصية.') }}</p>
<form data-confirm-save class="form-grid" action="{{route('needs.create')}}" method="post">@csrf <x-operation/>
<x-field name="camp_id" :label="__('المخيم')" :options="$camps" required/>
<x-field name="item" :label="__('الصنف')" maxlength="100" required/>
<x-field name="unit" :label="__('الوحدة')" required/>
<x-field name="quantity" :label="__('الكمية المطلوبة')" type="number" min="1" required/>
<x-field name="due" :label="__('التاريخ المطلوب')" type="date" required/>
<label><input type="checkbox" name="urgent" value="1"> {{ __('عاجل') }}</label>
<button class="button">{{ __('نشر') }}</button></form></details>
@endif
@forelse($items as $n)
@php($left=$n->quantity-$n->received-$n->promised)
<section class="panel">
<div class="section-title"><h2>{{ $n->item }} · {{ $camps[$n->camp_id] }}</h2>
<span class="status {{ $n->received==$n->quantity?'green':($n->urgent || $n->due<today()->toDateString()?'red':'amber') }}">{{ $n->received==$n->quantity?__('مكتمل'):($n->urgent?__('عاجل'):__('مطلوب')) }} · {{ $n->due }}</span></div>
<progress max="{{$n->quantity}}" value="{{$n->received}}" aria-label="{{__('المستلم')}}"></progress>
<p>{{__('المستلم')}} <b>{{ $n->received }} / {{ $n->quantity }} {{ $n->unit }}</b> · {{__('بانتظار التسليم')}} {{ $n->promised }} · {{__('متاح للتعهد')}} <b>{{ $left }}</b></p>
@if($left && $role==='association_manager')
<form class="filters" action="{{route('needs.pledge',$n->id)}}" method="post">@csrf <x-operation/>
<x-field name="quantity" :label="__('كمية التعهد')" :restore="false" type="number" min="1" :max="$left" required/>
<button class="button">{{__('تسجيل تعهد')}}</button></form>
@endif
@foreach($pledges->get($n->id,[]) as $p)
<details><summary>{{ $p->name }} · {{ $p->received }} / {{ $p->quantity }} @if($p->closed) · {{__('مغلق')}} @endif</summary>
@if(!$p->closed && ($local || ($role==='association_manager' && auth()->user()->association_id===$p->association_id)))
<form class="filters" action="{{route('needs.receive',$p->id)}}" method="post">@csrf <x-operation/>
@if($local)
<x-field name="quantity" :label="__('وصل الآن')" type="number" :restore="false" min="0" :max="$p->quantity-$p->received" required/>
<label><input type="checkbox" name="finish" value="1"> {{__('تحرير الكمية المتبقية')}}</label>
<button class="button">{{__('تأكيد الاستلام')}}</button>
@else
<input type="hidden" name="quantity" value="0"><input type="hidden" name="finish" value="1"><button class="button ghost">{{__('تحرير الكمية المتبقية')}}</button>
@endif
</form>
@endif
</details>
@endforeach
</section>
@empty<p class="panel">{{ __('لا توجد احتياجات منشورة.') }}</p>@endforelse
<x-pager :items="$items"/>
@endsection
