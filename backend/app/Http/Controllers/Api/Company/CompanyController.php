<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;

abstract class CompanyController extends Controller
{
    protected function company(Request $request): Company
    {
        return $request->attributes->get('company');
    }

    protected function isCompanyAdmin(Request $request): bool
    {
        return (bool) $request->attributes->get('company_admin');
    }
}
