<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalRequestApprover extends Model
{
    protected $table = 'approval_request_approvers';

    public $timestamps = false;

    protected $fillable = [
        'request_step_id',
        'approver_user_id',
        'is_delegated',
        'delegate_user_id',
        'status',
        'acted_at',
    ];

    protected $casts = [
        'is_delegated' => 'boolean',
        'acted_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_SKIPPED = 'SKIPPED';

    public function requestStep(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequestStep::class, 'request_step_id');
    }
}
