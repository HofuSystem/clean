<?php

namespace Core\Orders\Models;

use Illuminate\Database\Eloquent\Model;

class NanoDetail extends Model
{
    protected $table = 'nano_order_details';

    protected $primaryKey = 'order_id';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = ['original' => 'array', 'history' => 'array'];
}
