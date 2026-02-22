<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalPolicyCondition extends Model
{
    protected $table = 'approval_policy_conditions';

    protected $fillable = [
        'policy_id',
        'field_name',
        'operator',
        'value_from',
        'value_to',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(ApprovalPolicy::class, 'policy_id');
    }
}
