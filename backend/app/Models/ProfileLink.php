<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProfileLink extends Model
{
    use HasFactory;

    protected $table = 'profile_links';

    protected $fillable = [
        'card_id',     
        'link_type_id', 
        'url', 
        'is_active',
        'label',        // For custom link names (e.g. "My Portfolio")
        'order',        // For sorting
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    // --- Relations ---

    /**
     * Link belongs to a Card (Not User directly anymore).
     */
    public function card()
    {
        return $this->belongsTo(Card::class);
    }

    public function type()
    {
        return $this->belongsTo(LinkType::class, 'link_type_id');
    }

}