<?php

namespace App\Http\Controllers\UnitAdmin;

use App\Http\Controllers\Controller;
use App\Mail\ZoneAdminWelcomeMail;
use App\Models\Expense;
use App\Models\MemberProfile;
use App\Models\MonthlyFeeDue;
use App\Models\Payment;
use App\Models\SchemeFeeDue;
use App\Models\Unit;
use App\Models\UnitAdmin;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZoneAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class ZoneManagementController extends Controller
{
    private function myUnitId(): int
    {
        return (int) UnitAdmin::where('user_id', Auth::id())->value('unit_id');
    }

    private function ensureOwnedZone(Zone $zone, int $unitId): void
    {
        if ((int) $zone->unit_id !== $unitId) {
            abort(403, 'You are not authorized to manage zones outside your Meghala.');
        }
    }

    private function ensureOwnedZoneAdmin(ZoneAdmin $zoneAdmin, int $unitId): void
    {
        if ((int) $zoneAdmin->unit_id !== $unitId) {
            abort(403, 'You are not authorized to manage Zone Admins outside your Meghala.');
        }
    }

    public function index(Request $request)
    {
        $unitId = $this->myUnitId();
        $meghala = Unit::with('district.state')->findOrFail($unitId);

        $zonesQuery = Zone::with(['activeZoneAdmin.user'])
            ->withCount('members')
            ->where('unit_id', $unitId)
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%' . trim($request->search) . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)->orWhere('code', 'like', $s));
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                if ($request->status === 'active') $q->where('is_active', true);
                if ($request->status === 'inactive') $q->where('is_active', false);
            })
            ->orderBy('name');

        $zones = $zonesQuery->get();
        $allZones = Zone::where('unit_id', $unitId)->orderBy('name')->get();
        $zoneAdmins = ZoneAdmin::with(['user', 'zone'])
            ->where('unit_id', $unitId)
            ->latest()
            ->get();

        // Consolidated zone-wise financial & member summary for this Meghala
        $zoneSummary = $allZones->map(function ($z) {
            $memberUserIds = MemberProfile::where('zone_id', $z->id)->pluck('user_id');
            $memberProfileIds = MemberProfile::where('zone_id', $z->id)->pluck('id');

            $collections = (float) Payment::whereIn('user_id', $memberUserIds)
                ->where('status', 'SUCCESS')->sum('amount');
            $pendingDues = (float) MonthlyFeeDue::whereIn('member_profile_id', $memberProfileIds)
                ->whereIn('status', ['DUE', 'OVERDUE'])->sum('amount')
                + (float) SchemeFeeDue::whereIn('member_profile_id', $memberProfileIds)
                    ->whereIn('status', ['DUE', 'OVERDUE'])->sum('amount');
            $expenses = (float) Expense::where('zone_id', $z->id)
                ->whereIn('status', ['APPROVED', 'PAID'])->sum('amount');

            return [
                'zone'        => $z,
                'members'     => $memberProfileIds->count(),
                'collections' => $collections,
                'pending'     => $pendingDues,
                'expenses'    => $expenses,
                'net'         => $collections - $expenses,
            ];
        });

        return view('unit-admin.zones', compact('meghala', 'zones', 'allZones', 'zoneAdmins', 'zoneSummary'));
    }

    public function storeZone(Request $request)
    {
        $unitId = $this->myUnitId();

        $request->validate([
            'name'        => 'required|string|max:120',
            'code'        => 'nullable|string|max:40',
            'description' => 'nullable|string|max:500',
            'is_active'   => 'nullable|boolean',
        ]);

        $dup = Zone::where('unit_id', $unitId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($request->name))])
            ->exists();

        if ($dup) {
            return back()->withErrors(['name' => 'A zone with this name already exists in your Meghala.'])->withInput();
        }

        $unit = Unit::findOrFail($unitId);

        Zone::create([
            'unit_id'     => $unit->id,
            'name'        => trim($request->name),
            'code'        => Zone::generateCode($unit, trim($request->name), $request->code),
            'description' => $request->description,
            'is_active'   => $request->boolean('is_active', true),
            'created_by'  => Auth::id(),
        ]);

        return back()->with('success', 'Zone created successfully under your Meghala.');
    }

    public function updateZone(Request $request, Zone $zone)
    {
        $unitId = $this->myUnitId();
        $this->ensureOwnedZone($zone, $unitId);

        $request->validate([
            'name'        => 'required|string|max:120',
            'code'        => 'nullable|string|max:40',
            'description' => 'nullable|string|max:500',
            'is_active'   => 'required|boolean',
        ]);

        $dup = Zone::where('unit_id', $unitId)
            ->where('id', '!=', $zone->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($request->name))])
            ->exists();

        if ($dup) {
            return back()->withErrors(['name' => 'Another zone with this name already exists in your Meghala.']);
        }

        $zone->update([
            'name'        => trim($request->name),
            'code'        => $request->code ? trim($request->code) : null,
            'description' => $request->description,
            'is_active'   => (bool) $request->is_active,
        ]);

        return back()->with('success', 'Zone updated successfully.');
    }

    public function toggleZoneStatus(Zone $zone)
    {
        $unitId = $this->myUnitId();
        $this->ensureOwnedZone($zone, $unitId);

        $zone->update(['is_active' => !$zone->is_active]);
        return back()->with('success', 'Zone status updated.');
    }

    public function storeZoneAdmin(Request $request)
    {
        $unitId = $this->myUnitId();

        $request->validate([
            'name'      => 'required|string|max:120',
            'email'     => 'required|email|unique:users,email',
            'phone'     => 'required|digits:10|unique:users,phone',
            'zone_id'   => 'required|exists:zones,id',
            'is_active' => 'required|boolean',
        ]);

        $zone = Zone::with('unit.district')->where('id', $request->zone_id)->where('unit_id', $unitId)->first();
        if (!$zone) {
            return back()->withErrors(['zone_id' => 'Selected zone does not belong to your Meghala.'])->withInput();
        }

        $plainPassword = trim($request->phone);

        DB::transaction(function () use ($request, $unitId, $zone, $plainPassword) {
            $user = User::create([
                'name'      => trim($request->name),
                'email'     => trim($request->email),
                'phone'     => $plainPassword,
                'password'  => Hash::make($plainPassword),
                'role'      => 'zone_admin',
                'is_active' => (bool) $request->is_active,
            ]);

            ZoneAdmin::create([
                'user_id'     => $user->id,
                'unit_id'     => $unitId,
                'zone_id'     => $zone->id,
                'assigned_by' => Auth::id(),
            ]);
        });

        try {
            Mail::to(trim($request->email))->send(new ZoneAdminWelcomeMail(
                adminName:    trim($request->name),
                email:        trim($request->email),
                password:     $plainPassword,
                zoneName:     $zone->name,
                meghalaName:  $zone->unit?->name ?? 'Meghala',
                districtName: $zone->unit?->district?->name ?? '',
            ));
            $mailNote = ' Login credentials emailed to ' . trim($request->email) . '.';
        } catch (\Throwable $e) {
            Log::error('ZoneAdmin welcome email failed: ' . $e->getMessage());
            $mailNote = ' (Could not send welcome email; share credentials manually.)';
        }

        return back()->with('success', 'Zone Admin created and assigned to ' . $zone->name . '.' . $mailNote);
    }

    public function updateZoneAdmin(Request $request, ZoneAdmin $zoneAdmin)
    {
        $unitId = $this->myUnitId();
        $this->ensureOwnedZoneAdmin($zoneAdmin, $unitId);

        $request->validate([
            'name'      => 'required|string|max:120',
            'email'     => ['required', 'email', Rule::unique('users', 'email')->ignore($zoneAdmin->user_id)],
            'phone'     => ['required', 'digits:10', Rule::unique('users', 'phone')->ignore($zoneAdmin->user_id)],
            'zone_id'   => 'required|exists:zones,id',
            'is_active' => 'required|boolean',
        ]);

        $zone = Zone::where('id', $request->zone_id)->where('unit_id', $unitId)->first();
        if (!$zone) {
            return back()->withErrors(['zone_id' => 'Selected zone does not belong to your Meghala.']);
        }

        DB::transaction(function () use ($request, $zoneAdmin, $zone) {
            $zoneAdmin->user->update([
                'name'      => trim($request->name),
                'email'     => trim($request->email),
                'phone'     => trim($request->phone),
                'is_active' => (bool) $request->is_active,
            ]);
            $zoneAdmin->update(['zone_id' => $zone->id]);
        });

        return back()->with('success', 'Zone Admin updated successfully.');
    }

    public function resetZoneAdminPassword(Request $request, ZoneAdmin $zoneAdmin)
    {
        $unitId = $this->myUnitId();
        $this->ensureOwnedZoneAdmin($zoneAdmin, $unitId);

        $request->validate(['password' => 'required|string|min:6']);
        $zoneAdmin->user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Zone Admin password reset successfully.');
    }

    public function toggleZoneAdminStatus(ZoneAdmin $zoneAdmin)
    {
        $unitId = $this->myUnitId();
        $this->ensureOwnedZoneAdmin($zoneAdmin, $unitId);

        $zoneAdmin->user->update(['is_active' => !$zoneAdmin->user->is_active]);
        return back()->with('success', 'Zone Admin account status updated.');
    }
}
