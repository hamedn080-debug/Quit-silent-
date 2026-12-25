# Quit-silent- / PulseMind HR

منصة بحثية (نموذج أولي) للرصد المبكر لمؤشرات الاستقالة الصامتة: نبض أسبوعي من أربعة أسئلة، تقرير مجمّع للفريق، وسجل تدخلات.

Laravel 13 (PHP 8.3) + MySQL 8.0.19 أو أحدث + Blade. ما في Node.

| الملف | فيه شنو |
|---|---|
| [docs/research-plan.md](docs/research-plan.md) | خطة البحث المعدلة |
| [docs/build-plan.md](docs/build-plan.md) | خطة التنفيذ المطابقة لها، والمراحل |
| [docs/phase-1.md](docs/phase-1.md) | المرحلة الأولى: الجداول، التشغيل، والتأكد |
| [docs/phase-2.md](docs/phase-2.md) | المرحلة الثانية: شاشات الموظف، بالصور |

## التشغيل على جهازك

```bash
composer install
cp .env.example .env
php artisan key:generate
# أنشئ قاعدة باسم pulsemind وعدّل DB_USERNAME و DB_PASSWORD في .env
php artisan migrate:fresh --seed
php artisan serve
```

افتح http://127.0.0.1:8000 وادخل بـ `emp1@example.com` وكلمة المرور `password`.

كل البيانات الموجودة تجريبية ومخترعة. ملف `.env` ما بيترفع أبداً.
