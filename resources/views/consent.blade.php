@extends('layout')
@section('title', 'الموافقة على المشاركة')
@section('content')
    <h1>قبل أن تقرر</h1>
    <p class="lead">دراسة جامعية عن الانخراط في العمل والعلامات المبكرة لتراجعه.</p>

    <div class="sheet prose">
        <h2>المطلوب منك</h2>
        @if ($study->experimental)
            <p>استبيان قصير في البداية وآخر في النهاية، وبينهما أربعة أسئلة كل أسبوع لمدة 12 أسبوعاً.</p>
        @else
            <p>استبيان قصير في البداية وآخر بعد 12 أسبوعاً.</p>
        @endif
        <p>بعض الفرق تستخدم المنصة كل أسبوع من الآن، وبعضها بعد نهاية الدراسة. المقارنة بينها جزء من البحث.</p>

        <h2>من يرى إجابتك</h2>
        <ul>
            <li>مديرك والموارد البشرية لا يرون إجابتك. يرون متوسط الفريق فقط، وإذا أجاب 8 أشخاص على الأقل.</li>
            <li>اسمك محفوظ منفصلاً عن إجاباتك برمز عشوائي. من يحلل البيانات يرى الرمز ولا يرى الاسم.</li>
            <li>التعليق المكتوب يُحفظ دون اسم ودون رمز. لا تكتب فيه ما يدل عليك أو على زميل.</li>
            <li>لا تُستخدم الإجابات في تقييم الأداء ولا في أي قرار يخص موظفاً بعينه.</li>
        </ul>

        <h2>القرار لك</h2>
        <ul>
            <li>المشاركة اختيارية، ورفضها لا يؤثر عليك، ولا نخبر شركتك بمن وافق ومن رفض.</li>
            <li>يمكنك الانسحاب في أي وقت دون ذكر سبب، وطلب حذف إجاباتك.</li>
            <li>التعليقات المكتوبة لا يمكن حذفها بعد الإرسال، لأننا لا نعرف صاحب كل تعليق.</li>
        </ul>

        @if (config('pulsemind.contact'))
            <h2>للأسئلة</h2>
            <p>{{ config('pulsemind.contact') }}</p>
        @endif
    </div>

    <form class="sheet stack" method="post" action="/consent" data-once>
        @csrf
        @if ($errors->any())
            <p class="error" role="alert">{{ $errors->first() }}</p>
        @endif
        <fieldset class="choices">
            <legend>كم سنة خبرتك في شركتك الحالية؟</legend>
            @foreach (['under_m6' => 'أقل من 6 أشهر', 'm6_y2' => 'من 6 أشهر إلى أقل من سنتين', 'y2_y5' => 'من سنتين إلى أقل من 5', 'y5_y10' => 'من 5 إلى أقل من 10', 'over_y10' => '10 سنوات أو أكثر'] as $value => $label)
                <label><input type="radio" name="experience" value="{{ $value }}" @checked(old('experience') === $value) required> {{ $label }}</label>
            @endforeach
        </fieldset>
        <label class="tick"><input type="checkbox" name="agree" value="1" required> قرأت ما سبق، وأوافق على المشاركة باختياري.</label>
        <button class="main">أوافق وأشارك</button>
        <a class="button plain" href="/">ليس الآن</a>
    </form>
@endsection
