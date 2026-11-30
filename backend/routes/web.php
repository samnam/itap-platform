<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Http\Controllers\CardController;
use App\Http\Controllers\AccountDeletionController;

Route::get('/account/delete', function() 
{
    return '
    <div style="max-width: 500px; margin: 50px auto; font-family: sans-serif; padding: 30px; border: 1px solid #eee; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <h2 style="text-align: center; color: #333;">Account Deletion Request</h2>
        <p style="color: #666; line-height: 1.6;">To request deletion of your account and all associated data, please enter your registered email address below. We will send you a confirmation link to verify your identity.</p>
        
        <div style="background: #fdf7f7; padding: 15px; border-left: 4px solid #d9534f; margin: 20px 0; font-size: 14px; color: #a94442;">
            <strong>Warning:</strong> This action is permanent. Once confirmed, your profile, cards, and all personal data will be erased.
        </div>

        <form action="/account/request-deletion" method="POST">
            ' . csrf_field() . '
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: bold; color: #444;">Email Address</label>
                <input type="email" name="email" placeholder="e.g. john@example.com" required 
                    style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 16px;">
            </div>
            <button type="submit" 
                style="width: 100%; padding: 14px; background-color: #d9534f; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 16px; font-weight: bold; transition: background 0.3s;">
                Send Deletion Link
            </button>
        </form>
        
        <div style="margin-top: 25px; text-align: center; font-size: 13px; color: #888;">
            <p>Developed by iTap Solutions</p>
        </div>
    </div>';
});

Route::post('/account/request-deletion', [AccountDeletionController::class, 'requestDeletion'])->middleware('throttle:3,10')->name('account.delete.request');
Route::get('/account/confirm-deletion/{id}', [AccountDeletionController::class, 'confirmDeletion'])->name('account.delete.confirm');

Route::get('/newsletter/unsubscribe/{token}', [\App\Http\Controllers\NewsletterUnsubscribeController::class, 'show'])->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{token}', [\App\Http\Controllers\NewsletterUnsubscribeController::class, 'unsubscribe'])->name('newsletter.unsubscribe.confirm');


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () 
{
    // return ['Laravel' => app()->version()];
    return 'Not Valid Values';
});
Route::domain('in.itap.qa')->group(function () 
{
    // Let's Encrypt ACME HTTP-01 challenge - must be served for SSL certificate validation
    Route::get('/.well-known/acme-challenge/{token}', function (string $token) {
        $path = public_path('.well-known/acme-challenge/' . $token);
        if (!file_exists($path) || !is_file($path)) {
            $path = base_path('.well-known/acme-challenge/' . $token);
        }
        if (!file_exists($path) || !is_file($path)) {
            abort(404);
        }
        return response(file_get_contents($path), 200)
            ->header('Content-Type', 'text/plain');
    });

    Route::get('/assetlinks', function () {
        $path = public_path('.well-known/assetlinks.json');

        if (!file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }
        return response()->file($path);
    });
    
    Route::get('/apple-app-site-association', function () {
        $path = public_path('.well-known/apple-app-site-association');

        if (!file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return response()->file($path);
    });

    
    Route::get('/{card_number}/{user_slug?}', [CardController::class, 'showMetadataByCard'])
        ->where('card_number', '[0-9]+'); 

    Route::get('/{tag_id}', [CardController::class, 'getPrimaryByTag']);


});

Route::domain('co.itap.qa')->group(function()
{
    Route::get('/assetlinks', function () {
        $path = public_path('.well-known/assetlinks.json');

        if (!file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return response()->file($path);
    });
    Route::get('/apple-app-site-association', function () {
        $path = public_path('.well-known/apple-app-site-association');

        if (!file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return response()->file($path);
    });

});

require __DIR__.'/auth.php';
