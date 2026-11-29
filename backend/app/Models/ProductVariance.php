<?php

namespace App\Models;

use App\Support\Storage as ItapStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariance extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'qty' => 'integer'];
    }

    /** Stored as relative storage paths; served as absolute URLs like the legacy API. */
    public function getImagesAttribute($value): array
    {
        $paths = is_array($value) ? $value : (json_decode($value ?? '[]', true) ?: []);

        return array_values(array_filter(array_map([ItapStorage::class, 'url'], $paths)));
    }

    public function setImagesAttribute($value): void
    {
        $this->attributes['images'] = json_encode(array_values((array) $value));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
