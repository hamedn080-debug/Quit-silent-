@extends('layout')
@section('title', 'الرئيسية')
@section('content')
    <h1>أهلاً، {{ auth()->user()->name }}</h1>
    <div class="sheet">
        <p>دخلت بنجاح. شاشة دورك تأتي في مرحلة قادمة: تقرير الفريق في المرحلة 3، والموارد البشرية والبيانات في المرحلة 4.</p>
    </div>
@endsection
