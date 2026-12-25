@extends('layout')
@section('title', 'الدخول')
@section('content')
    <h1>الدخول</h1>
    <p class="lead">استخدم البريد وكلمة المرور اللذين وصلاك من فريق الدراسة.</p>
    <form class="sheet stack" method="post" action="/login" data-once>
        @csrf
        @if ($errors->any())
            <p class="error" role="alert">{{ $errors->first() }}</p>
        @endif
        <div class="field">
            <label for="email">البريد الإلكتروني</label>
            <input id="email" name="email" type="email" dir="ltr" autocomplete="username" value="{{ old('email') }}" required>
        </div>
        <div class="field">
            <label for="password">كلمة المرور</label>
            <input id="password" name="password" type="password" dir="ltr" autocomplete="current-password" required>
        </div>
        <button class="main">دخول</button>
    </form>
@endsection
