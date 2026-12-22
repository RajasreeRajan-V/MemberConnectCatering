<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationFee extends Model
{
    protected $fillable = [
        'zone_id',
        'name',
        'amount',
        'partner_amount',
    ];

    protected function casts(): array
    {
        return [
            'amount'         => 'decimal:2',
            'partner_amount' => 'decimal:2',
        ];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public static function forZone(?int $zoneId): ?self
    {
        if ($zoneId) {
            $zoneFee = static::where('zone_id', $zoneId)->latest('id')->first();
            if ($zoneFee) {
                return $zoneFee;
            }
        }

        return static::whereNull('zone_id')->latest('id')->first()
            ?? static::latest('id')->first();
    }
}
