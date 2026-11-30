<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        // 'product_id', // Removed for normalization
        'varianse_id',
        'user_id',
        'qty',
        'total_cost',
        'address',
        'status',          // Status: PENDING, SHIPPED, etc.
        'out_for_delivery',
        'delivered',
        'email',
        'phone_num',
    ];

    // Relationships

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Retrieve product through variant
    public function varianse()
    {
        return $this->belongsTo(Varianse::class, 'varianse_id');
    }

    // Assigned NFC tags (Many-to-Many via Pivot)
    public function nfcTags()
    {
        return $this->belongsToMany(
            NfcInventory::class, 
            'order_nfc_tags',   // Pivot table name
            'order_id', 
            'nfc_inventory_id'
        );
    }

    // Digital cards activated from this order
    public function cards()
    {
        return $this->hasMany(Card::class, 'order_id');
    }

    // Helpers

    // Access product easily: $order->product
    public function getProductAttribute()
    {
        return $this->varianse ? $this->varianse->product : null;
    }
}