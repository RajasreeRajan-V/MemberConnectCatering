<?php

namespace App\Services;

use App\Models\MemberProfile;
use Carbon\Carbon;

class LicenceService
{
    public const EXPIRING_SOON_DAYS = 30;

    /**
     * Build the normalized list of licences (Panchayat, Food Safety, Fatafat) for a member profile.
     */
    public function getLicences(MemberProfile $profile): array
    {
        $defs = [
            [
                'id'     => '1',
                'type'   => 'panchayat',
                'title'  => 'Panchayat Licence',
                'no'     => $profile->panchayat_licence_no,
                'expiry' => $profile->panchayat_licence_expiry,
                'doc'    => $profile->panchayat_licence_document,
            ],
            [
                'id'     => '2',
                'type'   => 'food_safety',
                'title'  => 'Food Safety Licence',
                'no'     => $profile->food_safety_licence_no,
                'expiry' => $profile->food_safety_licence_expiry,
                'doc'    => $profile->food_safety_licence_document,
            ],
            [
                'id'     => '3',
                'type'   => 'fatafat',
                'title'  => 'Fatafat Licence',
                'no'     => $profile->fatafat_licence_no,
                'expiry' => $profile->fatafat_licence_expiry,
                'doc'    => $profile->fatafat_licence_document,
            ],
        ];

        $today = Carbon::today();
        $items = [];

        foreach ($defs as $def) {
            if (!$def['no'] && !$def['expiry'] && !$def['doc']) {
                continue;
            }

            $expiry = $def['expiry'] ? Carbon::parse($def['expiry'])->startOfDay() : null;
            $daysRemaining = $expiry ? (int) $today->diffInDays($expiry, false) : 0;

            if (!$expiry) {
                $status = 'VALID';
            } elseif ($daysRemaining < 0) {
                $status = 'EXPIRED';
            } elseif ($daysRemaining <= self::EXPIRING_SOON_DAYS) {
                $status = 'EXPIRING_SOON';
            } else {
                $status = 'VALID';
            }

            $items[] = [
                'id'             => $def['id'],
                'type'           => $def['type'],
                'title'          => $def['title'],
                'licence_number' => (string) ($def['no'] ?? ''),
                'valid_from'     => $expiry ? $expiry->copy()->subYear()->format('Y-m-d') : '',
                'valid_until'    => $expiry ? $expiry->format('Y-m-d') : '',
                'expiry_date'    => $expiry ? $expiry->format('Y-m-d') : '',
                'renewal_date'   => $expiry ? $expiry->copy()->subDays(30)->format('Y-m-d') : '',
                'status'         => $status,
                'days_remaining' => (string) $daysRemaining,
                'document_url'   => $def['doc'] ? asset('storage/' . $def['doc']) : '',
            ];
        }

        return $items;
    }

    public function getSummary(array $licences): array
    {
        $valid = 0;
        $expiringSoon = 0;
        $expired = 0;

        foreach ($licences as $lic) {
            match ($lic['status']) {
                'EXPIRED'       => $expired++,
                'EXPIRING_SOON' => $expiringSoon++,
                default         => $valid++,
            };
        }

        return [
            'total'         => (string) count($licences),
            'valid'         => (string) $valid,
            'expiring_soon' => (string) $expiringSoon,
            'expired'       => (string) $expired,
        ];
    }
}
