<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalPolicy extends Model
{
    protected $table = 'approval_policies';

    protected $fillable = [
        'policy_code',
        'module',
        'document_type',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function conditions(): HasMany
    {
        return $this->hasMany(ApprovalPolicyCondition::class, 'policy_id')->orderBy('priority');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalPolicyStep::class, 'policy_id')->orderBy('step_order');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class, 'policy_id');
    }
}
