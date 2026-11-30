<?php

namespace App\Models;

use App\Traits\DeletesMediaOnChange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Varianse extends Model
{
    use HasFactory, DeletesMediaOnChange;

    protected static array $mediaAttributes = [
        'images' => ['disk' => 'public', 'array' => true],
    ];

    protected $fillable = [
        "product_id",
        "images",
        "colors",
        "price",
        "qty", // Display quantity; actual stock in nfc_inventories
    ];

    protected $casts = [
        'images' => 'array',
        'colors' => 'array',
        'price'  => 'float',
        'qty'    => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Physical inventory relationship
    public function nfcInventories()
    {
        return $this->hasMany(NfcInventory::class, 'variant_id');
    }

    // دي هترجع الصور متظبطة جاهزة أول ما تنده عليها
    public function getImagesAttribute($value)
    {
        if (!$value) return [];
        
        $images = json_decode($value, true);
        
        if (is_array($images)) {
            return array_map(function ($img) {
                return filter_var($img, FILTER_VALIDATE_URL) ? $img : asset('storage/' . $img);
            }, $images);
        }
        
        return [];
    }
}