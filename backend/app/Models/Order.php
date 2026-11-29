<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        // Legacy shape: total_cost is a "49.00" string, flags are 0/1 integers.
        return [
            'total_cost' => 'decimal:2',
            'qty' => 'integer',
            'out_for_delivery' => 'integer',
            'delivered' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function variance(): BelongsTo
    {
        return $this->belongsTo(ProductVariance::class, 'varianse_id');
    }
}
