<?php

namespace Core\Users\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAcquisition extends Model
{
    protected $table = 'user_acquisitions';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'acq_raw' => 'array',
        'acq_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
