<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class Base64FileHelper
{
    /**
     * Validate and store a Base64-encoded image or PDF file on the public disk.
     *
     * @throws \InvalidArgumentException when content is invalid or exceeds max bytes
     */
    public static function store(string $base64, string $directory, string $prefix, bool $allowPdf = true, int $maxBytes = 5242880): string
    {
        $ext = 'jpg';
        $raw = $base64;

        if (preg_match('#^data:([^;]+);base64,#i', $base64, $matches)) {
            $mime = strtolower(trim($matches[1]));
            $raw = substr($base64, strlen($matches[0]));

            $ext = match ($mime) {
                'image/jpeg', 'image/jpg' => 'jpg',
                'image/png'               => 'png',
                'image/webp'              => 'webp',
                'application/pdf'         => $allowPdf ? 'pdf' : throw new \InvalidArgumentException('PDF is not allowed for this field.'),
                default                   => throw new \InvalidArgumentException('Unsupported file type: ' . $mime),
            };
        }

        $decoded = base64_decode($raw, true);
        if ($decoded === false || $decoded === '') {
            throw new \InvalidArgumentException('Invalid Base64 file encoding.');
        }

        if (strlen($decoded) > $maxBytes) {
            throw new \InvalidArgumentException('File size exceeds 5MB limit.');
        }

        if ($ext === 'pdf') {
            if (!str_starts_with($decoded, '%PDF')) {
                throw new \InvalidArgumentException('Uploaded document is not a valid PDF.');
            }
        } elseif (@getimagesizefromstring($decoded) === false) {
            throw new \InvalidArgumentException('Uploaded file must be a valid image.');
        }

        $fileName = $prefix . '_' . uniqid() . '.' . $ext;
        $relativePath = trim($directory, '/') . '/' . $fileName;
        Storage::disk('public')->put($relativePath, $decoded);

        return $relativePath;
    }
}
