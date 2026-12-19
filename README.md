# Library Management API

A Laravel 12 REST API for managing physical and digital library operations, including purchases, borrowing, seat reservations, author publishing workflows and payments.

## Overview

The system supports readers, authors, content reviewers, library employees and administrators. Its documented backend design includes role-based authorization, inventory locking, scheduled expiration of pending payments and digital loans, fines, author commissions and Stripe webhook handling.

## Technology stack

PHP, Laravel 12, Sanctum, MySQL, Stripe and Railway.

## Getting started

Install PHP 8.2+, Composer and MySQL. Use Stripe test credentials for local development.

```bash
git clone https://github.com/alndafm03/library-management-api.git
cd library-management-api
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database and Stripe variables using [.env.example](.env.example). On a fresh local database:

```bash
php artisan migrate --seed
php artisan serve
```

Inspect the actual API routes using `php artisan route:list --path=api`. Run the scheduler separately with `php artisan schedule:work`.

## Try the account API

[![Account API tests](https://github.com/alndafm03/library-management-api/actions/workflows/account-api.yml/badge.svg?branch=main)](https://github.com/alndafm03/library-management-api/actions/workflows/account-api.yml)

With the local server running, compare a public health check with a private account request:

```bash
base=http://127.0.0.1:8000
curl -i "$base/up"
curl -i -H 'Accept: application/json' "$base/api/profile"
```

```mermaid
flowchart LR
    Client -->|GET /up| Health[200 OK]
    Client -->|GET /api/profile| Sanctum
    Sanctum -->|Guest| Error[401 JSON message]
    Sanctum -->|Valid token| Profile[Profile data with roles]
```

| GET path | Access | Result |
| --- | --- | --- |
| `/up` | Public | Application health |
| `/api/profile` | Authenticated user | Current user under `data` |
| `/api/favorites` | Authenticated user | Saved books |
| `/api/cart` | Authenticated user | Current cart |
| `/api/orders` | Authenticated user | Order history |
| `/api/purchases` | Authenticated user | Purchases |
| `/api/borrowings` | Authenticated user | Borrowing history |

For a signed-in request, set `TOKEN` locally to a valid Sanctum token and run:

```bash
curl -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" "$base/api/profile"
```

Run the [focused suite](tests/Feature/GuestAccountAccessTest.php) with `vendor/bin/phpunit tests/Feature/GuestAccountAccessTest.php`. It checks the public health response and six guest rejections. It does not exercise payment processing or signed-in data retrieval.

## Architecture and validation

- Controllers, request validation, API resources and middleware: `app/Http/`.
- Domain models and authorization policies: `app/Models/` and `app/Policies/`.
- Payment and cart workflows: `app/Services/`.
- Database schema: `database/migrations/`.

Run `php artisan test` for the full local suite.

**Deployment URL recorded by the project:** [Railway](https://pro-1-production.up.railway.app).

## Detailed documentation (Arabic)

واجهة برمجية (API) متكاملة لمنصة مكتبة رقمية وورقية، مبنية باستخدام **Laravel 12**. يدعم النظام بيع الكتب وإعارتها (ورقيًا ورقميًا)، سير عمل نشر المؤلفين، حجز المقاعد، الغرامات، الدفع عبر Stripe، وطبقة إدارية متعددة الأدوار — كل ذلك عبر واجهة API نظيفة ومُنظّمة.
رابط النشر الفعلي: **Railway** — `https://pro-1-production.up.railway.app`

---

## 🎯 نظرة عامة

يحاكي هذا المشروع بيئة مكتبة واقعية يتفاعل فيها **خمسة أدوار مستخدمين مختلفة** مع نفس الكتالوج الأساسي، ولكل دور مجموعة صلاحيات وسير عمل مختلف:

| الدور | ماذا يستطيع أن يفعل |
|---|---|
| **القارئ (Reader)** | تصفح/البحث عن الكتب، الشراء أو الإعارة (ورقي/رقمي)، حجز المقاعد، إضافة تقييمات ومراجعات، متابعة الطلبات والغرامات |
| **المؤلف (Author)** | التقديم ليصبح مؤلفًا، إضافة كتبه وإدارتها، متابعة المبيعات والأرباح |
| **موظف مراجعة المحتوى** | مراجعة طلبات المؤلفين والموافقة عليها أو رفضها |
| **موظف المكتبة** | إدارة النسخ الورقية، تنفيذ عمليات البيع/الإعارة الحضورية، معالجة الإرجاع، التحقق من الدفعات، إدارة الغرامات |
| **الأدمن (Admin)** | إدارة المستخدمين والموظفين والمؤلفين والعروض والتصنيفات وإعدادات النظام، ومتابعة إحصائيات المنصة |

تتولى الواجهة البرمجية التعقيد التشغيلي وراء هذه العمليات: قفل المخزون لمنع البيع الزائد، الانتهاء التلقائي للطلبات غير المدفوعة والإعارات الرقمية المتأخرة، حساب الغرامات، تتبع عمولات المؤلفين، والتحقق من الدفع عبر Stripe webhooks.

---

## ✨ أبرز الميزات

- 🔐 **تحكم بالصلاحيات حسب الدور** عبر middleware مخصص لكل دور
- 🛒 **سلة شراء وإتمام طلب** تدعم سلال مختلطة (شراء + إعارة، ورقي + رقمي)
- 📖 **نظام إعارة مزدوج** — نسخ ورقية (بتواريخ استحقاق وغرامات) وإعارة رقمية (بانتهاء تلقائي)
- 💳 **تكامل دفع عبر Stripe** مع التحقق من توقيع الـ webhook، ومهمة مجدولة لإنهاء الدفعات المعلقة تلقائيًا
- 🪑 **نظام حجز مقاعد** مع قفل على مستوى الصف (row-level locking) لمنع الحجز المزدوج
- ✍️ **سير عمل نشر المؤلفين** — تقديم ← مراجعة محتوى ← قبول/رفض ← نشر
- 💰 **منطق غرامات وعمولات آلي** للإرجاع المتأخر وأرباح المؤلفين
- ⭐ **تقييمات ومراجعات**، مقتصرة على من اشترى/استعار الكتاب فعليًا
- 🔔 **نظام إشعارات** لأحداث الطلبات والدفع وحالة المراجعة
- 📊 **لوحة تحكم للأدمن** بإحصائيات مجمّعة عن المنصة
- 🔎 **بحث وتصفية** عبر الكتب والتصنيفات والعروض

---

## 🏗️ المعمارية والتقنيات المستخدمة

- **الإطار (Framework):** Laravel 12.39
- **المصادقة (Auth):** Laravel Sanctum (توكن API)
- **قاعدة البيانات:** MySQL
- **الدفع:** Stripe (Checkout Sessions + Webhooks)
- **الاستضافة:** Railway
- **الصلاحيات:** Laravel Policies + middleware حسب الدور
- **أمان التزامن (Concurrency):** قفل تشاؤمي (`lockForUpdate`) على العمليات الحساسة للمخزون (نسخ الكتب، المقاعد)
- **المهام المجدولة:** أوامر Artisan (`payments:expire-stale`، انتهاء الإعارة الرقمية) تعمل عبر Scheduler

### الكيانات الأساسية في النظام

```
User ──< Order ──< OrderItem >── Book ──< BorrowOption
  │         │                     │
  │         └──< Payment          ├──< BookFeedback
  │                                ├──< Seat / Reservation
  ├──< Borrowing (ورقي/رقمي)      ├──< BookCategory
  ├──< AuthorRequest                └──< Offer
  ├──< Notification
  └──< UserActivity
```

---

## 🚀 التشغيل محليًا

### المتطلبات

- PHP 8.2+
- Composer
- MySQL 8+
- حساب Stripe (مفاتيح وضع الاختبار كافية للتطوير المحلي)

### خطوات التثبيت

```bash
# 1. استنساخ المستودع
git clone https://github.com/alndafm03/library-management-api.git
cd library-management-api

# 2. تثبيت الحزم
composer install

# 3. نسخ ملف البيئة وإعداده
cp .env.example .env
php artisan key:generate

# 4. ضبط بيانات قاعدة البيانات ومفاتيح Stripe في .env
# DB_DATABASE, DB_USERNAME, DB_PASSWORD
# STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET

# 5. تشغيل المايجريشن وزرع بيانات تجريبية
php artisan migrate --seed

# 6. تشغيل السيرفر المحلي
php artisan serve
```

### متغيرات البيئة

راجع ملف [`.env.example`](.env.example) للقائمة الكاملة. أهم المتغيرات:

```env
APP_NAME="Library Management System"
APP_ENV=local
APP_KEY=
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=library_db
DB_USERNAME=root
DB_PASSWORD=

STRIPE_KEY=your_stripe_publishable_key
STRIPE_SECRET=your_stripe_secret_key
STRIPE_WEBHOOK_SECRET=your_stripe_webhook_secret

PAYMENT_PENDING_EXPIRY_MINUTES=30
```


### تشغيل الجدولة (لانتهاء الدفعات/الإعارات تلقائيًا)

```bash
php artisan schedule:work
```

---

## 📡 أمثلة من [مسارات الواجهة](routes/api.php)

| الصلاحية | المسار |
|---|---|
| زائر | `GET /api/books` |
| مستخدم مسجّل | `POST /api/cart/items` و`POST /api/cart/checkout` |
| مؤلف | `GET /api/author/earnings` |
| موظف المكتبة | `GET /api/employee/library/reservations` |
| موظف المحتوى | `POST /api/employee/content/books/{book}/approve` |
| مدير | `GET /api/admin/dashboard` |
| إشعارات Stripe | `POST /api/stripe/webhook` |

## 🧪 الاختبارات

لفحص استجابة التطبيق ورفض طلبات الزوار إلى مسارات الحساب الستة، شغّل الأمر التالي.

```bash
vendor/bin/phpunit tests/Feature/GuestAccountAccessTest.php
```

## 🧹 جودة الكود

```bash
# تنسيق الكود (Laravel Pint)
./vendor/bin/pint

```

---

## 🗺️ خطة التطوير القادمة

- [ ] إضافة تغطية اختبارات آلية لسير عمل نشر المؤلفين
- [ ] تحديد معدل الطلبات (Rate limiting) على مسارات البحث والتصفية
- [ ] بحث نصي كامل (اسم المؤلف + العنوان) عبر فهرسة مخصصة
- [ ] خط CI (GitHub Actions) يشغّل Pint + Larastan + الاختبارات على كل Pull Request

---


## 👤 المطوّر

**Mohammad Al-Nadaf**
[LinkedIn](https://www.linkedin.com/in/mohmmad-alndaf-7b4358368?utm_source=share_via&utm_content=profile&utm_medium=member_android)  · [GitHub](https://github.com/alndafm03)
