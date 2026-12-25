<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1f2b45">
    <title>@yield('title') | PulseMind HR</title>
    <link rel="stylesheet" href="/css/app.css?v=2">
    <script src="/js/app.js?v=2" defer></script>
</head>
<body>
    <header class="bar">
        <a class="brand" href="/">
            <svg viewBox="0 0 34 20" width="34" height="20" aria-hidden="true"><path d="M1 11h8l3-7 5 14 4-10 2 3h10"/></svg>
            <span dir="ltr">PulseMind HR</span>
        </a>
        @if (auth()->user())
            <form method="post" action="/logout">
                @csrf
                <button class="quiet">خروج</button>
            </form>
        @endif
    </header>
    <main>
        @if (session('notice'))
            <p class="notice" role="status">{{ session('notice') }}</p>
        @endif
        @yield('content')
    </main>
</body>
</html>
