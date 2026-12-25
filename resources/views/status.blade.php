<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PulseMind HR</title>
    <style>
        @font-face { font-family: Tajawal; font-weight: 400; src: url(/fonts/tajawal-400.woff) format("woff"); }
        @font-face { font-family: Tajawal; font-weight: 700; src: url(/fonts/tajawal-700.woff) format("woff"); }
        body { margin: 0; padding: 32px 20px; color: #17323a; background: #eef5f4; font: 400 1.05rem/1.7 Tajawal, Tahoma, sans-serif; }
        main { max-width: 460px; margin: 0 auto; padding: 24px; border-radius: 16px; background: #fff; }
        h1 { margin: 0 0 4px; font-size: 1.5rem; }
        p { margin: 0 0 18px; color: #4d6a70; }
        dl { display: grid; grid-template-columns: 1fr auto; gap: 10px 16px; margin: 0; }
        dd { margin: 0; color: #0d6b66; font-weight: 700; }
    </style>
</head>
<body>
    <main>
        <h1>PulseMind HR</h1>
        <p>المرحلة الأولى: قاعدة البيانات تعمل. الشاشات في المرحلة القادمة.</p>
        <dl>
            @foreach ($counts as $label => $count)
                <dt>{{ $label }}</dt><dd>{{ $count }}</dd>
            @endforeach
        </dl>
    </main>
</body>
</html>
