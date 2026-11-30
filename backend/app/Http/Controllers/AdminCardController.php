<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Card;
use App\Models\NfcInventory; // Needed if we implement UNLINK logic to update inventory

class AdminCardController extends Controller
{
    /**
     * List ALL cards in the system (for Super Admin).
     * Includes search by Card Number, User, or Company.
     * GET /api/admin/cards
     */
    public function index(Request $request)
    {
        $query = Card::with(['user:id,fName,lName,email', 'company:id,name']);

        // Search Filter (ID, Number, User Name/Email, Company Name)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('card_number', 'like', "%{$search}%")
                  ->orWhere('status', 'like', "%{$search}%")
                  // Search within User relation
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('fName', 'like', "%{$search}%")
                         ->orWhere('lName', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  })
                  // Search within Company relation
                  ->orWhereHas('company', function($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by Type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $cards = $query->latest()->paginate(min(max((int) $request->input('per_page', 30), 1), 100));

        return response()->json([
            'message' => 'All system cards retrieved',
            'data' => $cards
        ]);
    }

    /**
     * ADMIN ACTIONS ON Tags
     * POST /api/admin/nfc-tags/{id}/action
     * Payload: { "action": "ACTIVATE" | "SUSPEND" | "BLOCK" | "LOST" | "UNLINK_TAG" }
     */
    public function action(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:ACTIVATE,SUSPEND,BLOCK,UNLINK_TAG,LOST',
        ]);

        $tag = NfcInventory::where('id', $id)->first();
        if(!$tag){
            return response()->json(["message" => "Tag not Found!"], 404);
        }
        $card = null;
        if($tag->company_id){
           $card = Card::where('company_id', $tag->company_id)
                    ->whereNull('user_id')
                    ->where('is_primary', true)
                    ->first();
        }
        else if($tag->user_id){
            $card = Card::where('user_id', $tag->user_id)
                        ->where('is_primary', true)
                        ->first();
        }

        switch ($request->action) {
            case 'ACTIVATE':
                $tag->update(['status' => 'CLAIMED']);
                $message = 'Tag has been activated successfully.';
                break;

            case 'SUSPEND':
                $tag->update(['status' => 'SUSPENDED']);
                $message = 'Tag has been suspended temporarily.';
                break;

            case 'BLOCK':
                $tag->update(['status' => 'BLACKLISTED']); 
                $message = 'Tag has been permanently blocked.';
                break;
            
            case 'UNLINK_TAG':
                // Detach the physical NFC tag from the digital profile
                // Useful if card is lost but user account should remain
               
                    $tag->update([
                        'status' => 'IN_STOCK', 
                        'user_id' => null , 
                        'company_id' => null
                    ]);   
                $message = 'Physical NFC Tag unlinked from this card.';
                break;

            case 'LOST':
                $tag->update([
                    'status' => 'LOST', 
                    'user_id' => null , 
                    'company_id' => null
                ]); 
                $message = 'Tag has been assigned as LOST .';
                break;
            

            default:
                return response()->json(['message' => 'Invalid action'], 400);
        }

        return response()->json([
            'message' => $message,
            'tag' => $tag->fresh()->status,
        ]);
    }

}