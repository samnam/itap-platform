<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;
use App\Models\Company;


class AppServiceProvider extends ServiceProvider
{


    public function register(): void
    {
        // Analytics event buffer: Redis (default) or database (hosting without Redis).
        $this->app->singleton(\App\Services\Analytics\AnalyticsBuffer::class, fn () => config('itap.analytics_buffer') === 'database'
            ? new \App\Services\Analytics\DatabaseAnalyticsBuffer()
            : new \App\Services\Analytics\RedisAnalyticsBuffer());
    }

    public function boot(): void
    {
        User::observe(UserObserver::class);

        VerifyEmail::createUrlUsing(function ($notifiable) {
            
            $type = ($notifiable instanceof Company) ? 'company' : 'user';
    
            return URL::temporarySignedRoute(
                'verification.verify', 
                Carbon::now()->addMinutes(120),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                    'type' => $type 
                ]
            );
        });
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            
            // هذا الرابط هو الذي سيصل للمستخدم في الإيميل
            // المفروض يوديه على صفحة في الفرونت إند (React/Flutter)
            // سنفترض أن الفرونت موجود على نفس الدومين أو صب دومين
            
            return "https://app.itap.qa/reset-password?token={$token}&email={$notifiable->getEmailForPasswordReset()}";
        });
    }
}
