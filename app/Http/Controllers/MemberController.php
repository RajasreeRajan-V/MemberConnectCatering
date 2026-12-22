<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\Base64FileHelper;
use App\Models\MemberPartner;
use App\Models\MemberProfile;
use App\Models\Unit;
use App\Models\District;
use App\Models\State;
use App\Models\User;
use App\Models\UnitAdmin;
use App\Services\LicenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use League\Csv\Reader;
use Illuminate\Support\Facades\Hash;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\URL;


class MemberController extends Controller
{
    // ─────────────────────────────────
    // REGISTER (Flutter app)
    // No password field: login = Membership ID (issued on approval) + phone number.
    // No email is sent here; the login email goes out when the admin approves.
    // Photo is MANDATORY (base64 image).
    // ─────────────────────────────────
    public function register(Request $request)
    {
        // Kerala is fixed: the app no longer needs to send state_id
        if ($fixed = State::fixed()) {
            $request->merge(['state_id' => $fixed->id]);
        }

        // Accept meghala_id (v2) or unit_id (legacy) as unit_id
        if ($request->filled('meghala_id') && !$request->filled('unit_id')) {
            $request->merge(['unit_id' => $request->meghala_id]);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name'         => 'required|string|max:255',
            'email'        => ['required', 'email', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone'        => ['required', 'digits:10', Rule::unique('users', 'phone')->whereNull('deleted_at')],
            'dob'          => [
                'required',
                'date',
                'before:today',
                function ($attribute, $value, $fail) {
                    if (Carbon::parse($value)->age < 18) {
                        $fail('You must be at least 18 years old.');
                    }
                }
            ],
            'blood_group'                  => 'nullable|string|max:10',
            'photo'                        => 'required|string',
            'organization'                 => 'required|string|max:255',
            'address'                      => 'required|string|max:500',
            'registration_level'           => 'nullable|string|max:30',
            'state_id'                     => 'required|exists:states,id',
            'district_id'                  => 'required|exists:districts,id',
            'meghala_id'                   => 'nullable|integer',
            'unit_id'                      => 'required|exists:units,id',
            'zone_id'                      => 'nullable|exists:zones,id',
            'aadhaar_number'               => 'nullable|string|max:20',
            'aadhaar_document'             => 'nullable|string',
            'panchayat_licence_no'         => 'nullable|string|max:100',
            'panchayat_licence_expiry'     => 'nullable|date',
            'panchayat_licence_document'   => 'nullable|string',
            'food_safety_licence_no'       => 'nullable|string|max:100',
            'food_safety_licence_expiry'   => 'nullable|date',
            'food_safety_licence_document' => 'nullable|string',
            'fatafat_licence_no'           => 'nullable|string|max:100',
            'fatafat_licence_expiry'       => 'nullable|date',
            'fatafat_licence_document'     => 'nullable|string',
            'has_partner'                  => 'nullable|in:0,1',
            'partners'                     => 'nullable|array',
            'partners.*.name'              => 'required_with:partners|string|max:255',
            'partners.*.contact_number'    => 'nullable|string|max:20',
            'partners.*.whatsapp_number'   => 'nullable|string|max:20',
            'partners.*.email'             => 'nullable|email|max:255',
            'partners.*.blood_group'       => 'nullable|string|max:10',
            'partners.*.partner_since_year'      => 'nullable|string|max:10',
            'partners.*.joined_association_year' => 'nullable|string|max:10',
            'is_fumma_member'              => 'nullable|in:0,1',
        ], [
            'email.unique'     => 'Email is already taken.',
            'phone.unique'     => 'Phone number is already taken.',
            'address.required' => 'Address is required.',
            'photo.required'   => 'Photo is required.',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            $firstKey   = $validator->errors()->keys()[0];
            $firstError = $validator->errors()->first($firstKey);

            return response()->json([
                'status'      => '0',
                'status_code' => '422',
                'message'     => $firstError,
                'data'        => (object) [],
            ], 422);
        }

        $district = District::find($request->district_id);
        if ($district->state_id != $request->state_id) {
            return ApiResponse::error('District does not belong to selected state.', 400);
        }

        $unit = Unit::find($request->unit_id);
        if ($unit->district_id != $request->district_id) {
            return ApiResponse::error('Meghala does not belong to selected district.', 400);
        }

        $zone = null;
        if ($request->filled('zone_id')) {
            $zone = \App\Models\Zone::where('id', $request->zone_id)
                ->where('unit_id', $unit->id)
                ->first();
            if (!$zone) {
                return ApiResponse::error('Zone does not belong to selected Meghala.', 400);
            }
        }

        try {
            $photoPath = Base64FileHelper::store($request->photo, 'member_photos', 'member', false);
            $aadhaarDoc = $request->filled('aadhaar_document')
                ? Base64FileHelper::store($request->aadhaar_document, 'member_docs', 'aadhaar', true)
                : null;
            $panchayatDoc = $request->filled('panchayat_licence_document')
                ? Base64FileHelper::store($request->panchayat_licence_document, 'member_docs', 'panchayat', true)
                : null;
            $foodSafetyDoc = $request->filled('food_safety_licence_document')
                ? Base64FileHelper::store($request->food_safety_licence_document, 'member_docs', 'fssai', true)
                : null;
            $fatafatDoc = $request->filled('fatafat_licence_document')
                ? Base64FileHelper::store($request->fatafat_licence_document, 'member_docs', 'fatafat', true)
                : null;
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status'      => '0',
                'status_code' => '422',
                'message'     => $e->getMessage(),
                'data'        => (object) [],
            ], 422);
        }

        $fee = \App\Models\RegistrationFee::forZone($zone?->id);
        $memberFeeAmount = $fee ? (float) $fee->amount : 0.0;
        $partnerFeeEach = $fee ? (float) ($fee->partner_amount ?? 0.0) : 0.0;

        $partnersInput = ($request->input('has_partner') === '1' || !empty($request->partners))
            ? (array) $request->input('partners', [])
            : [];
        $partnerFeeTotal = count($partnersInput) * $partnerFeeEach;
        $totalRegFee = $memberFeeAmount + $partnerFeeTotal;

        $result = DB::transaction(function () use (
            $request, $fee, $photoPath, $aadhaarDoc, $panchayatDoc, $foodSafetyDoc, $fatafatDoc,
            $memberFeeAmount, $partnerFeeTotal, $totalRegFee, $partnersInput, $zone
        ) {
            User::releaseTrashedCredentials($request->email, $request->phone);

            $user = User::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'phone'     => $request->phone,
                'password'  => Hash::make($request->phone),
                'role'      => 'member',
                'is_active' => true,
            ]);

            $profile = MemberProfile::create([
                'user_id'                      => $user->id,
                'fee_id'                       => $fee?->id,
                // 'plan_id'                      => null,
                'unit_id'                      => $request->unit_id,
                'zone_id'                      => $zone?->id,
                'district_id'                  => $request->district_id,
                'meghala_id'                   => $request->unit_id,
                'state_id'                     => $request->state_id,
                'registration_level'           => $request->input('registration_level', 'zone'),
                'status'                       => 'PENDING',
                'dob'                          => $request->dob,
                'blood_group'                  => $request->blood_group,
                'organization'                 => $request->organization,
                'address'                      => $request->address,
                'photo'                        => $photoPath,
                'aadhaar_number'               => $request->aadhaar_number,
                'aadhaar_document'             => $aadhaarDoc,
                'panchayat_licence_no'         => $request->panchayat_licence_no,
                'panchayat_licence_expiry'     => $request->panchayat_licence_expiry,
                'panchayat_licence_document'   => $panchayatDoc,
                'food_safety_licence_no'       => $request->food_safety_licence_no,
                'food_safety_licence_expiry'   => $request->food_safety_licence_expiry,
                'food_safety_licence_document' => $foodSafetyDoc,
                'fatafat_licence_no'           => $request->fatafat_licence_no,
                'fatafat_licence_expiry'       => $request->fatafat_licence_expiry,
                'fatafat_licence_document'     => $fatafatDoc,
                'member_fee'                   => $memberFeeAmount,
                'partner_fee'                  => $partnerFeeTotal,
                'total_registration_fee'       => $totalRegFee,
                'registration_fee_paid'        => 0,
                'registration_fee_status'      => 'PENDING',
                'is_fumma_member'              => (int) $request->input('is_fumma_member', 0),
                'membership_id'                => null,
                'joined_date'                  => null,
            ]);

            $profile->reference_no = 'REG-' . date('Y') . '-' . str_pad((string) $profile->id, 4, '0', STR_PAD_LEFT);
            $profile->save();

            $savedPartners = [];
            foreach ($partnersInput as $p) {
                $partner = MemberPartner::create([
                    'member_profile_id'       => $profile->id,
                    'partner_id'              => '',
                    'name'                    => $p['name'],
                    'contact_number'          => $p['contact_number'] ?? null,
                    'whatsapp_number'         => $p['whatsapp_number'] ?? null,
                    'email'                   => $p['email'] ?? null,
                    'blood_group'             => $p['blood_group'] ?? null,
                    'partner_since_year'      => $p['partner_since_year'] ?? null,
                    'joined_association_year' => $p['joined_association_year'] ?? null,
                ]);
                $savedPartners[] = [
                    'id'                      => (string) $partner->id,
                    'partner_id'              => (string) ($partner->partner_id ?? ''),
                    'name'                    => $partner->name,
                    'contact_number'          => (string) ($partner->contact_number ?? ''),
                    'whatsapp_number'         => (string) ($partner->whatsapp_number ?? ''),
                    'email'                   => (string) ($partner->email ?? ''),
                    'blood_group'             => (string) ($partner->blood_group ?? ''),
                    'partner_since_year'      => (string) ($partner->partner_since_year ?? ''),
                    'joined_association_year' => (string) ($partner->joined_association_year ?? ''),
                ];
            }

            return [$user, $profile, $savedPartners];
        });

        [$user, $profile, $savedPartners] = $result;
        $state = State::find($request->state_id);

        return ApiResponse::success(
            [
                'id'                      => (string) $profile->id,
                'reference_no'            => $profile->reference_no,
                'name'                    => $user->name,
                'email'                   => $user->email,
                'phone'                   => $user->phone,
                'dob'                     => (string) $request->dob,
                'blood_group'             => (string) ($profile->blood_group ?? ''),
                'organization'            => $profile->organization,
                'address'                 => $profile->address,
                'status'                  => 'under_review',
                'membership_id'           => '',
                'registration_level'      => $profile->registration_level,
                'state_name'              => $state->name,
                'district_name'           => $district->name,
                'meghala_name'            => $unit->name,
                'zone_name'               => (string) ($zone?->name ?? ''),
                'photo'                   => asset('storage/' . $photoPath),
                'member_fee'              => (string) (int) $memberFeeAmount,
                'partner_fee'             => (string) (int) $partnerFeeTotal,
                'total_registration_fee'  => (string) (int) $totalRegFee,
                'registration_fee_status' => $profile->registration_fee_status,
                'partners'                => $savedPartners,
            ],
            'Registration submitted successfully. Pending approval.',
            200
        );
    }

    // ─────────────────────────────────
    // GET MY UNIT MEMBERS (Member — view only)
    // POST /api/member/unit-members
    // ─────────────────────────────────
    public function getMyUnitMembers(Request $request)
    {
        $user    = auth()->user();
        $profile = MemberProfile::with(['unit', 'zone', 'district'])->where('user_id', $user->id)->first();

        if (!$profile) {
            return ApiResponse::error('Profile not found.', 404);
        }

        $perPage = max(1, (int) $request->query('per_page', 10));
        $page    = max(1, (int) $request->query('page', 1));
        $keyword = $request->input('keyword');

        $query = MemberProfile::with(['user'])
            ->when($profile->zone_id, fn ($q) => $q->where('zone_id', $profile->zone_id), fn ($q) => $q->where('unit_id', $profile->unit_id))
            ->where('id', '!=', $profile->id)
            ->whereIn('status', ['APPROVED', 'ACTIVE']);

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->whereHas('user', function ($uq) use ($keyword) {
                    $uq->where('name', 'LIKE', "%{$keyword}%")
                       ->orWhere('phone', 'LIKE', "%{$keyword}%");
                })
                ->orWhere('organization', 'LIKE', "%{$keyword}%")
                ->orWhere('membership_id', 'LIKE', "%{$keyword}%");
            });
        }

        $members = $query->paginate($perPage, ['*'], 'page', $page);

        $data = $members->getCollection()->map(function ($member) {
            return [
                'id'            => (string) $member->id,
                'membership_id' => (string) ($member->membership_id ?? ''),
                'name'          => $member->user->name,
                'phone'         => $member->user->phone,
                'organization'  => (string) ($member->organization ?? ''),
                'photo'         => $member->photo ? asset('storage/' . $member->photo) : '',
            ];
        });

        return ApiResponse::success(
            [
                'zone_id'       => (string) ($profile->zone_id ?? ''),
                'zone_name'     => (string) ($profile->zone->name ?? ''),
                'meghala_name'  => (string) ($profile->unit->name ?? ''),
                'total_members' => (string) $members->total(),
                'current_page'  => (string) $members->currentPage(),
                'per_page'      => (string) $members->perPage(),
                'last_page'     => (string) $members->lastPage(),
                'has_more'      => $members->hasMorePages() ? '1' : '0',
                'members'       => $data,
            ],
            'Zone members fetched'
        );
    }

    // ─────────────────────────────────
    // GET MEMBER PROFILE
    // GET /api/member/profile
    // ─────────────────────────────────
    public function getProfile()
    {
        $user    = auth()->user();
        $profile = MemberProfile::with(['unit', 'zone', 'district', 'state', 'partners'])
            ->where('user_id', $user->id)
            ->first();

        if (!$profile) {
            return ApiResponse::error('Profile not found.', 404);
        }

        return ApiResponse::success(
            $this->formatProfileData($user, $profile),
            'Profile fetched'
        );
    }

    // ─────────────────────────────────
    // UPDATE MEMBER PROFILE
    // POST /api/member/profile/update
    // ─────────────────────────────────
    public function updateProfile(Request $request)
    {
        $user    = auth()->user();
        $profile = MemberProfile::where('user_id', $user->id)->first();

        if (!$profile) {
            return ApiResponse::error('Profile not found.', 404);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name'         => 'sometimes|string|max:255',
            'email'        => [
                'sometimes',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone'        => [
                'sometimes',
                'digits:10',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'dob'          => [
                'sometimes',
                'date',
                'before:today',
                function ($attribute, $value, $fail) {
                    if (Carbon::parse($value)->age < 18) {
                        $fail('You must be at least 18 years old.');
                    }
                }
            ],
            'blood_group'                  => 'nullable|string|max:10',
            'organization'                 => 'sometimes|string|max:255',
            'address'                      => 'sometimes|required|string|max:500',
            'photo'                        => 'nullable|string',
            'aadhaar_number'               => 'nullable|string|max:20',
            'aadhaar_document'             => 'nullable|string',
            'panchayat_licence_no'         => 'nullable|string|max:100',
            'panchayat_licence_expiry'     => 'nullable|date',
            'panchayat_licence_document'   => 'nullable|string',
            'food_safety_licence_no'       => 'nullable|string|max:100',
            'food_safety_licence_expiry'   => 'nullable|date',
            'food_safety_licence_document' => 'nullable|string',
            'fatafat_licence_no'           => 'nullable|string|max:100',
            'fatafat_licence_expiry'       => 'nullable|date',
            'fatafat_licence_document'     => 'nullable|string',
            'is_fumma_member'              => 'sometimes|in:0,1',
        ], [
            'email.unique'     => 'Email is already taken.',
            'phone.unique'     => 'Phone number is already taken.',
            'address.required' => 'Address cannot be empty.',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return response()->json([
                'status'      => '0',
                'status_code' => '422',
                'message'     => $validator->errors()->first(),
                'data'        => (object) [],
            ], 422);
        }

        // Only replace photo/documents when a non-empty Base64 string is sent; empty string preserves existing file
        try {
            if ($request->filled('photo')) {
                $newPhoto = Base64FileHelper::store($request->photo, 'member_photos', 'member', false);
                if ($profile->photo) {
                    Storage::disk('public')->delete($profile->photo);
                }
                $profile->photo = $newPhoto;
            }

            $docFields = [
                'aadhaar_document'             => 'aadhaar',
                'panchayat_licence_document'   => 'panchayat',
                'food_safety_licence_document' => 'fssai',
                'fatafat_licence_document'     => 'fatafat',
            ];
            foreach ($docFields as $field => $prefix) {
                if ($request->filled($field)) {
                    $newPath = Base64FileHelper::store($request->input($field), 'member_docs', $prefix, true);
                    if ($profile->$field) {
                        Storage::disk('public')->delete($profile->$field);
                    }
                    $profile->$field = $newPath;
                }
            }
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status'      => '0',
                'status_code' => '422',
                'message'     => $e->getMessage(),
                'data'        => (object) [],
            ], 422);
        }

        $fillableProfile = [
            'dob', 'blood_group', 'organization', 'address', 'aadhaar_number',
            'panchayat_licence_no', 'panchayat_licence_expiry',
            'food_safety_licence_no', 'food_safety_licence_expiry',
            'fatafat_licence_no', 'fatafat_licence_expiry',
        ];
        foreach ($fillableProfile as $col) {
            if ($request->filled($col)) {
                $profile->$col = $request->input($col);
            }
        }
        if ($request->has('is_fumma_member')) {
            $profile->is_fumma_member = (int) $request->is_fumma_member;
        }
        $profile->save();

        if ($request->filled('name'))  $user->name  = $request->name;
        if ($request->filled('email')) $user->email = $request->email;
        if ($request->filled('phone')) $user->phone = $request->phone;
        $user->save();

        $profile->load(['unit', 'zone', 'district', 'state', 'partners']);

        return ApiResponse::success(
            $this->formatProfileData($user, $profile),
            'Profile updated'
        );
    }

    private function formatProfileData(User $user, MemberProfile $profile): array
    {
        $licences = collect(app(LicenceService::class)->getLicences($profile))
            ->map(fn ($lic) => collect($lic)->except([
                'valid_from',
                'valid_until',
                'renewal_date',
            ])->all())
            ->values()
            ->all();
        $partners = $profile->partners->map(fn ($p) => [
            'id'                      => (string) $p->id,
            'partner_id'              => (string) ($p->partner_id ?? ''),
            'name'                    => $p->name,
            'contact_number'          => (string) ($p->contact_number ?? ''),
            'whatsapp_number'         => (string) ($p->whatsapp_number ?? ''),
            'email'                   => (string) ($p->email ?? ''),
            'blood_group'             => (string) ($p->blood_group ?? ''),
            'partner_since_year'      => (string) ($p->partner_since_year ?? ''),
            'joined_association_year' => (string) ($p->joined_association_year ?? ''),
        ])->values();

        return [
            'id'                      => (string) $user->id,
            'name'                    => $user->name,
            'email'                   => (string) ($user->email ?? ''),
            'phone'                   => $user->phone,
            'dob'                     => $profile->dob ? Carbon::parse($profile->dob)->format('Y-m-d') : '',
            'blood_group'             => (string) ($profile->blood_group ?? ''),
            'organization'            => (string) ($profile->organization ?? ''),
            'address'                 => (string) ($profile->address ?? ''),
            'photo'                   => $profile->photo ? asset('storage/' . $profile->photo) : '',
            'membership_type'         => (string) ($profile->membership_type ?? 'REGULAR'),
            'membership_id'           => (string) ($profile->membership_id ?? ''),
            'status'                  => $profile->status,
            'is_active'               => $user->is_active ? '1' : '0',
            'inactive_message'        => (string) ($profile->inactive_message ?? ''),
            'registration_fee_status' => (string) ($profile->registration_fee_status ?? 'PENDING'),
            'registration_fee_amount' => (string) (int) ($profile->total_registration_fee ?? 0),
            'state_name'              => (string) ($profile->state->name ?? ''),
            'district_name'           => (string) ($profile->district->name ?? ''),
            'meghala_id'              => (string) ($profile->unit_id ?? ''),
            'meghala_name'            => (string) ($profile->unit->name ?? ''),
            'zone_id'                 => (string) ($profile->zone_id ?? ''),
            'zone_name'               => (string) ($profile->zone->name ?? ''),
            'joined_date'             => $profile->joined_date ? Carbon::parse($profile->joined_date)->format('Y-m-d') : '',
            'expiry_date'             => $profile->expiry_date ? Carbon::parse($profile->expiry_date)->format('Y-m-d') : '',
            'aadhaar_number'          => (string) ($profile->aadhaar_number ?? ''),
            'aadhaar_document_url'    => $profile->aadhaar_document ? asset('storage/' . $profile->aadhaar_document) : '',
            'licences'                => $licences,
            'partners'                => $partners,
        ];
    }

    // ─────────────────────────────────
    // GET ALL MEMBERS (Super Admin)
    // GET /api/admin/members
    // ─────────────────────────────────
    public function getAllMembers()
    {
        $profiles = MemberProfile::with(['user', 'unit', 'district', 'state'])->get();

        $data = $profiles->map(function ($profile) {
            return [
                'id'              => (string) $profile->id,
                'user_id'         => (string) $profile->user_id,
                'name'            => $profile->user->name,
                'email'           => $profile->user->email,
                'phone'           => $profile->user->phone,
                'organization'    => $profile->organization,
                'address'         => $profile->address,
                'is_fumma_member' => (int) $profile->is_fumma_member,
                'status'          => $profile->status,
                'membership_type' => $profile->membership_type,
                'membership_id'   => $profile->membership_id,
                'photo'           => $profile->photo
                                        ? asset('storage/' . $profile->photo)
                                        : null,
                'unit_name'       => $profile->unit->name,
                'district_name'   => $profile->district->name,
                'state_name'      => $profile->state->name,
                'joined_date'     => (string) $profile->joined_date,
                'expiry_date'     => (string) $profile->expiry_date,
                'registered_on'   => (string) $profile->created_at,
            ];
        });

        return ApiResponse::success($data, 'Members fetched successfully');
    }

    // ─────────────────────────────────
    // GET MEMBER DETAIL (Super Admin)
    // POST /api/admin/members/detail
    // ─────────────────────────────────
    public function getMemberDetail(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:member_profiles,id'
        ]);

        $profile = MemberProfile::with(['user', 'unit', 'district', 'state'])
                    ->find($request->id);

        return ApiResponse::success(
            [
                'id'              => (string) $profile->id,
                'user_id'         => (string) $profile->user_id,
                'name'            => $profile->user->name,
                'email'           => $profile->user->email,
                'phone'           => $profile->user->phone,
                'dob'             => (string) $profile->dob,
                'organization'    => $profile->organization,
                'address'         => $profile->address,
                'is_fumma_member' => (int) $profile->is_fumma_member,
                'photo'           => $profile->photo
                                        ? asset('storage/' . $profile->photo)
                                        : null,
                'membership_type' => $profile->membership_type,
                'membership_id'   => $profile->membership_id,
                'status'          => $profile->status,
                'unit_id'         => (string) $profile->unit_id,
                'unit_name'       => $profile->unit->name,
                'district_id'     => (string) $profile->district_id,
                'district_name'   => $profile->district->name,
                'state_id'        => (string) $profile->state_id,
                'state_name'      => $profile->state->name,
                'joined_date'     => (string) $profile->joined_date,
                'expiry_date'     => (string) $profile->expiry_date,
                'registered_on'   => (string) $profile->created_at,
            ],
            'Member detail fetched successfully'
        );
    }

    // ─────────────────────────────────
    // DELETE MEMBER (Super Admin)
    // DELETE /api/admin/members
    // ─────────────────────────────────
    public function deleteMember(Request $request)
{
    $request->validate([
        'id' => 'required|exists:member_profiles,id'
    ]);

    $profile = MemberProfile::find($request->id);

    try {
        app(\App\Services\MemberArchiveService::class)
            ->archiveAndDelete($profile, auth()->id(), 'api_admin');
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('Member delete failed: ' . $e->getMessage());
        return ApiResponse::error('Could not delete this member. They may still have linked records.', 409);
    }

    return ApiResponse::success(null, 'Member deleted successfully');
}

    // ─────────────────────────────────
    // GET UNIT MEMBERS (Unit Admin)
    // GET /api/unit-admin/members
    // ─────────────────────────────────
    public function getUnitMembers()
    {
        $user      = auth()->user();
        $unitAdmin = $user->unitAdmin;

        if (!$unitAdmin) {
            return ApiResponse::error('Unit Admin profile not found.', 404);
        }

        $profiles = MemberProfile::with(['user'])
                    ->where('unit_id', $unitAdmin->unit_id)
                    ->get();

        $data = $profiles->map(function ($profile) {
            return [
                'id'              => (string) $profile->id,
                'name'            => $profile->user->name,
                'email'           => $profile->user->email,
                'phone'           => $profile->user->phone,
                'organization'    => $profile->organization,
                'address'         => $profile->address,
                'is_fumma_member' => (int) $profile->is_fumma_member,
                'status'          => $profile->status,
                'membership_type' => $profile->membership_type,
                'photo'           => $profile->photo
                                        ? asset('storage/' . $profile->photo)
                                        : null,
                'registered_on'   => (string) $profile->created_at,
            ];
        });

        return ApiResponse::success($data, 'Unit members fetched successfully');
    }

    // ─────────────────────────────────
    // GET PENDING MEMBERS (Unit Admin)
    // GET /api/unit-admin/members/pending
    // ─────────────────────────────────
    public function getPendingMembers()
    {
        $user      = auth()->user();
        $unitAdmin = $user->unitAdmin;

        if (!$unitAdmin) {
            return ApiResponse::error('Unit Admin profile not found.', 404);
        }

        $profiles = MemberProfile::with(['user'])
                    ->where('unit_id', $unitAdmin->unit_id)
                    ->where('status', 'PENDING')
                    ->get();

        $data = $profiles->map(function ($profile) {
            return [
                'id'              => (string) $profile->id,
                'name'            => $profile->user->name,
                'email'           => $profile->user->email,
                'phone'           => $profile->user->phone,
                'organization'    => $profile->organization,
                'address'         => $profile->address,
                'is_fumma_member' => (int) $profile->is_fumma_member,
                'membership_type' => $profile->membership_type,
                'photo'           => $profile->photo
                                        ? asset('storage/' . $profile->photo)
                                        : null,
                'registered_on'   => (string) $profile->created_at,
            ];
        });

        return ApiResponse::success($data, 'Pending members fetched successfully');
    }

    // ─────────────────────────────────
    // GET APPROVED MEMBERS (Unit Admin)
    // GET /api/unit-admin/members/approved
    // ─────────────────────────────────
    public function getApprovedMembers()
    {
        $user      = auth()->user();
        $unitAdmin = $user->unitAdmin;

        if (!$unitAdmin) {
            return ApiResponse::error('Unit Admin profile not found.', 404);
        }

        $profiles = MemberProfile::with(['user'])
                    ->where('unit_id', $unitAdmin->unit_id)
                    ->where('status', 'APPROVED')
                    ->get();

        $data = $profiles->map(function ($profile) {
            return [
                'id'              => (string) $profile->id,
                'name'            => $profile->user->name,
                'email'           => $profile->user->email,
                'phone'           => $profile->user->phone,
                'organization'    => $profile->organization,
                'address'         => $profile->address,
                'is_fumma_member' => (int) $profile->is_fumma_member,
                'membership_type' => $profile->membership_type,
                'photo'           => $profile->photo
                                        ? asset('storage/' . $profile->photo)
                                        : null,
            ];
        });

        return ApiResponse::success($data, 'Approved members fetched successfully');
    }

    // ─────────────────────────────────
    // GET REJECTED MEMBERS (Unit Admin)
    // GET /api/unit-admin/members/rejected
    // ─────────────────────────────────
    public function getRejectedMembers()
    {
        $user      = auth()->user();
        $unitAdmin = $user->unitAdmin;

        if (!$unitAdmin) {
            return ApiResponse::error('Unit Admin profile not found.', 404);
        }

        $profiles = MemberProfile::with(['user'])
                    ->where('unit_id', $unitAdmin->unit_id)
                    ->where('status', 'REJECTED')
                    ->get();

        $data = $profiles->map(function ($profile) {
            return [
                'id'              => (string) $profile->id,
                'name'            => $profile->user->name,
                'email'           => $profile->user->email,
                'phone'           => $profile->user->phone,
                'organization'    => $profile->organization,
                'address'         => $profile->address,
                'is_fumma_member' => (int) $profile->is_fumma_member,
                'membership_type' => $profile->membership_type,
                'photo'           => $profile->photo
                                        ? asset('storage/' . $profile->photo)
                                        : null,
            ];
        });

        return ApiResponse::success($data, 'Rejected members fetched successfully');
    }

    // ─────────────────────────────────
    // GET MEMBER DETAIL (Unit Admin)
    // POST /api/unit-admin/members/detail
    // ─────────────────────────────────
    public function getUnitMemberDetail(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:member_profiles,id'
        ]);

        $user      = auth()->user();
        $unitAdmin = $user->unitAdmin;

        $profile = MemberProfile::with(['user', 'unit', 'district', 'state'])
                    ->find($request->id);

        if ($unitAdmin && $profile->unit_id != $unitAdmin->unit_id) {
            return ApiResponse::error('You can only view members of your unit.', 403);
        }

        return ApiResponse::success(
            [
                'id'              => (string) $profile->id,
                'name'            => $profile->user->name,
                'email'           => $profile->user->email,
                'phone'           => $profile->user->phone,
                'dob'             => (string) $profile->dob,
                'organization'    => $profile->organization,
                'address'         => $profile->address,
                'is_fumma_member' => (int) $profile->is_fumma_member,
                'photo'           => $profile->photo
                                        ? asset('storage/' . $profile->photo)
                                        : null,
                'membership_type' => $profile->membership_type,
                'status'          => $profile->status,
                'unit_name'       => $profile->unit->name,
                'district_name'   => $profile->district->name,
                'state_name'      => $profile->state->name,
                'registered_on'   => (string) $profile->created_at,
            ],
            'Member detail fetched successfully'
        );
    }

    // ─────────────────────────────────
    // APPROVE MEMBER
    // ─────────────────────────────────
    public function approveMember(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:member_profiles,id'
        ]);

        $profile = MemberProfile::with(['user', 'unit'])->find($request->id);

        if ($profile->status !== 'PENDING') {
            return ApiResponse::error('Only pending members can be approved.', 400);
        }

        $unitAdmin = auth()->user()->unitAdmin;
        if ($unitAdmin && $profile->unit_id != $unitAdmin->unit_id) {
            return ApiResponse::error('You can only approve members of your unit.', 403);
        }

        // ── Approve + generate Membership ID ──
        $profile      = app(\App\Services\MembershipService::class)->approve($profile);
        $membershipId = $profile->membership_id;

        // ── Send approval email with login details (Membership ID + phone) ──
        try {
            \Illuminate\Support\Facades\Mail::to($profile->user->email)
                ->send(new \App\Mail\MemberApprovedMail(
                    memberName:   $profile->user->name,
                    membershipId: $membershipId,
                    unitName:     $profile->unit->name ?? 'ECA Unit',
                    phone:        $profile->user->phone,
                ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Approval email failed: ' . $e->getMessage());
        }

        return ApiResponse::success(
            [
                'id'            => (string) $profile->id,
                'name'          => $profile->user->name,
                'status'        => $profile->status,
                'membership_id' => $membershipId,
                'joined_date'   => (string) $profile->joined_date,
            ],
            'Member approved successfully. Membership ID: ' . $membershipId
        );
    }

    // ─────────────────────────────────
    // REJECT MEMBER (Unit Admin)
    // PUT /api/unit-admin/members/reject
    // ─────────────────────────────────
    public function rejectMember(Request $request)
    {
        $request->validate([
            'id'     => 'required|exists:member_profiles,id',
            'reason' => 'required|string',
        ]);

        $profile = MemberProfile::find($request->id);

        if ($profile->status !== 'PENDING') {
            return ApiResponse::error('Only pending members can be rejected.', 400);
        }

        $unitAdmin = auth()->user()->unitAdmin;
        if ($unitAdmin && $profile->unit_id != $unitAdmin->unit_id) {
            return ApiResponse::error('You can only reject members of your unit.', 403);
        }

        $profile->status = 'REJECTED';
        $profile->save();

        return ApiResponse::success(
            [
                'id'     => (string) $profile->id,
                'name'   => $profile->user->name,
                'status' => $profile->status,
                'reason' => $request->reason,
            ],
            'Member rejected successfully.'
        );
    }

    // ─────────────────────────────────
    // GET MEMBER STATUS (Quick check)
    // GET /api/member/status
    // ─────────────────────────────────
    public function getMemberStatus()
    {
        $user    = auth()->user();
        $profile = MemberProfile::with(['unit'])
                    ->where('user_id', $user->id)
                    ->first();

        if (!$profile) {
            return ApiResponse::error('Profile not found.', 404);
        }

        if (
            in_array($profile->status, ['ACTIVE', 'APPROVED']) &&
            $profile->expiry_date &&
            Carbon::parse($profile->expiry_date)->isPast()
        ) {
            $profile->update(['status' => 'EXPIRED']);
        }

        return ApiResponse::success(
            [
                'status'          => $profile->status,
                'membership_id'   => $profile->membership_id,
                'membership_type' => $profile->membership_type,
                'is_fumma_member' => (int) $profile->is_fumma_member,
                'joined_date'     => (string) $profile->joined_date,
                'expiry_date'     => (string) $profile->expiry_date,
                'is_expired'      => $profile->expiry_date
                                        ? Carbon::parse($profile->expiry_date)->isPast()
                                        : false,
                'days_to_expiry'  => $profile->expiry_date
                                        ? max(0, Carbon::now()->diffInDays($profile->expiry_date, false))
                                        : null,
            ],
            'Status fetched successfully'
        );
    }

    // ─────────────────────────────────
    // DELETE MY ACCOUNT (Member — self)
    // DELETE /api/member/account/delete
    // No body needed — auth token only
    // ─────────────────────────────────
    public function deleteAccount(Request $request)
{
    $user    = auth()->user();
    $profile = MemberProfile::where('user_id', $user->id)->first();

    try {
        if ($profile) {
            app(\App\Services\MemberArchiveService::class)
                ->archiveAndDelete($profile, $user->id, 'self');
        } else {
            $user->tokens()->delete();
            $user->forceDelete();
        }
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('Account delete failed: ' . $e->getMessage());
        return ApiResponse::error('Could not delete your account. Please contact your unit admin.', 409);
    }

    return ApiResponse::success(null, 'Your account has been deleted.');
}
// ─────────────────────────────────
// GET MEMBERSHIP CERTIFICATE (direct .pdf link)
// GET /api/member/certificate
// ─────────────────────────────────
public function certificateInfo()
{
    $user    = auth()->user();
    $profile = MemberProfile::with(['user', 'unit', 'zone', 'district', 'state'])
                ->where('user_id', $user->id)
                ->first();

    if (
        !$profile ||
        !$profile->membership_id ||
        !in_array($profile->status, ['APPROVED', 'ACTIVE'])
    ) {
        return ApiResponse::error('Certificate is available only after approval.', 403);
    }

    try {
        // Hard-to-guess file name (stable per member, so the link never changes)
        $token    = substr(hash_hmac('sha256', (string) $profile->id, config('app.key')), 0, 16);
        $relative = 'certificates/certificate_' . $profile->id . '_' . $token . '.pdf';

        $setting = \App\Models\CertificateSetting::current();
        $render  = $setting->resolveRenderData();

        $pdf = Pdf::loadView('certificates.membership', [
            'profile' => $profile,
            'logo'    => $render['logo'],
            'setting' => $setting,
            'sigs'    => $render['sigs'],
        ])->setPaper('a4', 'landscape');

        // Saved fresh each time, so name/date changes always show on the certificate
        Storage::disk('public')->put($relative, $pdf->output());
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('Certificate generation failed: ' . $e->getMessage());
        return ApiResponse::error('Could not generate the certificate. Please try again.', 500);
    }

    return ApiResponse::success(
        [
            'membership_id'   => $profile->membership_id,
            'message'         => 'Successfully! Now you are a Catero member.',
            'certificate_url' => asset('storage/' . $relative),
        ],
        'Congratulations! You are now a Catero member.'
    );
}

    // POST /api/member/registration-status (public)
    public function registrationStatus(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'phone_or_email' => 'required|string|max:255',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422);
        }

        $identifier = trim((string) $request->phone_or_email);
        $user = User::where('role', 'member')
            ->where(function ($q) use ($identifier) {
                $q->where('phone', $identifier)
                  ->orWhere('email', $identifier);
            })
            ->first();

        if (!$user) {
            return ApiResponse::error('No registration found for this phone or email.', 404);
        }

        $profile = MemberProfile::with('registrationFee')->where('user_id', $user->id)->first();
        if (!$profile) {
            return ApiResponse::error('Member profile not found.', 404);
        }

        $approvalStatus = match (strtoupper((string) $profile->status)) {
            'APPROVED', 'ACTIVE' => 'approved',
            'REJECTED'           => 'rejected',
            default              => 'under_review',
        };

        $regPaid = (
            strtolower((string) ($profile->registration_fee_status ?? '')) === 'paid'
            || ($profile->registrationFee && strtoupper((string) $profile->registrationFee->status) === 'PAID')
        ) ? '1' : '0';

        $totalFee = (float) ($profile->total_registration_fee ?? 0);
        if ($totalFee <= 0 && $profile->registrationFee) {
            $totalFee = (float) $profile->registrationFee->amount;
        }

        return ApiResponse::success([
            'reference_no'           => (string) ($profile->reference_no ?? ('REG-' . date('Y', strtotime((string) $profile->created_at)) . '-' . str_pad((string) $profile->id, 4, '0', STR_PAD_LEFT))),
            'approval_status'        => $approvalStatus,
            'rejection_reason'       => (string) ($profile->rejection_reason ?? ''),
            'name'                   => (string) $user->name,
            'membership_id'          => (string) ($profile->membership_id ?? ''),
            'joined_date'            => $profile->joined_date ? Carbon::parse($profile->joined_date)->format('Y-m-d') : '',
            'registration_fee_paid'  => $regPaid,
            'total_registration_fee' => (string) (int) $totalFee,
        ], 'Registration status fetched');
    }

}