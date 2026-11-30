<?php

namespace App\Traits;

use App\Models\Card;
use App\Models\NfcInventory;
use Illuminate\Support\Facades\DB;

trait IssuesCards
{
    /**
     * Create a pure digital card for a COMPANY.
     */
    public function issueCompanyDigitalCard($company, array $data = [])
    {
        return DB::transaction(function () use ($company, $data) {
            
            return Card::create([
                // 1. Ownership (Company Only)
                'company_id'    => $company->id,
                'user_id'       => null, 
                
                // 2. Basic Info from Company Profile
                'full_name'     => $company->name,
                'company_name'  => $company->name,
                'email'         => $company->email,
                'phone_num'     => $company->phone_num,
                'profile_image' => $company->logo, 
                'bio'           => substr($company->description ?? '', 0, 150),
                'position'      => 'Company Profile',

                // 3. Settings
                'type'          => 'COMPANY',
                'status'        => 'ACTIVE',
                'theme_id'      => $data['theme_id'] ?? 'MODERN',

            ]);
        });
    }

    /**
     * Links a physical tag to a digital card.
     */
    
    public function linkPhysicalTag(Card $card, string $tagUrlOrId)
    {
        // 1. Extract UUID from URL or String
        // Handles full URLs (e.g., in.itap.qa/uuid) or raw UUIDs
        $tagId = basename($tagUrlOrId);
        $tagId = strtok($tagId, '?'); // Remove any query parameters

        return DB::transaction(function () use ($card, $tagId) {
            
            // 2. Find and Lock Inventory Item
            // lockForUpdate prevents race conditions during simultaneous linking attempts
            $inventoryItem = NfcInventory::where('id', $tagId)
                // ->where('status', 'SOLD') // TODO: Enable strict status check if needed
                ->lockForUpdate()
                ->first();

            if (!$inventoryItem) {
                throw new \App\Exceptions\CardClaimException('Invalid NFC tag ID.');
            }

            // Blacklisted, lost or suspended tags can't be (re)claimed.
            if (in_array($inventoryItem->status, \App\Models\NfcInventory::UNCLAIMABLE_STATUSES, true)) {
                throw new \App\Exceptions\CardClaimException('This NFC tag is not available.');
            }

            // 3. Reject only if another user/company already owns this tag.
            // assigned/status can be set without user_id/company_id (bad legacy rows); those are not "owned".
            $inventoryOwned = $inventoryItem->user_id !== null || $inventoryItem->company_id !== null;
            if (($inventoryItem->assigned || $inventoryItem->status === 'CLAIMED') && $inventoryOwned) {
                $isSameOwner = ($card->user_id && $inventoryItem->user_id === $card->user_id)
                    || ($card->company_id && $inventoryItem->company_id === $card->company_id);
                if (!$isSameOwner) {
                    throw new \App\Exceptions\CardClaimException('This physical card is already linked to another profile.');
                }
            }

            $updateData = [
                'assigned' => true,
                'status'   => 'CLAIMED',
                'user_id'  => $card->user_id,
            ];
            if ($card->company_id) {
                $updateData['company_id'] = $card->company_id;
            }
            $inventoryItem->update($updateData);

            return $card;
        });
    }
}