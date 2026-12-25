@extends('layout')
@section('title', $wave === 'pre' ? 'استبيان البداية' : 'استبيان النهاية')
@section('content')
    <h1>{{ $wave === 'pre' ? 'استبيان البداية' : 'استبيان النهاية' }}</h1>
    <p class="lead">خلال الأسابيع الأربعة الماضية، إلى أي مدى تنطبق عليك العبارات التالية؟ لا توجد إجابة صحيحة وأخرى خاطئة.</p>

    {{-- The names of the scales and dimensions are not shown: they would tell people what is being measured. --}}
    <form class="questions" method="post" action="/survey" data-once data-count="{{ count($items) }}">
        @csrf
        <input type="hidden" name="wave" value="{{ $wave }}">
        @if ($errors->any())
            <p class="error" role="alert">بقيت عبارات بدون إجابة صحيحة. راجع العبارات المعلَّمة.</p>
        @endif
        @foreach ($items as $i => $item)
            @include('partials.scale', ['key' => 'answers.'.$item->id, 'name' => 'answers['.$item->id.']', 'text' => ($i + 1).'. '.$item->text_ar, 'low' => 'لا تنطبق إطلاقاً', 'high' => 'تنطبق تماماً'])
        @endforeach
        <div class="send">
            <p class="progress" aria-live="polite"></p>
            <button class="main">أرسل الإجابات</button>
        </div>
    </form>
@endsection
