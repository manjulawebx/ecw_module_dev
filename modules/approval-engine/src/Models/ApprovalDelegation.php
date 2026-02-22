<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalDelegation extends Model
{
    protected $table = 'approval_delegations';

    protected $fillable = [
        'delegator_user_id',
        'delegate_user_id',
        'role_scope_code',
        'module_scope',
        'start_at',
        'end_at',
        'is_active',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function isActiveAt(\DateTimeInterface $at): bool
    {
        return $this->is_active
            && $at >= $this->start_at
            && $at <= $this->end_at;
    }
}
