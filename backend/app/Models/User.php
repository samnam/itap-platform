<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const TYPE_SUPER_ADMIN = 'super_admin';

    public const TYPE_INDIVIDUAL = 'individual';

    public const TYPE_COMPANY = 'company';

    public const TYPE_EMPLOYEE = 'employee';

    protected $guarded = ['id'];

    /**
     * Hidden from every response. `account_type` is only added by /api/user and login,
     * matching the legacy API. `fcm_token` is a push credential: the legacy API leaked it
     * in admin lists; the new one keeps it out of serialization (the key is re-added as
     * null where the legacy shape requires it).
     */
    protected $hidden = ['password', 'remember_token', 'account_type', 'fcm_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->type === self::TYPE_SUPER_ADMIN;
    }

    public function metadata(): HasOne
    {
        return $this->hasOne(UserMetadata::class)->latestOfMany();
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function ownedCompany(): HasOne
    {
        return $this->hasOne(Company::class, 'owner_user_id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    public function nfcTags(): HasMany
    {
        return $this->hasMany(NfcTag::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Legacy responses always include the fcm_token key; we keep the key but never the value. */
    public function toArray(): array
    {
        $a = parent::toArray();
        if (array_key_exists('fcm_token', $this->attributes)) {
            $pos = array_search('position', array_keys($a), true);
            $a = $pos === false ? $a + ['fcm_token' => null]
                : array_slice($a, 0, $pos + 1, true) + ['fcm_token' => null] + array_slice($a, $pos + 1, null, true);
        }

        return $a;
    }
}
