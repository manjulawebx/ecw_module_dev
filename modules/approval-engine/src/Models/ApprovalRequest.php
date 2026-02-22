<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalRequest extends Model
{
    protected $table = 'approval_requests';

    public $timestamps = false;

    protected $fillable = [
        'module',
        'document_type',
        'document_id',
        'policy_id',
        'status',
        'current_step_order',
        'version',
        'document_hash',
        'requested_by',
        'requested_at',
        'completed_at',
    ];

    protected $casts = [
        'document_id' => 'integer',
        'requested_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public function policy(): BelongsTo
    {
        return $this->belongsTo(ApprovalPolicy::class, 'policy_id');
    }

    public function requestSteps(): HasMany
    {
        return $this->hasMany(ApprovalRequestStep::class, 'request_id')->orderBy('step_order');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ApprovalAction::class, 'request_id');
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(ApprovalEscalation::class, 'request_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }
}
