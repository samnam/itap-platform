<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CardEvent extends Model
{
    public const UPDATED_AT = null;

    public const EVENTS = ['view', 'tap', 'save', 'share', 'lead'];

    protected $guarded = ['id'];
}
