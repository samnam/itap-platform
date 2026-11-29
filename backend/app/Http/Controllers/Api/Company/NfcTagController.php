<?php

namespace App\Http\Controllers\Api\Company;

use App\Models\NfcTag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NfcTagController extends CompanyController
{
    /** GET /api/company/nfc-tags?status=&search=&page= -> {success, data: paginator} */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(NfcTag::STATUSES)],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $term = trim($data['search'] ?? '');

        $tags = $this->company($request)->nfcTags()
            ->with('user:id,fName,lName,email,profile_image,profile_url_slug')
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('id', 'like', "$term%")->orWhere('claimed_slug', 'like', "%$term%")
                ->orWhereHas('user', fn ($u) => $u->where('fName', 'like', "%$term%")->orWhere('lName', 'like', "%$term%")->orWhere('email', 'like', "%$term%"))))
            ->latest()->paginate($data['per_page'] ?? 20)->withQueryString();

        return response()->json(['success' => true, 'data' => $tags]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->find($request, $id)->load('user:id,fName,lName,email,profile_image,profile_url_slug')]);
    }

    /** POST /api/company/nfc-tags/assign {tag_id, user_id}: user must belong to this company. */
    public function assign(Request $request): JsonResponse
    {
        $data = $request->validate(['tag_id' => ['required', 'string'], 'user_id' => ['required', 'integer']]);
        $company = $this->company($request);
        $tag = $this->find($request, $data['tag_id']);

        if ($tag->status === 'BLACKLISTED') {
            return response()->json(['message' => 'This tag is blacklisted and cannot be assigned.'], 422);
        }
        $employee = $company->employees()->where('user_id', $data['user_id'])->with('user')->first();
        if (! $employee) {
            return response()->json(['message' => 'The selected user is not a member of this company.'], 422);
        }

        $tag->update([
            'user_id' => $employee->user_id,
            'assigned' => 1,
            'status' => 'CLAIMED',
            'claimed_slug' => $employee->slug ?? $employee->user->profile_url_slug,
        ]);

        return response()->json(['success' => true, 'message' => 'Tag assigned', 'data' => $tag->fresh('user:id,fName,lName,email,profile_image,profile_url_slug')]);
    }

    public function unassign(Request $request, string $id): JsonResponse
    {
        $tag = $this->find($request, $id);
        $tag->update(['user_id' => null, 'status' => $tag->status === 'BLACKLISTED' ? 'BLACKLISTED' : 'IN_STOCK', 'claimed_slug' => $this->company($request)->slug]);

        return response()->json(['success' => true, 'message' => 'Tag unassigned', 'data' => $tag->fresh()]);
    }

    /** Blacklisting is one-way from the company side (e.g. a lost card); super admins can reverse it. */
    public function blacklist(Request $request, string $id): JsonResponse
    {
        $tag = $this->find($request, $id);
        $tag->update(['status' => 'BLACKLISTED', 'user_id' => null]);

        return response()->json(['success' => true, 'message' => 'Tag blacklisted', 'data' => $tag->fresh()]);
    }

    private function find(Request $request, string $id): NfcTag
    {
        return $this->company($request)->nfcTags()->findOrFail($id);
    }
}
