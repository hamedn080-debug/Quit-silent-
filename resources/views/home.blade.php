@extends('layout')
@section('title', 'الرئيسية')
@section('content')
    @if (! $study->calendar)
        <h1>أهلاً، {{ auth()->user()->name }}</h1>
        <div class="sheet"><p>لم يُحدَّد موعد بداية الدراسة في شركتك بعد. لا يوجد شيء مطلوب منك الآن.</p></div>
    @elseif ($study->canJoin())
        <h1>أهلاً، {{ auth()->user()->name }}</h1>
        <div class="sheet stack">
            <h2>دعوة للمشاركة في دراسة جامعية</h2>
            <p>الدراسة عن الانخراط في العمل. المشاركة اختيارية، والقرار لك وحدك. اقرأ التفاصيل أولاً، والباب مفتوح حتى {{ $study->calendar->lastDay(config('pulsemind.join_weeks')[1]) }}.</p>
            <a class="button main" href="/consent">اقرأ التفاصيل</a>
        </div>
    @elseif (! $study->participant)
        <h1>أهلاً، {{ auth()->user()->name }}</h1>
        <div class="sheet">
            @if ($study->calendar->week < config('pulsemind.join_weeks')[0])
                <p>تبدأ المشاركة يوم {{ $study->calendar->firstDay(config('pulsemind.join_weeks')[0]) }}. لا يوجد شيء مطلوب منك الآن.</p>
            @else
                <p>انتهت فترة الانضمام إلى الدراسة. لا يوجد شيء مطلوب منك.</p>
            @endif
        </div>
    @elseif (! $study->isActive())
        <h1>أهلاً، {{ auth()->user()->name }}</h1>
        <div class="sheet"><p>أنت منسحب من الدراسة، ولن تصلك أسئلة. إذا أردت حذف إجاباتك السابقة فافتح صفحة خصوصيتي.</p></div>
    @else
        @if ($study->calendar->isIn([1, config('pulsemind.weeks')]))
            <h1>الأسبوع {{ $study->calendar->week }} من {{ config('pulsemind.weeks') }}</h1>
        @else
            <h1>أهلاً، {{ auth()->user()->name }}</h1>
        @endif

        @if ($study->experimental && $study->calendar->isIn([1, config('pulsemind.weeks')]))
            @include('partials.pulse-line', ['weeks' => config('pulsemind.weeks'), 'current' => $study->calendar->week, 'answered' => $study->answeredWeeks()])
        @endif

        @if ($study->openSurvey())
            <div class="sheet stack">
                <h2>{{ $study->openSurvey() === 'pre' ? 'استبيان البداية' : 'استبيان النهاية' }}</h2>
                <p>عبارات قصيرة عن تجربتك في العمل، تختار لكل واحدة رقماً من 1 إلى 5. مفتوح حتى {{ $study->calendar->lastDay(config('pulsemind.'.$study->openSurvey().'_weeks')[1]) }}.</p>
                <a class="button main" href="/survey">ابدأ الاستبيان</a>
            </div>
        @endif

        @if ($study->pulseIsOpen() && ! $study->answeredThisWeek())
            <div class="sheet stack">
                <h2>نبض هذا الأسبوع</h2>
                <p>أربعة أسئلة وتعليق اختياري. مفتوح حتى {{ $study->calendar->lastDay($study->calendar->week) }}.</p>
                <a class="button main" href="/pulse">ابدأ النبض</a>
            </div>
        @elseif ($study->pulseIsOpen())
            <div class="sheet done">
                <h2>أجبت عن نبض هذا الأسبوع</h2>
                @if ($study->calendar->week < config('pulsemind.weeks'))
                    <p>النبض القادم يفتح يوم {{ $study->calendar->firstDay($study->calendar->week + 1) }}.</p>
                @else
                    <p>كان هذا آخر نبض في الدراسة. شكراً لك.</p>
                @endif
            </div>
        @elseif (! $study->openSurvey())
            <div class="sheet">
                @if ($study->calendar->week < config('pulsemind.post_weeks')[0])
                    @if ($study->experimental)
                        <p>لا يوجد شيء مطلوب منك الآن. أول نبض أسبوعي يفتح يوم {{ $study->calendar->firstDay(1) }}.</p>
                    @else
                        <p>لا يوجد شيء مطلوب منك الآن. استبيان النهاية يفتح يوم {{ $study->calendar->firstDay(config('pulsemind.post_weeks')[0]) }}.</p>
                    @endif
                @else
                    <p>انتهت مشاركتك في الدراسة. شكراً لوقتك.</p>
                @endif
            </div>
        @endif
    @endif

    @if ($study->participant)
        <p class="foot"><a href="/privacy">خصوصيتي والانسحاب</a></p>
    @endif
@endsection
