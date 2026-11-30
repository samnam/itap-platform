<?php

namespace App\Services\SuperAdmin;

use App\Models\Card;
use App\Models\Company;
use App\Models\NfcInventory;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class SuperAdminFullDetailsService
{
    public function userFullDetails(int $userId): JsonResponse
    {
        $user = User::query()
            ->whereKey($userId)
            ->with([
                'metadata',
                'employee',
                'userLocation',
                'statistics',
                'cards' => static function ($query): void {
                    $query->orderByDesc('is_primary')
                        ->orderBy('card_number')
                        ->with([
                            'order' => static function ($orderQuery): void {
                                $orderQuery->with([
                                    'varianse.product',
                                    'nfcTags.varianse',
                                    'user:id,fName,lName,email,phone_num',
                                ]);
                            },
                            'nfcTag.varianse.product',
                            'links' => static function ($links): void {
                                $links->orderBy('order')->with('type');
                            },
                        ]);
                },
            ])
            ->firstOrFail();

        $user->makeHidden([
            'profile_video',
            'profile_language',
            'fcm_token',
            'profile_animation',
            'email_signature',
        ]);

        if ($user->employee !== null) {
            $user->setRelation('company', Company::query()->find($user->employee->company_id));
        } else {
            $user->setRelation('company', null);
        }

        $this->hideCardAnimationErrorForExport($user->cards);

        $claimedNfcTags = NfcInventory::query()
            ->where('user_id', $userId)
            ->with(['varianse', 'company:id,name,slug'])
            ->orderBy('batch')
            ->orderBy('id')
            ->get();

        return response()->json([
            'user'             => $user,
            'claimed_nfc_tags' => $claimedNfcTags,
        ]);
    }

    public function companyFullDetails(int $companyId): JsonResponse
    {
        $company = Company::query()
            ->whereKey($companyId)
            ->with([
                'settings',
                'services',
                'locations',
                'certifications',
                'media',
                'businessHours',
                'statistics',
                'departments',
                'cards' => static function ($query): void {
                    $query->whereNull('user_id')
                        ->orderByDesc('is_primary')
                        ->orderBy('card_number')
                        ->with([
                            'order' => static function ($orderQuery): void {
                                $orderQuery->with([
                                    'varianse.product',
                                    'nfcTags.varianse',
                                    'user:id,fName,lName,email,phone_num',
                                ]);
                            },
                            'nfcTag.varianse.product',
                            'links' => static function ($links): void {
                                $links->orderBy('order')->with('type');
                            },
                        ]);
                },
            ])
            ->firstOrFail();

        $this->hideCardAnimationErrorForExport($company->cards);

        $claimedNfcTags = NfcInventory::query()
            ->where('company_id', $companyId)
            ->with(['varianse'])
            ->orderBy('batch')
            ->orderBy('id')
            ->get();

        return response()->json([
            'account'          => 'company',
            'company'          => $company,
            'claimed_nfc_tags' => $claimedNfcTags,
        ]);
    }

    /**
     * @param iterable<int, Card>|\Illuminate\Support\Collection<int, Card> $cards
     */
    private function hideCardAnimationErrorForExport(iterable $cards): void
    {
        foreach ($cards as $card) {
            $card->makeHidden(['animation_error']);
        }
    }
}
