@extends('layout')
@section('office','1')
@section('title','موظفو الجمعية')
@section('content')
<div class="heading"><div><h1>موظفو الجمعية</h1><p>{{ $association->name }}</p></div></div>
<details class="panel" @if($errors->hasAny(['email','full_name','password','phone'])) open @endif>
    <summary>إضافة موظف</summary>
    <p class="muted">يدخل الموظف من بوابة الجمعية ويختار كلمة مرور جديدة عند أول دخول.</p>
    <form method="post" action="{{ route('association.staff.store') }}" class="form-grid">
        @csrf
        <x-field name="full_name" label="الاسم الكامل" maxlength="150" required/>
        <x-field name="email" label="بريد الدخول" type="email" dir="ltr" maxlength="190" required/>
        <x-field name="phone" label="الجوال (اختياري)" type="tel" dir="ltr" maxlength="25"/>
        <x-field name="password" label="كلمة مرور مؤقتة (١٢ حرفًا على الأقل)" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password" required/>
        <button class="button">إنشاء حساب الموظف</button>
    </form>
</details>
<section class="panel">
    <div class="table-wrap"><table>
        <thead><tr><th>الموظف</th><th>البريد</th><th>الحالة</th><th>إدارة الحساب</th></tr></thead>
        <tbody>
        @forelse($items as $employee)
            <tr>
                <td>{{ $employee->full_name }}</td><td><bdi>{{ $employee->email }}</bdi></td><td><x-status :value="$employee->status"/></td>
                <td>
                    <details>
                        <summary>تعديل الحساب</summary>
                        <form method="post" action="{{ route('association.staff.update', $employee->id) }}" class="form-grid">
                            @csrf @method('PATCH')
                            <x-field name="full_name" label="الاسم الكامل" :value="$employee->full_name" :restore="false" maxlength="150" required/>
                            <x-field name="phone" label="الجوال (اختياري)" :value="$employee->phone" :restore="false" type="tel" dir="ltr" maxlength="25"/>
                            <x-field name="status" label="الحالة" :value="$employee->status" :restore="false" :options="['active'=>'نشط','suspended'=>'موقوف']" required/>
                            <x-field name="password" label="كلمة مرور مؤقتة جديدة (اختياري)" type="password" dir="ltr" minlength="12" maxlength="72" autocomplete="new-password"/>
                            <button class="button small">حفظ الحساب</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">لا يوجد موظفون مضافون بعد.</td></tr>
        @endforelse
        </tbody>
    </table></div><x-pager :items="$items"/>
</section>
@endsection
