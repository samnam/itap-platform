<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CardLocationStat extends Model
{
    protected $table = 'card_location_stats';
    
    protected $fillable = ['card_id', 'country', 'city', 'visit_count'];
}