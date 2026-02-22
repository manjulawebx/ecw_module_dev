<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAction extends Model
{
    protected $table = 'approval_actions';

    public $timestamps = false;

    const UPDATED_AT = null;

    protected $fillable = [
        'request_id',
        'step_id',
        'actor_user_id',
        'action',
        'comment',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public const ACTION_APPROVE = 'APPROVE';
    public const ACTION_REJECT = 'REJECT';
    public const ACTION_COMMENT = 'COMMENT';
    public const ACTION_ESCALATE = 'ESCALATE';
    public const ACTION_RESET = 'RESET';

    public function request(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'request_id');
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequestStep::class, 'step_id');
    }
}
