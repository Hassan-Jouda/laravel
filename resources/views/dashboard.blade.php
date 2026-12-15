@extends('layout')
@section('office','1')
@section('title','لوحة التحكم')
@section('content')
<section class="hero">
    <div><h1>لوحة التحكم</h1><p>{{ match($role) { 'representative'=>'تابع بيانات مخيماتك والأسر المسجلة فيها.', 'distribution'=>'تابع الفعاليات المسندة إليك وسجّل استلام المساعدات.', default=>'تابع تسجيل المخيمات والأسر وتغطية المساعدات من مكان واحد.' } }}</p></div>
    <span class="hero-meta"><i></i>{{ auth()->user()->role->title_ar }}</span>
</section>
<div class="stats">
    @foreach($stats as [$label,$value,$icon,$color])
    <div class="stat"><div class="stat-top"><span>{{ $label }}</span><span class="tile {{ $color }}"><x-icon :name="$icon"/></span></div><strong>{{ number_format($value) }}</strong></div>
    @endforeach
</div>
@if($role === 'distribution')
    <section class="panel"><div class="section-title"><div><h2>فعاليات التوزيع المسندة</h2><p>افتح الفعالية للاطلاع على قائمة التسليم والإيصالات.</p></div><a class="button" href="{{ route('distribution') }}">فتح الفعاليات <x-icon name="arrow"/></a></div></section>
@else
<div @class(['duo'=>in_array($role,['admin','registration'])])>
    <section class="panel">
        <div class="section-title"><h2>{{ $role === 'representative' ? 'المخيمات المكلّف بها' : 'أحدث المخيمات المعتمدة' }}</h2><a class="button ghost small" href="{{ route('camps') }}">عرض المخيمات <x-icon name="arrow"/></a></div>
        <div class="table-wrap"><table><thead><tr><th>المخيم</th><th>المنطقة</th><th>الأسر</th><th>الحالة</th></tr></thead><tbody>
        @forelse($items as $item)
            <tr><td><a href="{{ route('camps.show',$item) }}">{{ $item->name }}</a><br><small class="code">{{ $item->camp_code }}</small></td><td>{{ $item->area->name }}</td><td>{{ $item->households_count }}</td><td><x-status :value="$item->status"/></td></tr>
        @empty<tr><td colspan="4" class="empty">لا توجد مخيمات لعرضها.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    @if(in_array($role,['admin','registration']))
    <section class="panel">
        <div class="section-title"><h2>أحدث الطلبات</h2><a class="button ghost small" href="{{ route('applications') }}">كل الطلبات <x-icon name="arrow"/></a></div>
        @forelse($applications as $application)
            <a class="activity" href="{{ route('applications.show',$application) }}"><span class="tile blue"><x-icon name="file"/></span><span class="grow"><strong>{{ $application->camp_name }}</strong><small>{{ $application->created_at->format('Y/m/d') }}</small></span><x-status :value="$application->status"/></a>
        @empty<p class="empty">لا توجد طلبات بعد.</p>@endforelse
    </section>
    @endif
</div>
@endif
@endsection
