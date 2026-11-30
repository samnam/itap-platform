<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gatekeeper for /api/company/*: lets in company accounts and company admins (employees with
 * role "admin"), and stores the company they act for on the request as `company`.
 *
 * Controllers must use that company (Controller::currentCompany()), never the signed-in
 * account's own id: user ids and company ids overlap, so treating one as the other gives
 * people access to a different company's data.
 */
class ResolveCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();
        $company = null;

        if ($account instanceof Company) {
            $company = $account;
        } elseif ($account instanceof User && $account->employee?->role === 'admin') {
            $company = Company::find($account->employee->company_id);
        }

        if (! $company) {
            return response()->json(['message' => 'Unauthorized: Only Company Owners or Admins can perform this action.'], 403);
        }

        $request->attributes->set('company', $company);

        return $next($request);
    }
}
