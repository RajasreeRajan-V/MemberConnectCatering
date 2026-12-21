<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemberProfile;
use App\Models\District;
use App\Models\Unit;
use App\Models\Zone;
use App\Models\State;
use App\Models\Payment;
use App\Models\FundraisingCampaign;
use App\Models\Committee;
use App\Models\OtherFee;
use App\Models\Scheme;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        // ── Revenue now comes from the Payment model (actual transactions), not plans ──
        $totalRevenue   = Payment::where('status', 'SUCCESS')->sum('amount');
        $memberRevenue  = Payment::where('status', 'SUCCESS')->where('payment_type', 'MEMBERSHIP')->sum('amount');
        $eventRevenue   = Payment::where('status', 'SUCCESS')->where('payment_type', 'EVENT')->sum('amount');
        $renewalRevenue = Payment::where('status', 'SUCCESS')->where('payment_type', 'RENEWAL')->sum('amount');

        return view('admin.reports', [
            // ── location dropdowns ──
                        'fixedState' => State::fixed(),
            'states'     => State::all(),
            'districts'  => State::fixed()
                ? District::where('state_id', State::fixed()->id)->get()
                : District::all(),
            'units'      => State::fixed()
                ? Unit::whereHas('district', fn($d) => $d->where('state_id', State::fixed()->id))->get()
                : Unit::all(),
            'zones'      => Zone::where('is_active', true)->orderBy('name')->get(['id', 'unit_id', 'name']),

            // ── member counts ──
            'totalMembers'    => MemberProfile::count(),
            'activeMembers'   => MemberProfile::where('status', 'ACTIVE')->count(),
            'approvedMembers' => MemberProfile::where('status', 'APPROVED')->count(),
            'pendingMembers'  => MemberProfile::where('status', 'PENDING')->count(),
            'rejectedMembers' => MemberProfile::where('status', 'REJECTED')->count(),
            'lifeMembers'     => MemberProfile::where('membership_type', 'LIFE')->count(),
            'annualMembers'   => MemberProfile::where('membership_type', 'ANNUAL')->count(),

            // ── revenue totals (from actual Payment records) ──
            'totalRevenue'   => $totalRevenue,
            'memberRevenue'  => $memberRevenue,
            'eventRevenue'   => $eventRevenue,
            'renewalRevenue' => $renewalRevenue,

            // ── monthly registrations (last 6 months) ──
            'monthlyData' => MemberProfile::selectRaw('MONTH(created_at) as month, YEAR(created_at) as year, COUNT(*) as count')
                ->where('created_at', '>=', now()->subMonths(6))
                ->groupBy('year', 'month')->orderBy('year')->orderBy('month')->get(),

            // ── monthly revenue (last 6 months, from Payment) ──
            'monthlyRevenue' => Payment::where('status', 'SUCCESS')
                ->selectRaw('MONTH(created_at) as month, YEAR(created_at) as year, SUM(amount) as total')
                ->where('created_at', '>=', now()->subMonths(6))
                ->groupBy('year', 'month')->orderBy('year')->orderBy('month')->get(),

            // ── top units / districts (member counts only, no plan revenue) ──
            'topUnits'     => Unit::withCount('memberProfiles')
                ->orderByDesc('member_profiles_count')->take(5)->get(),
            'topDistricts' => District::withCount('memberProfiles')
                ->orderByDesc('member_profiles_count')->take(5)->get(),

            // ── FUNDRAISING ──
            'fundraisingTotal'     => FundraisingCampaign::count(),
            'fundraisingActive'    => FundraisingCampaign::where('status', 'ACTIVE')->count(),
            'fundraisingCompleted' => FundraisingCampaign::where('status', 'COMPLETED')->count(),
            'fundraisingRaised'    => FundraisingCampaign::sum('raised_amount'),
            'fundraisingTarget'    => FundraisingCampaign::sum('target_amount'),
            'fundraisingCampaigns' => FundraisingCampaign::latest()->take(10)->get(),

            // ── COMMITTEES ──
            'committeeTotal'  => Committee::count(),
            'committeeActive' => Committee::where('is_active', true)->count(),
            'committeeList'   => Committee::withCount('members')->latest()->take(10)->get(),

            // ── OTHER FEES ──
            'otherFeeTotal'     => OtherFee::count(),
            'otherFeeActive'    => OtherFee::where('is_active', true)->count(),
            'otherFeeCollected' => OtherFee::withCount(['payments as paid_count' => fn($q) => $q->where('status', 'PAID')])
                ->get()->sum(fn($f) => $f->paid_count * $f->amount),
            'otherFeeList' => OtherFee::withCount('payments')->latest()->take(10)->get(),

            // ── SCHEMES ──
            'schemeTotal'  => Scheme::count(),
            'schemeActive' => Scheme::where('is_active', true)->count(),
            'schemeDuesPaid' => Scheme::withCount(['dues as paid_dues' => fn($q) => $q->where('status', 'PAID')])
                ->get()->sum('paid_dues'),
            'schemeDuesPending' => Scheme::withCount(['dues as pending_dues' => fn($q) => $q->where('status', '!=', 'PAID')])
                ->get()->sum('pending_dues'),
            'schemeList' => Scheme::withCount(['dues', 'members'])->latest()->take(10)->get(),
        ]);
    }

    private function applyMemberFilters(Request $request)
    {
        $query = MemberProfile::with(['user', 'unit', 'zone', 'district', 'state']);

        if ($request->filled('state_id'))        $query->where('state_id', $request->state_id);
        if ($request->filled('district_id'))     $query->where('district_id', $request->district_id);
        if ($request->filled('unit_id'))         $query->where('unit_id', $request->unit_id);
        if ($request->filled('zone_id'))         $query->where('zone_id', $request->zone_id);
        if ($request->filled('status'))          $query->where('status', $request->status);
        if ($request->filled('membership_type')) $query->where('membership_type', $request->membership_type);
        if ($request->filled('month'))           $query->whereMonth('created_at', $request->month);
        if ($request->filled('year'))            $query->whereYear('created_at', $request->year);
        if ($request->filled('date_from'))       $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))         $query->whereDate('created_at', '<=', $request->date_to);

        // Age filters (pension-related)
        if ($request->filled('age_min')) {
            $maxDob = Carbon::today()->subYears((int) $request->age_min)->toDateString();
            $query->whereNotNull('dob')->whereDate('dob', '<=', $maxDob);
        }
        if ($request->filled('age_max')) {
            $minDob = Carbon::today()->subYears((int) $request->age_max + 1)->addDay()->toDateString();
            $query->whereNotNull('dob')->whereDate('dob', '>=', $minDob);
        }

        // Date of Joining filters
        if ($request->filled('joined_from')) {
            $query->whereNotNull('joined_date')->whereDate('joined_date', '>=', $request->joined_from);
        }
        if ($request->filled('joined_to')) {
            $query->whereNotNull('joined_date')->whereDate('joined_date', '<=', $request->joined_to);
        }

        return $query;
    }

    // ─────────────────────────────────
    // AJAX PREVIEW (member reports only)
    // ─────────────────────────────────
    public function preview(Request $request)
    {
        $members = $this->applyMemberFilters($request)->latest()->get();

        return response()->json([
            'count'   => $members->count(),
            'members' => $members->map(fn($m) => [
                'name'             => $m->user->name ?? '—',
                'email'            => $m->user->email ?? '',
                'phone'            => $m->user->phone ?? '',
                'dob'              => $m->dob ? Carbon::parse($m->dob)->format('d M Y') : '—',
                'age'              => $m->dob ? Carbon::parse($m->dob)->age : null,
                'joined_date'      => $m->joined_date ? Carbon::parse($m->joined_date)->format('d M Y') : '—',
                'years_of_service' => $m->joined_date ? Carbon::parse($m->joined_date)->diffInYears(Carbon::today()) : null,
                'organization'     => $m->organization,
                'unit'             => $m->unit->name ?? '—',
                'zone'             => $m->zone->name ?? '—',
                'district'         => $m->district->name ?? '—',
                'state'            => $m->state->name ?? '—',
                'membership_type'  => $m->membership_type,
                'membership_id'    => $m->membership_id ?? '—',
                'status'           => $m->status,
                'registered_on'    => $m->created_at->format('d M Y'),
                'profile_image'    => $m->photo ? url('/media/' . ltrim($m->photo, '/')) : null,
            ]),
        ]);
    }

    // ─────────────────────────────────
    // CSV DOWNLOAD (member reports only)
    // ─────────────────────────────────
    public function download(Request $request)
    {
        $members  = $this->applyMemberFilters($request)->latest()->get();
        $filename = 'catero_members_report_' . now()->format('d_M_Y') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $showState = !State::fixed(); // hide the State column when Kerala is fixed

        $callback = function () use ($members, $showState) {
            $file = fopen('php://output', 'w');

            $header = [
                'S.No', 'Name', 'Email', 'Phone', 'DOB', 'Age',
                'Organization', 'Membership Type', 'Membership ID',
                'Status', 'Zone', 'Meghala', 'District',
            ];
            if ($showState) $header[] = 'State';
            array_push($header, 'Joined Date', 'Years Since Joining', 'Expiry Date', 'Registered On');
            fputcsv($file, $header);

            foreach ($members as $i => $m) {
                $dobFormatted = $m->dob ? Carbon::parse($m->dob)->format('d M Y') : '—';
                $age = $m->dob ? Carbon::parse($m->dob)->age : '—';
                $joinedFormatted = $m->joined_date ? Carbon::parse($m->joined_date)->format('d M Y') : '—';
                $serviceYears = $m->joined_date ? Carbon::parse($m->joined_date)->diffInYears(Carbon::today()) . ' yrs' : '—';

                $row = [
                    $i + 1,
                    $m->user->name ?? '—',
                    $m->user->email ?? '',
                    $m->user->phone ?? '',
                    $dobFormatted,
                    $age,
                    $m->organization,
                    $m->membership_type,
                    $m->membership_id ?? '—',
                    $m->status,
                    $m->zone->name ?? '—',
                    $m->unit->name ?? '—',
                    $m->district->name ?? '—',
                ];
                if ($showState) $row[] = $m->state->name ?? '—';
                array_push($row, $joinedFormatted, $serviceYears, $m->expiry_date ?? '—', $m->created_at->format('d M Y'));
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}