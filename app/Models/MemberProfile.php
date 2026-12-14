<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'fee_id',
        'plan_id',
        'unit_id',
        'zone_id',
        'district_id',
        'meghala_id',
        'state_id',
        'membership_type',
        'membership_id',
        'reference_no',
        'registration_level',
        'status',
        'rejection_reason',
        'inactive_message',
        'dob',
        'blood_group',
        'photo',
        'organization',
        'address',
        'aadhaar_number',
        'aadhaar_document',
        'panchayat_licence_no',
        'panchayat_licence_expiry',
        'panchayat_licence_document',
        'food_safety_licence_no',
        'food_safety_licence_expiry',
        'food_safety_licence_document',
        'fatafat_licence_no',
        'fatafat_licence_expiry',
        'fatafat_licence_document',
        'member_fee',
        'partner_fee',
        'total_registration_fee',
        'registration_fee_paid',
        'registration_fee_status',
        'registration_fee_paid_date',
        'is_fumma_member',
        'joined_date',
        'expiry_date',
    ];

    protected $attributes = [
        'membership_type' => 'ANNUAL',
        'membership_id'   => null,
        'is_fumma_member' => 0, 
    ];
   
    protected $casts = [
        'is_fumma_member'            => 'boolean',
        'gallery_last_seen_at'       => 'datetime',
        'panchayat_licence_expiry'   => 'date',
        'food_safety_licence_expiry' => 'date',
        'fatafat_licence_expiry'     => 'date',
        'registration_fee_paid_date' => 'date',
        'member_fee'                 => 'decimal:2',
        'partner_fee'                => 'decimal:2',
        'total_registration_fee'     => 'decimal:2',
        'registration_fee_paid'      => 'decimal:2',
    ];

    public function partners()
    {
        return $this->hasMany(MemberPartner::class);
    }

    public function registrationFee()
    {
        return $this->belongsTo(RegistrationFee::class, 'fee_id');
    }
    // ─────────────────────────────────
    // RELATIONSHIPS
    // ─────────────────────────────────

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

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id');
    }
}