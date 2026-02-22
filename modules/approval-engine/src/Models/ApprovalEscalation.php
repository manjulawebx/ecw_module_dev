<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalEscalation extends Model
{
    protected $table = 'approval_escalations';

    public $timestamps = false;

    const UPDATED_AT = null;

    protected $fillable = [
        'request_id',
        'step_order',
        'escalation_type',
        'escalated_to',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'request_id');
    }
}
