@extends('layout')
@section('office','1')
@section('title',__('مراجعة طلب مخيم'))
@section('content')
<div class="heading"><div><a href="{{ route('applications') }}">{{ __('طلبات التسجيل') }}</a><h1>{{ $application->camp_name }}</h1></div><x-status :value="$application->status"/></div>
@if($similar)<div class="notice">{{ __('يوجد') }} {{ $similar }} {{ __('من الطلبات المفتوحة أو المخيمات بالاسم نفسه في المنطقة. راجع احتمال التكرار قبل الاعتماد.') }}</div>@endif
<section class="panel"><div class="section-title"><h2>{{ __('بيانات الطلب') }}</h2></div><div class="info-grid">
@foreach([__('رمز المتابعة')=>$application->tracking_code,__('المدينة أو التجمع')=>\App\Support\Locale::place($application->area->name),__('الشارع الرئيسي')=>$application->street,__('مقدم الطلب')=>$application->applicant_name,__('البريد الإلكتروني')=>$application->applicant_email,__('التواصل')=>$application->applicant_phone,__('الصفة')=>(\App\Support\Locale::relations()[$application->applicant_relation] ?? $application->applicant_relation),__('الموقع الوصفي')=>$application->address_description,__('الأسر التقديرية')=>$application->estimated_households,__('السكان التقديريون')=>$application->estimated_residents,__('ملاحظات مقدم الطلب')=>$application->description,__('قرار المراجع')=>$application->review_notes,__('وقت المراجعة')=>$application->reviewed_at] as $label=>$value)
<div><small>{{ $label }}</small><strong>{{ $value ?? '—' }}</strong></div>
@endforeach
</div></section>
@if(!in_array($application->status,['approved','rejected']))
<section class="panel"><div class="section-title"><h2>{{ __('قرار المراجعة') }}</h2></div><form class="form-grid" method="post" action="{{ route('applications.review',$application) }}">@csrf
<x-field name="status" :label="__('القرار')" :options="array_diff_key(['under_review'=>__('بدء التدقيق'),'needs_info'=>__('طلب استكمال'),'approved'=>__('اعتماد المخيم'),'rejected'=>__('رفض الطلب')],[$application->status=>true])" required/>
<div class="span-all"><x-field name="review_notes" :label="__('سبب القرار أو المعلومات المطلوبة')" type="textarea" required maxlength="1500"/></div>
<label class="check span-all"><input type="checkbox" name="confirmed" value="1"> {{ __('تحققت من صفة مقدم الطلب واحتمال وجود مخيم مكرر. مطلوب للاعتماد.') }}</label>
<button class="button">{{ __('حفظ القرار') }}</button></form></section>
@endif
@endsection
