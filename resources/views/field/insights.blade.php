@extends('layout')
@section('office','1')
@section('title',__('تحليل الفترات'))
@section('content')
<div class="heading"><h1>{{ __('تحليل الفترات') }}</h1></div>
<section class="panel receipt">
<h2>{{$org?__('سجلات تسليم جمعيتي'):__('إيصالات التوزيع المؤكدة')}}</h2>
<form class="filters" method="get">
<x-field name="days" :label="__('عدد الأيام')" :options="[7=>7,30=>30,90=>90,365=>365]" :value="$days"/>
<x-field name="end" type="date" :label="__('نهاية الفترة')" :value="$end->subDay()->toDateString()"/>
<button class="button">{{__('تطبيق')}}</button>
@if(in_array($role,['admin','association_manager','registration']))<button class="button ghost" name="format" value="xlsx">Excel</button>@endif
<button class="button ghost" data-print type="button">{{__('طباعة الصفحة')}} / PDF</button></form>
<p>{{__('الفترة الحالية')}} <bdi>{{$start->toDateString()}} – {{$end->subDay()->toDateString()}}</bdi> · {{__('الفترة السابقة')}} <bdi>{{$start->subDays($days)->toDateString()}} – {{$start->subDay()->toDateString()}}</bdi></p>
@forelse($items as $row)
<div class="field-bars"><strong>#{{$row->camp_id}} {{$camps[$row->camp_id]??'—'}}</strong>
<label>{{__('الفترة الحالية')}} · {{$row->recent}}<progress value="{{$row->recent}}" max="{{$max}}"></progress></label>
<label>{{__('الفترة السابقة')}} · {{$row->previous}}<progress value="{{$row->previous}}" max="{{$max}}"></progress></label></div>
@empty<p>{{__('لا توجد تسليمات في الفترتين.')}}</p>@endforelse
<x-pager :items="$items"/></section>
@if($ages)<section class="panel"><h2>{{__('الفئات العمرية الحالية حسب سنة الميلاد')}}</h2>
@foreach($ages as $band=>$count)<label><bdi>{{$band}}</bdi> · {{$count}}<progress value="{{$count}}" max="{{array_sum($ages)}}"></progress></label>@endforeach</section>@endif
@endsection
