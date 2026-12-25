@extends('layout')
@section('title', 'النبض الأسبوعي')
@section('content')
    <h1>نبض الأسبوع {{ $study->calendar->week }}</h1>
    <p class="lead">فكّر في أسبوع عملك الماضي، وأجب عن الأسئلة الأربعة التالية. لن تظهر إجابتك منفردة لأي شخص، وتُعرض النتائج مجمّعة على مستوى الفريق فقط.</p>

    <form class="questions" method="post" action="/pulse" data-once data-count="4">
        @csrf
        <input type="hidden" name="week" value="{{ $study->calendar->week }}">
        @if ($errors->any())
            <p class="error" role="alert">{{ $errors->first() }}</p>
        @endif
        @foreach ($questions as $key => $question)
            @include('partials.scale', ['key' => $key, 'name' => $key, 'text' => $question[0], 'low' => $question[1], 'high' => $question[2]])
        @endforeach
        <div class="field comment">
            <label for="comment">ما أهم شيء ساعدك أو أعاقك هذا الأسبوع؟ <small>اختياري</small></label>
            <textarea id="comment" name="comment" rows="4" maxlength="500" aria-describedby="comment-help"></textarea>
            <p id="comment-help" class="help">يُحفظ دون اسمك، ولا يمكن حذفه بعد الإرسال. لا تكتب ما يدل عليك أو على زميل.</p>
        </div>
        <div class="send">
            <p class="progress" aria-live="polite"></p>
            <button class="main">أرسل الإجابة</button>
        </div>
    </form>
@endsection
