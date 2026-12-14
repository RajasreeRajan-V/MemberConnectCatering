<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'description',
        'target_type',
        'district_id',
        'unit_id',
        'zone_id',
        'images',
        'pdfs',
        'videos',
        'is_active',
        'published_at',
        'created_by',
        'creator_role',
    ];

    protected function casts(): array
    {
        return [
            'images'       => 'array',
            'pdfs'         => 'array',
            'videos'       => 'array',
            'is_active'    => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function reads()
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
