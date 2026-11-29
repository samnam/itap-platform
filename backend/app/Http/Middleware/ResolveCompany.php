<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the company the signed-in user works in and stores it on the request as `company`.
 * Owners (company accounts) and employees with role admin/manager get `company_admin` = true.
 * Use `company:admin` to restrict a route to owners and admins.
 */
class ResolveCompany
{
    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        /** @var User $user */
        $user = $request->user();
        $company = $user->ownedCompany;
        $isAdmin = (bool) $company;

        if (! $company && ($employee = $user->employee()->with('company')->first())) {
            $company = $employee->company;
            $isAdmin = in_array($employee->role, ['admin', 'manager'], true);
        }

        if (! $company instanceof Company) {
            return response()->json(['message' => 'This account is not linked to a company.'], 403);
        }
        if ($level === 'admin' && ! $isAdmin) {
            return response()->json(['message' => 'Only Company Owners or Admins can perform this action.'], 403);
        }

        $request->attributes->set('company', $company);
        $request->attributes->set('company_admin', $isAdmin);

        return $next($request);
    }
}
