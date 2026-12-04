<?php

namespace Core\Pages\Models;


use Illuminate\Database\Eloquent\Model;

class SectionTranslation extends Model
{
   protected $fillable  = ["title","small_title","description","link_text","steps_text"];
   public $timestamps   = false;
}


