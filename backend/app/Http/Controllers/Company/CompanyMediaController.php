<?php

namespace App\Http\Controllers\Company;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\CompanyMedia;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;

class CompanyMediaController extends Controller
{
    /**
     * List all media files grouped by type.
     */
    public function index(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);

        // Fetch and group media by type
        $media = $company->media()->get()->groupBy('type');

        return response()->json([
            'message' => 'Media retrieved successfully',
            'data' => [
                'photos'    => $media->get('photo', []),
                'videos'    => $media->get('video', []),
                'documents' => $media->get('document', []),
            ]
        ]);
    }

    /**
     * Upload new files (Supports multiple uploads).
     */
    public function store(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);

        // 1. Validation Logic
        $request->validate([
            'type'  => 'required|string|in:photo,video,document',
            'files' => 'required|array',
            'files.*' => [
                'required',
                'file',
                function ($attribute, $value, $fail) use ($request) {
                    $type = $request->type;
                    $extension = strtolower($value->getClientOriginalExtension());
                    $size = $value->getSize() / 1024; // KB

                    if ($type === 'photo') {
                        // زودنا webp و jfif و svg
                        $allowed = ['png', 'jpg', 'jpeg', 'jfif', 'webp', 'svg'];
                        // The extension above is the uploader's choice; also check the actual content.
                        if (!str_starts_with((string) $value->getMimeType(), 'image/')) {
                            $fail('Invalid image file.');
                        }
                        
                        if ($size > 5120) $fail('Image size must not exceed 5MB.');
                        if (!in_array($extension, $allowed)) {
                            $fail('Invalid image format. Allowed: ' . implode(', ', $allowed));
                        }
                    } 
                    elseif ($type === 'video') {
                        // زودنا webm
                        $allowed = ['mp4', 'mov', 'avi', 'wmv', 'webm', 'mkv'];
                        
                        if ($size > 51200) $fail('Video size must not exceed 50MB.');
                        if (!in_array($extension, $allowed)) {
                            $fail('Invalid video format. Allowed: ' . implode(', ', $allowed));
                        }
                    } 
                    elseif ($type === 'document') {
                        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'];
                        
                        if ($size > 10240) $fail('Document size must not exceed 10MB.');
                        if (!in_array($extension, $allowed)) {
                            $fail('Invalid document format. Allowed: ' . implode(', ', $allowed));
                        }
                    }
                },
            ],
        ]);

        // 2. Upload & Save
        $uploadedFiles = [];
        foreach ($request->file('files') as $file) {
            
            // تحديد الفولدر حسب النوع
            $folder = "companies/{$company->id}/{$request->type}s";
            
            // بنحفظ الملف باسمه الأصلي (اختياري) أو Hash (الافتراضي أأمن)
            // هنا هنستخدم الـ Hash الافتراضي بتاع لارافيل عشان الأسامي العربي متعملش مشاكل
            $path = $file->store($folder, 'public');

            $media = $company->media()->create([
                'type'      => $request->type,
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $this->formatSize($file->getSize()),
                'extension' => $file->getClientOriginalExtension(),
            ]);

            $uploadedFiles[] = $media;
        }

        return response()->json([
            'message' => 'Files uploaded successfully',
            'data' => $uploadedFiles
        ]);
    }
    /**
     * Delete a media file.
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $company = $this->currentCompany($request);
        
        // Ensure the file belongs to this company
        $media = $company->media()->where('id', $id)->firstOrFail();

        // Delete from Storage
        if (Storage::disk('public')->exists($media->file_path)) {
            Storage::disk('public')->delete($media->file_path);
        }

        // Delete from Database
        $media->delete();

        return response()->json([
            'message' => 'File deleted successfully'
        ]);
    }

    /**
     * Helper to format file size (Bytes -> KB/MB).
     */
    private function formatSize($bytes)
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' bytes';
    }
}