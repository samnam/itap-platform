<?php

namespace App\Models;

use App\Support\Storage as ItapStorage;
use Illuminate\Database\Eloquent\Model;

class CompanyService extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['company_id', 'image'];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'price' => 'decimal:2'];
    }

    public function getImageUrlAttribute(): ?string
    {
        return ItapStorage::url($this->image);
    }
}
