<?php

namespace App\Console\Commands;

use App\Models\Card;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LinkType;
use App\Models\ProfileLink;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

class ImportCompanyEmployeesCommand extends Command
{
    protected $signature = 'company:employees:import
        {company : Company name or slug}
        {file : Path to the Excel or CSV file}
        {--default-password= : Password for newly created users without one in the sheet}
        {--default-country-code=974 : ITU calling code without +; prepended to local 8-digit phone/WhatsApp numbers when absent}';

    protected $description = 'Import employees from an Excel/CSV sheet into a company, creating User, Employee, Card, and ProfileLink records.';

    /**
     * Core column keys (after Maatwebsite HeadingRowFormatter slug, i.e. Str::slug(_, '_')) that are NOT social links.
     * Note: Excel headers like "E-mail" → e_mail, "Phone Number" → phone_number.
     */
    private const CORE_COLUMNS = [
        'no',
        'email',
        'e_mail',
        'name',
        'phone',
        'phone_num',
        'phone_number',
        'age',
        'sex',
        'position',
        'department',
        'departement', // common French-influenced typo in Excel headers
        'password',
    ];

    public function handle(): int
    {
        $companyIdentifier = trim($this->argument('company'));
        $filePath          = trim($this->argument('file'));
        // Without an explicit default, each new user gets a random password and resets it via "Forgot password".
        $defaultPassword   = $this->option('default-password');

        // Resolve file path relative to base path when not absolute
        if (!str_starts_with($filePath, '/')) {
            $filePath = base_path($filePath);
        }

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return self::FAILURE;
        }

        $company = Company::where('name', $companyIdentifier)
            ->orWhere('slug', $companyIdentifier)
            ->orWhere(DB::raw('LOWER(name)'), strtolower($companyIdentifier))
            ->first();

        if (!$company) {
            $this->error("Company not found: \"{$companyIdentifier}\"");
            return self::FAILURE;
        }

        $this->info("Importing into company: {$company->name} (ID: {$company->id})");

        // Read the sheet using maatwebsite/excel with heading row normalization
        $import = new class implements WithHeadingRow {};
        $sheets = Excel::toArray($import, $filePath);

        if (empty($sheets) || empty($sheets[0])) {
            $this->error('The file is empty or could not be read.');
            return self::FAILURE;
        }

        $rows = $sheets[0];

        // Build a map: normalized_display_key => LinkType
        $linkTypeMap = $this->buildLinkTypeMap();

        $created    = [];
        $skipped    = [];
        $usedEmails = [];

        foreach ($rows as $rowIndex => $row) {
            $lineNumber = $rowIndex + 2; // +2 because row 1 is the heading

            try {
                $result = DB::transaction(function () use ($row, $company, $defaultPassword, $linkTypeMap, $lineNumber, $usedEmails) {
                    return $this->processRow($row, $company, $defaultPassword, $linkTypeMap, $lineNumber, $usedEmails);
                });

                if ($result['created']) {
                    $usedEmails[] = $result['data']['email'];
                    $created[]    = $result['data'];
                } else {
                    $skipped[] = $result['data'];
                }
            } catch (\Exception $e) {
                $email = $this->firstRowString($row, ['email', 'e_mail']);
                $skipped[] = ['email' => $email ?: "row #{$lineNumber}", 'reason' => $e->getMessage()];
            }
        }

        $this->printSummary($company, $created, $skipped);

        return self::SUCCESS;
    }

    private function processRow(array $row, Company $company, string $defaultPassword, array $linkTypeMap, int $lineNumber, array $usedEmails): array
    {
        $rawEmail = strtolower($this->firstRowString($row, ['email', 'e_mail']));

        if (!$rawEmail || !filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'created' => false,
                'data'    => ['email' => $rawEmail ?: "row #{$lineNumber}", 'reason' => 'Missing or invalid email.'],
            ];
        }

        $email = $this->resolveUniqueEmail($rawEmail, $usedEmails);

        $rawName        = trim($row['name'] ?? '');
        $phoneRaw       = $this->firstRowString($row, ['phone', 'phone_num', 'phone_number']);
        $phone          = $phoneRaw === '' ? '' : $this->normalizePhoneDigitsWithDefaultCountry($phoneRaw);
        $age            = isset($row['age']) && $row['age'] !== '' ? (int) $row['age'] : null;
        $sex            = trim($row['sex'] ?? '');
        $position       = trim($row['position'] ?? 'Member') ?: 'Member';
        $password       = trim($row['password'] ?? '') ?: ($defaultPassword ?: \Illuminate\Support\Str::password(32));
        $departmentName = trim($this->firstRowString($row, ['department', 'departement']));

        [$fName, $lName] = $this->splitName($rawName);

        $user = User::where('email', $email)->first();

        if ($user) {
            if (!in_array($user->type, ['employee', 'individual'])) {
                return [
                    'created' => false,
                    'data'    => ['email' => $email, 'reason' => "User type '{$user->type}' cannot be added as employee."],
                ];
            }

            $alreadyInCompany = Employee::where('user_id', $user->id)
                ->where('company_id', $company->id)
                ->exists();

            if ($alreadyInCompany) {
                return [
                    'created' => false,
                    'data'    => ['email' => $email, 'reason' => 'Already an employee in this company.'],
                ];
            }

            $updates = [];
            if ($user->type === 'individual') {
                $updates['type'] = 'employee';
            }
            if (!$user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if ($phone && !$user->phone_num) {
                $updates['phone_num'] = $phone;
            }
            if ($age && !$user->age) {
                $updates['age'] = $age;
            }
            if ($sex && !$user->sex) {
                $updates['sex'] = $sex;
            }
            if ($fName && !$user->fName) {
                $updates['fName'] = $fName;
            }
            if ($lName && !$user->lName) {
                $updates['lName'] = $lName;
            }
            if (!empty($updates)) {
                $user->update($updates);
            }
        } else {
            $slug = $this->generateUniqueSlug($fName, $lName);

            $user = User::create([
                'type'              => 'employee',
                'fName'             => $fName,
                'mName'             => null,
                'lName'             => $lName ?: null,
                'email'             => $email,
                'password'          => Hash::make($password),
                'phone_num'         => $phone ?: null,
                'age'               => $age,
                'sex'               => $sex ?: null,
                'profile_url_slug'  => $slug,
                'email_verified_at' => now(),
            ]);
        }

        $department = $this->resolveOrCreateDepartment($company, $departmentName);

        $employee = Employee::create([
            'user_id'       => $user->id,
            'company_id'    => $company->id,
            'department_id' => $department?->id,
            'position'      => $position,
            'role'          => 'employee',
            'status'        => 'active',
        ]);

        if ($department) {
            $department->increment('members');
        }

        $fullName = $this->buildFullName($user);

        $card = Card::firstOrCreate(
            [
                'user_id'    => $user->id,
                'company_id' => $company->id,
                'type'       => 'EMPLOYEE',
            ],
            [
                'full_name'    => $fullName,
                'email'        => $user->email,
                'phone_num'    => $user->phone_num,
                'company_name' => $company->name,
                'position'     => $position,
                'is_primary'   => true,
                'settings'     => ['can_employee_edit' => false],
            ]
        );

        // Attach social/profile links for all non-core columns
        $linkOrder = 1;
        foreach ($row as $columnKey => $value) {
            if (in_array($columnKey, self::CORE_COLUMNS)) {
                continue;
            }

            $raw = $this->excelCellToString($value);
            if ($raw === '') {
                continue;
            }

            if (!isset($linkTypeMap[$columnKey])) {
                continue;
            }

            $linkType = $linkTypeMap[$columnKey];
            $finalUrl = $this->finalizeImportedProfileLinkUrl($linkType, $raw);

            ProfileLink::updateOrCreate(
                [
                    'card_id'      => $card->id,
                    'link_type_id' => $linkType->id,
                ],
                [
                    'url'       => $finalUrl,
                    'is_active' => true,
                    'label'     => $linkType->display,
                    'order'     => $linkOrder++,
                ]
            );
        }

        return [
            'created' => true,
            'data'    => [
                'email'       => $email,
                'user_id'     => $user->id,
                'employee_id' => $employee->id,
                'card_id'     => $card->id,
                'links'       => $linkOrder - 1,
            ],
        ];
    }

    /**
     * Return $email unchanged if it is available (not in $usedEmails and not in the users table).
     * Otherwise append an incrementing counter to the local part until a free address is found.
     * e.g. wassim@domain.qa → wassim2@domain.qa → wassim3@domain.qa …
     */
    private function resolveUniqueEmail(string $email, array $usedEmails): string
    {
        if (!in_array($email, $usedEmails) && !User::where('email', $email)->exists()) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);

        $counter = 2;
        do {
            $candidate = "{$local}{$counter}@{$domain}";
            $counter++;
        } while (in_array($candidate, $usedEmails) || User::where('email', $candidate)->exists());

        return $candidate;
    }

    /**
     * Look up an existing department by name (case-insensitive) within the company,
     * or create it if it doesn't exist. Returns null when no department name was provided.
     */
    private function resolveOrCreateDepartment(Company $company, string $name): ?Department
    {
        if ($name === '') {
            return null;
        }

        $department = Department::where('company_id', $company->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->first();

        if ($department) {
            return $department;
        }

        return Department::create([
            'company_id'  => $company->id,
            'name'        => $name,
            'description' => null,
            'members'     => 0,
            'status'      => 'active',
        ]);
    }

    /**
     * Build a map of normalized heading key → LinkType model.
     * Normalization matches what maatwebsite/excel does with WithHeadingRow:
     * lowercase + Str::slug with underscore separator.
     */
    private function buildLinkTypeMap(): array
    {
        $map = [];

        LinkType::all()->each(function (LinkType $linkType) use (&$map) {
            $key        = $this->normalizeHeading($linkType->display);
            $map[$key]  = $linkType;
        });

        return $map;
    }

    private function normalizeHeading(string $heading): string
    {
        return Str::slug(strtolower(trim($heading)), '_');
    }

    /**
     * Excel often returns phone columns as float; avoid scientific notation and precision loss where possible.
     */
    private function excelCellToString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            if (is_finite($value) && floor($value) == $value) {
                return sprintf('%.0f', $value);
            }

            return trim((string) $value);
        }

        return trim((string) $value);
    }

    /**
     * Align with ProfileLinksController (base_url + value when not http) and fix bad WhatsApp pastes like "https://33070111".
     * Applies {@see applyDefaultCountryCallingCode} to WhatsApp numbers (wa.me expects international digits, no +).
     */
    private function finalizeImportedProfileLinkUrl(LinkType $linkType, string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return $value;
        }

        $baseUrl = (string) ($linkType->base_url ?? '');
        $isWhatsApp = $baseUrl !== '' && str_contains($baseUrl, 'wa.me');

        if ($isWhatsApp && preg_match('#^https?://wa\.me/(\d+)\z#i', $value, $m)) {
            $digits = $this->applyDefaultCountryCallingCode($m[1]);

            return 'https://wa.me/' . $digits;
        }

        if ($isWhatsApp && preg_match('#^https?://(\d+)\z#i', $value, $m)) {
            $digits = $this->applyDefaultCountryCallingCode($m[1]);

            return 'https://wa.me/' . $digits;
        }

        if ($isWhatsApp) {
            $looksLikePhoneOnly = (bool) preg_match('/^\+?[\d\s().\-]+$/', $value);
            if ($looksLikePhoneOnly) {
                $digits = preg_replace('/\D+/', '', $value);
                if ($digits !== '') {
                    $digits = $this->applyDefaultCountryCallingCode($digits);

                    return rtrim($baseUrl, '/') . '/' . $digits;
                }
            }
        }

        if ($baseUrl !== '' && !str_starts_with($value, 'http://') && !str_starts_with($value, 'https://')) {
            return $baseUrl . ltrim($value, '/');
        }

        return $value;
    }

    /**
     * Strip to digits and prepend default country code for typical local Qatar numbers (8-digit national after optional leading 0).
     */
    private function normalizePhoneDigitsWithDefaultCountry(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        return $this->applyDefaultCountryCallingCode($digits);
    }

    /**
     * @param  string  $digitsOnly  digits only (no + or spaces)
     */
    private function applyDefaultCountryCallingCode(string $digitsOnly): string
    {
        $cc = preg_replace('/\D+/', '', (string) $this->option('default-country-code')) ?: '974';
        if ($digitsOnly === '' || $cc === '') {
            return $digitsOnly;
        }

        if (str_starts_with($digitsOnly, $cc)) {
            return $digitsOnly;
        }

        $national = ltrim($digitsOnly, '0');
        if (str_starts_with($national, $cc)) {
            return $national;
        }

        if (strlen($national) === 8) {
            return $cc . $national;
        }

        return $digitsOnly;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $keys
     */
    private function firstRowString(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $row)) {
                continue;
            }
            $value = $this->excelCellToString($row[$key] ?? null);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);
        $fName = ucfirst(strtolower($parts[0] ?? '')) ?: 'Employee';
        $lName = isset($parts[1]) ? ucwords(strtolower($parts[1])) : '';
        return [$fName, $lName];
    }

    private function buildFullName(User $user): string
    {
        return trim(implode(' ', array_filter([
            $user->fName,
            $user->mName,
            $user->lName,
        ]))) ?: ($user->fName ?? 'Employee');
    }

    private function generateUniqueSlug(string $fName, string $lName): string
    {
        $base = Str::slug(strtolower(trim($fName . ' ' . $lName))) ?: 'employee';

        do {
            $slug = $base . '-' . rand(1000, 9999);
        } while (User::where('profile_url_slug', $slug)->exists());

        return $slug;
    }

    private function printSummary(Company $company, array $created, array $skipped): void
    {
        $this->newLine();
        $this->info("Import complete for company: {$company->name}");
        $this->line('  Created : ' . count($created));
        $this->line('  Skipped : ' . count($skipped));

        if (!empty($created)) {
            $this->newLine();
            $this->info('Employees created:');
            $this->table(
                ['Email', 'User ID', 'Employee ID', 'Card ID', 'Links'],
                array_map(
                    fn($r) => [$r['email'], $r['user_id'], $r['employee_id'], $r['card_id'], $r['links']],
                    $created
                )
            );
        }

        if (!empty($skipped)) {
            $this->newLine();
            $this->warn('Skipped rows:');
            foreach ($skipped as $s) {
                $this->line("  - {$s['email']}: {$s['reason']}");
            }
        }
    }
}
