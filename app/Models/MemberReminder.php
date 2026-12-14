<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberReminder extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'notes',
        'remind_at',
        'repeat_type',
        'is_completed',
    ];

    protected function casts(): array
    {
        return [
            'remind_at'    => 'datetime',
            'is_completed' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
