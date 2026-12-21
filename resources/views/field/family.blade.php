@extends('layout')
@section('office','1')
@section('title',__('بطاقة الأسرة وسجلها'))
@section('content')
<div class="heading"><h1>{{ __('بطاقة الأسرة وسجلها') }}</h1></div>
<section class="panel receipt">
<a href="{{route('households.show',$household)}}">{{__('ملف الأسرة')}}</a>
@if($token)
<div class="field-card"><img src="/brand/sanad-540.webp" width="165" height="55" alt="{{__('سند المخيمات')}}"><img src="{{route('family.qr',$household)}}" width="210" height="210" alt="QR"><code>{{$token}}</code></div>
<button type="button" data-print class="button">{{__('طباعة البطاقة')}}</button>
@endif
<form class="actions" method="post" action="{{route('family.change',$household)}}">@csrf<button name="kind" value="issue" class="button ghost">{{ $token?__('استبدال البطاقة وإلغاء السابقة'):__('إصدار بطاقة')}}</button>@if($token)<button name="kind" value="revoke" class="button danger">{{__('إلغاء البطاقة')}}</button>@endif</form>
</section>
@if($similar->count())<section class="panel"><h2>{{__('تشابه يحتاج مراجعة بشرية')}}</h2>@foreach($similar as $s)<a class="button ghost" href="{{route('households.show',$s)}}">{{$s->household_code}}</a>@endforeach</section>@endif
<details class="panel"><summary>{{__('تحديد الخيمة على المخطط')}}</summary>
<form method="post" action="{{route('family.change',$household)}}" class="filters">@csrf<input name="kind" value="position" type="hidden"><x-field name="sector" :label="__('القطاع')" required/><x-coordinates/><button class="button">{{__('حفظ')}}</button></form></details>
@if($role!=='representative')
<details class="panel"><summary>{{__('نقل الأسرة إلى مخيم آخر')}}</summary>
<p>{{__('سيتم إلغاء البطاقة وإعادة الأسرة للمراجعة.')}}</p>
<form method="post" action="{{route('family.change',$household)}}" class="filters">@csrf<input name="kind" value="move" type="hidden"><x-field name="destination" :options="$camps->except($household->camp_id)" :label="__('المخيم')" required/><x-field name="shelter_code" :label="__('رمز المأوى')" required/><button class="button">{{__('تأكيد النقل')}}</button></form>
</details>
@foreach($moves as $m)<p>{{$m->created_at}} · {{$camps[$m->origin]??'—'}} ← {{$camps[$m->destination]??'—'}}</p>@endforeach
@endif
<section class="panel"><h2>{{__('سجل الأسرة')}}</h2>
@foreach($history as $log)<p><bdi>{{$log->occurred_at}}</bdi> · {{__('field.'.$log->action)}}</p>@endforeach<x-pager :items="$history"/></section>
@endsection
