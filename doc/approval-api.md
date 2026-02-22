# Approval Engine API Reference

Base URL: `/api/approval` (configurable via `config/approval.api_prefix`)

---

## Policies

### List policies

```
GET /api/approval/policies
```

Query parameters:
- `module` (optional): Filter by module
- `document_type` (optional): Filter by document type
- `active_only` (optional, default true): Only active policies

Response:
```json
{
  "data": [
    {
      "id": 1,
      "policy_code": "INVOICE_STD",
      "module": "invoice",
      "document_type": "invoice",
      "name": "Standard Invoice Approval",
      "description": "Approval for invoices over 1000",
      "is_active": true,
      "conditions": [...],
      "steps": [
        {
          "id": 1,
          "step_order": 1,
          "step_name": "Manager Approval",
          "logic_type": "ALL",
          "sla_hours": 24,
          "escalation_after_hours": 4,
          "escalation_target_type": "ROLE",
          "escalation_target_code": "DIRECTOR",
          "targets": [{"target_type": "ROLE", "target_code": "MANAGER"}]
        }
      ]
    }
  ]
}
```

### Get policy

```
GET /api/approval/policies/{id}
```

### Create policy

```
POST /api/approval/policies
Content-Type: application/json
```

Body:
```json
{
  "policy_code": "GATEPASS_OUT_FULL",
  "module": "gatepass",
  "document_type": "jobcard",
  "name": "Gatepass Full OUT",
  "description": "Full gatepass out approval",
  "is_active": true
}
```

### Update policy

```
PUT /api/approval/policies/{id}
Content-Type: application/json
```

### Delete policy

```
DELETE /api/approval/policies/{id}
```

---

## Policy Conditions

Conditions determine which policy matches a given document payload.

### List conditions

```
GET /api/approval/policy-conditions
```

Query: `policy_id`

### Create condition

```
POST /api/approval/policy-conditions
Content-Type: application/json
```

Body:
```json
{
  "policy_id": 1,
  "field_name": "amount",
  "operator": ">",
  "value_from": "1000",
  "value_to": null,
  "priority": 100
}
```

Supported operators: `=`, `!=`, `>`, `>=`, `<`, `<=`, `IN`, `BETWEEN`

### Update condition

```
PUT /api/approval/policy-conditions/{id}
```

### Delete condition

```
DELETE /api/approval/policy-conditions/{id}
```

---

## Policy Steps

Steps define the sequential approval flow.

### List steps

```
GET /api/approval/policy-steps
```

Query: `policy_id`

### Create step

```
POST /api/approval/policy-steps
Content-Type: application/json
```

Body:
```json
{
  "policy_id": 1,
  "step_order": 1,
  "step_name": "Production Approval",
  "logic_type": "ALL",
  "required_count": null,
  "allow_reject_stop": true,
  "sla_hours": 24,
  "escalation_after_hours": 4,
  "escalation_target_type": "ROLE",
  "escalation_target_code": "DIRECTOR"
}
```

Fields:
- `logic_type`: `ALL` (every approver must act) or `ANY` (quorum-based)
- `required_count`: When `logic_type=ANY`, how many approvals needed (default 1)
- `allow_reject_stop`: If true, a single rejection ends the entire request
- `sla_hours`: SLA duration in hours; sets `due_at` on request steps
- `escalation_after_hours`: Additional hours past SLA before escalation triggers
- `escalation_target_type`: `NONE`, `ROLE`, or `POLICY`
- `escalation_target_code`: Role code or policy code when target type is not NONE

### Update step

```
PUT /api/approval/policy-steps/{id}
```

### Delete step

```
DELETE /api/approval/policy-steps/{id}
```

---

## Policy Step Targets

Targets define who can approve each step.

### List targets

```
GET /api/approval/policy-step-targets
```

Query: `step_id`

### Create target

```
POST /api/approval/policy-step-targets
Content-Type: application/json
```

Body:
```json
{
  "step_id": 1,
  "target_type": "ROLE",
  "target_code": "PRODUCTION_MANAGER"
}
```

Target types:
- `ROLE`: Resolved to user IDs via HRM resolver (e.g. `MANAGER`, `DIRECTOR`)
- `USER`: Direct user ID (e.g. `4`)
- `DEPARTMENT`: All users in a department (e.g. `FIN`)

### Delete target

```
DELETE /api/approval/policy-step-targets/{id}
```

---

## Requests

### List requests

```
GET /api/approval/requests
```

Query parameters:
- `module`, `document_type`, `document_id`, `status`: Filter
- `requested_by`: Filter by requester user ID
- `approver_user_id`: Filter to requests pending for this user (includes delegated approvals)

### Create request

```
POST /api/approval/requests
Content-Type: application/json
```

Body:
```json
{
  "module": "gatepass",
  "document_type": "jobcard",
  "document_id": 2001,
  "payload": {
    "jobcard_confirmed": "1",
    "jobcard_prod_status": "ready",
    "jobcard_payment": "paid"
  },
  "requested_by": 1
}
```

The engine resolves the policy from `approval_policy_conditions` using `payload`. Required `payload` fields depend on your policy conditions.

**Re-approval behavior:**
- If a pending request exists for the same document and the document hash matches, the existing request is returned (no duplicate).
- If the hash differs (document changed), the old request is cancelled and a new version is created.

### Get request

```
GET /api/approval/requests/{id}
```

### Get request history

```
GET /api/approval/requests/{id}/history
```

Returns the immutable `approval_actions` audit trail for the request.

### Approve

```
POST /api/approval/requests/{id}/approve
Content-Type: application/json
```

Body:
```json
{
  "user_id": 2,
  "comment": "Approved"
}
```

The user can be either a direct approver or a delegate. When acting as a delegate, the `delegate_user_id` is recorded on the approver record.

### Reject

```
POST /api/approval/requests/{id}/reject
Content-Type: application/json
```

Body:
```json
{
  "user_id": 2,
  "comment": "Incorrect amount"
}
```

---

## Delegations

Delegations allow a user to act as approver on behalf of another user (e.g. during leave).

### List delegations

```
GET /api/approval/delegations
```

Query: `delegator_user_id`, `delegate_user_id`, `active_only` (filters by date range)

### Get delegation

```
GET /api/approval/delegations/{id}
```

### Create delegation

```
POST /api/approval/delegations
Content-Type: application/json
```

Body:
```json
{
  "delegator_user_id": 4,
  "delegate_user_id": 3,
  "role_scope_code": null,
  "module_scope": null,
  "start_at": "2026-02-01T00:00:00",
  "end_at": "2026-02-14T23:59:59"
}
```

- `delegator_user_id`: The user who is delegating (the original approver)
- `delegate_user_id`: The user who will act on their behalf
- `role_scope_code`: Optional - restrict delegation to a specific role
- `module_scope`: Optional - restrict delegation to a specific module
- `start_at` / `end_at`: Active date range

### Update delegation

```
PUT /api/approval/delegations/{id}
```

### Deactivate delegation

```
DELETE /api/approval/delegations/{id}
```

Sets `is_active = false` (soft deactivate).

---

## Hash Field Configs

Hash field configs define which payload fields are used to compute the document hash for re-approval detection.

### List configs

```
GET /api/approval/hash-field-configs
```

Query: `module`, `document_type`

### Create config

```
POST /api/approval/hash-field-configs
Content-Type: application/json
```

Body:
```json
{
  "module": "gatepass",
  "document_type": "jobcard",
  "hash_fields": ["jobcard_confirmed", "jobcard_prod_status", "jobcard_payment"]
}
```

One config per module + document_type (unique constraint).

### Update config

```
PUT /api/approval/hash-field-configs/{id}
```

### Delete config

```
DELETE /api/approval/hash-field-configs/{id}
```

Falls back to `config/approval.php` defaults when no DB entry exists.

---

## Escalations

Escalation records are system-generated by the `approval:process-sla` command. This endpoint is read-only.

### List escalations

```
GET /api/approval/escalations
```

Query: `request_id`, `escalation_type` (`SLA` or `MANUAL`)

Response:
```json
{
  "data": [
    {
      "id": 1,
      "request_id": 9,
      "step_order": 1,
      "escalation_type": "SLA",
      "escalated_to": "ROLE:DIRECTOR",
      "created_at": "2026-02-05T10:30:00.000000Z",
      "request": {
        "id": 9,
        "module": "gatepass",
        "document_type": "jobcard",
        "document_id": 2005,
        "status": "PENDING"
      }
    }
  ]
}
```
