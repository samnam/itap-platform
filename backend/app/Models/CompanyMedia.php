<?php

namespace App\Models;

use App\Support\Storage;
use Illuminate\Database\Eloquent\Model;

class CompanyMedia extends Model
{
    protected $table = 'company_media';

    protected $guarded = ['id'];

    protected $hidden = ['company_id', 'path'];

    protected $appends = ['url'];

    public const TYPES = ['photo', 'video', 'document'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function getUrlAttribute(): ?string
    {
        return Storage::url($this->path);
    }
}
