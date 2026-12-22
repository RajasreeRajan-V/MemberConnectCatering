<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateSetting extends Model
{
    protected $fillable = [
        'logo_path',
        'association_name',
        'sign_1_name',
        'sign_1_title',
        'sign_1_subtitle',
        'sign_1_image',
        'sign_2_name',
        'sign_2_title',
        'sign_2_subtitle',
        'sign_2_image',
        'sign_3_name',
        'sign_3_title',
        'sign_3_subtitle',
        'sign_3_image',
    ];

    /**
     * Return the active certificate setting row or an unsaved default instance.
     */
    public static function current(): self
    {
        $row = self::first();
        if ($row) {
            return $row;
        }

        return new self([
            'association_name' => 'CATERO MEMBER ASSOCIATION',
            'sign_1_title'     => 'State President',
            'sign_2_title'     => 'State General Secretary',
            'sign_3_title'     => 'State Treasurer',
        ]);
    }

    /**
     * Resolve base64-encoded logo and 3 signatories for certificate rendering.
     */
    public function resolveRenderData(): array
    {
        $encodeFile = static function (?string $absolutePath): ?string {
            if (!$absolutePath || !is_file($absolutePath)) {
                return null;
            }
            $ext  = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'webp'        => 'image/webp',
                default       => 'image/png',
            };
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($absolutePath));
        };

        $storage = \Illuminate\Support\Facades\Storage::disk('public');

        $logo = $this->logo_path ? $encodeFile($storage->path($this->logo_path)) : null;
        if (!$logo) {
            $logo = $encodeFile(public_path('catero-logo.png'));
        }

        $sigs = [];
        foreach ([1, 2, 3] as $idx) {
            $imgPath = $this->{"sign_{$idx}_image"};
            $sigs[] = [
                'name'  => $this->{"sign_{$idx}_name"} ?? '',
                'title' => $this->{"sign_{$idx}_title"} ?? '',
                'dist'  => $this->{"sign_{$idx}_subtitle"} ?? '',
                'img'   => $imgPath ? $encodeFile($storage->path($imgPath)) : null,
            ];
        }

        return [
            'logo' => $logo,
            'sigs' => $sigs,
        ];
    }
}
