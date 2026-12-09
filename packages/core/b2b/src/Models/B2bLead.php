<?php

namespace Core\B2B\Models;

use Illuminate\Database\Eloquent\Model;

class B2bLead extends Model
{
    public const CAMPAIGN_FIELDS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];

    protected $table = 'b2b_leads';

    protected $fillable = [
        'user_id', 'event_id', 'company_name', 'contact_person', 'sector', 'volume_band', 'language', 'campaign',
    ];

    protected $casts = ['campaign' => 'array'];
}
