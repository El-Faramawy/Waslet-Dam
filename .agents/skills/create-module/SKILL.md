---
name: create-module
description: >-
  Scaffold a new domain module in Wasla2 following the exact Laravel 13 reference
  architecture (Model, Migration, Repository, Service, optional DTO, FormRequests,
  RESTful Resource Controller, Blade views, routes, and PSR-12/PHPCS/PHPMD verification).
  Use this skill when the user asks to add a new CRUD module.
---

# Create Module Runbook (Wasla2 Reference Pattern)

> Always confirm scope with the user first (e.g., Admin CRUD only vs Website + Admin, or whether an API endpoint is needed) — never add unrequested endpoints or authorization checks.

Follow these steps in order whenever creating a new domain module `{Domain}`:

## 1. Database & Model
1. Create migration `database/migrations/{timestamp}_create_{plural_snake}_table.php` with `declare(strict_types=1);` and typed closures.
2. Create `app/Models/{Domain}.php`:
   - `declare(strict_types=1);`
   - Explicit `protected $table = '{plural_snake}';`
   - Explicit `protected $fillable = [...]`
   - `protected function casts(): array`
   - Typed Eloquent relationships (`BelongsTo`, `HasMany`, etc.)

## 2. Repository Layer
3. Create `app/Repositories/{Domain}Repository.php`:
   - Inject `protected {Domain} $model` via constructor.
   - Keep **all** Eloquent queries inside the repository (`countAll`, `getDataTableQuery`, `findById`, `create`, `update`, `delete`, `deleteMultiple`).
   - Eager-load relations (`with(...)`) on list/DataTable queries to avoid `N+1`.

## 3. Service & Optional DTO
4. Create `app/Services/{Domain}/{Domain}Service.php`:
   - Inject `{Domain}Repository` via constructor.
   - Put business logic, `DB::transaction()`, `UploadTrait` calls, and DataTable formatting here.
   - Escape dynamic DB strings with `e(...)` inside HTML columns.
5. For multi-field site payloads, optionally create a `readonly class {Domain}DTO` in `app/Services/{Domain}/DTO/`.

## 4. Validation (FormRequests)
6. Create dedicated FormRequests (never validate inline in controllers):
   - `app/Http/Requests/Admin/{Domain}/Store{Domain}Request.php`
   - `app/Http/Requests/Admin/{Domain}/Update{Domain}Request.php`
   - Reuse `App\Http\Requests\Admin\Common\MultiDeleteRequest` for batch delete.

## 5. RESTful Resource Controller & Routes
7. Create `app/Http/Controllers/Admin/{Domain}Controller.php` with thin RESTful methods:
   - `index(Request $request): View|JsonResponse`
   - `create(): View`
   - `store(Store{Domain}Request $request): JsonResponse`
   - `edit({Domain} ${domain}): View`
   - `update(Update{Domain}Request $request, {Domain} ${domain}): JsonResponse`
   - `destroy({Domain} ${domain}): JsonResponse`
   - `multiDelete(MultiDeleteRequest $request): JsonResponse`
8. Register RESTful resource route + `multiDelete` in `routes/admin.php` inside the `admin` middleware group.
9. Add Arabic messages in `lang/ar/messages.php`.

## 6. Verification
10. Run inside `laradock-workspace-1`:
    ```bash
    ./vendor/bin/pint --test
    php artisan route:list
    php artisan view:clear
    ```
