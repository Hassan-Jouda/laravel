@extends('layout')
@section('office','1')
@section('title','تكليف المندوبين')
@section('content')
<div class="heading"><div><a href="{{ route('camps.show',$camp) }}">{{ $camp->name }}</a><h1>تكليف المندوبين</h1></div></div>
@if($camp->status==='active')
<section class="panel"><div class="section-title"><h2>تكليف مندوب</h2></div><form class="form-grid" method="post" action="{{ route('assignments.create',$camp) }}">@csrf
<x-field name="user_id" label="حساب المندوب" :options="$users" required/>
<x-field name="assignment_type" label="نوع التكليف" :options="['primary'=>'رئيسي','assistant'=>'مساعد']" required/>
<label class="check span-all"><input type="checkbox" name="confirmed" value="1" required> تحققت من تفويض المندوب لهذا المخيم.</label>
<button class="button">حفظ التكليف</button></form></section>
@endif
@if($camp->sourceRequest?->status === 'approved')
    <section class="panel">
        <h2>دعوة تفعيل لمندوب جديد</h2>
        @if(app()->environment('local', 'testing') && session('activation_preview'))
            <x-field name="activation_preview" label="رابط المعاينة المحلية. انسخه وافتحه في نافذة خاصة." :value="session('activation_preview')" :restore="false" dir="ltr" readonly/>
        @endif
        @if($camp->representativeInvitation?->isPending())
            <p>الدعوة الحالية سارية حتى {{ $camp->representativeInvitation->expires_at->format('Y-m-d H:i') }} بتوقيت {{ config('app.timezone') }}. إصدار دعوة جديدة يبطل الرابط السابق.</p>
            <form method="post" action="{{ route('assignments.invite.revoke', $camp) }}">
                @csrf @method('DELETE')
                <button class="button ghost small">إلغاء الدعوة</button>
            </form>
        @endif
        @if($camp->status === 'active')
            <p class="muted">سيُنشأ الحساب والتكليف بعد فتح الدعوة وتعيين كلمة المرور.</p>
            <form class="form-grid" method="post" action="{{ route('assignments.invite', $camp) }}">
                @csrf
                <x-field name="email" label="البريد المعتمد لمقدم الطلب" type="email" dir="ltr" maxlength="190" :value="$camp->sourceRequest->applicant_email" required/>
                <x-field name="assignment_type" label="نوع التكليف" :options="['primary'=>'رئيسي','assistant'=>'مساعد']" required/>
                <label class="check span-all"><input type="checkbox" name="confirmed" value="1" required> تحققت من تفويض مقدم الطلب ومن بريده وجواله.</label>
                <button class="button">{{ $camp->representativeInvitation?->isPending() ? 'إعادة إصدار الدعوة' : 'إصدار الدعوة' }}</button>
            </form>
        @endif
    </section>
@endif
<section class="panel"><div class="section-title"><h2>المندوبون</h2></div><div class="table-wrap"><table><thead><tr><th>الاسم</th><th>النوع</th><th>الحالة</th><th>بدء التكليف</th><th>الإجراء</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->user->full_name }}</td><td><x-status :value="$item->assignment_type"/></td><td><x-status :value="$item->status"/></td><td>{{ $item->assigned_at }}</td><td>
@if($item->status==='active')<form method="post" action="{{ route('assignments.end',[$camp,$item]) }}">@csrf<button class="button ghost small">إنهاء التكليف</button></form>@else — @endif</td></tr>
@empty<tr><td colspan="5" class="empty">لا يوجد مندوبون لهذا المخيم.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection
