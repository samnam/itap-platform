<?php

namespace App\Models;

use App\Models\OtpCode;
use App\Models\Card;
use App\Models\Employee;
use App\Models\UserMetadata;
use App\Models\UserStatistic;
use App\Traits\DeletesMediaOnChange;
use Laravel\Sanctum\HasApiTokens; 
use App\Notifications\VerifyEmailWithOtp;
use Illuminate\Notifications\Notifiable;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements MustVerifyEmail{
// class User extends Model{
    use HasApiTokens, HasFactory, Notifiable, DeletesMediaOnChange;

    protected static array $mediaAttributes = [
        'profile_image' => 'public',
        'profile_video' => 'public',
    ];

    protected static function boot()
    {
        parent::boot();

        static::deleting(function (User $user) {
            // 1. Decrement department member count if user is an employee
            if ($user->employee && $user->employee->department_id) {
                Department::where('id', $user->employee->department_id)->decrement('members');
            }

            // 2. Nullify NfcInventory references instead of cascade-deleting them
            NfcInventory::where('user_id', $user->id)->update([
                'user_id'  => null,
                'company_id' => null,
                'status'   => 'IN_STOCK',
            ]);

            // 3. Force-delete all cards (triggers DeletesMediaOnChange for image cleanup)
            $user->cards()->withTrashed()->get()->each->forceDelete();
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'type',
        'fName',
        'mName',
        'lName',
        'email',
        'email_verified_at',
        'password',
        'sex',
        'age',
        'phone_num',
        'profile_url_slug',
        'profile_image',
        'profile_video',
        'bio',
        'profile_language',
        'company_name',
        'position',
        'fcm_token',
    ];
    // This relationship is very important for getting employee links
    public function links()
    {
        return $this->hasMany(ProfileLink::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }
    
    public function nfcTag()
    {
        return $this->hasOne(NfcInventory::class, 'user_id', 'id');
    }
    
    public function statistics()
    {
        // بنقول إن اليوزر عنده سجل إحصائيات واحد
        return $this->hasOne(UserStatistic::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    public function metadata(): HasOne
    {
        return $this->hasOne(UserMetadata::class);
    }

    public function userLocation()
    {
        return $this->hasOne(UserLocation::class);
    }

    public function sendEmailVerificationNotification()
    {
        $code = random_int(100000, 999999);
        OtpCode::where('user_id', $this->id)
            ->where('type', 'email_verification')
            ->delete();
        OtpCode::create([
            'user_id' => $this->id,
            'company_id' => null, 
            'otp_code' => $code,
            'expires_at' => now()->addMinutes(10), 
            'type' => 'email_verification'
        ]);
        \Log::info('Sending email verification OTP to user: ' . $this->id);
        $this->notify(new VerifyEmailWithOtp($code));
    }
    
    public function routeNotificationForFcm()
    {
        return $this->fcm_token;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'fcm_token', // push credential: never sent to clients
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}
