@extends('layout')
@section('office','1')
@section('title','إدارة الجمعيات')
@section('content')
<div class="heading"><div><h1>إدارة الجمعيات</h1><p>راجع التسجيل الرسمي وتفويض مدير الحساب قبل الاعتماد.</p></div></div>
<section class="panel"><div class="table-wrap"><table>
    <thead><tr><th>الجمعية</th><th>مدير الحساب والتواصل</th><th>الحالة</th><th>الإجراء</th></tr></thead>
    <tbody>
    @forelse($items as $association)
        <tr>
            <td><strong>{{ $association->name }}</strong><br>{{ $association->registration_number }}<br>{{ $association->office_address }}</td>
            <td>{{ $association->manager?->full_name }}<br><bdi>{{ $association->manager?->email }}</bdi><br><bdi>{{ $association->manager?->phone }}</bdi></td>
            <td><x-status :value="$association->status"/></td>
            <td>
                <form method="post" action="{{ route('admin.associations.review', $association) }}" class="form-grid">
                    @csrf @method('PATCH')
                    <label class="check span-all"><input type="checkbox" name="confirmed" value="1" required> راجعت بيانات الجمعية والتفويض.</label>
                    <div class="actions span-all">
                        @if($association->status !== 'approved')
                            <button class="button small" name="status" value="approved">اعتماد</button>
                        @endif
                        @if($association->status === 'pending')
                            <button class="button ghost small" name="status" value="rejected">رفض</button>
                        @elseif($association->status === 'approved')
                            <button class="button ghost small" name="status" value="suspended">تعليق الوصول</button>
                        @endif
                    </div>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="4">لا توجد طلبات تسجيل جمعيات.</td></tr>
    @endforelse
    </tbody>
</table></div><x-pager :items="$items"/></section>
@endsection
