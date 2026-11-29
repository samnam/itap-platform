<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyLocation extends Model
{
    protected $table = 'company_locations';

    protected $guarded = ['id'];

    protected $hidden = ['company_id'];

    protected function casts(): array
    {
        return ['headquarters' => 'boolean'];
    }
}
