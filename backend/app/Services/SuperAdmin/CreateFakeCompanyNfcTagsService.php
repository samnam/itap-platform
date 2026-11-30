<?php

namespace App\Services\SuperAdmin;

use App\Models\Company;
use App\Models\NfcInventory;
use App\Models\Varianse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class CreateFakeCompanyNfcTagsService
{
    private const BATCH = 'FAKE';

    private const STATUS = 'IN_STOCK';

    public function createFromRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'number_of_nfc_tags' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $company = Company::find($validated['company_id']);
        if ($company === null) {
            return response()->json(['message' => 'Company not found.'], 404);
        }

        try {
            $result = $this->createForCompany($company, (int) $validated['number_of_nfc_tags']);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => "Created {$result['created']} fake NFC tags for company '{$company->name}'.",
            ...$result,
        ], 201);
    }

    /**
     * @return array{
     *     company_id: int,
     *     company_name: string,
     *     created: int,
     *     batch: string,
     *     status: string,
     *     tag_ids: list<string>
     * }
     */
    public function createForCompany(Company $company, int $count): array
    {
        $variantIds = Varianse::query()->pluck('id');
        if ($variantIds->isEmpty()) {
            throw new RuntimeException('No product variants available to assign to NFC tags.');
        }

        $rows = [];
        $tagIds = [];

        for ($i = 0; $i < $count; $i++) {
            $id = $this->generateUniqueNfcTagId($tagIds);
            $tagIds[] = $id;
            $now = now();

            $rows[] = [
                'id' => $id,
                'variant_id' => $variantIds->random(),
                'user_id' => null,
                'company_id' => $company->id,
                'batch' => self::BATCH,
                'status' => self::STATUS,
                'assigned' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            NfcInventory::insert($chunk);
        }

        return [
            'company_id' => $company->id,
            'company_name' => $company->name,
            'created' => $count,
            'batch' => self::BATCH,
            'status' => self::STATUS,
            'tag_ids' => $tagIds,
        ];
    }

    /**
     * @param  list<string>  $pendingIds  UUIDs generated in the current batch (not yet persisted)
     */
    private function generateUniqueNfcTagId(array $pendingIds = []): string
    {
        do {
            $uuid = (string) Str::uuid();
        } while (
            in_array($uuid, $pendingIds, true)
            || NfcInventory::where('id', $uuid)->exists()
        );

        return $uuid;
    }
}
