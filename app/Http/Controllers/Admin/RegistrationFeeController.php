<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistrationFee;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegistrationFeeController extends Controller
{
    private function resolveContext(Request $request): array
    {
        $name = (string) optional($request->route())->getName();

        if (str_starts_with($name, 'district-admin.')) {
            $user = Auth::guard('district_admin')->user();
            $da = $user?->districtAdmin()->with('district')->first();
            abort_if(!$da, 403, 'District Admin profile not found.');

            return [
                'role'        => 'district_admin',
                'routePrefix' => 'district-admin.',
                'layout'      => 'layouts.district-admin',
                'district_id' => $da->district_id,
                'unit_id'     => null,
                'scope_label' => $da->district->name ?? 'District',
            ];
        }

        if (str_starts_with($name, 'unit-admin.')) {
            $user = Auth::guard('unit_admin')->user();
            $ua = $user?->unitAdmin()->with('unit')->first();
            abort_if(!$ua, 403, 'Meghala Admin profile not found.');

            return [
                'role'        => 'unit_admin',
                'routePrefix' => 'unit-admin.',
                'layout'      => 'unit-admin.layout',
                'district_id' => null,
                'unit_id'     => $ua->unit_id,
                'scope_label' => $ua->unit->name ?? 'Meghala',
            ];
        }

        return [
            'role'        => 'super_admin',
            'routePrefix' => 'admin.',
            'layout'      => 'layouts.admin',
            'district_id' => null,
            'unit_id'     => null,
            'scope_label' => 'All Zones',
        ];
    }

    private function permittedZonesQuery(array $ctx)
    {
        $q = Zone::with('unit.district')->where('is_active', true)->orderBy('name');

        if ($ctx['role'] === 'district_admin') {
            $q->whereHas('unit', fn ($u) => $u->where('district_id', $ctx['district_id']));
        } elseif ($ctx['role'] === 'unit_admin') {
            $q->where('unit_id', $ctx['unit_id']);
        }

        return $q;
    }

    public function index(Request $request)
    {
        $ctx = $this->resolveContext($request);
        $zones = $this->permittedZonesQuery($ctx)->get();
        $zoneIds = $zones->pluck('id');

        $fees = RegistrationFee::with('zone.unit.district')
            ->where(function ($q) use ($ctx, $zoneIds) {
                $q->whereIn('zone_id', $zoneIds);
                if ($ctx['role'] === 'super_admin') {
                    $q->orWhereNull('zone_id');
                }
            })
            ->orderByRaw('zone_id IS NULL DESC')
            ->latest('id')
            ->get();

        return view('fees.registration-fees', compact('ctx', 'zones', 'fees'));
    }

    public function store(Request $request)
    {
        $ctx = $this->resolveContext($request);

        $rules = [
            'zone_id'        => $ctx['role'] === 'super_admin' ? 'nullable|integer|exists:zones,id' : 'required|integer|exists:zones,id',
            'amount'         => 'required|numeric|min:0|max:9999999',
            'partner_amount' => 'required|numeric|min:0|max:9999999',
        ];

        $request->validate($rules);

        $zone = null;
        if ($request->filled('zone_id')) {
            $zone = $this->permittedZonesQuery($ctx)->find($request->zone_id);
            if (!$zone) {
                return back()->withErrors(['zone_id' => 'You are not authorized to configure fees for the selected zone.'])->withInput();
            }
        }

        $name = $zone
            ? $zone->name . ' Registration Fee'
            : 'Default Registration Fee';

        RegistrationFee::updateOrCreate(
            ['zone_id' => $zone?->id],
            [
                'name'           => $name,
                'amount'         => round((float) $request->amount, 2),
                'partner_amount' => round((float) $request->partner_amount, 2),
            ]
        );

        return back()->with('success', 'Registration & partnership fees saved for ' . ($zone ? $zone->name : 'Global Default') . '.');
    }

    public function destroy(Request $request)
    {
        $ctx = $this->resolveContext($request);
        $request->validate(['id' => 'required|integer|exists:registration_fees,id']);

        $zoneIds = $this->permittedZonesQuery($ctx)->pluck('id');

        $fee = RegistrationFee::where('id', $request->id)
            ->where(function ($q) use ($ctx, $zoneIds) {
                $q->whereIn('zone_id', $zoneIds);
                if ($ctx['role'] === 'super_admin') {
                    $q->orWhereNull('zone_id');
                }
            })
            ->firstOrFail();

        $fee->delete();

        return back()->with('success', 'Zone fee configuration deleted.');
    }
}
