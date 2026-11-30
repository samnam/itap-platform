<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyStatistic extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'taps_count',
        'visits_count'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}