<?php

namespace App\Http\Controllers\DistrictAdmin;

use App\Http\Controllers\Controller;
use App\Mail\ZoneAdminWelcomeMail;
use App\Models\DistrictAdmin;
use App\Models\Unit;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZoneAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DistrictZoneController extends Controller
{
    private function myDistrictId(): int
    {
        return (int) DistrictAdmin::where('user_id', Auth::id())->value('district_id');
    }

    private function viewVars(): array
    {
        return [
            'zoneLayout'      => 'layouts.district-admin',
            'zoneRoutePrefix' => 'district-admin.',
        ];
    }

    public function zones(Request $request)
    {
        $districtId = $this->myDistrictId();
        $meghalas = Unit::with('district')->where('district_id', $districtId)->orderBy('name')->get();
        $unitIds = $meghalas->pluck('id');

        $zones = Zone::with(['unit.district', 'activeZoneAdmin.user'])
            ->withCount('members')
            ->whereIn('unit_id', $unitIds)
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->unit_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%' . trim($request->search) . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)->orWhere('code', 'like', $s));
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                if ($request->status === 'active') $q->where('is_active', true);
                if ($request->status === 'inactive') $q->where('is_active', false);
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.zones', array_merge(compact('zones', 'meghalas'), $this->viewVars()));
    }

    public function storeZone(Request $request)
    {
        $districtId = $this->myDistrictId();

        $request->validate([
            'unit_id'     => 'required|exists:units,id',
            'name'        => 'required|string|max:120',
            'code'        => 'nullable|string|max:40',
            'description' => 'nullable|string|max:500',
            'is_active'   => 'nullable|boolean',
        ]);

        $unit = Unit::where('id', $request->unit_id)->where('district_id', $districtId)->first();
        if (!$unit) {
            return back()->withErrors(['unit_id' => 'Selected Meghala does not belong to your district.'])->withInput();
        }

        $dup = Zone::where('unit_id', $unit->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($request->name))])
            ->exists();

        if ($dup) {
            return back()->withErrors(['name' => 'A zone with this name already exists in the selected Meghala.'])->withInput();
        }

        Zone::create([
            'unit_id'     => $unit->id,
            'name'        => trim($request->name),
            'code'        => Zone::generateCode($unit, trim($request->name), $request->code),
            'description' => $request->description,
            'is_active'   => $request->boolean('is_active', true),
            'created_by'  => Auth::id(),
        ]);

        return back()->with('success', 'Zone created successfully.');
    }

    public function updateZone(Request $request, Zone $zone)
    {
        $districtId = $this->myDistrictId();
        if (!$zone->unit || (int) $zone->unit->district_id !== $districtId) {
            abort(403);
        }

        $request->validate([
            'unit_id'     => 'required|exists:units,id',
            'name'        => 'required|string|max:120',
            'code'        => 'nullable|string|max:40',
            'description' => 'nullable|string|max:500',
            'is_active'   => 'required|boolean',
        ]);

        $unit = Unit::where('id', $request->unit_id)->where('district_id', $districtId)->first();
        if (!$unit) {
            return back()->withErrors(['unit_id' => 'Selected Meghala does not belong to your district.']);
        }

        $dup = Zone::where('unit_id', $unit->id)
            ->where('id', '!=', $zone->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($request->name))])
            ->exists();

        if ($dup) {
            return back()->withErrors(['name' => 'Another zone with this name already exists in the selected Meghala.']);
        }

        $zone->update([
            'unit_id'     => $unit->id,
            'name'        => trim($request->name),
            'code'        => $request->code ? trim($request->code) : null,
            'description' => $request->description,
            'is_active'   => (bool) $request->is_active,
        ]);

        return back()->with('success', 'Zone updated successfully.');
    }

    public function toggleZoneStatus(Zone $zone)
    {
        $districtId = $this->myDistrictId();
        if (!$zone->unit || (int) $zone->unit->district_id !== $districtId) {
            abort(403);
        }

        $zone->update(['is_active' => !$zone->is_active]);
        return back()->with('success', 'Zone status updated.');
    }

    public function zoneAdmins(Request $request)
    {
        $districtId = $this->myDistrictId();
        $meghalas = Unit::with('district')->where('district_id', $districtId)->orderBy('name')->get();
        $unitIds = $meghalas->pluck('id');
        $zones = Zone::with('unit')->whereIn('unit_id', $unitIds)->orderBy('name')->get();

        $zoneAdmins = ZoneAdmin::with(['user', 'zone', 'unit.district'])
            ->whereIn('unit_id', $unitIds)
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->unit_id))
            ->when($request->filled('zone_id'), fn ($q) => $q->where('zone_id', $request->zone_id))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.zone-admins', array_merge(compact('zoneAdmins', 'meghalas', 'zones'), $this->viewVars()));
    }

    public function storeZoneAdmin(Request $request)
    {
        $districtId = $this->myDistrictId();

        $request->validate([
            'name'      => 'required|string|max:120',
            'email'     => 'required|email|unique:users,email',
            'phone'     => 'required|digits:10|unique:users,phone',
            'zone_id'   => 'required|exists:zones,id',
            'is_active' => 'nullable|boolean',
        ]);

        $zone = Zone::with('unit.district')->findOrFail($request->zone_id);
        if (!$zone->unit || (int) $zone->unit->district_id !== $districtId) {
            return back()->withErrors(['zone_id' => 'Selected zone does not belong to your district.'])->withInput();
        }

        $plainPassword = trim($request->phone);

        DB::transaction(function () use ($request, $zone, $plainPassword) {
            $user = User::create([
                'name'      => trim($request->name),
                'email'     => trim($request->email),
                'phone'     => $plainPassword,
                'password'  => Hash::make($plainPassword),
                'role'      => 'zone_admin',
                'is_active' => $request->boolean('is_active', true),
            ]);

            ZoneAdmin::create([
                'user_id'     => $user->id,
                'unit_id'     => $zone->unit_id,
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

    public function resetZoneAdminPassword(Request $request, ZoneAdmin $zoneAdmin)
    {
        $districtId = $this->myDistrictId();
        if (!$zoneAdmin->unit || (int) $zoneAdmin->unit->district_id !== $districtId) {
            abort(403);
        }

        $request->validate(['password' => 'required|string|min:6']);
        $zoneAdmin->user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Zone Admin password reset successfully.');
    }

    public function toggleZoneAdminStatus(ZoneAdmin $zoneAdmin)
    {
        $districtId = $this->myDistrictId();
        if (!$zoneAdmin->unit || (int) $zoneAdmin->unit->district_id !== $districtId) {
            abort(403);
        }

        $zoneAdmin->user->update(['is_active' => !$zoneAdmin->user->is_active]);
        return back()->with('success', 'Zone Admin status updated.');
    }
}
