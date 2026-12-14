<?php

namespace App\Traits;

use App\Models\MemberProfile;
use App\Models\Unit;
use App\Models\UnitAdmin;
use App\Models\ZoneAdmin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait UnitOrZoneScope
{
    protected function isZoneAdmin(): bool
    {
        return (bool) Auth::user()?->isZoneAdmin();
    }

    protected function myUnitId(): int
    {
        if ($this->isZoneAdmin()) {
            return (int) ZoneAdmin::where('user_id', Auth::id())->value('unit_id');
        }

        return (int) UnitAdmin::where('user_id', Auth::id())->value('unit_id');
    }

    protected function myZoneId(): ?int
    {
        if (!$this->isZoneAdmin()) {
            return null;
        }

        return (int) ZoneAdmin::where('user_id', Auth::id())->value('zone_id');
    }

    protected function scopedMembersQuery(): Builder
    {
        $unitId = $this->myUnitId();
        $zoneId = $this->myZoneId();

        return MemberProfile::where('unit_id', $unitId)
            ->when($zoneId, fn ($q) => $q->where('zone_id', $zoneId));
    }

    protected function scopedUnit(): ?Unit
    {
        return Unit::with('district.state')->find($this->myUnitId());
    }
}
