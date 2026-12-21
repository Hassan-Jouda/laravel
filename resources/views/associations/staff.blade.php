@extends('layout')
@section('office','1')
@section('title',__('موظفو الجمعية'))
@section('content')
<div class="heading"><div><h1>{{ __('موظفو الجمعية') }}</h1><p>{{ $association->name }}</p></div></div>
<details class="panel" @if($errors->hasAny(['email','full_name','password','phone'])) open @endif>
    <summary>{{ __('إضافة موظف') }}</summary>
    <p class="muted">{{ __('يدخل الموظف من بوابة الجمعية ويختار كلمة مرور جديدة عند أول دخول.') }}</p>
    <form method="post" action="{{ route('association.staff.store') }}" class="form-grid">
        @csrf
        <x-field name="full_name" :label="__('الاسم الكامل')" maxlength="150" required/>
        <x-field name="email" :label="__('بريد الدخول')" type="email" dir="ltr" maxlength="190" required/>
        <x-field name="phone" :label="__('الجوال (اختياري)')" type="tel" dir="ltr" maxlength="25"/>
        <x-field name="password" :label="__('كلمة مرور مؤقتة (١٢ حرفًا على الأقل)')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/>
        <button class="button">{{ __('إنشاء حساب الموظف') }}</button>
    </form>
</details>
<section class="panel">
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('البريد') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('إدارة الحساب') }}</th></tr></thead>
        <tbody>
        @forelse($items as $employee)
            <tr>
                <td>{{ $employee->full_name }}</td><td><bdi>{{ $employee->email }}</bdi></td><td><x-status :value="$employee->status"/></td>
                <td>
                    <details>
                        <summary>{{ __('تعديل الحساب') }}</summary>
                        <form method="post" action="{{ route('association.staff.update', $employee->id) }}" class="form-grid">
                            @csrf @method('PATCH')
                            @foreach(['stock_access'=>__('المستودعات'),'insights_access'=>__('تحليل الفترات')] as $access=>$title)
                            <label><input type="hidden" name="{{$access}}" value="0"><input type="checkbox" name="{{$access}}" value="1" @checked($employee->$access)> {{$title}}</label>
                            @endforeach
                            <x-field name="full_name" :label="__('الاسم الكامل')" :value="$employee->full_name" :restore="false" maxlength="150" required/>
                            <x-field name="phone" :label="__('الجوال (اختياري)')" :value="$employee->phone" :restore="false" type="tel" dir="ltr" maxlength="25"/>
                            <x-field name="status" :label="__('الحالة')" :value="$employee->status" :restore="false" :options="['active'=>__('نشط'),'suspended'=>__('موقوف')]" required/>
                            <x-field name="password" :label="__('كلمة مرور مؤقتة جديدة (اختياري)')" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password"/>
                            <button class="button small">{{ __('حفظ الحساب') }}</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">{{ __('لا يوجد موظفون مضافون بعد.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div><x-pager :items="$items"/>
</section>
@endsection
