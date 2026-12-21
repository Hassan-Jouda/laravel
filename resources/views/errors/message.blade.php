@extends('layout')
@section('title',$title)
@section('content')
<section class="panel narrow">
    <div class="heading"><div><h1>{{ $title }}</h1><p>{{ $message }}</p></div></div>
    <a href="{{ route('home') }}" class="button">{{ __('العودة إلى البداية') }}</a>
</section>
@endsection
