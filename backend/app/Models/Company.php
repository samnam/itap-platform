<?php

namespace App\Models;

use App\Support\Storage as ItapStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $hidden = ['owner_user_id'];

    protected $appends = ['logo_url'];

    protected function casts(): array
    {
        // Legacy API returns these two as plain "Y-m-d H:i:s" strings.
        return [
            'email_verified_at' => 'datetime:Y-m-d H:i:s',
            'booked_date' => 'datetime:Y-m-d H:i:s',
        ];
    }

    /** Legacy API returns both `logo` and `logo_url` as absolute URLs. */
    public function getLogoAttribute($value): ?string
    {
        return ItapStorage::url($value);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(CompanyLocation::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(CompanyService::class)->orderBy('sort_order');
    }

    public function media(): HasMany
    {
        return $this->hasMany(CompanyMedia::class);
    }

    public function businessHours(): HasMany
    {
        return $this->hasMany(BusinessHour::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function nfcTags(): HasMany
    {
        return $this->hasMany(NfcTag::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(CompanySetting::class);
    }

    /** Settings row, created with defaults on first access. */
    public function settingsOrDefault(): CompanySetting
    {
        return $this->settings()->firstOrCreate([]);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }
}
