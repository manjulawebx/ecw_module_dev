<?php

namespace Database\Seeders;

use ApprovalEngine\Models\ApprovalPolicy;
use ApprovalEngine\Models\ApprovalPolicyCondition;
use ApprovalEngine\Models\ApprovalPolicyStep;
use ApprovalEngine\Models\ApprovalPolicyStepTarget;
use Illuminate\Database\Seeder;

class ApprovalEngineSeeder extends Seeder
{
    public function run(): void
    {
        $policy = ApprovalPolicy::create([
            'policy_code' => 'INVOICE_STD',
            'module' => 'invoice',
            'document_type' => 'invoice',
            'name' => 'Standard Invoice Approval',
            'description' => 'Approval for invoices over 1000',
            'is_active' => true,
        ]);

        ApprovalPolicyCondition::create([
            'policy_id' => $policy->id,
            'field_name' => 'amount',
            'operator' => '>',
            'value_from' => '1000',
            'value_to' => null,
            'priority' => 100,
            'is_active' => true,
        ]);

        $step1 = ApprovalPolicyStep::create([
            'policy_id' => $policy->id,
            'step_order' => 1,
            'step_name' => 'Manager Approval',
            'logic_type' => 'ALL',
            'required_count' => null,
            'allow_reject_stop' => true,
            'sla_hours' => 24,
            'escalation_after_hours' => null,
            'escalation_target_type' => 'NONE',
            'escalation_target_code' => null,
        ]);

        ApprovalPolicyStepTarget::create([
            'step_id' => $step1->id,
            'target_type' => 'ROLE',
            'target_code' => 'MANAGER',
        ]);

        $step2 = ApprovalPolicyStep::create([
            'policy_id' => $policy->id,
            'step_order' => 2,
            'step_name' => 'Finance Director Approval',
            'logic_type' => 'ALL',
            'required_count' => null,
            'allow_reject_stop' => true,
            'sla_hours' => 48,
            'escalation_after_hours' => null,
            'escalation_target_type' => 'NONE',
            'escalation_target_code' => null,
        ]);

        ApprovalPolicyStepTarget::create([
            'step_id' => $step2->id,
            'target_type' => 'ROLE',
            'target_code' => 'DIRECTOR',
        ]);

        $policyLow = ApprovalPolicy::create([
            'policy_code' => 'INVOICE_LOW',
            'module' => 'invoice',
            'document_type' => 'invoice',
            'name' => 'Low Value Invoice (No Approval)',
            'description' => 'Auto-approve for invoices under 1000',
            'is_active' => false,
        ]);

        ApprovalPolicyCondition::create([
            'policy_id' => $policyLow->id,
            'field_name' => 'amount',
            'operator' => '<=',
            'value_from' => '1000',
            'value_to' => null,
            'priority' => 50,
            'is_active' => true,
        ]);
    }
}
