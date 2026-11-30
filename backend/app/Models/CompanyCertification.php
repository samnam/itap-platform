<?php

namespace App\Models;

use App\Traits\DeletesMediaOnChange;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyCertification extends Model
{
    use HasFactory, DeletesMediaOnChange;

    protected static array $mediaAttributes = [
        'image' => 'public',
    ];

    protected $fillable = [
        'company_id',
        'name',
        'issuing_organization',
        'issue_date',
        'credential_url',
        'image'
    ];

    protected $casts = [
        'issue_date' => 'date'
    ];
    
    // Accessor: Returns full image URL
    public function getImageUrlAttribute()
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    protected $appends = ['image_url'];
}