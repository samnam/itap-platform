<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    /** Legacy relation name kept for API compatibility. */
    public function variances(): HasMany
    {
        return $this->hasMany(ProductVariance::class);
    }
}
