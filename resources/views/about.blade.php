@extends('layout')
@section('title',__('عن سند'))
@section('content')
<section class="hero portal-hero">
    <div class="portal-copy">
        <h1>{{ __('عن سند') }}</h1>
        <p>{{ __('منصة تساعد مناديب مخيمات النزوح والجمعيات في غزة على توثيق الاحتياجات وتنظيم المساعدات ومتابعة وصولها إلى الأسر.') }}</p>
        <div class="actions"><a class="button" href="{{ route('apply') }}">{{ __('تسجيل مخيم') }}</a>
        @guest<a class="button ghost" href="{{ route('associations.apply') }}">{{ __('تسجيل جمعية') }}</a>@endguest</div>
    </div>
    <x-coast/>
</section>
<div class="section-title"><h2>{{ __('ماذا تقدّم سند؟') }}</h2></div>
<div class="portal-cards">
    @foreach([
        ['camp',__('إدارة المخيمات'),__('تقديم الطلبات ومتابعة مراجعتها وتكليف المندوبين لإدارة السجلات.')],
        ['users',__('سجل الأسر والمآوي'),__('ربط الأسرة بموقع إيوائها، وتوثيق أفرادها ومراجعة بياناتها.')],
        ['alert',__('متابعة الحالات العاجلة'),__('تمييز الاحتياج الطبي أو الحاجة إلى مأوى وتحديث الحالة بعد المتابعة.')],
        ['box',__('تنظيم التوزيع'),__('إعداد حملات وقوائم استلام وتسجيل التسليم وإصدار الإيصالات.')],
        ['reports',__('قياس التغطية'),__('متابعة أعداد الأسر التي استلمت وتحديد الأسر التي تحتاج إلى متابعة.')],
        ['chat',__('التنسيق والدعم'),__('مراسلة إدارة المنصة والدعم الفني وتنسيق العمل بين الجمعيات والمناديب.')],
    ] as [$icon,$label,$description])
        <article class="panel"><span class="tile teal"><x-icon :name="$icon"/></span><h3>{{ $label }}</h3><p class="muted">{{ $description }}</p></article>
    @endforeach
</div>
<section class="panel"><h2>{{ __('حدود الخدمة') }}</h2><p>{{ __('تساعد سند في تنسيق المساعدات وتوثيقها. تسجيل الأسرة أو الاحتياج لا يضمن الاستلام. تعتمد كل حملة قائمة المستفيدين حسب معاييرها ومواردها.') }}</p>
<a class="button ghost" href="{{ route('faq') }}">{{ __('الأسئلة الشائعة') }} <x-icon name="arrow"/></a></section>
@endsection
