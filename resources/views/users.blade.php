@extends('layout')
@section('office','1')
@section('title',__('الحسابات والصلاحيات'))
@section('content')
<div class="heading"><div><h1>{{ __('الحسابات والصلاحيات') }}</h1><p>{{ __('أنشئ حسابات الموظفين والمندوبين وحدد دور كل حساب.') }}</p></div></div>
<details class="panel" @if($errors->hasAny(['admin_email','current_password'])) open @endif>
    <summary>{{ __('بريد حساب المدير وكلمة مروره') }}</summary>
    <form method="post" action="{{ route('users.admin-account') }}" class="form-grid">
        @csrf @method('PUT')
        <x-field name="admin_email" :label="__('بريد حساب المدير')" type="email" dir="ltr" maxlength="190" :value="auth()->user()->email" required/>
        <x-field name="current_password" :label="__('كلمة المرور الحالية')" type="password" dir="ltr" autocomplete="current-password" required/>
        <x-field name="password" :label="__('كلمة المرور الجديدة (١٢ حرفًا على الأقل)')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/>
        <x-field name="password_confirmation" :label="__('تأكيد كلمة المرور الجديدة')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/>
        <button class="button">{{ __('حفظ بيانات الدخول') }}</button>
    </form>
</details>
<details class="panel"><summary>{{ __('إنشاء حساب') }}</summary><form method="post" action="{{ route('users.create') }}" class="form-grid">@csrf
<x-field name="full_name" :label="__('الاسم الكامل')" required maxlength="150"/>
<x-field name="email" :label="__('البريد الإلكتروني')" type="email" dir="ltr" required/>
<x-field name="role_id" :label="__('الدور')" :options="$roles" required/>
<x-field name="status" :label="__('الحالة')" :options="['active'=>__('نشط'),'suspended'=>__('موقوف')]" :value="'active'" required/>
<x-field name="password" :label="__('كلمة المرور (١٢ حرفًا على الأقل)')" type="password" dir="ltr" required minlength="12" maxlength="72" autocomplete="new-password"/>
<button class="button">{{ __('إنشاء الحساب') }}</button></form></details>
<section class="panel">
<nav class="actions" aria-label="{{ __('تصفية الحسابات') }}">
    <a class="button small {{ $portal ? 'ghost' : '' }}" href="{{ route('users') }}" @if(!$portal) aria-current="page" @endif>{{ __('كل الحسابات') }}</a>
    @foreach(\App\Support\LoginPortal::cases() as $option)
        <a class="button small {{ $portal === $option ? '' : 'ghost' }}" href="{{ route('users', ['portal' => $option->value]) }}"
            @if($portal === $option) aria-current="page" @endif>{{ $option->label() }}</a>
    @endforeach
</nav>
<div class="table-wrap"><table><thead><tr><th>{{ __('الاسم') }}</th><th>{{ __('البريد') }}</th><th>{{ __('الدور') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الإجراء') }}</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>
    <details>
        <summary>{{ $item->full_name }}</summary>
        <a class="button ghost small" href="{{ route('profile',$item->id) }}">{{ __('الملف الشخصي') }}</a>
        <form method="post" action="{{ route('users.rename', $item) }}" class="actions">
            @csrf @method('PATCH')
            <x-field name="full_name" :label="__('اسم الحساب')" :value="$item->full_name" :restore="false" maxlength="150" required/>
            <button class="button ghost small">{{ __('حفظ الاسم') }}</button>
        </form>
    </details>
</td><td><bdi>{{ $item->email }}</bdi></td><td>{{ __($item->role->title_ar) }}</td><td><x-status :value="$item->status"/></td><td>
@if($item->id !== auth()->id())<form method="post" action="{{ route('users.state',$item) }}">@csrf
<button class="button ghost small" name="status" value="{{ $item->status==='active' ? 'suspended' : 'active' }}">{{ $item->status==='active' ? __('إيقاف الحساب') : __('تفعيل الحساب') }}</button></form>@else {{ __('حسابك') }} @endif
</td></tr>
@empty
<tr><td colspan="5">{{ __('لا توجد حسابات في هذه القائمة.') }}</td></tr>
@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection
