@extends('layout')
@section('office','1')
@section('title',__('أمان الحساب'))
@section('content')
<div class="heading"><h1>{{ __('أمان الحساب') }}</h1></div>
@php($active=(bool)auth()->user()->otp_secret)
@if($backup)<div class="notice" role="alert">{{__('احفظ رمز الاسترداد في مكان آمن. يظهر مرة واحدة ويُستخدم مرة واحدة.')}} <code dir="ltr">{{$backup}}</code></div>@endif
@if(session('recovery_authorized'))<div class="notice">{{__('عطّل المصادقة القديمة ثم أعد تفعيلها قبل الخروج.')}}</div>@endif
<section class="panel"><div class="section-title"><h2>{{__('المصادقة الثنائية')}}</h2><span class="status {{$active?'green':'amber'}}">{{$active?__('مفعّلة'):__('غير مفعّلة')}}</span></div>
<form method="post" action="{{route('security.store')}}" class="form-grid">@csrf
@if(!$active && $setup && $setup['until']>time())
<p class="span-all">{{__('أدخل المفتاح في تطبيق المصادقة واختر رمزًا زمنيًا خلال عشر دقائق.')}} <code dir="ltr">{{$setup['key']}}</code></p>
@endif
<x-field name="current_password" type="password" :label="__('كلمة المرور الحالية')" required autocomplete="current-password"/>
@if(($active && !session('recovery_authorized'))||(!$active && $setup && $setup['until']>time()))
<x-field name="otp" :label="__('رمز المصادقة')" :restore="false" required autocomplete="one-time-code"/>
@endif
@if($active)<button class="button danger" name="kind" value="disable">{{__('تعطيل المصادقة')}}</button>
@elseif($setup && $setup['until']>time())<button class="button" name="kind" value="enable">{{__('تأكيد التفعيل')}}</button>
@else<button class="button" name="kind" value="start">{{__('بدء التفعيل')}}</button>@endif
</form></section>
<section class="panel"><h2>{{__('الجلسات النشطة')}}</h2>
@foreach($devices as $device)
<form method="post" action="{{route('security.store')}}" class="filters">@csrf
<bdi>{{$device['device']}} · {{$device['time']}}</bdi>
@if($device['current'])<span class="status green">{{__('هذا الجهاز')}}</span>@else<input type="hidden" name="device" value="{{$device['key']}}"><x-field name="current_password" type="password" :label="__('كلمة المرور الحالية')" required/>
<button class="button ghost" name="kind" value="revoke">{{__('إنهاء الجلسة')}}</button>@endif
</form>@endforeach
@if(config('session.driver')==='database')
<form class="filters" method="post" action="{{route('security.store')}}">@csrf<x-field name="current_password" type="password" :label="__('كلمة المرور الحالية')" required/><button class="button danger" name="kind" value="others">{{__('تسجيل الخروج من الأجهزة الأخرى')}}</button></form>@endif
</section>
<section class="panel"><h2>{{__('آخر عمليات الدخول')}}</h2>
@foreach($history as $h)<p><bdi>{{$h->platform}} · {{$h->created_at}}</bdi> @if($h->unfamiliar)<span class="status amber">{{__('متصفح جديد')}}</span>@endif</p>@endforeach
@if($role==='admin')<h3>{{__('النسخ الاحتياطية المحلية')}}</h3>
<p>{{ $snapshot ?? __('لم يتم العثور على نسخة محلية. تحقق من إعداد النسخ.') }}</p>@endif
</section>
@endsection
