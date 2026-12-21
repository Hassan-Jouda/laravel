@props(['household' => null])
<h3 class="form-section">{{ __('بيانات رب الأسرة') }}</h3>
<x-field name="reference_name" :label="__('الاسم المرجعي للأسرة')" :value="$household?->reference_name" required maxlength="150"/>
<div>
    <x-field name="identity_number" :label="__('رقم هوية رب الأسرة (اختياري)')" dir="ltr" inputmode="numeric" autocomplete="off" maxlength="9" :restore="false"/>
    <small>{{ __('نحتفظ ببصمة للمطابقة فقط. لا نعرض الرقم ولا نحفظه بصيغته الأصلية.') }}</small>
    @if($household?->identity_lookup)
        <label class="check"><input type="checkbox" name="forget_identity" value="1"> {{ __('حذف البصمة المحفوظة') }}</label>
    @endif
</div>
<h3 class="form-section">{{ __('بيانات المأوى') }}</h3>
<x-field name="shelter_code" :label="__('رمز المأوى الداخلي')" :value="$household?->shelter_code" required maxlength="40"/>
<x-field name="declared_size" :label="__('عدد أفراد الأسرة المصرّح به')" type="number" min="1" max="100" :value="$household?->declared_size" required/>
@unless($household)
    <h3 class="form-section">{{ __('الاحتياجات الأساسية') }}</h3>
    <x-field name="urgent_need" :label="__('احتياج عاجل')" :options="\App\Models\Household::NEEDS" :placeholder="__('لا يوجد احتياج عاجل مسجّل')"/>
@endunless
