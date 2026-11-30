<?php

namespace App\Models;

use App\Traits\DeletesMediaOnChange;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Card extends Model
{
    use HasFactory, SoftDeletes, HasUuids, DeletesMediaOnChange;

    protected static array $mediaAttributes = [
        'profile_image' => 'public',
        'cover_image'   => 'public',
        'video_url'     => 'gcs',
    ];

    /** Statuses in which a card is hidden from the public and ignores interactions. */
    public const INACTIVE_STATUSES = ['FROZEN', 'SUSPENDED', 'BLOCKED'];

    // UUID Configuration
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    protected $fillable = [
        'user_id',
        'company_id',
        'order_id',  
        'card_number',
        'full_name',
        'phone_num',
        'email',
        'profile_image',
        'cover_image',
        'video_url',
        'type',
        'status',
        'is_primary',
        'contacts_count',
        'bio',
        'company_name',
        'position',
        'theme_id',
        'color_scheme',
        'is_used_ai_extracted',
        'is_used_ai_animated_image',
        'settings'
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_used_ai_extracted' => 'boolean',
        'is_used_ai_animated_image' => 'boolean',
        'settings' => 'array',
        'contacts_count' => 'integer',
    ];

    protected $appends = ['profile_image_url', 'video_id', 'animation_status', 'animation_error'];

    // // Boot Logic
    // protected static function boot()
    // {
    //     parent::boot();

    //     static::creating(function ($model) {
    //         if (empty($model->id)) {
    //             $model->id = (string) Str::uuid();
    //         }
    //     });

    //     static::creating(function ($card) {
    //         // Logic: Limit cards per user and auto-increment number
    //         $maxCardsAllowed = 2;
    //         $currentCount = Card::where('user_id', $card->user_id)->count();

    //         if ($currentCount >= $maxCardsAllowed) {
    //             // abort(403, 'Max cards reached'); // Uncomment to enable limit
    //         }

    //         $lastNumber = Card::where('user_id', $card->user_id)->max('card_number');
    //         $card->card_number = $lastNumber ? $lastNumber + 1 : 1;
    //         $card->is_primary = $lastNumber ? 0 : 1;
    //     });
        
    //     // Automatically include leads count as contacts_count when fetching cards
    //     static::addGlobalScope('contacts_count', function (Builder $builder) {
    //         $builder->withCount(['leads as contacts_count']);
    //     });
    // }


protected static function boot()
    {
        parent::boot();

        // 1. UUID Generation
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) \Illuminate\Support\Str::uuid();
            }
        });
        
        // 2. Card Logic (Numbering & Primary)
        static::creating(function ($card) {
            
            // A. Determine Counting Scope
            // If Company Master Card (Type=COMPANY or CompanyID exists without UserID) -> Count against Company
            // Otherwise (Employee or Personal) -> Count against User
            if ($card->type === 'COMPANY' || ($card->company_id && empty($card->user_id))) {
                $scopeCol = 'company_id';
                $scopeId  = $card->company_id;
            } else {
                $scopeCol = 'user_id';
                $scopeId  = $card->user_id;
            }

            // B. Find highest number (Concurrency Safe)
            // Uses lockForUpdate to prevent race conditions
            $query = Card::where($scopeCol, $scopeId);
            $lastNumber = $query->lockForUpdate()->max('card_number');

            // C. Assign Next Card Number
            $card->card_number = $lastNumber ? $lastNumber + 1 : 1;

            // D. Set Primary Status
            // Force primary if it is the first card for this scope
            if (!$lastNumber) {
                $card->is_primary = true;
            } 
            // Default to false if not explicitly set
            elseif (!isset($card->is_primary)) {
                $card->is_primary = false;
            }
        });

        // One primary card per owner (finding #16): making a card primary clears the flag on
        // the owner's other cards. Owner = the user, or the company for its own cards.
        static::saved(function (Card $card) {
            if (! $card->is_primary || ! $card->wasChanged('is_primary') && ! $card->wasRecentlyCreated) {
                return;
            }
            $others = \Illuminate\Support\Facades\DB::table('cards')->where('id', '!=', $card->id)
                ->where('is_primary', true)->whereNull('deleted_at');
            if ($card->user_id) {
                $others->where('user_id', $card->user_id);
            } elseif ($card->company_id) {
                $others->where('company_id', $card->company_id)->whereNull('user_id');
            } else {
                return;
            }
            $others->update(['is_primary' => false, 'updated_at' => now()]);
        });

        // 3. Global Scope (Contacts Count)
        static::addGlobalScope('contacts_count', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $builder->withCount(['leads as contacts_count']);
        });
    }


    // Relationships

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // Physical NFC Tag relationship
    public function nfcTag()
    {
        if ($this->type === 'COMPANY' || ($this->company_id && !$this->user_id)) {
            return $this->hasOne(NfcInventory::class, 'company_id', 'company_id');
        }

        return $this->hasOne(NfcInventory::class, 'user_id', 'user_id');
    }

    // Accessors
    public function getProfileImageUrlAttribute()
    {
        $image = $this->profile_image;
        if (!$image) return null;
        if (Str::startsWith($image, ['http://', 'https://'])) return $image;
        return asset('storage/' . $image);
    }
    /**
     * Get the latest animation status from AI requests.
     */
    public function getAnimationStatusAttribute()
    {
        return $this->aiAutomationRequests()
            ->where('type', 'animation')
            ->latest()
            ->first()?->status;
    }

    /**
     * Get the latest animation error from AI requests.
     */
    public function getAnimationErrorAttribute()
    {
        return $this->aiAutomationRequests()
            ->where('type', 'animation')
            ->latest()
            ->first()?->error;
    }

    // Video ID Accessor
    protected function videoId(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->video_url) return null;
                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $this->video_url, $matches);
                return $matches[1] ?? null;
            }
        );
    }

    public function links()
    {
        return $this->hasMany(ProfileLink::class)->orderBy('order', 'asc');
    }

    public function card()
    {
        return $this->belongsTo(Card::class);
    }


    public function aiAutomationRequests()
    {
        return $this->hasMany(AiAutomationRequest::class);
    }

    /**
     * Leads (contacts) collected for this card.
     */
    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * Create a default empty card for a newly registered user.
     * Uses user name and profile image. Single source of truth for all registration flows.
     */
    public static function createDefaultForUser(User $user): self
    {
        $parts = array_filter([$user->fName ?? null, $user->mName ?? null, $user->lName ?? null]);
        $fullName = trim(implode(' ', $parts)) ?: 'User';

        return static::create([
            'user_id'       => $user->id,
            'full_name'     => $fullName,
            'email'         => $user->email,
            'phone_num'     => $user->phone_num ?? null,
            'profile_image' => $user->profile_image ?? null,
            'type'          => 'PERSONAL',
            'status'        => 'ACTIVE',
            'theme_id'      => 'MODERN',
        ]);
    }
    public function hourlyStats()
    {
        return $this->hasMany(CardHourlyStat::class, 'card_id');
    }

    /**
     * Cards owned by an account: a user's own cards, or a company's own (non-employee) cards.
     * Use this instead of `where('user_id', $account->id)`: user and company ids overlap.
     */
    public function scopeOwnedBy($query, User|Company $account)
    {
        return $account instanceof Company
            ? $query->where('company_id', $account->id)->whereNull('user_id')
            : $query->where('user_id', $account->id);
    }

    /**
     * Whether $account may manage this card (links, details): its owner, the company it
     * belongs to, or an admin employee of that company. User and company ids are compared
     * only with their own kind: the two id ranges overlap.
     */
    public function isManageableBy(User|Company|null $account): bool
    {
        if ($account instanceof Company) {
            return $this->company_id !== null && (int) $this->company_id === (int) $account->id;
        }
        if ($account instanceof User) {
            if ($this->user_id !== null && (int) $this->user_id === (int) $account->id) {
                return true;
            }
            $employee = $account->employee;

            return $this->company_id !== null && $employee?->role === 'admin'
                && (int) $employee->company_id === (int) $this->company_id;
        }

        return false;
    }
}
