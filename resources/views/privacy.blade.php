@extends('layout')
@section('title', 'خصوصيتي والانسحاب')
@section('content')
    <h1>خصوصيتي والانسحاب</h1>
    @if (! $study->participant)
        <div class="sheet"><p>أنت غير مشارك في الدراسة، ولا توجد لك إجابات محفوظة.</p></div>
    @else
        <div class="sheet prose">
            <h2>ما المحفوظ عنك</h2>
            <ul>
                <li>إجاباتك بالأرقام، تحت رمز عشوائي بدل اسمك.</li>
                <li>فئة سنوات الخبرة، وفريقك، وتاريخ موافقتك.</li>
                <li>تعليقاتك المكتوبة، دون اسم ودون رمز، فلا يمكن معرفة صاحبها ولا حذفها.</li>
            </ul>
        </div>
        <form class="sheet stack" method="post" action="/withdraw" data-once>
            @csrf
            <h2>{{ $study->participant->withdrew_at ? 'حذف إجاباتك' : 'الانسحاب من الدراسة' }}</h2>
            @if ($errors->any())
                <p class="error" role="alert">{{ $errors->first() }}</p>
            @endif
            <fieldset class="choices">
                <legend>ماذا نفعل بإجاباتك السابقة؟</legend>
                @if (! $study->participant->withdrew_at)
                    <label><input type="radio" name="answers" value="keep" required> أبقوها في الدراسة تحت الرمز، ولا ترسلوا لي أسئلة جديدة</label>
                @endif
                <label><input type="radio" name="answers" value="delete" required> احذفوها نهائياً، ولا يمكن استرجاعها</label>
            </fieldset>
            <label class="tick"><input type="checkbox" name="sure" value="1" required> أنا متأكد من هذا القرار.</label>
            <button class="danger">{{ $study->participant->withdrew_at ? 'احذف إجاباتي' : 'أنسحب من الدراسة' }}</button>
        </form>
    @endif
    <p class="foot"><a href="/">رجوع إلى الرئيسية</a></p>
@endsection
