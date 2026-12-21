@extends('layout')
@section('office','1')
@section('title', $own ? __('ملفي الشخصي') : __('ملف المستخدم'))
@section('content')
<div class="form-page">
    <div class="heading"><h1>{{ $own ? __('ملفي الشخصي') : __('ملف المستخدم') }}</h1>
        @if($own)<a class="button ghost" href="{{ route('profile.password') }}">{{ __('تغيير كلمة المرور') }}</a>
        @elseif($canChat)<a class="button" href="{{ route('messages.show', $profile->id) }}"><x-icon name="chat"/> {{ __('مراسلة') }}</a>@endif
    </div>
    <section class="panel">
        <div class="profile-heading">
            <x-avatar :user="$profile"/>
            <div><h2>{{ $profile->full_name }}</h2>
                <p>{{ __($profile->role->title_ar) }} @if($profile->association) · {{ $profile->association->name }} @endif</p>
                @if($profile->job_title)<p class="muted">{{ $profile->job_title }}</p>@endif
                @if($own)<bdi class="muted">{{ $profile->email }}</bdi>@endif
            </div>
        </div>
        @if($profile->bio)<p class="profile-bio">{{ $profile->bio }}</p>@endif
    </section>
    @if($own)
    <section class="panel">
        <div class="section-title"><div><h2>{{ __('تعديل البيانات') }}</h2><p>{{ __('تظهر صورتك واسمك ومسمّاك ونبذتك لمن يحق لهم مراسلتك. لا يظهر الهاتف أو البريد في المحادثات.') }}</p></div></div>
        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="form-grid">
            @csrf @method('PUT')
            <x-field name="full_name" :label="__('الاسم الكامل')" :value="$profile->full_name" maxlength="150" required/>
            <x-field name="job_title" :label="__('المسمّى الوظيفي')" :value="$profile->job_title" maxlength="90"/>
            <x-field name="phone" type="tel" dir="ltr" :label="__('رقم التواصل')" :value="$profile->phone" maxlength="25"/>
            <div><label @class(['field','field-invalid'=>$errors->has('avatar')])><span>{{ __('الصورة الشخصية') }}</span><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-avatar></label>
                <small>{{ __('JPG أو PNG أو WebP حتى ٢ ميغابايت.') }}</small>
                <canvas class="photo-preview" aria-label="{{ __('معاينة الصورة قبل الحفظ') }}" width="512" height="512" hidden></canvas>
                <small role="status" data-photo-status></small>
                @if($profile->avatar_path)<label class="check"><input type="checkbox" name="remove_avatar" value="1"> {{ __('إزالة الصورة الحالية') }}</label>@endif
            </div>
            <div class="span-all"><x-field name="bio" type="textarea" :label="__('نبذة قصيرة')" :value="$profile->bio" maxlength="400" :placeholder="__('اكتب عن دورك دون إدراج بيانات الأسر أو أرقام التواصل.')"/></div>
            <button class="button">{{ __('حفظ التعديلات') }}</button>
        </form>
    </section>
    @endif
</div>
@endsection
