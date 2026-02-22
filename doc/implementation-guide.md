# Approval Engine — Implementation Guide

> **Audience**: Developers deploying this module to a running Laravel 10 application.
>
> **IMPORTANT**: This guide assumes the target application is already live. It avoids
> `composer update/install/require` to prevent breaking manually-adjusted dependencies.
> All steps are manual copy-and-configure operations. Database migrations create **new**
> tables only (safe for existing data).

---

## Table of Contents

1. [Pre-flight Checklist](#1-pre-flight-checklist)
2. [Step 1 — Copy the Module Folder](#2-step-1--copy-the-module-folder)
3. [Step 2 — Register PSR-4 Autoload](#3-step-2--register-psr-4-autoload)
4. [Step 3 — Regenerate Autoload Map](#4-step-3--regenerate-autoload-map)
5. [Step 4 — Register the Service Provider](#5-step-4--register-the-service-provider)
6. [Step 5 — Publish / Copy Configuration](#6-step-5--publish--copy-configuration)
7. [Step 6 — Run Database Migrations](#7-step-6--run-database-migrations)
8. [Step 7 — Add Admin Controllers](#8-step-7--add-admin-controllers)
9. [Step 8 — Add Blade Views](#9-step-8--add-blade-views)
10. [Step 9 — Add Web Routes](#10-step-9--add-web-routes)
11. [Step 10 — Implement HRM Resolver](#11-step-10--implement-hrm-resolver)
12. [Step 11 — Configure SLA Scheduler (Optional)](#12-step-11--configure-sla-scheduler-optional)
13. [Step 12 — Verify the Installation](#13-step-12--verify-the-installation)
14. [Step 13 — Integrate with Your Modules](#14-step-13--integrate-with-your-modules)
15. [Rollback Plan](#15-rollback-plan)
16. [Troubleshooting](#16-troubleshooting)
17. [File Inventory](#17-file-inventory)

---

## 1. Pre-flight Checklist

Before starting, confirm the following:

| Check | Expected |
|-------|----------|
| Laravel version | 10.x |
| PHP version | 8.1+ |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Database backup taken | **Yes** (always back up before migrations) |
| `php artisan` works | No errors |
| Existing tables named `approval_*` | **None** (the module creates 13 new tables) |

---

## 2. Step 1 — Copy the Module Folder

Copy the entire `modules/approval-engine/` directory into your project root.

```
your-project/
├── app/
├── config/
├── modules/                    ← create if doesn't exist
│   └── approval-engine/        ← copy this entire folder
│       ├── config/
│       ├── database/migrations/
│       ├── routes/
│       ├── src/
│       └── INSTALL.md
├── ...
```

**What's inside:**

| Path | Purpose |
|------|---------|
| `src/` | Service provider, controllers, models, services, contracts, console command |
| `config/approval.php` | Module configuration |
| `routes/api.php` | All API routes (auto-loaded by service provider) |
| `database/migrations/` | 13 migration files (all create new tables) |

---

## 3. Step 2 — Register PSR-4 Autoload

Open `composer.json` and add the `ApprovalEngine\\` namespace under `autoload.psr-4`:

```json
"autoload": {
    "psr-4": {
        "App\\": "app/",
        "ApprovalEngine\\": "modules/approval-engine/src/",
        "Database\\Factories\\": "database/factories/",
        "Database\\Seeders\\": "database/seeders/"
    }
}
```

> **Only add the one line** — do not change anything else in `composer.json`.

---

## 4. Step 3 — Regenerate Autoload Map

Run **only** the autoload dump — this does NOT install/update packages:

```bash
composer dump-autoload
```

> **Why this is safe**: `composer dump-autoload` only regenerates the
> `vendor/autoload.php` class map from `composer.json`. It does **not** download,
> install, update, or remove any packages. It does **not** modify `composer.lock`.
> It simply tells PHP "class `ApprovalEngine\*` lives in `modules/approval-engine/src/`".

**Verify it worked:**

```bash
php artisan tinker --execute="echo class_exists('ApprovalEngine\ApprovalEngineServiceProvider') ? 'OK' : 'FAIL';"
```

Expected output: `OK`

---

## 5. Step 4 — Register the Service Provider

Open `config/app.php` and add the service provider to the `providers` array:

```php
'providers' => ServiceProvider::defaultProviders()->merge([
    // ... existing providers ...
    App\Providers\AppServiceProvider::class,
    ApprovalEngine\ApprovalEngineServiceProvider::class,    // ← ADD THIS LINE
    App\Providers\AuthServiceProvider::class,
    App\Providers\EventServiceProvider::class,
    App\Providers\RouteServiceProvider::class,
])->toArray(),
```

> Place it **before** `AuthServiceProvider` so it's available early.

**Clear config cache after this change:**

```bash
php artisan config:clear
```

---

## 6. Step 5 — Publish / Copy Configuration

**Option A** — Artisan publish (recommended):

```bash
php artisan vendor:publish --tag=approval-config
```

This copies `modules/approval-engine/config/approval.php` → `config/approval.php`.

**Option B** — Manual copy:

```bash
cp modules/approval-engine/config/approval.php config/approval.php
```

**Edit `config/approval.php`** to match your environment:

```php
return [
    // API route prefix — all approval API endpoints will be under this path
    'api_prefix' => 'api/approval',

    // Middleware applied to all API routes
    'api_middleware' => ['api'],

    // HRM Resolver — replace StubHrmResolver with your own (see Step 10)
    'hrm_resolver' => \ApprovalEngine\Services\StubHrmResolver::class,

    // Stub test users — only used when hrm_resolver is StubHrmResolver
    'stub_users' => [
        'roles' => [
            'MANAGER' => [2],
            'FINANCE_APPROVER' => [2, 3],
            'DIRECTOR' => [3],
        ],
        'departments' => [
            'FIN' => [2, 3],
            'OPS' => [2],
        ],
    ],

    // Fallback hash fields (used only if no DB config exists for a module)
    'hash_fields' => [
        'default' => ['amount', 'department_code', 'priority'],
    ],
];
```

---

## 7. Step 6 — Run Database Migrations

### 7.1 Preview first (dry-run)

```bash
php artisan migrate --pretend
```

Review the output. You should see **CREATE TABLE** statements for these 13 tables (no ALTER or DROP on existing tables):

| # | Table Name | Purpose |
|---|------------|---------|
| 1 | `approval_policies` | Policy definitions |
| 2 | `approval_policy_conditions` | Conditions that determine when a policy applies |
| 3 | `approval_policy_steps` | Workflow steps within a policy |
| 4 | `approval_policy_step_targets` | Approver targets (ROLE/USER/DEPARTMENT) per step |
| 5 | `approval_requests` | Approval requests for documents |
| 6 | `approval_request_steps` | Step instances for each request |
| 7 | `approval_request_approvers` | Individual approver assignments per step |
| 8 | `approval_actions` | Audit log of approve/reject/comment actions |
| 9 | `approval_delegations` | Delegation rules (user A delegates to user B) |
| 10 | `approval_escalations` | SLA breach and escalation records |
| 11 | `approval_notifications` | Notification delivery tracking |
| 12 | *(rename column)* | Renames a column in `approval_request_approvers` — safe on fresh install |
| 13 | `approval_hash_field_configs` | Document hash field configuration per module |

> **Note on migration #12** (`2026_02_05_000001_rename_delegated_from_user_id_to_delegate_user_id`):
> This migration renames column `delegated_from_user_id` → `delegate_user_id` in
> `approval_request_approvers`. Since migration #7 already creates the table with
> `delegate_user_id`, this rename migration will **fail** on a fresh install because
> the old column name doesn't exist.
>
> **Recommended action**: **Delete this migration file** before running on a fresh install:
> ```bash
> rm modules/approval-engine/database/migrations/2026_02_05_000001_rename_delegated_from_user_id_to_delegate_user_id.php
> ```
> This file is only needed for databases that were created with an older version of the module.

### 7.2 Run migrations

```bash
php artisan migrate
```

### 7.3 Verify tables were created

```bash
php artisan tinker --execute="
\$tables = collect(DB::select('SHOW TABLES'))
    ->pluck('Tables_in_' . DB::getDatabaseName())
    ->filter(fn(\$t) => str_starts_with(\$t, 'approval_'));
echo \$tables->implode(PHP_EOL);
"
```

Expected: 12 tables starting with `approval_`.

---

## 8. Step 7 — Add Admin Controllers

Copy these two controller files into your `app/Http/Controllers/` directory:

### 8.1 `ApprovalAdminController.php`

Create `app/Http/Controllers/ApprovalAdminController.php`:

```php
<?php

namespace App\Http\Controllers;

class ApprovalAdminController extends Controller
{
    public function index()
    {
        return view('approval-admin.index', $this->viewData());
    }

    public function policies()
    {
        return view('approval-admin.policies', $this->viewData());
    }

    public function policyEdit(string $id = null)
    {
        $policyId = ($id === 'new' || $id === '' || $id === null) ? null : (int) $id;
        return view('approval-admin.policy-edit', $this->viewData(['policyId' => $policyId]));
    }

    public function delegations()
    {
        return view('approval-admin.delegations', $this->viewData());
    }

    public function requests()
    {
        return view('approval-admin.requests', $this->viewData());
    }

    public function hashFieldConfigs()
    {
        return view('approval-admin.hash-field-configs', $this->viewData());
    }

    public function escalations()
    {
        return view('approval-admin.escalations', $this->viewData());
    }

    protected function viewData(array $merge = []): array
    {
        $prefix = config('approval.api_prefix', 'api/approval');
        $base = rtrim(url($prefix), '/');

        return array_merge([
            'approvalApiBase' => $base,
        ], $merge);
    }
}
```

### 8.2 `ApprovalTestController.php` (Optional — for testing only)

Create `app/Http/Controllers/ApprovalTestController.php`:

```php
<?php

namespace App\Http\Controllers;

class ApprovalTestController extends Controller
{
    public function index()
    {
        $connection = config('database.default');
        $database = config('database.connections.' . $connection . '.database', '—');

        return view('approval-test.index', [
            'dbConnection' => $connection,
            'dbDatabase' => $database,
        ]);
    }
}
```

> **Note**: The test controller and its view are for development/QA only.
> Do NOT deploy to production.

---

## 9. Step 8 — Add Blade Views

Copy the view directories into your `resources/views/` folder:

```
resources/views/
├── approval-admin/             ← copy entire folder
│   ├── layout.blade.php        (shared layout with sidebar navigation)
│   ├── index.blade.php         (dashboard)
│   ├── policies.blade.php      (policy list)
│   ├── policy-edit.blade.php   (policy editor with steps, conditions, targets)
│   ├── delegations.blade.php   (delegation management)
│   ├── requests.blade.php      (approval request viewer)
│   ├── hash-field-configs.blade.php  (hash field configuration)
│   └── escalations.blade.php   (escalation viewer)
├── approval-test/              ← copy entire folder (optional, dev only)
│   └── index.blade.php
```

---

## 10. Step 9 — Add Web Routes

Add the following routes to your `routes/web.php`:

```php
// Approval Admin Panel
Route::prefix('approval-admin')->name('approval.admin.')->group(function () {
    Route::get('/', [App\Http\Controllers\ApprovalAdminController::class, 'index'])->name('index');
    Route::get('/policies', [App\Http\Controllers\ApprovalAdminController::class, 'policies'])->name('policies');
    Route::get('/policies/{id}/edit', [App\Http\Controllers\ApprovalAdminController::class, 'policyEdit'])->name('policy.edit');
    Route::get('/delegations', [App\Http\Controllers\ApprovalAdminController::class, 'delegations'])->name('delegations');
    Route::get('/requests', [App\Http\Controllers\ApprovalAdminController::class, 'requests'])->name('requests');
    Route::get('/hash-field-configs', [App\Http\Controllers\ApprovalAdminController::class, 'hashFieldConfigs'])->name('hash-field-configs');
    Route::get('/escalations', [App\Http\Controllers\ApprovalAdminController::class, 'escalations'])->name('escalations');
});
```

> **Security**: You should wrap these routes inside your existing auth middleware
> to protect the admin panel. For example:
> ```php
> Route::middleware(['auth', 'role:admin'])->prefix('approval-admin')-> ...
> ```

**(Optional)** Test page route — add only in development:

```php
Route::get('/approval-test', [App\Http\Controllers\ApprovalTestController::class, 'index'])->name('approval.test');
```

---

## 11. Step 10 — Implement HRM Resolver

The module resolves approver user IDs from role and department codes via the
`HrmResolverInterface`. You **must** implement this for production.

### 11.1 The Interface

```php
namespace ApprovalEngine\Contracts;

interface HrmResolverInterface
{
    /**
     * Given a role code (e.g. "MANAGER"), return an array of user IDs.
     */
    public function resolveUsersByRole(string $roleCode): array;

    /**
     * Given a department code (e.g. "FIN"), return an array of user IDs.
     */
    public function resolveUsersByDepartment(string $departmentCode): array;

    /**
     * Validate that a user ID exists. Return the ID or null.
     */
    public function resolveUser(int $userId): ?int;
}
```

### 11.2 Create Your Implementation

Create a class in your application (e.g. `app/Services/HrmResolver.php`):

```php
<?php

namespace App\Services;

use ApprovalEngine\Contracts\HrmResolverInterface;

class HrmResolver implements HrmResolverInterface
{
    public function resolveUsersByRole(string $roleCode): array
    {
        // Query your users/roles tables or call your HRM API
        // Return array of user IDs, e.g.: [10, 22, 35]
        return \App\Models\User::whereHas('roles', function ($q) use ($roleCode) {
            $q->where('code', $roleCode);
        })->pluck('id')->toArray();
    }

    public function resolveUsersByDepartment(string $departmentCode): array
    {
        // Query your department assignments
        return \App\Models\User::where('department_code', $departmentCode)
            ->pluck('id')->toArray();
    }

    public function resolveUser(int $userId): ?int
    {
        return \App\Models\User::where('id', $userId)->value('id');
    }
}
```

### 11.3 Register It

Edit `config/approval.php`:

```php
'hrm_resolver' => \App\Services\HrmResolver::class,
```

> **For initial testing** you can keep `StubHrmResolver` and configure test users
> in the `stub_users` config array. Switch to your real resolver when ready.

---

## 12. Step 11 — Configure SLA Scheduler (Optional)

If you want automated SLA breach detection and escalation:

### 12.1 Register the Schedule

Add to `app/Console/Kernel.php` inside the `schedule()` method:

```php
protected function schedule(Schedule $schedule): void
{
    $schedule->command('approval:process-sla')->hourly();
}
```

### 12.2 Ensure Cron is Running

Your server needs the Laravel scheduler cron entry:

```cron
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

### 12.3 Manual / Test Run

```bash
# Preview what would be escalated (no DB changes):
php artisan approval:process-sla --dry-run

# Actually process SLA breaches:
php artisan approval:process-sla
```

---

## 13. Step 12 — Verify the Installation

Run through this checklist after completing all steps:

### 13.1 Artisan Smoke Test

```bash
# Config loads correctly
php artisan config:clear
php artisan tinker --execute="echo config('approval.api_prefix');"
# Expected: api/approval

# Routes are registered
php artisan route:list --path=api/approval
# Expected: ~20+ API routes listed

# Migrations ran
php artisan tinker --execute="echo \ApprovalEngine\Models\ApprovalPolicy::count();"
# Expected: 0 (no data yet, no errors)
```

### 13.2 API Health Check

```bash
# Test the policies endpoint
curl http://your-app-url/api/approval/policies
# Expected: {"data":[]} (empty list, 200 OK)
```

### 13.3 Admin Panel

Visit `http://your-app-url/approval-admin` in a browser.
You should see the admin dashboard with sidebar navigation.

### 13.4 Create a Test Policy

1. Go to **Policies → Create New Policy**
2. Fill in: module = `test`, document_type = `test`, name = `Test Policy`
3. Add a Step with a ROLE target (e.g. `MANAGER`)
4. Submit a test request via API:

```bash
curl -X POST http://your-app-url/api/approval/requests \
  -H "Content-Type: application/json" \
  -d '{
    "module": "test",
    "document_type": "test",
    "document_id": 1,
    "payload": {"amount": 100},
    "requested_by": 1
  }'
```

---

## 14. Step 13 — Integrate with Your Modules

Once the approval engine is installed, call the API from your existing modules.

### 14.1 Submit an Approval Request (from your module)

```php
use Illuminate\Support\Facades\Http;

$response = Http::post(url('api/approval/requests'), [
    'module'        => 'invoice',          // your module name
    'document_type' => 'purchase_invoice',  // document type
    'document_id'   => $invoice->id,
    'payload'       => [
        'amount'          => $invoice->total,
        'department_code' => $invoice->department,
        'priority'        => $invoice->priority,
    ],
    'requested_by'  => auth()->id(),
]);

$approvalRequest = $response->json();
// Store $approvalRequest['data']['id'] in your invoice table for reference
```

### 14.2 Check Approval Status

```php
$status = Http::get(url("api/approval/requests/{$approvalRequestId}"));
$isApproved = $status->json('data.status') === 'APPROVED';
```

### 14.3 Alternative: Direct Service Call (same application)

If the module is in the same Laravel app, you can skip HTTP and use the service directly:

```php
use ApprovalEngine\Services\ApprovalRequestService;

$service = app(ApprovalRequestService::class);

// Submit
$request = $service->createRequest(
    module: 'invoice',
    documentType: 'purchase_invoice',
    documentId: $invoice->id,
    payload: ['amount' => $invoice->total, 'department_code' => 'FIN'],
    requestedBy: auth()->id()
);

// Approve
$service->approve($request->id, userId: 2, comment: 'Looks good');
```

---

## 15. Rollback Plan

If something goes wrong, follow these steps to fully remove the module:

### 15.1 Remove Database Tables

```bash
php artisan migrate:rollback --path=modules/approval-engine/database/migrations
```

Or manually:

```sql
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS
    approval_hash_field_configs,
    approval_notifications,
    approval_escalations,
    approval_delegations,
    approval_actions,
    approval_request_approvers,
    approval_request_steps,
    approval_requests,
    approval_policy_step_targets,
    approval_policy_steps,
    approval_policy_conditions,
    approval_policies;
SET FOREIGN_KEY_CHECKS = 1;

-- Also clean up the migrations table
DELETE FROM migrations WHERE migration LIKE '%approval%';
```

### 15.2 Remove Code

1. Delete `modules/approval-engine/` folder
2. Remove `"ApprovalEngine\\"` line from `composer.json` autoload
3. Remove `ApprovalEngine\ApprovalEngineServiceProvider::class` from `config/app.php`
4. Remove approval routes from `routes/web.php`
5. Delete `app/Http/Controllers/ApprovalAdminController.php`
6. Delete `app/Http/Controllers/ApprovalTestController.php`
7. Delete `resources/views/approval-admin/` folder
8. Delete `resources/views/approval-test/` folder
9. Delete `config/approval.php`
10. Run `composer dump-autoload`
11. Run `php artisan config:clear && php artisan route:clear`

---

## 16. Troubleshooting

### "Class ApprovalEngine\... not found"

```bash
composer dump-autoload
php artisan config:clear
```

Verify the PSR-4 entry in `composer.json` points to the correct path.

### API returns 404

```bash
php artisan route:clear
php artisan route:list --path=api/approval
```

If no routes appear, verify the service provider is registered in `config/app.php`.

### Migration fails on rename column

If you see an error on `2026_02_05_000001_rename_delegated_from_user_id_to_delegate_user_id`:

This migration is for **existing databases only**. On a fresh install, the column
already has the correct name. Delete this migration file:

```bash
rm modules/approval-engine/database/migrations/2026_02_05_000001_rename_delegated_from_user_id_to_delegate_user_id.php
```

Then re-run `php artisan migrate`.

### SLA command finds 0 escalations

The `approval:process-sla` command has two time gates:

1. **`due_at`**: The step's SLA deadline (must be in the past)
2. **`escalation_after_hours`**: Grace period after SLA breach before escalating

Escalation triggers only when `now() > due_at + escalation_after_hours`.

Check with: `php artisan approval:process-sla --dry-run`

### Admin page shows blank or errors

Verify all 8 Blade view files exist in `resources/views/approval-admin/` and
that the layout file `layout.blade.php` is present.

---

## 17. File Inventory

Complete list of files to copy/create, grouped by action:

### COPY — Module folder (entire directory)

```
modules/approval-engine/
├── config/approval.php
├── database/migrations/
│   ├── 2025_01_31_000001_create_approval_policies_table.php
│   ├── 2025_01_31_000002_create_approval_policy_conditions_table.php
│   ├── 2025_01_31_000003_create_approval_policy_steps_table.php
│   ├── 2025_01_31_000004_create_approval_policy_step_targets_table.php
│   ├── 2025_01_31_000005_create_approval_requests_table.php
│   ├── 2025_01_31_000006_create_approval_request_steps_table.php
│   ├── 2025_01_31_000007_create_approval_request_approvers_table.php
│   ├── 2025_01_31_000008_create_approval_actions_table.php
│   ├── 2025_01_31_000009_create_approval_delegations_table.php
│   ├── 2025_01_31_000010_create_approval_escalations_table.php
│   ├── 2025_01_31_000011_create_approval_notifications_table.php
│   └── 2026_02_07_000001_create_approval_hash_field_configs_table.php
├── routes/api.php
├── src/
│   ├── ApprovalEngineServiceProvider.php
│   ├── Console/ProcessSlaEscalationsCommand.php
│   ├── Contracts/HrmResolverInterface.php
│   ├── Http/Controllers/Controller.php
│   ├── Http/Controllers/DelegationController.php
│   ├── Http/Controllers/EscalationController.php
│   ├── Http/Controllers/HashFieldConfigController.php
│   ├── Http/Controllers/PolicyConditionController.php
│   ├── Http/Controllers/PolicyController.php
│   ├── Http/Controllers/PolicyStepController.php
│   ├── Http/Controllers/PolicyStepTargetController.php
│   ├── Http/Controllers/RequestController.php
│   ├── Models/ (12 model files)
│   └── Services/ (3 service files)
└── INSTALL.md
```

### COPY — Blade views

```
resources/views/approval-admin/   (8 files)
resources/views/approval-test/    (1 file — optional, dev only)
```

### CREATE — Application controllers

```
app/Http/Controllers/ApprovalAdminController.php
app/Http/Controllers/ApprovalTestController.php   (optional, dev only)
```

### EDIT — Existing files

| File | Change |
|------|--------|
| `composer.json` | Add 1 line to `autoload.psr-4` |
| `config/app.php` | Add 1 line to `providers` array |
| `routes/web.php` | Add approval-admin route group (~8 lines) |
| `app/Console/Kernel.php` | Add 1 line for SLA scheduler (optional) |

### DELETE before fresh install

```
modules/approval-engine/database/migrations/2026_02_05_000001_rename_delegated_from_user_id_to_delegate_user_id.php
```

> This rename migration is only for databases created with an older version.
> Fresh installs already have the correct column name.

---

## Quick-Start Summary

For developers who want the shortest path:

```bash
# 1. Copy module folder
cp -r modules/approval-engine /path/to/target-project/modules/

# 2. Add to composer.json autoload.psr-4:
#    "ApprovalEngine\\": "modules/approval-engine/src/"

# 3. Regenerate autoload (SAFE — does not install/update packages)
composer dump-autoload

# 4. Add to config/app.php providers:
#    ApprovalEngine\ApprovalEngineServiceProvider::class,

# 5. Copy config
cp modules/approval-engine/config/approval.php config/approval.php

# 6. Delete the rename migration (fresh install only)
rm modules/approval-engine/database/migrations/2026_02_05_000001_rename_delegated_from_user_id_to_delegate_user_id.php

# 7. Run migrations (creates 12 new tables — no existing tables touched)
php artisan migrate

# 8. Copy views
cp -r resources/views/approval-admin /path/to/target-project/resources/views/

# 9. Add controllers and routes (see Steps 7-9 above)

# 10. Clear caches
php artisan config:clear && php artisan route:clear

# 11. Verify
curl http://your-app/api/approval/policies
```
