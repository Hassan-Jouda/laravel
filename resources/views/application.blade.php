@extends('layout')
@section('office','1')
@section('title','مراجعة طلب مخيم')
@section('content')
<div class="heading"><div><a href="{{ route('applications') }}">طلبات التسجيل</a><h1>{{ $application->camp_name }}</h1></div><x-status :value="$application->status"/></div>
@if($similar)<div class="notice">يوجد {{ $similar }} من الطلبات المفتوحة أو المخيمات بالاسم نفسه في المنطقة. راجع احتمال التكرار قبل الاعتماد.</div>@endif
<section class="panel"><div class="section-title"><h2>بيانات الطلب</h2></div><div class="info-grid">
@foreach(['رمز المتابعة'=>$application->tracking_code,'المدينة أو التجمع'=>$application->area->name,'الشارع الرئيسي'=>$application->street,'مقدم الطلب'=>$application->applicant_name,'البريد الإلكتروني'=>$application->applicant_email,'التواصل'=>$application->applicant_phone,'الصفة'=>$application->applicant_relation,'الموقع الوصفي'=>$application->address_description,'الأسر التقديرية'=>$application->estimated_households,'السكان التقديريون'=>$application->estimated_residents,'ملاحظات مقدم الطلب'=>$application->description,'قرار المراجع'=>$application->review_notes,'وقت المراجعة'=>$application->reviewed_at] as $label=>$value)
<div><small>{{ $label }}</small><strong>{{ $value ?? '—' }}</strong></div>
@endforeach
</div></section>
@if(!in_array($application->status,['approved','rejected']))
<section class="panel"><div class="section-title"><h2>قرار المراجعة</h2></div><form class="form-grid" method="post" action="{{ route('applications.review',$application) }}">@csrf
<x-field name="status" label="القرار" :options="array_diff_key(['under_review'=>'بدء التدقيق','needs_info'=>'طلب استكمال','approved'=>'اعتماد المخيم','rejected'=>'رفض الطلب'],[$application->status=>true])" required/>
<div class="span-all"><x-field name="review_notes" label="سبب القرار أو المعلومات المطلوبة" type="textarea" required maxlength="1500"/></div>
<label class="check span-all"><input type="checkbox" name="confirmed" value="1"> تحققت من صفة مقدم الطلب واحتمال وجود مخيم مكرر. مطلوب للاعتماد.</label>
<button class="button">حفظ القرار</button></form></section>
@endif
@endsection
