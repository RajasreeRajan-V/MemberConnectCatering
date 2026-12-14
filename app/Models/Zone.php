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
}
