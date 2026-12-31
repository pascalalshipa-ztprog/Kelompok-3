<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'complaint_id',
        'user_id',
        'action',
        'old_status',
        'new_status',
        'note',
        'created_at',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    //
}
