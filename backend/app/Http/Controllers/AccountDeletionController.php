<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use App\Notifications\AccountDeletionNotification;

class AccountDeletionController extends Controller
{
    private function htmlResponse($title, $message, $isError = false)
    {
        $color = $isError ? '#d9534f' : '#5cb85c';
        $appName = config('app.name', 'iTap');
        
        return "
        <div style='max-width: 500px; margin: 50px auto; font-family: sans-serif; padding: 30px; border: 1px solid #eee; border-radius: 12px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
            <h1 style='color: $color; margin-bottom: 20px;'>$title</h1>
            <p style='font-size: 16px; line-height: 1.6; color: #555;'>$message</p>
            <div style='margin-top: 30px;'>
                <a href='/' style='text-decoration: none; color: #007bff; font-weight: bold;'>Return to $appName</a>
            </div>
        </div>";
    }

    /**
     * Request account deletion link via email.
     */
    public function requestDeletion(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = e($request->email); // shown in the HTML below

        // Search in both User and Company tables
        $account = User::where('email', $email)->first() ?? Company::where('email', $email)->first();

        if (!$account) {
            return $this->htmlResponse(
                'Account Not Found',
                "The email address <strong>$email</strong> does not match any account in our system.",
                true
            );
        }

        // Generate a temporary signed URL that expires in 24 hours
        $deletionUrl = URL::temporarySignedRoute(
            'account.delete.confirm',
            now()->addHours(24),
            [
                'id' => $account->id,
                'type' => ($account instanceof User ? 'user' : 'company')
            ]
        );

        // Send the notification
        $account->notify(new AccountDeletionNotification($deletionUrl));

        return $this->htmlResponse(
            'Email Sent!',
            "An account deletion confirmation email has been sent to <strong>$email</strong>. Please check your inbox and follow the steps to complete the process."
        );
    }

    /**
     * Confirm and execute the account deletion.
     */
    public function confirmDeletion(Request $request, $id)
    {
        if (!$request->hasValidSignature()) {
            return $this->htmlResponse(
                'Link Invalid',
                'The deletion link is invalid or has expired. Please request a new deletion link.',
                true
            );
        }

        $type = $request->query('type');
        
        if ($type === 'user') {
            $account = User::find($id);
        } else {
            $account = Company::find($id);
        }

        if (!$account) {
            return $this->htmlResponse(
                'Account Not Found',
                'Your account could not be found. It may have already been deleted.',
                true
            );
        }

        // Deletion logic (User/Company::boot deleting events handle:
        //   - Nullifying NfcInventory records
        //   - Force-deleting cards with image cleanup)
        if ($account instanceof User) {
            $account->tokens()->delete();
        }

        $account->delete();

        return $this->htmlResponse(
            'Account Deleted',
            'Your account and all associated personal data have been permanently removed from ' . config('app.name', 'iTap') . '. We are sorry to see you go.'
        );
    }
}
