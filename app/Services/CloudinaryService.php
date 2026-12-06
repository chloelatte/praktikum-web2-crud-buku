<?php

namespace App\Services;

use Cloudinary\Cloudinary;
use RuntimeException;

class CloudinaryService
{
    private Cloudinary $cloudinary;

    public function __construct()
    {
        $this->cloudinary = new Cloudinary();
    }

    /**
     * Mengunggah gambar ke Cloudinary.
     */
    public function upload(string $filePath, string $folder): array
    {
        $result = $this->cloudinary
            ->uploadApi()
            ->upload($filePath, [
                'folder' => $folder,
                'resource_type' => 'image',
            ]);

        if (empty($result['secure_url']) || empty($result['public_id'])) {
            throw new RuntimeException('Upload gambar ke Cloudinary gagal.');
        }

        return [
            'url' => $result['secure_url'],
            'public_id' => $result['public_id'],
        ];
    }

    /**
     * Menghapus gambar dari Cloudinary.
     */
    public function delete(?string $publicId): void
    {
        if (!$publicId) {
            return;
        }

        $this->cloudinary
            ->uploadApi()
            ->destroy($publicId, [
                'resource_type' => 'image',
                'invalidate' => true,
            ]);
    }
}
