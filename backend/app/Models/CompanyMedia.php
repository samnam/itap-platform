<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CompanyMedia extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'type',
        'file_path',
        'file_name',
        'file_size',
        'extension'
    ];

    // Accessor: Returns full file URL
    protected $appends = ['url'];

    public function getUrlAttribute()
    {
        return asset('storage/' . $this->file_path);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}