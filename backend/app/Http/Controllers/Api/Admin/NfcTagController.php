<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\NfcTag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NfcTagController extends Controller
{
    /** GET /api/admin/nfc-tags?status=&search=&per_page= -> {statistics, items} */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(NfcTag::STATUSES)],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $term = trim($data['search'] ?? '');

        $byStatus = NfcTag::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $items = NfcTag::with(['user:id,fName,lName,email,profile_url_slug', 'company:id,slug,logo'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('id', 'like', "$term%")->orWhere('claimed_slug', 'like', "%$term%")->orWhere('batch', $term)))
            ->latest()
            ->paginate($data['per_page'] ?? 20)
            ->withQueryString()
            ->through(function (NfcTag $t) {
                $t->company?->makeHidden('logo'); // legacy: {id, slug, logo_url}

                return $t;
            });

        return response()->json([
            'statistics' => [
                'total' => (int) $byStatus->sum(),
                'by_status' => collect(NfcTag::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($byStatus[$s] ?? 0)]),
            ],
            'items' => $items,
        ]);
    }
}
