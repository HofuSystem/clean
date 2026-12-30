<?php

namespace Core\Orders\Models;

use Illuminate\Database\Eloquent\Model;

class OrderQuote extends Model
{
    protected $guarded = [];

    protected $casts = ['lines' => 'array', 'checkout' => 'array', 'gross' => 'float'];
}
