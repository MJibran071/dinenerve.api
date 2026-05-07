<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CloudinaryMediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Multipart upload to Cloudinary — used by admin/manager menu screens.
 */
class MenuMediaController extends Controller
{
    public function store(Request $request, CloudinaryMediaService $cloudinary): JsonResponse
    {
        if (! $cloudinary->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Cloudinary is not configured. Add CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, and CLOUDINARY_API_SECRET to .env.',
            ], 503);
        }

        $validator = Validator::make($request->all(), [
            'file' => [
                'required',
                'file',
                'max:51200',
                function ($attribute, $value, $fail) {
                    if (! $value instanceof \Illuminate\Http\UploadedFile) {
                        return;
                    }
                    $mime = $value->getMimeType() ?? '';
                    $allowed = [
                        'image/jpeg', 'image/png', 'image/webp', 'image/gif',
                        'video/mp4', 'video/quicktime', 'video/webm',
                    ];
                    if (! in_array($mime, $allowed, true)) {
                        $fail('The file must be an image (JPEG, PNG, WebP, GIF) or video (MP4, MOV, WebM).');
                    }
                },
            ],
            'folder' => 'nullable|string|max:120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $request->file('file');
        $folder = $request->input('folder');

        try {
            $payload = $cloudinary->upload($file, $folder);

            return response()->json([
                'success' => true,
                'message' => 'Upload complete.',
                'data' => [
                    'url' => $payload['secure_url'],
                    'secure_url' => $payload['secure_url'],
                    'public_id' => $payload['public_id'],
                    'resource_type' => $payload['resource_type'],
                    'bytes' => $payload['bytes'],
                    'format' => $payload['format'],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Upload failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
