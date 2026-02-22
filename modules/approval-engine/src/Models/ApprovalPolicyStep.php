<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalPolicyStep extends Model
{
    protected $table = 'approval_policy_steps';

    protected $fillable = [
        'policy_id',
        'step_order',
        'step_name',
        'logic_type',
        'required_count',
        'allow_reject_stop',
        'sla_hours',
        'escalation_after_hours',
        'escalation_target_type',
        'escalation_target_code',
    ];

    protected $casts = [
        'allow_reject_stop' => 'boolean',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(ApprovalPolicy::class, 'policy_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(ApprovalPolicyStepTarget::class, 'step_id');
    }
}
