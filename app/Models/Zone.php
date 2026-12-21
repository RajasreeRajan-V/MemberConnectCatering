<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    protected $fillable = [
        'unit_id',
        'name',
        'code',
        'description',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function zoneAdmins()
    {
        return $this->hasMany(ZoneAdmin::class, 'zone_id');
    }

    public function activeZoneAdmin()
    {
        return $this->hasOne(ZoneAdmin::class, 'zone_id')->latestOfMany();
    }

    public function members()
    {
        return $this->hasMany(MemberProfile::class, 'zone_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate a Zone code retaining existing prefix/structure and ending with Z01, Z02, Z03, ...
     */
    public static function generateCode(Unit $unit, string $zoneName, ?string $customCode = null): string
    {
        $svc = app(\App\Services\MembershipService::class);
        $base = $customCode !== null && trim($customCode) !== ''
            ? strtoupper(trim($customCode))
            : $svc->extractCode($zoneName, 'ZON') . '/' . $svc->extractCode($unit->name, 'MEG');

        // Strip trailing /Zxx if already present so we append clean sequential Z01, Z02, ...
        $base = (string) preg_replace('/[\/_]Z\d+$/i', '', $base);

        $existing = static::where('unit_id', $unit->id)->pluck('code');
        $maxSeq = 0;
        foreach ($existing as $code) {
            if ($code && preg_match('/Z(\d+)$/i', $code, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }
        $seq = max($maxSeq, $existing->count()) + 1;

        for ($i = 0; $i < 50; $i++) {
            $candidate = $base . '/Z' . str_pad((string) ($seq + $i), 2, '0', STR_PAD_LEFT);
            if (!static::where('unit_id', $unit->id)->where('code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $base . '/Z' . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
    }
}
