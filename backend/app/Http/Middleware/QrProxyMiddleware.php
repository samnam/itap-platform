<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\User;
use App\Services\QrProxyService;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class QrProxyMiddleware
{
    protected const DEV_EMAIL = '3ali.essam.dev@gmail.com';

    public function __construct(
        protected QrProxyService $qrProxy
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Slugs like "co/ThePearlGates" are often sent as "co%2FThePearlGates" when the
        // client encodes the whole segment (e.g. encodeURIComponent). Decode so path
        // slashes and slug parsing match a normal multi-segment URL.
        $input = rawurldecode((string) $request->route('url'));

        if ($request->isMethod('POST')) {
            return $this->qrProxy->generate($input, $request->all());
        }

        // When the input is a full URL, keep backward-compatible behavior:
        // config comes from the Bearer token only.
        if ($this->isFullUrl($input)) {
            $config = $this->resolveConfig($request);
            return $this->qrProxy->generate($input, $config);
        }

        // Input is a slug — resolve the company from the slug and apply its
        // QR config. Also build the full frontend URL to encode in the QR.
        $url    = $this->buildFullUrlFromSlug($input);
        $config = $this->resolveConfigFromSlug($input);

        return $this->qrProxy->generate($url, $config);
    }

    /**
     * Returns true when $input looks like an absolute URL (http/https).
     */
    protected function isFullUrl(string $input): bool
    {
        return str_starts_with($input, 'http://') || str_starts_with($input, 'https://');
    }

    /**
     * Build the full frontend URL from a raw slug.
     *
     * Examples:
     *   company/ThePearlGates  → https://admin.itap.qa/company/ThePearlGates
     *   1/Ali-U1dVRi           → https://admin.itap.qa/1/Ali-U1dVRi
     *   Ali-U1dVRi             → https://admin.itap.qa/Ali-U1dVRi
     */
    protected function buildFullUrlFromSlug(string $slug): string
    {
        $base = rtrim('https://admin.itap.qa', '/');
        return $base . '/' . ltrim($slug, '/');
    }

    /**
     * Resolve the company QR config from a slug.
     * Returns null when no company can be found (graceful degradation → default QR).
     */
    protected function resolveConfigFromSlug(string $slug): ?array
    {
        $company = $this->resolveCompanyFromSlug($slug);
        if (!$company) {
            return null;
        }

        $settings = $company->settings()->firstOrCreate([]);
        return $settings->getMergedQrConfig();
    }

    /**
     * Identify and return the Company that owns the slug.
     *
     * Supported slug formats:
     *   1. "company/{companySlug}"
     *   2. "{cardNumber}/{userSlug}"  (card_number is purely numeric)
     *   3. "{singleSlug}"             (user profile_url_slug or company slug)
     */
    protected function resolveCompanyFromSlug(string $slug): ?Company
    {
        $parts = explode('/', $slug, 2);

        // Format 1: company/{companySlug}
        if (count($parts) === 2 && $parts[0] === 'co') {
            return Company::where('slug', $parts[1])->first();
        }

        // Format 2: {cardNumber}/{userSlug}  (first segment is numeric)
        if (count($parts) === 2 && ctype_digit($parts[0])) {
            $userSlug = $parts[1];
            return $this->companyFromUserSlug($userSlug);
        }

        // Format 3: single slug
        return $this->companyFromUserSlug($slug);
    }

    /**
     * Find a Company from a user profile slug or a company slug.
     *
     * - If the slug belongs to a User who is an employee, return their company.
     * - If the slug belongs to a Company directly, return it.
     * - If the slug belongs to an individual User (no employee record), return null.
     */
    protected function companyFromUserSlug(string $slug): ?Company
    {
        $user = User::where('profile_url_slug', $slug)->with('employee.company')->first();

        if ($user) {
            return $user->employee?->company;
        }

        return Company::where('slug', $slug)->first();
    }

    /**
     * Resolve QR config for full-URL GET requests: special user, company/employee, or null (default GET).
     */
    protected function resolveConfig(Request $request): ?array
    {
        $user = $this->resolveUser($request);

        if ($user && $user->email === self::DEV_EMAIL) {
            return $this->getDevConfig();
        }

        $company = $this->resolveCompany($user);
        if ($company) {
            $settings = $company->settings()->firstOrCreate([]);
            return $settings->getMergedQrConfig();
        }

        return null;
    }

    protected function resolveUser(Request $request): ?object
    {
        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }

        return PersonalAccessToken::findToken($token)?->tokenable;
    }

    protected function resolveCompany(?object $user): ?Company
    {
        if (!$user) {
            return null;
        }

        if ($user instanceof Company) {
            return $user;
        }

        if ($user instanceof User && $user->employee) {
            return $user->employee->company;
        }

        return null;
    }

    protected function getDevConfig(): array
    {
        return [
            'width' => 480,
            'height' => 480,
            'shape' => 'circle',
            'margin' => 0,
            'dotsOptions' => [
                'color' => '#000000',
                'type' => 'extra-rounded',
            ],
            'backgroundOptions' => [
                'color' => 'transparent',
            ],
            'cornersSquareOptions' => [
                'type' => 'extra-rounded',
                'color' => '#000000',
            ],
            'cornersDotOptions' => [
                'type' => 'dot',
                'color' => '#000000',
            ],
        ];
    }
}
