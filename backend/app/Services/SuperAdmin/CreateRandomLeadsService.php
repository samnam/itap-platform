<?php

namespace App\Services\SuperAdmin;

use App\Models\Card;
use App\Models\Company;
use App\Models\Lead;
use Faker\Factory as FakerFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CreateRandomLeadsService
{
    /** Qatar bounds: 24.47°N–26.18°N latitude, 50.75°E–51.62°E longitude */
    private const QATAR_LAT_MIN = 24.47;
    private const QATAR_LAT_MAX = 26.18;
    private const QATAR_LNG_MIN = 50.75;
    private const QATAR_LNG_MAX = 51.62;

    /** Doha metro bounds (weighted sampling target) */
    private const DOHA_LAT_MIN = 25.20;
    private const DOHA_LAT_MAX = 25.40;
    private const DOHA_LNG_MIN = 51.45;
    private const DOHA_LNG_MAX = 51.60;

    /** Share of leads placed in Doha vs the rest of Qatar */
    private const DOHA_WEIGHT = 0.75;

    public function createFromRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'number_of_leads' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $company = Company::find($validated['company_id']);
        if ($company === null) {
            return response()->json(['message' => 'Company not found.'], 404);
        }

        $cards = Card::where('company_id', $company->id)
            ->with(['user:id,profile_url_slug', 'company:id,slug'])
            ->get();

        if ($cards->isEmpty()) {
            return response()->json([
                'message' => "No cards found for company: {$company->name}",
            ], 422);
        }

        $created = $this->createLeads($company, $cards, (int) $validated['number_of_leads']);

        return response()->json([
            'message' => "Created {$created} random leads for company '{$company->name}' across Qatar (~" . (int) (self::DOHA_WEIGHT * 100) . '% in Doha).',
            'company_id' => $company->id,
            'created' => $created,
        ], 201);
    }

    /**
     * @param Collection<int, Card> $cards
     */
    public function createLeads(Company $company, Collection $cards, int $count): int
    {
        $faker = FakerFactory::create();

        for ($i = 0; $i < $count; $i++) {
            $card = $cards->random();
            $cardSlug = $this->getCardSlug($card);
            $coords = $this->randomCoordinates();

            Lead::create([
                'card_id' => $card->id,
                'name' => $faker->name(),
                'email' => $faker->safeEmail(),
                'phone' => $faker->phoneNumber(),
                'company' => $card->company_name ?? $faker->optional(0.6)->company(),
                'notes' => $faker->optional(0.3)->sentence(),
                'latitude' => $coords[0],
                'longitude' => $coords[1],
                'connected_with' => $cardSlug,
                'connected_email' => null,
            ]);
        }

        return $count;
    }

    private function getCardSlug(Card $card): ?string
    {
        if ($card->user_id && $card->user) {
            return $card->user->profile_url_slug;
        }
        if ($card->company_id && $card->company) {
            return $card->company->slug;
        }

        return null;
    }

    /**
     * @return array{0: float, 1: float} [latitude, longitude]
     */
    private function randomCoordinates(): array
    {
        $inDoha = (mt_rand() / mt_getrandmax()) < self::DOHA_WEIGHT;

        if ($inDoha) {
            return [
                $this->randomInRange(self::DOHA_LAT_MIN, self::DOHA_LAT_MAX),
                $this->randomInRange(self::DOHA_LNG_MIN, self::DOHA_LNG_MAX),
            ];
        }

        return [
            $this->randomInRange(self::QATAR_LAT_MIN, self::QATAR_LAT_MAX),
            $this->randomInRange(self::QATAR_LNG_MIN, self::QATAR_LNG_MAX),
        ];
    }

    private function randomInRange(float $min, float $max): float
    {
        return round($min + (mt_rand() / mt_getrandmax()) * ($max - $min), 6);
    }
}
