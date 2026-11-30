<?php

namespace App\Models;

use App\Traits\DeletesMediaOnChange;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyService extends Model
{
    use HasFactory, DeletesMediaOnChange;

    protected static array $mediaAttributes = [
        'image' => 'public',
    ];

    protected $fillable = [
        'company_id',
        'name',
        'category',
        'description',
        'image',
        'price',
        'call_to_action_url',
        'is_active',
        'sort_order'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'float',
        'sort_order' => 'integer',
    ];

    // Accessor: Returns full image URL
    public function getImageUrlAttribute()
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }
    
    // Append image URL to JSON output
    protected $appends = ['image_url'];
}