<div align="center" dir="rtl">

# نمایشگر پاسخ API

**یک پکیج سبک لاراول برای نمایش خوانای پاسخ‌های API به‌صورت HTML در مرورگر، با حفظ پاسخ JSON برای کلاینت‌های API.**

[![CI](https://github.com/ErfanVahabpour/api-response-viewer/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ErfanVahabpour/api-response-viewer/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777bb4?logo=php)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10--13.x-FF2D20?logo=laravel)](https://laravel.com/)
[![License](https://img.shields.io/badge/license-BSD--4--Clause-green.svg)](LICENSE.md)

🌐 **مستندات:** [English](README.md) · **فارسی** · [Deutsch](README.de.md) · [Русский](README.ru.md)

</div>

---

<div dir="rtl">

## فهرست مطالب

- [وضعیت پروژه](#وضعیت-پروژه)
- [قابلیت‌ها](#قابلیت‌ها)
- [نیازمندی‌ها](#نیازمندیها)
- [نصب](#نصب)
- [مذاکرهٔ نوع محتوا](#مذاکره-نوع-محتوا)
- [شروع سریع](#شروع-سریع)
- [متدهای پاسخ](#متدهای-پاسخ)
- [پاسخ خطاها](#پاسخ-خطاها)
- [نکتهٔ امنیتی](#نکته-امنیتی)
- [تنظیمات و سفارشی‌سازی view](#تنظیمات-و-سفارشیسازی-view)
- [اجرای تست‌ها](#اجرای-تستها)
- [حمایت مالی و پشتیبانی](#-حمایت-مالی-و-پشتیبانی)
- [مجوز و سلب مسئولیت](#-مجوز-و-سلب-مسئولیت)

## وضعیت پروژه

اولین نسخهٔ عمومی پیش از 1.0 با شمارهٔ `0.1.0` منتشر شده است. توسعهٔ پکیج ادامه دارد و API عمومی آن ممکن است تا انتشار نسخهٔ 1.0 تغییر کند.

## قابلیت‌ها

- در صورت ترجیح JSON در درخواست، پاسخ JSON می‌دهد؛ در غیر این صورت پاسخ را به‌شکل HTML خوانا برای مرورگر نمایش می‌دهد.
- داده‌ها، خطاها، metadata، آبجکت‌های تو‌در‌تو و مقادیر ساده را نمایش می‌دهد.
- فیلتر ردیف‌ها، بخش‌های تاشوی تو‌در‌تو، کپی JSON خام و انتخاب پوستهٔ خودکار، روشن یا تیره را فراهم می‌کند.
- فیلدهای حساس را با تنظیمات دلخواه در جدول و JSON خام مخفی می‌کند.
- تعداد ردیف‌ها و عمق داده‌های تو در تو را محدود می‌کند و هنگام مخفی‌شدن داده پیام می‌دهد.
- Service Provider را از طریق Package Discovery لاراول به‌صورت خودکار ثبت می‌کند.
- به CSS یا JavaScript خارجی وابسته نیست.

## نیازمندی‌ها

| نیازمندی | نسخهٔ پشتیبانی‌شده |
| --- | --- |
| PHP | نسخهٔ 8.3 یا جدیدتر |
| Laravel | نسخه‌های 10 تا 13 |

## نصب

پکیج را با Composer نصب کنید:

```bash
composer require erfanvahabpour/api-response-viewer
```

لاراول Service Provider را به‌صورت خودکار شناسایی می‌کند.

## مذاکرهٔ نوع محتوا

پکیج نوع محتوای ترجیحی را از هدر `Accept` با سازوکار لاراول بررسی می‌کند.

| هدر `Accept` درخواست | پاسخ |
| --- | --- |
| `application/json` یا نوع ترجیحی دیگری با پسوند `+json` | JSON |
| `text/html` | HTML |
| هدر خالی، wildcard یا نوع ترجیحی غیر JSON | HTML |
| استفاده از متدهای پاسخ همراه با `API_RESPONSE_VIEWER_ENABLED=false` | JSON |

پاسخ‌های JSON و HTML هر دو هدر `Vary: Accept` دارند. نمای HTML کد وضعیت پاسخ را تغییر نمی‌دهد.

## شروع سریع

Trait پاسخ را به یک Controller یا کلاس پایهٔ مشترک اضافه کنید:

```php
use EFive\ApiResponseViewer\Concerns\HasApiResponses;
use Symfony\Component\HttpFoundation\Response;

class ShowUserController extends Controller
{
    use HasApiResponses;

    public function __invoke(): Response
    {
        return $this->jsonResponse(
            data: ['id' => 42, 'name' => 'Ada'],
            message: 'User loaded',
        );
    }
}
```

درخواست دارای `Accept: application/json` همان envelope استاندارد JSON را می‌گیرد. درخواست مرورگر نمای HTML را با همان داده‌های پاسخ دریافت می‌کند.

### نمونهٔ پاسخ موفق برای فهرست

یک صفحه از کاربران را همراه با metadata صفحه‌بندی برگردانید:

```php
return $this->jsonResponse(
    data: [
        [
            'id' => 'USR-1042',
            'name' => 'Amara Hassan',
            'email' => 'amara.hassan@example.test',
            'department' => 'Product',
            'status' => ['id' => 'active', 'name' => 'Active'],
        ],
        [
            'id' => 'USR-1038',
            'name' => 'Daniel Meyer',
            'email' => 'daniel.meyer@example.test',
            'department' => 'Finance',
            'status' => ['id' => 'active', 'name' => 'Active'],
        ],
    ],
    message: 'Users loaded successfully',
    meta: ['current_page' => 1, 'last_page' => 3, 'per_page' => 2, 'total' => 5],
);
```

با هدر `Accept: text/html`، مرورگر ردیف‌ها، وضعیت تو‌در‌تو و metadata صفحه‌بندی را نمایش می‌دهد:

![پاسخ موفق صفحه‌بندی‌شده در نمایشگر HTML فارسی](docs/images/success-fa.png)

### نمونهٔ خطای اعتبارسنجی

برای خطای اعتبارسنجی از `failedJsonResponse()` استفاده کنید. وضعیت HTTP و خطاهای فیلد در نمای HTML نمایش داده می‌شوند و کلاینت‌های JSON همچنان JSON دریافت می‌کنند:

```php
return $this->failedJsonResponse(
    message: 'The submitted form has errors.',
    errors: [
        'email' => ['The email address is already associated with another account.'],
        'name' => ['The name field is required.'],
    ],
    status: 422,
);
```

![پاسخ خطای اعتبارسنجی با وضعیت HTTP 422 در نمایشگر HTML فارسی](docs/images/error-fa.png)

## متدهای پاسخ

Trait با نام `HasApiResponses` این متدها را فراهم می‌کند:

| متد | کاربرد |
| --- | --- |
| `jsonResponse()` | پاسخ موفق استاندارد |
| `createdJsonResponse()` | پاسخ موفق با وضعیت پیش‌فرض HTTP 201 |
| `failedJsonResponse()` | پاسخ خطا با پیام و خطاهای اختیاری فیلدها |
| `listJsonResponse()` | پاسخ صفحه‌بندی‌شده همراه با metadata صفحه‌بندی |

این متدها `Symfony\Component\HttpFoundation\Response` برمی‌گردانند، چون مذاکرهٔ نوع محتوا می‌تواند JSON یا HTML تولید کند. مقادیر `null` و آرایه‌های خالی در سطح بالای envelope حذف می‌شوند.

متد `listJsonResponse()` یک `Illuminate\Pagination\LengthAwarePaginator` می‌گیرد:

```php
return $this->listJsonResponse(
    paginator: $users,
    data: UserResource::collection($users),
    message: 'Users loaded',
);
```

## پاسخ خطاها

برای خطاهای مورد انتظار که باید همین مذاکرهٔ JSON/HTML را داشته باشند، از `ApiResponseException` استفاده کنید:

```php
use EFive\ApiResponseViewer\Exceptions\ApiResponseException;

throw new ApiResponseException(
    message: 'User was not found',
    status: 404,
    errors: ['user_id' => ['Unknown user']],
);
```

این Exception توسط Laravel گزارش نمی‌شود. از آن برای خطاهای مورد انتظار دامنه استفاده کنید و برای خطاهای پیش‌بینی‌نشده از Exceptionهای معمول برنامه استفاده کنید.

## نکتهٔ امنیتی

صفحهٔ HTML داده‌های endpoint را به مرورگر درخواست‌کننده نمایش می‌دهد و احراز هویت یا مجوزها را دور نمی‌زند. به‌صورت پیش‌فرض فیلدهای رایجی مانند `password`، `token`، `api_key` و `authorization` هم در جدول و هم در JSON خام مخفی می‌شوند. گزینهٔ `redact_keys` را متناسب با payloadهای خود تنظیم کنید و اگر نمایش مرورگری را نمی‌خواهید، رندر HTML را غیرفعال کنید. مخفی‌سازی فقط برای نمایش است؛ از بازگرداندن اطلاعات محرمانه در endpoint پرهیز کنید.

## تنظیمات و سفارشی‌سازی view

برای غیرفعال‌کردن رندر HTML، فایل تنظیمات را منتشر کنید:

```bash
php artisan vendor:publish --tag=api-response-viewer-config
```

یا متغیر محیطی زیر را تنظیم کنید:

```dotenv
API_RESPONSE_VIEWER_ENABLED=false
```

زبان نمای HTML در صورت پشتیبانی از تنظیم زبان برنامهٔ Laravel پیروی می‌کند (`en`، `fa`، `de` یا `ru`). زبان فارسی با چیدمان راست‌به‌چپ نمایش داده می‌شود. برای تغییر زبان می‌توانید `API_RESPONSE_VIEWER_LOCALE=fa` یا گزینهٔ `locale` در تنظیمات را تعیین کنید. زبان‌های پشتیبانی‌نشده از `fallback_locale` استفاده می‌کنند که پیش‌فرض آن انگلیسی است. برای سفارشی‌کردن ترجمه‌ها اجرا کنید: `php artisan vendor:publish --tag=api-response-viewer-lang`.

حریم خصوصی و محدودیت‌های نمایش را در فایل منتشرشدهٔ `config/api-response-viewer.php` تنظیم کنید:

```php
'redact_keys' => ['password', 'token', 'api_key'],
'redact_value' => '[REDACTED]',
'max_rows' => 100,
'max_depth' => 6,
```

کلیدهای `redact_keys` بدون حساسیت به بزرگی حروف بررسی می‌شوند و نام‌های camelCase را نیز می‌پذیرند. محدودیت ردیف برای ردیف‌ها، فیلدهای آبجکت و فهرست مقادیر در هر سطح اعمال می‌شود؛ محدودیت عمق بر جدول‌های تو در تو اعمال می‌شود. برای برداشتن هر محدودیت مقدار `0` را قرار دهید. JSON خام ساختار کامل را نگه می‌دارد اما مقادیر حساس را مخفی می‌کند؛ بنابراین محدودیت‌ها فقط روی جدول‌ها اعمال می‌شوند. هنگام مخفی‌شدن یا کوتاه‌شدن محتوا پیام نمایش داده می‌شود.

برای سفارشی‌کردن HTML، view پکیج را منتشر کنید:

```bash
php artisan vendor:publish --tag=api-response-viewer-views
```

سپس فایل `resources/views/vendor/api-response-viewer/response.blade.php` را ویرایش کنید.

اگر قالب پاسخ را خودتان مدیریت می‌کنید، مستقیماً از `HtmlTableResponse::shouldRenderHtmlTable($request)` و `HtmlTableResponse::make($payload, $status, request: $request)` استفاده کنید.

## اجرای تست‌ها

وابستگی‌های توسعه را نصب و مجموعهٔ تست‌های PHPUnit را اجرا کنید:

```bash
composer install
composer test
```

CI نسخه‌های Laravel 10 تا 13 را با نسخه‌های متناظر Testbench و PHPهای 8.3، 8.4 و 8.5 را روی Laravel 13 بررسی می‌کند.

</div>


<div dir="rtl">

## 💖 حمایت مالی و پشتیبانی

اگر این پکیج در توسعهٔ APIهای لاراول برایتان مفید است، لطفاً از نگهداری و توسعهٔ آن حمایت کنید:

- 👤 **نویسنده**: [عرفان وهاب‌پور](https://erfanvahabpour.ir/)
- 📧 **ایمیل**: [info@efive.net](mailto:info@efive.net)
- 🌐 **وب‌سایت**: [efive.net](https://efive.net/)
- ☕ **حمایت مالی**: [آقای پرداخت (Aqayepardakht)](https://aqayepardakht.ir/efive)

---

## 📄 مجوز و سلب مسئولیت

- **مجوز**: این پروژه تحت [مجوز BSD 4-Clause](LICENSE.md) منتشر شده است.
- **سلب مسئولیت**: این پکیج یک پروژهٔ مستقل جامعه‌محور برای Laravel است؛ به پروژهٔ Laravel وابسته نیست و توسط آن نگهداری یا تأیید نمی‌شود.

</div>
