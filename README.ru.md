<div align="center">

# API Response Viewer

**Лёгкий пакет для Laravel, который показывает ответы API в удобном HTML-виде в браузере и сохраняет JSON-ответы для API-клиентов.**

[![CI](https://github.com/ErfanVahabpour/api-response-viewer/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ErfanVahabpour/api-response-viewer/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777bb4?logo=php)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10--13.x-FF2D20?logo=laravel)](https://laravel.com/)
[![License](https://img.shields.io/badge/license-BSD--4--Clause-green.svg)](LICENSE.md)

🌐 **Документация:** [English](README.md) · [فارسی](README.fa.md) · [Deutsch](README.de.md) · **Русский**

</div>

---

## Содержание

- [Статус проекта](#статус-проекта)
- [Возможности](#возможности)
- [Требования](#требования)
- [Установка](#установка)
- [Согласование формата ответа](#согласование-формата-ответа)
- [Быстрый старт](#быстрый-старт)
- [Методы ответа](#методы-ответа)
- [Ответы с ошибками](#ответы-с-ошибками)
- [Примечание по безопасности](#примечание-по-безопасности)
- [Настройка и изменение представления](#настройка-и-изменение-представления)
- [Тесты](#тесты)
- [Поддержка проекта](#-поддержка-проекта)
- [Лицензия и отказ от ответственности](#-лицензия-и-отказ-от-ответственности)

## Статус проекта

Первая общедоступная версия до 1.0 — `0.1.0` — уже выпущена. Разработка продолжается; публичный API может измениться до выхода версии 1.0.

## Возможности

- Возвращает JSON, если запрос предпочитает JSON; в остальных случаях формирует удобный HTML-ответ для браузера.
- Показывает данные ответа, ошибки, метаданные, вложенные объекты и простые значения.
- Поддерживает фильтрацию строк, сворачиваемые вложенные секции, копирование исходного JSON и автоматическую, светлую и тёмную темы.
- Скрывает настраиваемые секретные поля и в таблицах, и в исходном JSON.
- Ограничивает число отображаемых строк и глубину вложенности с уведомлением о скрытых данных.
- Автоматически регистрирует Laravel Service Provider через Composer Package Discovery.
- Не использует внешние зависимости CSS или JavaScript.

## Требования

| Требование | Поддерживаемая версия |
| --- | --- |
| PHP | 8.3 или новее |
| Laravel | 10.x–13.x |

## Установка

Установите пакет через Composer:

```bash
composer require erfanvahabpour/api-response-viewer
```

Laravel автоматически обнаружит Service Provider.

## Согласование формата ответа

Пакет использует предпочитаемый Laravel тип содержимого из заголовка запроса `Accept`.

| Заголовок `Accept` | Ответ |
| --- | --- |
| `application/json` или другой предпочитаемый тип с суффиксом `+json` | JSON |
| `text/html` | HTML |
| Заголовок отсутствует, указан wildcard или выбран другой не-JSON тип | HTML |
| Методы ответа при `API_RESPONSE_VIEWER_ENABLED=false` | JSON |

В ответы JSON и HTML добавляется `Vary: Accept`. HTML-представление не меняет HTTP-код ответа.

## Быстрый старт

Добавьте trait ответов в контроллер или общий базовый класс контроллера:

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

При `Accept: application/json` клиент получает стандартный JSON-конверт. Браузер получает HTML-представление с теми же данными ответа.

### Успешный ответ со списком

Верните страницу пользователей с метаданными пагинации:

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

С заголовком `Accept: text/html` браузер показывает строки, вложенные статусы и метаданные пагинации:

![Успешный ответ с пагинацией в русской HTML-версии](docs/images/success-ru.png)

### Ошибка валидации

Используйте `failedJsonResponse()` при ошибке валидации. HTTP-статус и ошибки полей отображаются в HTML, а JSON-клиенты по-прежнему получают JSON:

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

![Ошибка валидации с HTTP 422 в русской HTML-версии](docs/images/error-ru.png)

## Методы ответа

Trait `HasApiResponses` предоставляет методы:

| Метод | Назначение |
| --- | --- |
| `jsonResponse()` | Стандартный ответ при успехе |
| `createdJsonResponse()` | Ответ при успехе, по умолчанию HTTP 201 |
| `failedJsonResponse()` | Ответ с ошибкой, сообщением и необязательными ошибками полей |
| `listJsonResponse()` | Ответ со страницами и метаданными пагинации |

Методы возвращают `Symfony\Component\HttpFoundation\Response`, поскольку согласование формата может дать JSON или HTML. Значения верхнего уровня `null` и пустые массивы удаляются из конверта ответа.

`listJsonResponse()` принимает `Illuminate\Pagination\LengthAwarePaginator`:

```php
return $this->listJsonResponse(
    paginator: $users,
    data: UserResource::collection($users),
    message: 'Users loaded',
);
```

## Ответы с ошибками

Используйте `ApiResponseException` для ожидаемых ошибок, которые должны иметь то же согласование JSON/HTML:

```php
use EFive\ApiResponseViewer\Exceptions\ApiResponseException;

throw new ApiResponseException(
    message: 'User was not found',
    status: 404,
    errors: ['user_id' => ['Unknown user']],
);
```

Laravel не записывает эту Exception в журнал. Используйте её для ожидаемых доменных ошибок; для непредвиденных ошибок оставьте стандартные типы Exception вашего приложения.

## Примечание по безопасности

HTML-страница показывает данные endpoint в браузере, который отправил запрос. Она не обходит аутентификацию и авторизацию. По умолчанию распространённые поля, например `password`, `token`, `api_key` и `authorization`, скрываются и в таблицах, и в исходном JSON. Настройте `redact_keys` для ваших данных и отключите HTML-рендеринг, если вывод в браузере не нужен. Скрытие защищает только отображение; не возвращайте секреты из endpoint.

## Настройка и изменение представления

Опубликуйте конфигурацию, чтобы отключить HTML-рендеринг:

```bash
php artisan vendor:publish --tag=api-response-viewer-config
```

Или задайте переменную окружения:

```dotenv
API_RESPONSE_VIEWER_ENABLED=false
```

Язык представления определяется языком приложения Laravel, если он поддерживается (`en`, `fa`, `de` или `ru`). Для персидского включается направление справа налево. Чтобы переопределить язык, задайте `API_RESPONSE_VIEWER_LOCALE=ru` или параметр `locale` в конфигурации. Для неподдерживаемых языков используется `fallback_locale` (по умолчанию английский). Чтобы опубликовать файлы переводов для изменения, выполните `php artisan vendor:publish --tag=api-response-viewer-lang`.

Настройте приватность и ограничения отображения в опубликованном файле `config/api-response-viewer.php`:

```php
'redact_keys' => ['password', 'token', 'api_key'],
'redact_value' => '[REDACTED]',
'max_rows' => 100,
'max_depth' => 6,
```

Ключи `redact_keys` сравниваются без учёта регистра; поддерживаются имена camelCase. Ограничение строк действует на строки таблиц, поля объектов и списки простых значений на каждом уровне. Ограничение глубины применяется к вложенным таблицам. Укажите `0`, чтобы отключить любое из ограничений. Исходный JSON сохраняет полную структуру, но скрывает заданные значения, поэтому ограничения сокращают только таблицы. Скрытое и усечённое содержимое отмечается в интерфейсе.

Чтобы изменить HTML, опубликуйте представление пакета:

```bash
php artisan vendor:publish --tag=api-response-viewer-views
```

Затем измените файл `resources/views/vendor/api-response-viewer/response.blade.php`.

Если форматированием ответов управляет ваше приложение, используйте напрямую `HtmlTableResponse::shouldRenderHtmlTable($request)` и `HtmlTableResponse::make($payload, $status, request: $request)`.

## Тесты

Установите зависимости для разработки и запустите набор тестов PHPUnit:

```bash
composer install
composer test
```

CI проверяет Laravel 10–13 с соответствующими версиями Testbench, а также PHP 8.3, 8.4 и 8.5 на Laravel 13.



## 💖 Поддержка проекта

Если этот пакет помогает вам разрабатывать приложения на Laravel, поддержите его дальнейшее развитие и сопровождение:

- 👤 **Автор**: [Erfan Vahabpour](https://erfanvahabpour.ir/)
- 📧 **Электронная почта**: [info@efive.net](mailto:info@efive.net)
- 🌐 **Сайт**: [efive.net](https://efive.net/)
- ☕ **Пожертвование**: [Aqayepardakht (آقای پرداخت)](https://aqayepardakht.ir/efive)

---

## 📄 Лицензия и отказ от ответственности

- **Лицензия**: пакет распространяется по [лицензии BSD 4-Clause](LICENSE.md).
- **Отказ от ответственности**: это независимый пакет сообщества для Laravel. Он официально не связан с проектом Laravel, не сопровождается и не одобрен командой Laravel.
