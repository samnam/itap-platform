<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserStatistic extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'taps_count',
        'leads_count',
        'contacts_count',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
