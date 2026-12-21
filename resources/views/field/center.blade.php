@extends('layout')
@section('office','1')
@section('title',__('الإشعارات والدعم'))
@section('content')
<div class="heading"><h1>{{ __('الإشعارات والدعم') }}</h1></div>
@if($late)<a class="button danger" href="{{route('needs')}}">{{__('احتياجات متأخرة')}} · {{$late}}</a>@endif
@if($role==='admin')
<details class="panel"><summary>{{__('إرسال إعلان جماعي')}}</summary><form class="form-grid" method="post" action="{{route('center.store')}}">@csrf<input type="hidden" name="kind" value="news"><x-field name="audience" :label="__('المستلمون')" :options="['all'=>__('الكل'),'representative'=>__('مناديب المخيمات'),'association_manager'=>__('مديرو الجمعيات'),'distribution'=>__('موظفو التوزيع')]" required/><x-field type="textarea" name="body" :label="__('الإعلان دون بيانات شخصية')" required/><button class="button">{{__('نشر')}}</button></form></details>@endif
<section class="panel"><h2>{{__('الإعلانات')}}</h2>
@forelse($news as $note)<p><bdi>{{$note->created_at}}</bdi> @if($note->id>($settings->seen??0))<b class="status green">{{__('جديد')}}</b>@endif {{decrypt($note->body)}}</p>@empty<p>{{__('لا توجد إعلانات.')}}</p>@endforelse
<x-pager :items="$news"/>
<form method="post" action="{{route('center.store')}}" class="actions">@csrf
@if($news->count())<button class="button ghost" name="kind" value="seen">{{__('تعليم الكل كمقروء')}}</button>@endif
@if(in_array(config('queue.default'),['database','redis']) && config('mail.default')==='smtp')
<label><input name="notify" value="1" type="checkbox" @checked($settings->notify??false)> {{__('تنبيه بالبريد الإلكتروني')}}</label><button class="button" name="kind" value="preferences">{{__('حفظ')}}</button>@endif</form></section>
@if(!$agent)
<section class="panel" id="ticket"><h2>{{__('فتح تذكرة')}}</h2>
<form method="post" action="{{route('center.store')}}">@csrf<input type="hidden" name="kind" value="ticket"><x-field type="textarea" name="body" maxlength="1200" :label="__('صف المشكلة دون معلومات شخصية. لن تُرفق المحادثة.')" required/><button class="button">{{__('إرسال')}}</button></form></section>
@endif
<section class="panel"><h2>{{__('تذاكر الدعم')}}</h2>
@forelse($tickets as $t)<details><summary>#{{$t->id}} · {{$t->updated_at}} <x-status :value="$t->state"/></summary>
<p>{{decrypt($t->body)}}</p>@if($t->answer)<p class="notice">{{decrypt($t->answer)}}</p>@endif
<form method="post" action="{{route('center.store')}}" class="filters">@csrf<input name="ticket" type="hidden" value="{{$t->id}}">
@if($agent && $t->state!=='closed')<x-field type="textarea" name="answer" :label="__('الرد الحالي')" required/><x-field name="state" :label="__('الحالة')" :options="['investigating'=>__('قيد المعالجة'),'closed'=>__('مغلق')]" required/><button class="button" name="kind" value="reply">{{__('حفظ')}}</button>
@elseif($t->rating) {{$t->rating}} / 5
@elseif(!$agent && $t->state==='closed')<x-field name="rating" :label="__('التقييم من 5')" type="number" min="1" max="5" required/><button name="kind" value="rate" class="button">{{__('حفظ')}}</button>@endif</form></details>
@empty<p>{{__('لا توجد تذاكر.')}}</p>@endforelse<x-pager :items="$tickets"/></section>
@endsection
