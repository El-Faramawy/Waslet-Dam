# Wasla2 — Project Agent Rules (Laravel 13 Reference)

## Project Overview

Wasla2 is a **Laravel 13 (PHP 8.3+)** reference web application consisting of:
1. **Admin Dashboard (`routes/admin.php`)** — session-based (`admin` guard) CRUD management using thin RESTful resource controllers, Services, Repositories, and DataTables.
2. **Public Website (`routes/web.php`)** — public-facing Blade pages and forms.

> **Important Agent Rule:** Never invent or add unrequested architectural layers, packages, API endpoints (`routes/api.php`), or RBAC/permissions without explicitly asking the user first!

---

## Architecture — Request Flow

```text
Route (admin.php / web.php — RESTful resource + multiDelete)
  └── FormRequest (input validation only — never inline in controllers)
        └── Controller (thin: HTTP request -> Service -> View or JsonResponse)
              └── Service (business logic, transactions, UploadTrait, DataTable setup)
                    └── Repository (all Eloquent queries; Model injected via constructor)
                          └── Model ($table, $fillable, $hidden, casts(), relations)
```

| Layer | Responsibility |
|---|---|
| **Route** | RESTful resource (`Route::resource`) + `multiDelete` routes. |
| **FormRequest** | Validation rules only. Grouped in `app/Http/Requests/Admin/{Domain}/` or `app/Http/Requests/Site/{Domain}/`. |
| **Controller** | Receives validated request -> calls Service -> returns `View` or `JsonResponse`. Keep methods thin (2–8 lines). |
| **Service** | Business logic, `DB::transaction()`, `UploadTrait`, DTO mapping, DataTable formatting. |
| **Repository** | All Eloquent queries. Inject the Model via constructor (`protected Model $model`). Never query Eloquent directly from Controllers or Services. |
| **Model** | Explicit `protected $table`, `protected $fillable` (never `$guarded = []`), `$hidden`, `casts(): array`, typed relations. |
| **Exception** | Use `App\Exceptions\BusinessException($errorKey, $statusCode)` or `DomainException` for domain/business rule violations. |

---

## Folder Structure

```text
app/
├── Exceptions/
│   └── BusinessException.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/         # Session-auth admin dashboard controllers (no RBAC/authorization checks currently)
│   │   └── Site/          # Public website controllers
│   ├── Middleware/        # Admin session middleware
│   ├── Requests/
│   │   ├── Admin/         # Grouped by domain + Common/MultiDeleteRequest
│   │   └── Site/          # Grouped by domain
│   └── helper.php         # Shared DRY helpers (setting, admin, get_file, my_toaster, table*, whatsappNumber)
├── Models/
├── Providers/
├── Repositories/          # Concrete repositories (*Repository.php)
├── Services/
│   └── {Domain}/
│       ├── {Domain}Service.php
│       └── DTO/           # Readonly PHP 8.3 DTOs where helpful
└── Traits/
    └── UploadTrait.php
```

---

## Base Reference Modules Included

| Module | Description |
|---|---|
| **Auth** | Admin session login / logout (`admin` guard — no RBAC/permissions checks) |
| **Admin** | Admin users CRUD + Profile update (`ProfileController`) |
| **City** | 27 Egyptian governorates CRUD + `CitySeeder` |
| **ContactMessage** | Contact inquiries with mark-as-read, admin notes, and WhatsApp helper |
| **Setting** | Platform identity, logo/favicon uploads, contact info, socials, static pages |

---

## Mandatory Standards (SOLID, Clean Code, PSR-12, PHPCS, PHPMD)

### ✅ DOs
- Ask the user before adding any new architectural layer, API routes, RBAC/permissions, or Composer package.
- Use `declare(strict_types=1);` and explicit parameter/return type hints on every PHP file and method.
- Follow **SOLID** pragmatically (Single Responsibility per layer, Constructor Dependency Injection, DRY helpers).
- Use **full, descriptive variable names** (`$contactMessage`, `$admin`, `$exception`, `$city`) — never single-letter variables (`$m`, `$c`, `$e`, `$k`, `$v`).
- Always use dedicated `FormRequest` classes (`$request->validated()` — never `$request->all()`).
- Always inject Eloquent Models through Repository constructors and eager-load relations (`with(...)`) to prevent `N+1` queries.
- Escape database strings with `e(...)` inside DataTables HTML columns when `escapeColumns([])` is used.
- Use `__('messages.*')` keys from `lang/ar/messages.php` for user-facing feedback.
- Use `Js::from($value)` or `data-*` attributes in Blade when passing dynamic strings to JS.
- Follow **PSR-12** strictly and verify against `pint.json`, `phpcs.xml`, and `phpmd.xml`.

### ❌ DON'Ts
- Do **not** add unrequested files/features (like `routes/api.php`, `ApiResponse`, or RBAC/permissions) without asking the user first.
- Do **not** add authorization/permission checks (`adminCan`, `Role`, `canAccess*`) to Admin unless requested by the user.
- Do **not** validate inline inside controllers via `$request->validate()` or `Validator::make()`.
- Do **not** run direct Eloquent queries inside Controllers or Services.
- Do **not** use single-letter variable names or leave unused imports, dead methods, or IDE folders (`.idea/`).

---

## Code Quality & Verification Commands

Run inside Docker workspace (`laradock-workspace-1` at `/var/www/Projects/wasla/Wasla2`):

```bash
# Laravel Pint (PSR-12 formatting)
./vendor/bin/pint --test

# PHPCS (PSR-12 ruleset in phpcs.xml)
./vendor/bin/phpcs

# PHPMD (Clean code ruleset in phpmd.xml)
./vendor/bin/phpmd ./app text phpmd.xml

# Route & syntax checks
php artisan route:list
php artisan view:clear
```
