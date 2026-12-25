{{-- Laravel has its own English 404, 419 ... pages and prefers them to this file, so 404.blade.php and the others only point here. --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تعذّر فتح الصفحة | PulseMind HR</title>
    <link rel="stylesheet" href="/css/app.css?v=2">
</head>
<body>
    <main>
        <h1>تعذّر فتح الصفحة</h1>
        <p class="lead">{{ [
            403 => 'هذه الصفحة ليست ضمن صلاحيات حسابك.',
            404 => 'لا توجد صفحة بهذا العنوان.',
            419 => 'بقيت الصفحة مفتوحة مدة طويلة. ارجع وافتحها من جديد، ولم نحفظ ما كتبته.',
            429 => 'محاولات كثيرة في وقت قصير. انتظر دقيقة ثم حاول مرة أخرى.',
        ][$exception->getStatusCode()] ?? 'لم نتمكن من تنفيذ الطلب.' }}</p>
        <p class="foot"><a href="/">رجوع إلى الرئيسية</a></p>
    </main>
</body>
</html>
