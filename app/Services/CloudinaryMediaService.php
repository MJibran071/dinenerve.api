<?php

namespace App\Services;

use Cloudinary\Api\Upload\UploadApi;
use Cloudinary\Configuration\Configuration;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class CloudinaryMediaService
{
    public function __construct()
    {
        $cloudName = config('services.cloudinary.cloud_name');
        $key = config('services.cloudinary.api_key');
        $secret = config('services.cloudinary.api_secret');

        if (! $cloudName || ! $key || ! $secret) {
            return;
        }

        Configuration::instance([
            'cloud' => [
                'cloud_name' => $cloudName,
                'api_key' => $key,
                'api_secret' => $secret,
            ],
            'url' => [
                'secure' => true,
            ],
        ]);
    }

    public function isConfigured(): bool
    {
        return (bool) config('services.cloudinary.cloud_name')
            && (bool) config('services.cloudinary.api_key')
            && (bool) config('services.cloudinary.api_secret');
    }

    /**
     * @return array{secure_url: string, public_id: string, resource_type: string, bytes: ?int, format: ?string}
     */
    public function upload(UploadedFile $file, ?string $folder = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Cloudinary is not configured.');
        }

        $folder = $folder ?? (string) config('services.cloudinary.upload_folder', 'dinenerve/menu');
        $folder = trim($folder, '/');

        $mime = (string) ($file->getMimeType() ?? '');
        $isVideo = str_starts_with($mime, 'video/');

        $upload = new UploadApi();
        $options = [
            'folder' => $folder,
            'resource_type' => $isVideo ? 'video' : 'auto',
        ];

        $result = $upload->upload($file->getRealPath(), $options);

        /** @var array<string, mixed> $arr */
        $arr = method_exists($result, 'getArrayCopy') ? $result->getArrayCopy() : (array) $result;

        return [
            'secure_url' => (string) ($arr['secure_url'] ?? ''),
            'public_id' => (string) ($arr['public_id'] ?? ''),
            'resource_type' => (string) ($arr['resource_type'] ?? ($isVideo ? 'video' : 'image')),
            'bytes' => isset($arr['bytes']) ? (int) $arr['bytes'] : null,
            'format' => isset($arr['format']) ? (string) $arr['format'] : null,
        ];
    }
}
