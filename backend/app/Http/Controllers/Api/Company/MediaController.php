<?php

namespace App\Http\Controllers\Api\Company;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MediaController extends CompanyController
{
    /** Size limits per type, in KB. */
    private const LIMITS = ['photo' => 10240, 'video' => 102400, 'document' => 20480];

    private const MIMES = [
        'photo' => 'jpg,jpeg,png,webp,gif',
        'video' => 'mp4,mov,webm',
        'document' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv',
    ];

    /** GET /api/company/media -> {success, data: {photos, videos, documents}} */
    public function index(Request $request): JsonResponse
    {
        $items = $this->company($request)->media()->latest()->get()->groupBy('type');

        return response()->json(['success' => true, 'data' => [
            'photos' => $items->get('photo', collect())->values(),
            'videos' => $items->get('video', collect())->values(),
            'documents' => $items->get('document', collect())->values(),
        ]]);
    }

    /** POST /api/company/media (multipart: type, files[]) */
    public function store(Request $request): JsonResponse
    {
        $type = rtrim((string) $request->input('type'), 's'); // accepts "photo" or "photos"
        $request->merge(['type' => $type]);
        $request->validate([
            'type' => ['required', Rule::in(array_keys(self::LIMITS))],
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['file', 'max:'.(self::LIMITS[$type] ?? 1), 'mimes:'.(self::MIMES[$type] ?? 'none')],
        ]);
        $company = $this->company($request);

        $created = collect($request->file('files'))->map(fn ($file) => $company->media()->create([
            'type' => $type,
            'path' => $file->store("companies/{$company->id}/media", 'public'),
            'name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]));

        return response()->json(['success' => true, 'message' => 'Media uploaded', 'data' => $created], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $media = $this->company($request)->media()->findOrFail($id);
        Storage::disk('public')->delete($media->path);
        $media->delete();

        return response()->json(['success' => true, 'message' => 'Media deleted']);
    }
}
