<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_id',
        'card_id',
        'ip_address',
        'device_type',
        'platform',
        'browser',
        'city',
        'country',
        'type',
        'meta',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}