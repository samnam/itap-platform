<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderNfcTags extends Model
{
    use HasFactory;

    protected $table = 'order_nfc_tags';
    
    // Pivot table fillable attributes
    protected $fillable = [
        'order_id', 
        'nfc_inventory_id'
    ];
}