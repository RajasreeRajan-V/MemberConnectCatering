<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZoneAdmin extends Model
{
    protected $fillable = [
        'user_id',
        'unit_id',
        'zone_id',
        'assigned_by',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
