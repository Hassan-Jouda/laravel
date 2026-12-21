@extends('layout')
@section('office','1')
@section('title',__('مخطط المخيمات'))
@section('content')
<div class="heading"><h1>{{ __('مخطط المخيمات') }}</h1></div>
<section class="panel"><p>{{__('مخطط تقريبي دون إحداثيات جغرافية. اختر مخيمًا لعرض قطاعاته.')}}</p>
<form class="filters"><x-field name="camp_id" :label="__('المخيم')" :value="$id" :options="$camps" :placeholder="__('كل المخيمات')"/><button class="button">{{__('عرض')}}</button></form>
<div class="actions">@foreach($sectors as $s)<a class="button {{$sector===$s?'':'ghost'}}" href="{{route('map',['camp_id'=>$id,'sector'=>$s])}}">{{$s}}</a>@endforeach</div>
@if($points->count())
<div class="table-wrap"><table class="field-map"><thead><tr><th></th>@for($i=1;$i<=10;$i++)<th>{{$i}}</th>@endfor</tr></thead><tbody>
@for($y=1;$y<=10;$y++)<tr><th>{{$y}}</th>@for($x=1;$x<=10;$x++)<td>@foreach($points->where('x',$x)->where('y',$y) as $p)<a class="button small" href="{{$id?route('households.show',$p->id):route('map',['camp_id'=>$p->id])}}">{{$p->label}}</a>@endforeach</td>@endfor</tr>@endfor</tbody></table></div>
@else<p>{{__('لا توجد مواقع مسجلة. أضف الخيمة من ملف الأسرة.')}}</p>@endif
</section>
@if(in_array($role,['admin','registration']))
<form method="post" class="panel filters" action="{{route('map.locate')}}">@csrf<x-field name="camp_id" :label="__('المخيم')" :options="$camps" required/><x-coordinates/><button class="button">{{__('تحديد موقع المخيم')}}</button></form>
@endif
@endsection
