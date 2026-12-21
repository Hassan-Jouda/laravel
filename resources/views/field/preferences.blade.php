@extends('layout')
@section('office','1')
@section('title',__('تخصيص الواجهة'))
@section('content')
<div class="heading"><h1>{{ __('تخصيص الواجهة') }}</h1></div>
<section class="panel"><div class="actions"><button type="button" class="button ghost" data-tour-launch>{{__('جولة تعريفية')}}</button><button type="button" class="button" data-install hidden>{{__('تثبيت التطبيق')}}</button><span data-quality role="status"></span></div>
<p>{{__('للتثبيت افتح قائمة المتصفح واختر إضافة إلى الشاشة الرئيسية. يتطلب حفظ السجلات اتصالًا بالخادم.')}}</p>
<p>{{__('اختصارات لوحة المفاتيح')}} · <bdi>Alt + M</bdi> {{__('المحادثات')}} · <bdi>Alt + H</bdi> {{__('المساعدة')}}</p>
<form method="post" class="form-grid" action="{{route('preferences.update')}}">@csrf
<x-field name="scale" :label="__('حجم الخط')" :value="session('ui.scale',100)" :options="[100=>'100%',112=>'112%',125=>'125%']" required/>
<x-field name="idle" :label="__('قفل تلقائي بعد الخمول بالدقائق')" :value="session('ui.idle',0)" :options="[0=>__('مدة الجلسة'),5=>'5',15=>'15',30=>'30']" required/>
@foreach(['contrast'=>'تباين مرتفع','field'=>'وضع الميدان','saver'=>'توفير البيانات'] as $key=>$title)
<label><input type="checkbox" name="{{$key}}" value="1" @checked(session('ui.'.$key))> {{__($title)}}</label>
@endforeach
<h2 class="span-all">{{__('المفضلة')}}</h2><div data-favorites class="span-all actions"></div>
<button class="button">{{__('حفظ')}}</button>
</form></section><section class="panel"><h2>{{__('الصفحات الأخيرة')}}</h2><div class="actions" data-recent="{{json_encode(array_values(session('recent',[])))}}"></div></section>
@endsection
