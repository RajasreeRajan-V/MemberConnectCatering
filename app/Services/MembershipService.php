<?php

namespace App\Services;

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
                    $locked = MemberProfile::with(['user', 'unit', 'zone', 'district'])
                        ->lockForUpdate()
                        ->findOrFail($profile->id);

                    // An ID never changes once issued (e.g. profile updates or re-approvals)
                    if (!$locked->membership_id) {
                        $locked->membership_id = $this->generateUniqueId($locked);
                    }

                    $locked->status      = 'APPROVED';
                    $locked->joined_date = $locked->joined_date ?? Carbon::now()->toDateString();
                    $locked->save();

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
     * Format: ZZZ/MMM/XXXX
     * ZZZ = First 3 letters of Zone name (uppercase)
     * MMM = First 3 letters of Meghala name (uppercase)
     * XXXX = Random 4-digit number (1000-9999)
     */
    public function generateUniqueId(MemberProfile $profile): string
    {
        $profile->loadMissing(['zone', 'unit']);

        $zoneCode    = $this->extractCode($profile->zone?->name, 'ZON');
        $meghalaCode = $this->extractCode($profile->unit?->name, 'MEG');

        for ($i = 0; $i < 50; $i++) {
            $random    = random_int(1000, 9999);
            $candidate = "{$zoneCode}/{$meghalaCode}/{$random}";

            $exists = MemberProfile::withTrashed()
                ->where('membership_id', $candidate)
                ->exists();

            if (!$exists) {
                return $candidate;
            }
        }

        throw new \RuntimeException("Unable to generate a unique Member ID for {$zoneCode}/{$meghalaCode}.");
    }

    private function extractCode(?string $name, string $fallback): string
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', (string) $name));
        if ($letters === '') {
            return $fallback;
        }

        return str_pad(substr($letters, 0, 3), 3, 'X');
    }
}
