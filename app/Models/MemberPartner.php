<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberPartner extends Model
{
    protected $fillable = [
        'member_profile_id',
        'partner_id',
        'name',
        'contact_number',
        'whatsapp_number',
        'email',
        'blood_group',
        'partner_since_year',
        'joined_association_year',
        'fee_amount',
        'fee_status',
    ];

    public function memberProfile()
    {
        return $this->belongsTo(MemberProfile::class);
    }
}
