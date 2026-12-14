<?php

namespace App\Traits;

use App\Models\MemberProfile;
use App\Services\MembershipService;

trait GeneratesMembershipId
{
    private function generateMembershipId(MemberProfile $profile): string
    {
        if ($profile->membership_id) {
            return $profile->membership_id;
        }

        return app(MembershipService::class)->generateUniqueId($profile);
    }
}
