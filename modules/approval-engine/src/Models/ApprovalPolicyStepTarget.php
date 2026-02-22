<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalPolicyStepTarget extends Model
{
    protected $table = 'approval_policy_step_targets';

    public $timestamps = true;

    protected $fillable = [
        'step_id',
        'target_type',
        'target_code',
    ];

    public function step(): BelongsTo
    {
        return $this->belongsTo(ApprovalPolicyStep::class, 'step_id');
    }
}
