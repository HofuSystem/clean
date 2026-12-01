<?php

namespace Core\Categories\Models;

use Core\Info\Models\District;
use Illuminate\Database\Eloquent\Model;

class DistrictSlotExclusion extends Model
{
    protected $table = 'district_slot_exclusions';

    protected $fillable = ['district_id', 'type', 'from', 'to'];

    public function district()
    {
        return $this->belongsTo(District::class);
    }
}
