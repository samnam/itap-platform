<?php

namespace App\Models;

use App\Traits\DeletesMediaOnChange;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Notifications\VerifyEmailWithOtp;
use Illuminate\Support\Str;
use App\Models\CompanyStatistic;

class Company extends Authenticatable implements MustVerifyEmail{
    use HasApiTokens, HasFactory, Notifiable, DeletesMediaOnChange;

    protected static array $mediaAttributes = [
        'logo' => 'public',
    ];

    protected $fillable = [
        'name',
        'email',
        'website',
        'password',
        'logo',
        'employees_size',
        'main_reason',
        'booked_date',
        'slug',

        'industry',
        'phone_num',
        'address',
        'description',

    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    protected static function boot()
    {
        parent::boot();

        static::deleting(function (Company $company) {
            // 1. Prevent deletion if company still has employees
            if ($company->employees()->exists()) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException(
                    'Cannot delete company: there are still employees assigned to this company. Remove all employees first.'
                );
            }

            // 2. Nullify NfcInventory references instead of cascade-deleting them
            NfcInventory::where('company_id', $company->id)->update([
                'company_id' => null,
                'status'     => 'IN_STOCK',
            ]);

            // 3. Force-delete all company cards (triggers DeletesMediaOnChange for image cleanup)
            $company->cards()->withTrashed()->get()->each->forceDelete();
        });
    }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
    protected function logo(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn ($value) => $value ? asset('storage/' . $value) : null,
        );
    }


    public function sendEmailVerificationNotification()
    {
        $code = rand(100000, 999999);

        OtpCode::updateOrCreate(
            ['company_id' => $this->id, 'type' => 'email_verification'],
            [
                'otp_code' => $code,
                'user_id' => null, 
                'expires_at' => now()->addMinutes(10)
            ]
        );
        \Log::info('Sending OTP to company: ' . $this->id . ' with code: ' . $code);
        $this->notify(new VerifyEmailWithOtp($code));
    }

    public function businessHours()
    {
        return $this->hasMany(BusinessHour::class);
    }
    public function services()
    {
        return $this->hasMany(CompanyService::class)->orderBy('sort_order');
    }
    public function locations()
    {
        return $this->hasMany(CompanyLocation::class);
    }
    public function certifications()
    {
        return $this->hasMany(CompanyCertification::class);
    }
    public function settings()
    {
        return $this->hasOne(CompanySetting::class);
    }
    public function getLogoUrlAttribute()
    {
        return $this->logo ? asset( $this->logo) : null; 
    }

    protected $appends = ['logo_url'];

    public function media()
    {
        return $this->hasMany(CompanyMedia::class);
    }

    public function cards()
    {
        return $this->hasMany(Card::class);
    }
    public function statistics()
    {
        return $this->hasOne(CompanyStatistic::class);
    }

    /**
     * Build a unique slug from the company name (REGEXP-based suffix numbering).
     */
    public static function generateUniqueSlug(string $name, ?int $companyId = null): string
    {
        $slug = Str::slug($name);
        if (empty($slug)) {
            $slug = preg_replace('/\s+/u', '-', trim($name));
        }
        if (empty($slug)) {
            $slug = 'company-' . Str::random(6);
        }

        $similarSlugs = static::where('slug', 'REGEXP', "^{$slug}(-[0-9]+)?$")
            ->when($companyId, fn ($q) => $q->where('id', '!=', $companyId))
            ->pluck('slug');

        if ($similarSlugs->isEmpty()) {
            return $slug;
        }

        $maxNumber = $similarSlugs->map(function ($existingSlug) use ($slug) {
            $number = str_replace($slug . '-', '', $existingSlug);

            return is_numeric($number) ? (int) $number : 0;
        })->max();

        return $slug . '-' . ($maxNumber + 1);
    }
}