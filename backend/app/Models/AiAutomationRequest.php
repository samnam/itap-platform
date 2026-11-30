<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAutomationRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'card_id',
        'type',
        'status',
        'payload',
        'response',
        'error',
        'tokens_used',
        'cost',
    ];

    protected $casts = [
        'payload' => 'array',
        'response' => 'array',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
