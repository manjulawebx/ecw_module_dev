# Central Approval Engine – Installation Guide

This module provides a policy-based approval engine for Laravel 10 API applications. Install it into your existing Laravel 10 project as follows.

## Requirements

- Laravel 10.x
- PHP 8.1+

## Installation

### Option A: Copy the module folder

1. Copy the entire `modules/approval-engine` folder into your project (e.g. at project root or in a `modules/` directory).

2. Add the autoload entry to `composer.json`:

```json
"autoload": {
    "psr-4": {
        "ApprovalEngine\\": "modules/approval-engine/src/"
    }
}
```

3. Register the service provider in `config/app.php`:

```php
'providers' => [
    // ...
    ApprovalEngine\ApprovalEngineServiceProvider::class,
],
```

4. Run `composer dump-autoload`.

5. Publish config (optional):

```bash
php artisan vendor:publish --tag=approval-config
```

Or copy `modules/approval-engine/config/approval.php` to `config/approval.php`.

6. Run migrations:

```bash
php artisan migrate
```

### Option B: Composer path repository

If you keep the module in a separate path or repo:

```json
"repositories": [
    {
        "type": "path",
        "url": "./modules/approval-engine"
    }
],
"require": {
    "your-org/approval-engine": "@dev"
}
```

Then run `composer update` and register the service provider as above.

## Configuration

Edit `config/approval.php`:

- **api_prefix**: API route prefix (default `api/approval`)
- **hrm_resolver**: Class implementing `HrmResolverInterface` to resolve users by role/department. Replace `StubHrmResolver` with your HRM API integration.
- **hash_fields**: Per-module fields used for document hash (re-approval detection)

## HRM Integration

Implement `ApprovalEngine\Contracts\HrmResolverInterface`:

```php
interface HrmResolverInterface
{
    public function resolveUsersByRole(string $roleCode): array;
    public function resolveUsersByDepartment(string $departmentCode): array;
    public function resolveUser(int $userId): ?int;
}
```

Bind your implementation in `config/approval.php`:

```php
'hrm_resolver' => \YourApp\Services\HrmResolver::class,
```

## API Endpoints

All endpoints use the prefix configured in `config/approval.api_prefix` (default `api/approval`).

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /policies | List policies (filter: module, document_type) |
| GET | /policies/{id} | Get policy with steps and targets |
| GET | /requests | List requests (filter: module, document_type, document_id, status, requested_by, approver_user_id) |
| POST | /requests | Create approval request |
| GET | /requests/{id} | Get request details |
| GET | /requests/{id}/history | Get approval actions history |
| POST | /requests/{id}/approve | Approve (body: user_id, comment?) |
| POST | /requests/{id}/reject | Reject (body: user_id, comment?) |
| GET | /delegations | List delegations |
| POST | /delegations | Create delegation |
| DELETE | /delegations/{id} | Deactivate delegation |

## Create Approval Request

```json
POST /api/approval/requests
{
  "module": "invoice",
  "document_type": "invoice",
  "document_id": 1001,
  "payload": {
    "amount": 5000,
    "department_code": "FIN"
  },
  "requested_by": 1
}
```

## Approve / Reject

```json
POST /api/approval/requests/1/approve
{
  "user_id": 2,
  "comment": "Approved"
}
```

## Scheduler (optional)

Add to `app/Console/Kernel.php` to run SLA checks hourly:

```php
$schedule->command('approval:process-sla')->hourly();
```

## Backend admin (this project)

The backend admin at `/approval-admin` manages policies, conditions, steps, step targets, and delegations. It uses **only the API** for all reads and writes (no direct DB access from the admin). You can:

- Test the API via the admin UI.
- Reuse the same API in your current system; the admin can be copied (routes + views in `approval-admin`) or you can build your own UI that calls the same endpoints.

## Test forms (this project only)

For local development, visit `/approval-test` to use the Blade test forms. These are not part of the installable module—remove or exclude them when deploying to production.
