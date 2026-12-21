@props(['value'])
@php
$labels = array_map(fn($label) => __($label), \App\Models\Household::NEEDS) + [
    'pending'=>__('قيد المراجعة'),'under_review'=>__('تحت التدقيق'),'needs_info'=>__('بانتظار الاستكمال'),'approved'=>__('معتمد'),'rejected'=>__('مرفوض'),
    'active'=>__('نشط'),'inactive'=>__('غير نشط'),'closed'=>__('مغلق'),'suspended'=>__('موقوف'),'ended'=>__('منتهٍ'),'unverified'=>__('لم تُراجع'),'verified'=>__('متحقق'),'needs_review'=>__('بحاجة للتحقق'),
    'draft'=>__('مسودة'),'planned'=>__('مخطط'),'scheduled'=>__('مجدول'),'ongoing'=>__('جارٍ'),'completed'=>__('مكتمل'),'cancelled'=>__('ملغى'),
    'delivered'=>__('تم التسليم'),'not_received'=>__('لم يستلم'),'open'=>__('مفتوحة'),'investigating'=>__('قيد المعالجة'),'resolved'=>__('تمت المعالجة'),
    'primary'=>__('رئيسي'),'assistant'=>__('مساعد'),'correction'=>__('تصحيح بيانات'),'assistance'=>__('مساعدة'),'conduct'=>__('سلوك'),'other'=>__('أخرى'),
];
$tone = match ($value) {
    'approved','active','verified','delivered','resolved','completed' => 'green',
    'ongoing','investigating','scheduled','pending','needs_info','needs_review','not_received','open' => 'amber',
    'medical','shelter','both','rejected','suspended','cancelled' => 'red',
    default => 'slate',
};
@endphp
<span class="status {{ $tone }}"><i></i>{{ $labels[$value] ?? $value }}</span>
