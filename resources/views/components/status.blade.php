@props(['value'])
@php
$labels = [
    'pending'=>'قيد المراجعة','under_review'=>'تحت التدقيق','needs_info'=>'بانتظار الاستكمال','approved'=>'معتمد','rejected'=>'مرفوض',
    'active'=>'نشط','inactive'=>'غير نشط','closed'=>'مغلق','suspended'=>'موقوف','ended'=>'منتهٍ','unverified'=>'لم تُراجع','verified'=>'متحقق','needs_review'=>'بحاجة للتحقق',
    'draft'=>'مسودة','planned'=>'مخطط','scheduled'=>'مجدول','ongoing'=>'جارٍ','completed'=>'مكتمل','cancelled'=>'ملغى',
    'delivered'=>'تم التسليم','not_received'=>'لم يستلم','open'=>'مفتوحة','investigating'=>'قيد المعالجة','resolved'=>'تمت المعالجة',
    'primary'=>'رئيسي','assistant'=>'مساعد','correction'=>'تصحيح بيانات','assistance'=>'مساعدة','conduct'=>'سلوك','other'=>'أخرى',
];
$tone = match ($value) {
    'approved','active','verified','delivered','resolved','completed' => 'green',
    'pending','needs_info','needs_review','not_received','open' => 'amber',
    'rejected','suspended','cancelled' => 'red',
    default => 'slate',
};
@endphp
<span class="status {{ $tone }}"><i></i>{{ $labels[$value] ?? $value }}</span>
