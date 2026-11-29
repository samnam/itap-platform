<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessHour extends Model
{
    protected $table = 'business_hours';

    protected $guarded = ['id'];

    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    protected $hidden = ['id', 'company_id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['is_closed' => 'boolean'];
    }
}
