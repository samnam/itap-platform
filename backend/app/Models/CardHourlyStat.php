<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CardHourlyStat extends Model
{
    use HasFactory;
    protected $fillable = [
            'card_id',
            'date',
            'hour',
            'taps',
            'leads',
            'social_links_stats',
    ];
    protected $table = 'card_hourly_stats';

    protected $guarded = [];

    protected $casts = [
        'social_links_stats' => 'array',
    ];
}
