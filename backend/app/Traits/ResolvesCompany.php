<?php

namespace App\Traits;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException; // Custom Response

trait ResolvesCompany
{
    protected function getCompanyIdForUser($user)
    {
        if ($user instanceof Company) {
            return $user->id;
        }
        if ($user instanceof User) {
            return $user->employee ? $user->employee->company_id : null;
        }
        return null;
    }

    protected function getCompanyIdForAction($user): int
    {
        // 1. Check if the authenticated user is the Company Account itself
        if ($user instanceof Company) {
            return $user->id;
        }

        // 2. Check if the authenticated user is an Individual (User)
        if ($user instanceof User) {
            
            // Check if this user is actually an employee and has an assigned company
            if ($user->employee) {
                
                // STRICT CHECK: Only allow if the employee has the 'admin' role.
                if ($user->employee->role === 'admin') {
                    return $user->employee->company_id;
                }
            }
        }

        // 3. If neither condition is met, THROW AN EXCEPTION or ABORT.
        
        abort(403, 'Unauthorized: Only Company Owners or Admins can perform this action.');
        
        /*
        throw new HttpResponseException(response()->json([
            'message' => 'Unauthorized: Only Company Owners or Admins can perform this action.'
        ], 403));
        */
    }
}