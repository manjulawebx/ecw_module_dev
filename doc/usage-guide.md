# Approval Engine - Usage Guide

This guide covers how to use the Central Approval Engine: setting up policies, submitting approvals, using delegation, configuring SLA/escalation, and integrating with your modules.

---

## Table of Contents

1. [Overview](#1-overview)
2. [Admin Panel](#2-admin-panel)
3. [Setting Up a Policy](#3-setting-up-a-policy)
4. [Submitting Approval Requests](#4-submitting-approval-requests)
5. [Approving and Rejecting](#5-approving-and-rejecting)
6. [Delegation](#6-delegation)
7. [Document Hash and Re-approval](#7-document-hash-and-re-approval)
8. [SLA and Escalation](#8-sla-and-escalation)
9. [HRM Integration](#9-hrm-integration)
10. [Test Users (Development)](#10-test-users-development)
11. [Console Commands](#11-console-commands)
12. [Integration Guide for Modules](#12-integration-guide-for-modules)

---

## 1. Overview

The approval engine is a policy-driven, module-agnostic system. Any business module (invoicing, inventory, gatepass, procurement, etc.) can submit documents for approval via a single REST API.

**Core flow:**

```
Module submits document payload
        |
        v
Engine resolves matching policy (via conditions)
        |
        v
Request created with materialized steps + approvers
        |
        v
Approvers approve/reject each step sequentially
        |
        v
Request reaches APPROVED or REJECTED status
```

---

## 2. Admin Panel

Access the admin panel at `/approval-admin`. It provides:

| Page | URL | Purpose |
|------|-----|---------|
| Dashboard | `/approval-admin` | Overview |
| Policies | `/approval-admin/policies` | Create/edit approval policies, conditions, steps, and targets |
| Delegations | `/approval-admin/delegations` | Manage approval delegation between users |
| Hash Fields | `/approval-admin/hash-field-configs` | Configure document hash fields per module+document_type |
| Escalations | `/approval-admin/escalations` | View SLA breach and escalation records |
| Requests | `/approval-admin/requests` | View all approval requests and their status |

**Test Forms:** Available at `/approval-test` for submitting test approval requests without writing code.

---

## 3. Setting Up a Policy

### Step 1: Create the policy

Go to Admin > Policies > New policy. Fill in:

- **Policy code**: Unique identifier, e.g. `GATEPASS_OUT_FULL`
- **Module**: The module name, e.g. `gatepass`
- **Document type**: The document type, e.g. `jobcard`
- **Name**: Display name, e.g. "Gatepass Full OUT"
- **Active**: Must be checked for the policy to be used

### Step 2: Add conditions

Conditions determine when this policy is selected for a document. The engine evaluates the document `payload` against all conditions. All conditions must match (AND logic).

Examples:
| Field | Operator | Value From | Value To | Meaning |
|-------|----------|------------|----------|---------|
| `jobcard_confirmed` | `=` | `1` | | Only when jobcard is confirmed |
| `amount` | `>` | `1000` | | Only for amounts over 1000 |
| `department_code` | `IN` | `FIN,OPS` | | Only for Finance or Operations |
| `amount` | `BETWEEN` | `1000` | `5000` | Amount in range |

### Step 3: Add steps

Steps define the sequential approval flow. Each step has:

- **Step order**: 1, 2, 3... (processed sequentially)
- **Step name**: Descriptive name, e.g. "Production Approval"
- **Logic type**:
  - `ALL` - Every assigned approver must approve
  - `ANY` - Only `required_count` approvers need to approve (quorum)
- **SLA hours**: Optional deadline for this step (sets `due_at`)
- **Escalation settings**: What happens if SLA is breached (see [SLA and Escalation](#8-sla-and-escalation))

### Step 4: Add targets to each step

Targets define who can approve each step:

| Target Type | Target Code | Meaning |
|-------------|-------------|---------|
| `ROLE` | `PRODUCTION_MANAGER` | All users with the Production Manager role |
| `ROLE` | `DIRECTOR` | All users with the Director role |
| `USER` | `4` | Specific user ID 4 |
| `DEPARTMENT` | `FIN` | All users in the Finance department |

The engine resolves these to actual user IDs via the HRM resolver at request creation time.

### Example: Two-step jobcard approval

```
Policy: GATEPASS_OUT_FULL (module=gatepass, document_type=jobcard)

Conditions:
  - jobcard_confirmed = 1

Step 1: Production Approval (ALL)
  - Target: ROLE = PRODUCTION_MANAGER    --> User ID 4

Step 2: Sales Approval (ALL)
  - Target: ROLE = SALES_MANAGER         --> User ID 5
```

---

## 4. Submitting Approval Requests

### Via API

```bash
curl -X POST http://localhost:8000/api/approval/requests \
  -H "Content-Type: application/json" \
  -d '{
    "module": "gatepass",
    "document_type": "jobcard",
    "document_id": 2001,
    "payload": {
      "jobcard_confirmed": "1",
      "jobcard_prod_status": "ready",
      "jobcard_payment": "paid"
    },
    "requested_by": 1
  }'
```

### Via Test Forms

Go to `/approval-test` and use the "Submit Jobcard Approval" form.

### What happens internally

1. Engine searches for an active policy matching `module=gatepass`, `document_type=jobcard`
2. Evaluates all conditions against the `payload`
3. First matching policy is selected
4. Computes the document hash from configured hash fields
5. If a pending request exists with the same hash, returns it (no duplicate)
6. If a pending request exists with a different hash, cancels it and creates a new version
7. Materializes all steps and resolves targets to approver user IDs
8. Returns the created request with steps and approvers

---

## 5. Approving and Rejecting

### Approve

```bash
curl -X POST http://localhost:8000/api/approval/requests/9/approve \
  -H "Content-Type: application/json" \
  -d '{"user_id": 4, "comment": "Looks good"}'
```

### Reject

```bash
curl -X POST http://localhost:8000/api/approval/requests/9/reject \
  -H "Content-Type: application/json" \
  -d '{"user_id": 4, "comment": "Incorrect items"}'
```

### Flow logic

- When ALL approvers on a step approve, the step is marked APPROVED and the request advances to the next step
- When the last step is approved, the entire request is marked APPROVED
- When `logic_type=ANY`, only `required_count` approvals are needed to complete the step
- When `allow_reject_stop=true` (default), a single rejection ends the entire request as REJECTED

### Check pending approvals for a user

```bash
# Direct approvals + delegated approvals
GET /api/approval/requests?approver_user_id=3
```

This returns all pending requests where user 3 is a direct approver OR where someone has delegated to user 3.

---

## 6. Delegation

Delegation allows a user to act as approver on behalf of another user (e.g. during leave).

### Create a delegation

```bash
curl -X POST http://localhost:8000/api/approval/delegations \
  -H "Content-Type: application/json" \
  -d '{
    "delegator_user_id": 4,
    "delegate_user_id": 3,
    "start_at": "2026-02-01T00:00:00",
    "end_at": "2026-02-14T23:59:59"
  }'
```

This means: User 4 (Production Manager) delegates to User 3 (Director) from Feb 1 to Feb 14.

### How it works

- **Pending list**: When User 3 loads their pending approvals, they see requests assigned to User 4 as well
- **Approving**: User 3 can approve/reject on behalf of User 4
- **Audit trail**: The approver record shows:
  - `approver_user_id: 4` (originally assigned)
  - `is_delegated: true`
  - `delegate_user_id: 3` (who actually acted)
- **Date-bound**: Delegation is only active between `start_at` and `end_at`

### Manage via Admin

Go to Admin > Delegations to create, edit, or deactivate delegations.

---

## 7. Document Hash and Re-approval

The document hash detects when a document's critical fields have changed while approval is pending.

### How it works

1. When a request is created, a SHA-256 hash is computed from specific payload fields
2. If the same document is submitted again with the same hash, the existing request is returned
3. If the hash differs (document changed), the old request is CANCELLED and a new version is created

### Configuring hash fields

**Option A: Database (recommended)**

Go to Admin > Hash Fields or use the API:

```bash
curl -X POST http://localhost:8000/api/approval/hash-field-configs \
  -H "Content-Type: application/json" \
  -d '{
    "module": "gatepass",
    "document_type": "jobcard",
    "hash_fields": ["jobcard_confirmed", "jobcard_prod_status", "jobcard_payment"]
  }'
```

**Option B: Config file fallback**

In `config/approval.php`:

```php
'hash_fields' => [
    'default' => ['amount', 'department_code', 'priority'],
    'gatepass.jobcard' => ['jobcard_confirmed', 'jobcard_prod_status', 'jobcard_payment'],
],
```

**Lookup priority**: Database table > Config file (module.document_type key) > Config file default

### Detecting line-item changes

For documents with line items (e.g. a jobcard with parts), compute an `items_fingerprint` in your calling module:

```php
$payload = [
    'jobcard_confirmed' => 1,
    'amount' => 800,
    'items_fingerprint' => md5(json_encode(
        collect($lineItems)
            ->sortBy('item_code')
            ->map(fn ($i) => ['item_code' => $i->item_code, 'qty' => $i->qty, 'price' => $i->price])
            ->values()
            ->toArray()
    )),
];
```

Then include `items_fingerprint` in the hash fields config. This ensures that even if the total amount doesn't change (e.g. item swap at same price), the hash still detects the change.

---

## 8. SLA and Escalation

### Configuring SLA on policy steps

In Admin > Policies > Edit policy > Edit a step:

- **SLA hours**: Deadline in hours. When a request is created, each step gets `due_at = now + sla_hours`
- **Escalate after (hours)**: Additional hours past the SLA deadline before escalation triggers. If blank, escalation triggers immediately when SLA is breached
- **Escalation target type**:
  - `NONE` - Only record the SLA breach (no action)
  - `ROLE` - Resolve users from this role and add them as additional approvers
  - `POLICY` - Log the escalation (re-routing to another policy is a future enhancement)
- **Target code**: The role code (e.g. `DIRECTOR`) or policy code

### Example configuration

```
Step 1: Production Approval
  SLA: 24 hours
  Escalate after: 4 hours (so 28 hours total)
  Escalation target: ROLE = DIRECTOR
```

This means:
- Step 1 is due within 24 hours
- If not completed by 28 hours (24 + 4), the DIRECTOR role users are added as additional approvers

### Processing escalations

Run the SLA processor periodically (e.g. via cron every hour):

```bash
# Dry run - see what would be escalated
php artisan approval:process-sla --dry-run

# Process escalations
php artisan approval:process-sla
```

**Add to Laravel scheduler** (`app/Console/Kernel.php`):

```php
$schedule->command('approval:process-sla')->hourly();
```

### What the command does

1. Finds all request steps where `due_at` has passed
2. Checks if `escalation_after_hours` has elapsed (if configured)
3. For `ROLE` targets: resolves users via HRM and adds them as new approvers on the step
4. Creates an `approval_escalations` record
5. Skips steps that have already been escalated (no duplicates)

### Viewing escalations

Go to Admin > Escalations to see all SLA breach records with:
- Request ID and document info
- Step number
- Escalation type (SLA/MANUAL)
- Escalation target
- Timestamp

---

## 9. HRM Integration

The approval engine does not directly access HR/employee tables. Instead, it uses an **HRM Resolver** interface to resolve role codes, department codes, and user IDs.

### Interface

```php
interface HrmResolverInterface
{
    public function resolveUsersByRole(string $roleCode): array;      // Returns user IDs
    public function resolveUsersByDepartment(string $deptCode): array; // Returns user IDs
    public function resolveUser(int $userId): ?int;                   // Validates user exists
}
```

### For production

Implement `HrmResolverInterface` with your actual HRM API or database:

```php
class MyHrmResolver implements HrmResolverInterface
{
    public function resolveUsersByRole(string $roleCode): array
    {
        // Call your HRM API or query HR database
        return HrmApi::getUsersByRole($roleCode);
    }
    // ...
}
```

Then bind it in `config/approval.php`:

```php
'hrm_resolver' => \App\Services\MyHrmResolver::class,
```

### For development/testing

The `StubHrmResolver` is used by default, mapping roles to test user IDs:

```php
'stub_users' => [
    'roles' => [
        'MANAGER' => [2],
        'FINANCE_APPROVER' => [2, 3],
        'DIRECTOR' => [3],
        'PRODUCTION_MANAGER' => [4],
        'SALES_MANAGER' => [5],
    ],
    'departments' => [
        'FIN' => [2, 3],
        'OPS' => [2],
    ],
],
```

---

## 10. Test Users (Development)

The test forms at `/approval-test` provide a user switcher with these test users:

| User ID | Role(s) | Purpose |
|---------|---------|---------|
| 1 | Requester | Submits documents for approval |
| 2 | Manager, Finance Approver | Approves as manager or finance |
| 3 | Director, Finance Approver | Approves as director; can be a delegate |
| 4 | Production Manager | Approves production steps |
| 5 | Sales Manager | Approves sales steps |

---

## 11. Console Commands

| Command | Description |
|---------|-------------|
| `php artisan approval:process-sla` | Process SLA breaches and create escalations |
| `php artisan approval:process-sla --dry-run` | Preview what would be escalated without making changes |

---

## 12. Integration Guide for Modules

### Submitting a document for approval

From your module (e.g. Gatepass, Invoice, PO), call the approval API when a document needs approval:

```php
use Illuminate\Support\Facades\Http;

$response = Http::post(url('api/approval/requests'), [
    'module' => 'gatepass',
    'document_type' => 'jobcard',
    'document_id' => $jobcard->id,
    'payload' => [
        'jobcard_confirmed' => $jobcard->confirmed,
        'jobcard_prod_status' => $jobcard->prod_status,
        'jobcard_payment' => $jobcard->payment_status,
        'amount' => $jobcard->total_amount,
        'items_fingerprint' => $this->computeItemsFingerprint($jobcard),
    ],
    'requested_by' => auth()->id(),
]);

$approvalRequest = $response->json('data');
```

Or use the service directly (within the same Laravel app):

```php
use ApprovalEngine\Services\ApprovalRequestService;

$service = app(ApprovalRequestService::class);
$request = $service->createRequest(
    module: 'gatepass',
    documentType: 'jobcard',
    documentId: $jobcard->id,
    payload: [...],
    requestedByUserId: auth()->id()
);
```

### Checking approval status

```php
// Via API
$response = Http::get(url("api/approval/requests"), [
    'module' => 'gatepass',
    'document_type' => 'jobcard',
    'document_id' => $jobcard->id,
]);

// The latest request for this document
$request = collect($response->json('data'))->first();
$status = $request['status']; // PENDING, APPROVED, REJECTED, CANCELLED
```

### Getting pending approvals for the current user

```php
$response = Http::get(url("api/approval/requests"), [
    'approver_user_id' => auth()->id(),
]);

// Returns all pending requests where the user can approve (direct + delegated)
$pendingRequests = $response->json('data');
```

### Recommended payload design

| Field | Type | Purpose |
|-------|------|---------|
| Module-specific fields | string | Policy condition matching (e.g. `jobcard_confirmed`, `priority`) |
| `amount` | number | Common condition field for value-based policies |
| `department_code` | string | Common condition field for department-based routing |
| `items_fingerprint` | string | Pre-computed hash of line items for change detection |

**Key principle**: The payload should contain all fields needed for:
1. Policy condition matching (which policy applies)
2. Document hash computation (has the document changed)

The approval engine treats the payload as an opaque key-value bag -- it doesn't need to understand your document structure.
