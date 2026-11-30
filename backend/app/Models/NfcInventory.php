<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NfcInventory extends Model
{
    use HasFactory;

    // UUID Configuration
    /** Tag statuses that may never be claimed or re-linked. */
    public const UNCLAIMABLE_STATUSES = ['BLACKLISTED', 'LOST', 'SUSPENDED'];

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',           // UUID (Physical Tag ID)
        'variant_id',
        'user_id',
        'company_id',
        'batch',
        'status',       // Status: IN_STOCK, SOLD, DAMAGED
        'assigned',     // Assignment status
    ];

    // Relationships

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // Link to variant/product
    public function varianse()
    {
        return $this->belongsTo(Varianse::class, 'variant_id');
    }

    public function userCard()
    {
        return $this->hasOne(Card::class, 'user_id', 'user_id')
                    ->where('is_primary', true);
    }

    public function companyCard()
    {
        return $this->hasOne(Card::class, 'company_id', 'company_id')
                    ->whereNull('user_id')
                    ->where('is_primary', true);
    }

    public function getCardAttribute()
    {
        if ($this->user_id) {
            return $this->userCard;
        }

        if ($this->company_id) {
            return $this->companyCard;
        }

        return null;
    }
    // Link to orders via pivot table
    public function orders()
    {
        return $this->belongsToMany(
            Order::class, 
            'order_nfc_tags', 
            'nfc_inventory_id', 
            'order_id'
        );
    }
}