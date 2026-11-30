<?php
namespace App\Services;

use App\Models\Card;
use App\Models\Order;
use App\Models\NfcInventory;
use Illuminate\Support\Facades\DB;

class CardService
{
    public function createCard($user, $data, $order = null)
    {
        $inventoryItem = NfcInventory::where('status', 'IN_STOCK')
            ->lockForUpdate()
            ->first();

        if (!$inventoryItem) {
            throw new \Exception('No available NFC tags in inventory.');
        }

        $fullname = $user->fName;
        if ($user->mName && $user->lName) {
            $fullname .= ' ' . $user->mName . ' ' . $user->lName;
        } elseif ($user->lName) {
            $fullname .= ' ' . $user->lName;
        }

        $card = Card::create([
            'user_id'    => $user->id,
            'full_name'  => $fullname,
            'card_number'=> 1, 
            'email'      => $data['email'] ?? $user->email,
            'order_id'    => $order ? $order->id : null,
            'phone_num'  => $data['phone_num'] ?? $user->phone,
            'type'       => 'PERSONAL',
            'status'     => 'ACTIVE',
            'theme_id'   => 'MODERN'
        ]);

        $inventoryItem->update(['status' => 'ASSIGNED']);

        return $card;
    }
}