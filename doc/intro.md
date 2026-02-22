# Central Approval Engine – Final Specification

## 1. Introduction

The Central Approval Engine is a reusable, policy-driven approval module designed to support all current and future business modules including (but not limited to):
* 	Invoicing & Finance
* Inventory Management (GRN, Transfers, Adjustments)
* Procurement (PR, PO, Supplier Payments)
* Work Orders & Production
* Warranty & Service Requests
* Any future operational or compliance-driven documents

Key design goals
* Single approval engine used by all modules
* Policy-based, not hard-coded per module
* Clear separation between definition (policies) and runtime (approvals)
* Audit-safe & immutable history (finance-ready)
* HRM-agnostic (HRM is in a separate database)
* No BPM over-engineering – practical ERP-grade complexity only

The engine is intended to be implemented as a standalone service/module (Laravel-friendly), consumable by CI3 / CI4 / future services via API.

⸻

## 2. Architectural Principles

2.1 Separation of Concerns

Layer	Responsibility
Definition Layer	What approvals are required
Runtime Layer	What is happening now
Governance Layer	Delegation, SLA, escalation
Optional Support	Notifications, reporting

2.2 HRM Separation Strategy
	•	HRM remains master for employees, roles, hierarchy, absences
	•	Approval engine stores references only:
	•	user_id
	•	role_code
	•	department_code
	•	No foreign keys across databases
	•	Data can be accessed via:
	•	HRM API (preferred)
	•	Cached mirror tables (optional)

⸻

## 3. Table Groups Overview

A. Definition (Stable)
	•	approval_policies
	•	approval_policy_conditions
	•	approval_policy_steps
	•	approval_policy_step_targets

B. Runtime (Per Document)
	•	approval_requests
	•	approval_request_steps
	•	approval_request_approvers
	•	approval_actions

C. Governance
	•	approval_delegations
	•	approval_escalations

D. Optional Support
	•	approval_notifications (optional, async)

⸻

## 4. Definition Layer (WHAT + HOW)

4.1 approval_policies

Defines approval templates reusable across modules.

```SQL
CREATE TABLE approval_policies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  policy_code VARCHAR(64) NOT NULL UNIQUE COMMENT 'Human readable key e.g. INVOICE_STD, PO_HIGH',
  module VARCHAR(50) NOT NULL COMMENT 'invoice, inventory, procurement, work_order, warranty',
  document_type VARCHAR(50) NOT NULL COMMENT 'Logical document name',
  name VARCHAR(120) NOT NULL COMMENT 'Display name',
  description TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_policy_scope (module, document_type, is_active)
) ENGINE=InnoDB;
```

⸻

4.2 approval_policy_conditions

Determines when a policy applies (policy selection, not step logic).
```SQL
CREATE TABLE approval_policy_conditions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  policy_id BIGINT UNSIGNED NOT NULL,
  field_name VARCHAR(64) NOT NULL COMMENT 'amount, qty, department_code, priority',
  operator ENUM('=','!=','>','>=','<','<=','IN','BETWEEN') NOT NULL,
  value_from VARCHAR(255) NOT NULL,
  value_to VARCHAR(255) NULL COMMENT 'Used only for BETWEEN',
  priority INT NOT NULL DEFAULT 100 COMMENT 'Lower number = evaluated first',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (policy_id) REFERENCES approval_policies(id),
  INDEX idx_policy_condition (policy_id, priority)
) ENGINE=InnoDB;
```

⸻

4.3 approval_policy_steps

Defines approval flow structure (sequential or parallel).
```SQL
CREATE TABLE approval_policy_steps (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  policy_id BIGINT UNSIGNED NOT NULL,
  step_order INT NOT NULL COMMENT '1,2,3... same number = parallel',
  step_name VARCHAR(120) NOT NULL,
  logic_type ENUM('ALL','ANY') NOT NULL DEFAULT 'ALL',
  required_count INT NULL COMMENT 'Used when logic_type=ANY (e.g. 2 of N)',
  allow_reject_stop TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Reject ends workflow',
  sla_hours INT NULL COMMENT 'SLA duration for this step',
  escalation_after_hours INT NULL COMMENT 'When escalation triggers',
  escalation_target_type ENUM('NONE','ROLE','POLICY') DEFAULT 'NONE',
  escalation_target_code VARCHAR(64) NULL COMMENT 'ROLE code or POLICY code',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (policy_id) REFERENCES approval_policies(id),
  UNIQUE KEY uq_policy_step (policy_id, step_order)
) ENGINE=InnoDB;
```

⸻

4.4 approval_policy_step_targets

Defines who can approve each step.
```SQL
CREATE TABLE approval_policy_step_targets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  step_id BIGINT UNSIGNED NOT NULL,
  target_type ENUM('ROLE','USER','DEPARTMENT') NOT NULL,
  target_code VARCHAR(64) NOT NULL COMMENT 'ROLE_CODE | USER_ID | DEPT_CODE',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (step_id) REFERENCES approval_policy_steps(id),
  INDEX idx_target (target_type, target_code)
) ENGINE=InnoDB;
```

⸻

5. Runtime Layer (WHAT IS HAPPENING)

5.1 approval_requests

One record per document approval instance.
```SQL
CREATE TABLE approval_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module VARCHAR(50) NOT NULL,
  document_type VARCHAR(50) NOT NULL,
  document_id BIGINT UNSIGNED NOT NULL,
  policy_id BIGINT UNSIGNED NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED','CANCELLED') DEFAULT 'PENDING',
  current_step_order INT NOT NULL DEFAULT 1,
  version INT NOT NULL DEFAULT 1 COMMENT 'Incremented on re-approval',
  document_hash CHAR(64) NULL COMMENT 'Hash of critical fields',
  requested_by BIGINT UNSIGNED NOT NULL COMMENT 'User ID',
  requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  FOREIGN KEY (policy_id) REFERENCES approval_policies(id),
  INDEX idx_doc (module, document_type, document_id),
  INDEX idx_status (status)
) ENGINE=InnoDB;
```

⸻

5.2 approval_request_steps

Materialized steps for a specific request.
```SQL
CREATE TABLE approval_request_steps (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  step_order INT NOT NULL,
  step_name VARCHAR(120),
  logic_type ENUM('ALL','ANY') NOT NULL,
  required_count INT NULL,
  status ENUM('PENDING','APPROVED','REJECTED','SKIPPED') DEFAULT 'PENDING',
  started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  due_at DATETIME NULL,
  FOREIGN KEY (request_id) REFERENCES approval_requests(id) ON DELETE CASCADE,
  UNIQUE KEY uq_request_step (request_id, step_order)
) ENGINE=InnoDB;
```

⸻

5.3 approval_request_approvers

Tracks individual approvals (supports quorum).
```SQL
CREATE TABLE approval_request_approvers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_step_id BIGINT UNSIGNED NOT NULL,
  approver_user_id BIGINT UNSIGNED NOT NULL,
  is_delegated TINYINT(1) DEFAULT 0,
  delegate_user_id BIGINT UNSIGNED NULL COMMENT 'The delegate user who acted on behalf of approver_user_id',
  status ENUM('PENDING','APPROVED','REJECTED','SKIPPED') DEFAULT 'PENDING',
  acted_at DATETIME NULL,
  FOREIGN KEY (request_step_id) REFERENCES approval_request_steps(id) ON DELETE CASCADE,
  UNIQUE KEY uq_step_user (request_step_id, approver_user_id)
) ENGINE=InnoDB;
```

⸻

5.4 approval_actions

Immutable audit trail of all actions.
```SQL
CREATE TABLE approval_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  step_id BIGINT UNSIGNED NOT NULL,
  actor_user_id BIGINT UNSIGNED NOT NULL,
  action ENUM('APPROVE','REJECT','COMMENT','ESCALATE','RESET') NOT NULL,
  comment TEXT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (request_id) REFERENCES approval_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;
```

⸻

6. Governance Layer

6.1 approval_delegations

Approval-only delegation (independent of HR leave records).
```SQL
CREATE TABLE approval_delegations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  delegator_user_id BIGINT UNSIGNED NOT NULL,
  delegate_user_id BIGINT UNSIGNED NOT NULL,
  role_scope_code VARCHAR(64) NULL COMMENT 'Optional role restriction',
  module_scope VARCHAR(50) NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_active (is_active, start_at, end_at)
) ENGINE=InnoDB;
```

⸻

6.2 approval_hash_field_configs

Defines which payload fields are used to compute the document hash for re-approval detection. One config per module + document type. Falls back to config file if no entry exists.
```SQL
CREATE TABLE approval_hash_field_configs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module VARCHAR(50) NOT NULL COMMENT 'e.g. gatepass, invoice',
  document_type VARCHAR(50) NOT NULL COMMENT 'e.g. jobcard, invoice',
  hash_fields JSON NOT NULL COMMENT 'Payload fields used to compute document_hash',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_hash_module_doctype (module, document_type)
) ENGINE=InnoDB;
```

⸻

6.3 approval_escalations

Tracks SLA breaches and escalation events.
```SQL
CREATE TABLE approval_escalations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  step_order INT NOT NULL,
  escalation_type ENUM('SLA','MANUAL') DEFAULT 'SLA',
  escalated_to VARCHAR(64) COMMENT 'ROLE or POLICY code',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (request_id) REFERENCES approval_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;
```

⸻

## 7. Operational Notes for Implementation

Policy Resolution Flow
	1.	Module submits document payload
	2.	Engine evaluates approval_policy_conditions
	3.	Highest-priority matching policy selected
	4.	Steps and targets materialized

Re-approval Rules
	•	If critical fields change (hash mismatch):
	•	Increment version
	•	Restart approval

SLA Processing
	•	Background job checks due_at
	•	Creates approval_escalations
	•	Applies escalation target

HRM Integration
	•	Resolve roles & departments via HRM API or cache
	•	Never enforce DB-level FK to HRM tables

⸻

## 8. Summary

This approval engine:
* Is module-agnostic & future-proof
* Keeps schemas stable over time
* Avoids BPM over-engineering
* Works cleanly with separate HRM databases
* Supports parallel, quorum, delegation, SLA & escalation

This document is intended to be the single source of truth for implementation by Cursor / AI agents and human developers alike.