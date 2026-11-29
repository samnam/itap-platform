<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NfcTag extends Model
{
    use HasFactory, HasUuids;

    public const STATUSES = ['IN_STOCK', 'CLAIMED', 'BLACKLISTED'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['assigned' => 'integer', 'variant_id' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
