<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Models\MemberPartner;
use App\Models\MemberProfile;
use App\Models\RegistrationFee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MemberPartnerController extends Controller
{
    public function index(Request $request)
    {
        $profile = MemberProfile::with(['partners', 'registrationFee'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$profile) {
            return ApiResponse::error('Member profile not found.', 404);
        }

        $zoneFee = RegistrationFee::forZone($profile->zone_id);
        $defaultFee = (float) ($zoneFee?->partner_amount ?? $profile->registrationFee?->partner_amount ?? 0);
        $items = $profile->partners->map(fn ($p) => $this->formatPartner($p, $defaultFee))->values();

        return ApiResponse::success(['items' => $items], 'Partners fetched');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'                    => 'required|string|max:255',
            'contact_number'          => 'nullable|string|max:20',
            'whatsapp_number'         => 'nullable|string|max:20',
            'email'                   => 'nullable|email|max:255',
            'blood_group'             => 'nullable|string|max:10',
            'partner_since_year'      => 'nullable|string|max:10',
            'joined_association_year' => 'nullable|string|max:10',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422);
        }

        $profile = MemberProfile::with('registrationFee')->where('user_id', $request->user()->id)->first();
        if (!$profile) {
            return ApiResponse::error('Member profile not found.', 404);
        }

        $zoneFee = RegistrationFee::forZone($profile->zone_id);
        $feeAmount = (float) ($zoneFee?->partner_amount ?? $profile->registrationFee?->partner_amount ?? 0);
        $partnerCode = $this->generatePartnerId($profile);

        $partner = MemberPartner::create([
            'member_profile_id'       => $profile->id,
            'partner_id'              => $partnerCode,
            'name'                    => $request->name,
            'contact_number'          => $request->contact_number,
            'whatsapp_number'         => $request->whatsapp_number,
            'email'                   => $request->email,
            'blood_group'             => $request->blood_group,
            'partner_since_year'      => $request->partner_since_year,
            'joined_association_year' => $request->joined_association_year,
            'fee_amount'              => $feeAmount,
            'fee_status'              => 'PENDING',
        ]);

        return ApiResponse::success(
            $this->formatPartner($partner, $feeAmount),
            'Partner added successfully'
        );
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'                      => 'required|integer',
            'name'                    => 'required|string|max:255',
            'contact_number'          => 'nullable|string|max:20',
            'whatsapp_number'         => 'nullable|string|max:20',
            'email'                   => 'nullable|email|max:255',
            'blood_group'             => 'nullable|string|max:10',
            'partner_since_year'      => 'nullable|string|max:10',
            'joined_association_year' => 'nullable|string|max:10',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422);
        }

        $profile = MemberProfile::with('registrationFee')->where('user_id', $request->user()->id)->first();
        if (!$profile) {
            return ApiResponse::error('Member profile not found.', 404);
        }

        $partner = MemberPartner::where('id', $request->id)
            ->where('member_profile_id', $profile->id)
            ->first();

        if (!$partner) {
            return ApiResponse::error('Partner not found.', 404);
        }

        $partner->update([
            'name'                    => $request->name,
            'contact_number'          => $request->contact_number ?? $partner->contact_number,
            'whatsapp_number'         => $request->whatsapp_number ?? $partner->whatsapp_number,
            'email'                   => $request->email ?? $partner->email,
            'blood_group'             => $request->blood_group ?? $partner->blood_group,
            'partner_since_year'      => $request->partner_since_year ?? $partner->partner_since_year,
            'joined_association_year' => $request->joined_association_year ?? $partner->joined_association_year,
        ]);

        $zoneFee = RegistrationFee::forZone($profile->zone_id);
        $defaultFee = (float) ($zoneFee?->partner_amount ?? $profile->registrationFee?->partner_amount ?? 0);

        return ApiResponse::success(
            $this->formatPartner($partner->fresh(), $defaultFee),
            'Partner updated successfully'
        );
    }

    public function destroy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422);
        }

        $profile = MemberProfile::where('user_id', $request->user()->id)->first();
        if (!$profile) {
            return ApiResponse::error('Member profile not found.', 404);
        }

        $partner = MemberPartner::where('id', $request->id)
            ->where('member_profile_id', $profile->id)
            ->first();

        if (!$partner) {
            return ApiResponse::error('Partner not found.', 404);
        }

        $deletedId = (string) $partner->id;
        $partner->delete();

        return ApiResponse::success(['deleted_id' => $deletedId], 'Partner removed successfully');
    }

    private function generatePartnerId(MemberProfile $profile): string
    {
        return app(\App\Services\MembershipService::class)->generatePartnerId($profile);
    }

    private function formatPartner(MemberPartner $p, float $defaultFee): array
    {
        return [
            'id'                      => (string) $p->id,
            'partner_id'              => (string) ($p->partner_id ?? ''),
            'name'                    => $p->name,
            'contact_number'          => (string) ($p->contact_number ?? ''),
            'whatsapp_number'         => (string) ($p->whatsapp_number ?? ''),
            'email'                   => (string) ($p->email ?? ''),
            'blood_group'             => (string) ($p->blood_group ?? ''),
            'partner_since_year'      => (string) ($p->partner_since_year ?? ''),
            'joined_association_year' => (string) ($p->joined_association_year ?? ''),
            'fee_amount'              => (string) (int) ($p->fee_amount ?? $defaultFee),
            'fee_status'              => strtoupper((string) ($p->fee_status ?? 'PENDING')),
        ];
    }
}
