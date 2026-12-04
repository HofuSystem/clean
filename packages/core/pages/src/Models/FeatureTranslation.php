<?php

namespace Core\Pages\Models;


use Illuminate\Database\Eloquent\Model;

class FeatureTranslation extends Model
{
   protected $fillable  = ["title","description","bullets_text"];
   public $timestamps   = false;
}


