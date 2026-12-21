<?php

namespace App\Services;

use App\Models\MemberPartner;
use App\Models\MemberProfile;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class MembershipService
{
    public function approve(MemberProfile $profile): MemberProfile
    {
        $maxAttempts = 10;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($profile) {
                    $locked = MemberProfile::with(['user', 'unit', 'zone', 'district', 'partners'])
                        ->lockForUpdate()
                        ->findOrFail($profile->id);

                    // An ID never changes once issued (e.g. profile updates or re-approvals)
                    if (!$locked->membership_id) {
                        $locked->membership_id = $this->generateUniqueId($locked);
                    }

                    $locked->status      = 'APPROVED';
                    $locked->joined_date = $locked->joined_date ?? Carbon::now()->toDateString();
                    $locked->save();

                    foreach ($locked->partners as $partner) {
                        if (empty($partner->partner_id)) {
                            $partner->partner_id = $this->generatePartnerId($locked);
                            $partner->save();
                        }
                    }

                    return $locked;
                });
            } catch (QueryException $e) {
                $errorCode = $e->errorInfo[1] ?? null;
                $isDuplicate = $e->getCode() === '23000' || $errorCode === 1062 || $errorCode === 19;
                if (!$isDuplicate || $attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Unable to generate a unique Membership ID after multiple attempts.');
    }

    /**
     * Format: KCA-001-M01, KCA-001-M02, KCA-002-M01, ...
     * KCA = Association code
     * 001 = 3-digit zero-padded Zone ID (falls back to Unit ID if Zone is not set)
     * M01 = Sequential member number within that Zone/Unit
     */
    public function generateUniqueId(MemberProfile $profile): string
    {
        $zoneCode = $this->formatZoneCode($profile);
        $prefix   = "KCA-{$zoneCode}-M";

        $existingIds = MemberProfile::withTrashed()
            ->where('membership_id', 'like', $prefix . '%')
            ->when(
                $profile->zone_id,
                fn ($q) => $q->where('zone_id', $profile->zone_id),
                fn ($q) => $q->where('unit_id', $profile->unit_id)
            )
            ->pluck('membership_id');

        $maxSeq = 0;
        foreach ($existingIds as $id) {
            if ($id && preg_match('/^KCA-\d+-M(\d+)$/i', $id, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        $seq = $maxSeq + 1;

        for ($i = 0; $i < 100; $i++) {
            $candidate = $prefix . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);

            $exists = MemberProfile::withTrashed()
                ->where('membership_id', $candidate)
                ->exists();

            if (!$exists) {
                return $candidate;
            }
            $seq++;
        }

        throw new \RuntimeException("Unable to generate a unique Member ID for {$prefix}.");
    }

    /**
     * Format: KCA_001_P01, KCA_001_P02, KCA_002_P01, ...
     * Separate sequential numbering for partner members within the Zone/Unit.
     */
    public function generatePartnerId(MemberProfile $profile): string
    {
        if (empty($profile->membership_id)) {
            return '';
        }

        $zoneCode = $this->formatZoneCode($profile);
        $prefix   = "KCA_{$zoneCode}_P";

        $existingIds = MemberPartner::where('partner_id', 'like', $prefix . '%')
            ->whereHas('memberProfile', function ($q) use ($profile) {
                $profile->zone_id
                    ? $q->where('zone_id', $profile->zone_id)
                    : $q->where('unit_id', $profile->unit_id);
            })
            ->pluck('partner_id');

        $maxSeq = 0;
        foreach ($existingIds as $pid) {
            if ($pid && preg_match('/^KCA_\d+_P(\d+)$/i', $pid, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        $seq = $maxSeq + 1;

        for ($i = 0; $i < 100; $i++) {
            $candidate = $prefix . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
            if (!MemberPartner::where('partner_id', $candidate)->exists()) {
                return $candidate;
            }
            $seq++;
        }

        throw new \RuntimeException("Unable to generate a unique Partner ID for {$prefix}.");
    }

    public function extractCode(?string $name, string $fallback): string
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', (string) $name));
        if ($letters === '') {
            return $fallback;
        }

        return str_pad(substr($letters, 0, 3), 3, 'X');
    }

    private function formatZoneCode(MemberProfile $profile): string
    {
        $id = (int) ($profile->zone_id ?: $profile->unit_id ?: 0);

        return str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }
}
