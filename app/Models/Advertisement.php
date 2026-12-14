<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Advertisement extends Model
{
    protected $fillable = [
        'title',
        'description',
        'advertiser_name',
        'image',
        'redirect_url',
        'valid_until',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'is_active'   => 'boolean',
        ];
    }
}
