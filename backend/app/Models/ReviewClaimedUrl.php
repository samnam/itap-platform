<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewClaimedUrl extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'claimed_url',
        'mobile_claimed_url',
        'place_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getMobileClaimedUrlAttribute(): ?string
    {
        if (!$this->place_id) {
            return null;
        }

        return 'https://search.google.com/local/writereview/mobile?placeid=' . $this->place_id;
    }
}
