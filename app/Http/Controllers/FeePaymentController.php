<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Models\DistrictAdmin;
use App\Models\UnitAdmin;
use App\Models\MemberProfile;
use App\Models\MonthlyFeeDue;
use App\Models\OtherFee;
use App\Models\OtherFeePayment;
use App\Models\PaymentTransaction;
use App\Models\FundraisingCampaign;
use App\Models\FundraisingDonation;
use App\Models\Scheme;
use App\Models\SchemeFeeDue;
use App\Models\MonthlyFeeSetting;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FeePaymentController extends Controller
{
    private function profileOrFail()
    {
        $profile = MemberProfile::where('user_id', auth()->id())->first();
        if (!$profile) abort(response()->json([
            'status' => '0', 'status_code' => '404',
            'message' => 'Member profile not found.', 'data' => (object)[],
        ], 404));
        return $profile;
    }

    // ─────────────────────────────────
    // HELPER: is this a "duplicate row" database error?
    // Happens when two parallel requests try to insert the same row.
    // ─────────────────────────────────
    private function isDuplicateError(QueryException $e): bool
    {
        return ($e->errorInfo[1] ?? null) == 1062 || $e->getCode() == '23000';
    }

    // ─────────────────────────────────
    // HELPER: scope for items this member may see
    // = global (super admin) + own district admin + own unit admin
    // Use on any query that has a `created_by` column:
    //   ->where($this->creatorScope($profile))
    // ─────────────────────────────────
    private function creatorScope(MemberProfile $profile): \Closure
    {
        // Every district/unit admin in the system (their items are NOT global)
        $scopedAdminIds = DistrictAdmin::pluck('user_id')
            ->merge(UnitAdmin::pluck('user_id'))
            ->unique()->values()->all();

        // Only this member's own district admin / unit admin
        $myDistrictAdminIds = DistrictAdmin::where('district_id', $profile->district_id)->pluck('user_id')->all();
        $myUnitAdminIds     = UnitAdmin::where('unit_id', $profile->unit_id)->pluck('user_id')->all();

        return function ($q) use ($scopedAdminIds, $myDistrictAdminIds, $myUnitAdminIds) {
            $q->whereNotIn('created_by', $scopedAdminIds)      // global (super admin)
              ->orWhereIn('created_by', $myDistrictAdminIds)   // own district admin
              ->orWhereIn('created_by', $myUnitAdminIds);      // own unit admin
        };
    }

    // ─────────────────────────────────
    // SYNC: monthly due (current month) + flip stale DUE -> OVERDUE
    // ─────────────────────────────────
    private function syncMonthlyDue(MemberProfile $profile): MonthlyFeeDue
    {
        $monthYear = Carbon::now()->format('Y-m');

        $due = MonthlyFeeDue::where('member_profile_id', $profile->id)
            ->where('month_year', $monthYear)
            ->first();

        if (!$due) {
            $setting = MonthlyFeeSetting::current();

            try {
                $due = MonthlyFeeDue::create([
                    'member_profile_id' => $profile->id,
                    'amount'            => $setting->amount,
                    'due_date'          => Carbon::now()->startOfMonth()->addDays($setting->due_day - 1),
                    'status'            => 'DUE',
                    'month_year'        => $monthYear,
                ]);
            } catch (QueryException $e) {
                if (!$this->isDuplicateError($e)) throw $e;

                // A parallel request already created it — just load that one
                $due = MonthlyFeeDue::where('member_profile_id', $profile->id)
                    ->where('month_year', $monthYear)
                    ->first();
            }
        }

        if ($due->status === 'DUE' && Carbon::parse($due->due_date)->isPast()) {
            $due->update(['status' => 'OVERDUE']);
        }

        return $due;
    }

    // ─────────────────────────────────
    // SYNC: other fees (only fees this member may see)
    // ─────────────────────────────────
    private function syncOtherFees(MemberProfile $profile): void
    {
        $existingFeeIds = OtherFeePayment::where('member_profile_id', $profile->id)->pluck('other_fee_id');

        OtherFee::where('is_active', true)
            ->where($this->creatorScope($profile))
            ->whereNotIn('id', $existingFeeIds)
            ->get()
            ->each(function ($fee) use ($profile) {
                try {
                    OtherFeePayment::firstOrCreate(
                        ['other_fee_id' => $fee->id, 'member_profile_id' => $profile->id],
                        ['status' => 'DUE']
                    );
                } catch (QueryException $e) {
                    // A parallel request already created this row — safe to ignore
                    if (!$this->isDuplicateError($e)) throw $e;
                }
            });

        OtherFeePayment::where('member_profile_id', $profile->id)
            ->where('status', 'DUE')
            ->whereHas('otherFee', fn ($q) => $q->whereDate('due_date', '<', Carbon::today()))
            ->update(['status' => 'OVERDUE']);
    }

    // ─────────────────────────────────
    // SYNC: scheme dues (current month) + flip stale DUE -> OVERDUE
    // ─────────────────────────────────
    private function syncSchemeFees(MemberProfile $profile): void
    {
        $monthYear = Carbon::now()->format('Y-m');
        $today     = Carbon::today();

        Scheme::where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->whereHas('members', fn ($q) => $q->where('member_profiles.id', $profile->id))
            ->get()
            ->each(function ($scheme) use ($profile, $monthYear) {
                $exists = SchemeFeeDue::where('scheme_id', $scheme->id)
                    ->where('member_profile_id', $profile->id)
                    ->where('month_year', $monthYear)
                    ->exists();

                if ($exists) return;

                try {
                    SchemeFeeDue::create([
                        'scheme_id'         => $scheme->id,
                        'member_profile_id' => $profile->id,
                        'amount'            => $scheme->amount,
                        'due_date'          => Carbon::now()->startOfMonth()->addDays(9),
                        'status'            => 'DUE',
                        'month_year'        => $monthYear,
                    ]);
                } catch (QueryException $e) {
                    // A parallel request already created this row — safe to ignore
                    if (!$this->isDuplicateError($e)) throw $e;
                }
            });

        SchemeFeeDue::where('member_profile_id', $profile->id)
            ->where('status', 'DUE')
            ->whereDate('due_date', '<', Carbon::today())
            ->update(['status' => 'OVERDUE']);
    }

    // ─────────────────────────────────
    // GET /api/payments/overview
    // ─────────────────────────────────
    public function overview()
    {
        $profile = $this->profileOrFail();
        $this->syncOtherFees($profile);
        $this->syncSchemeFees($profile);
        $monthlyDue = $this->syncMonthlyDue($profile);
        $feeSetting = MonthlyFeeSetting::current();
        $scope      = $this->creatorScope($profile);

        $totalPaid = PaymentTransaction::where('user_id', auth()->id())
            ->where('status', 'SUCCESS')->sum('amount');

        $pendingMonthly = MonthlyFeeDue::where('member_profile_id', $profile->id)
            ->whereIn('status', ['DUE', 'OVERDUE'])->sum('amount');

        // Only fees this member is allowed to see (also skips deleted fees)
        $pendingOtherPayments = OtherFeePayment::with('otherFee')
            ->where('member_profile_id', $profile->id)
            ->whereIn('status', ['DUE', 'OVERDUE'])
            ->whereHas('otherFee', fn ($q) => $q->where($scope))
            ->get();

        $pendingOther = $pendingOtherPayments->sum(fn ($p) => (float) $p->otherFee->amount);

        $pendingSchemeDues = SchemeFeeDue::where('member_profile_id', $profile->id)
            ->whereIn('status', ['DUE', 'OVERDUE'])
            ->whereHas('scheme')                       // skip dues of deleted schemes
            ->get();

        $pendingScheme = $pendingSchemeDues->sum(fn ($d) => (float) $d->amount);

        $regTotal = (float) ($profile->total_registration_fee ?? 0);
        $regPaid  = (float) ($profile->registration_fee_paid ?? 0);
        $regDue   = strtoupper((string) $profile->registration_fee_status) === 'PAID'
            ? 0.0
            : max(0.0, $regTotal - $regPaid);

        $pendingTotal = $pendingMonthly + $pendingOther + $pendingScheme + $regDue;

        $dueItemsCount = MonthlyFeeDue::where('member_profile_id', $profile->id)
                ->whereIn('status', ['DUE', 'OVERDUE'])->count()
            + $pendingOtherPayments->count()
            + $pendingSchemeDues->count()
            + ($regDue > 0 ? 1 : 0);

        $regFeeConfig = \App\Models\RegistrationFee::forZone($profile->zone_id);
        $partnerCount = $profile->partners()->count();
        $partnerFeeEach = $regFeeConfig ? (float) ($regFeeConfig->partner_amount ?? 0) : 0.0;

        return ApiResponse::success([
            'summary' => [
                'total_paid'      => (string) (int) $totalPaid,
                'pending_dues'    => (string) (int) $pendingTotal,
                'due_items_count' => (string) $dueItemsCount,
            ],
            'monthly_fee' => [
                'id'       => 'mf_' . $monthlyDue->due_date->format('Y_m'),
                'amount'   => (string) (int) $monthlyDue->amount,
                'due_date' => $monthlyDue->due_date->format('Y-m-d'),
                'status'   => $monthlyDue->status === 'PAID' ? 'PAID' : 'PENDING',
            ],
            'registration_fee' => [
                'id'               => 'reg_fee_' . $profile->id,
                'member_fee'       => (string) (int) ($profile->member_fee ?? $regFeeConfig?->amount ?? 0),
                'partner_count'    => (string) $partnerCount,
                'partner_fee_each' => (string) (int) $partnerFeeEach,
                'total_amount'     => (string) (int) $regTotal,
                'paid_amount'      => (string) (int) $regPaid,
                'due_amount'       => (string) (int) $regDue,
                'status'           => (string) ($profile->registration_fee_status ?? 'PENDING'),
                'paid_date'        => $profile->registration_fee_paid_date
                    ? $profile->registration_fee_paid_date->format('Y-m-d')
                    : '',
            ],
        ], 'Payments overview fetched');
    }

    // ─────────────────────────────────
    // GET /api/fees/other?page=1&limit=20
    // ─────────────────────────────────
    public function otherFees(Request $request)
    {
        $profile = $this->profileOrFail();
        $this->syncOtherFees($profile);
        $scope = $this->creatorScope($profile);

        $perPage = max(1, (int) $request->query('limit', 20));
        $page    = max(1, (int) $request->query('page', 1));

        $payments = OtherFeePayment::with('otherFee')
            ->where('member_profile_id', $profile->id)
            ->whereHas('otherFee', fn ($q) => $q->where($scope))
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        $items = $payments->getCollection()
            ->filter(fn ($p) => $p->otherFee)           // extra safety: never read title on null
            ->map(fn ($p) => [
                'id'        => 'of' . $p->other_fee_id,
                'title'     => $p->otherFee->title,
                'amount'    => (string) $p->otherFee->amount,
                'due_date'  => $p->otherFee->due_date?->format('Y-m-d'),
                'status'    => $p->status,
                'paid_date' => $p->paid_date?->format('Y-m-d'),
            ])
            ->values();

        return ApiResponse::success(['items' => $items], 'Other fees fetched successfully.');
    }

    // ─────────────────────────────────
    // GET /api/fees/scheme?page=1&limit=20
    // ─────────────────────────────────
    public function schemeFees(Request $request)
    {
        $profile = $this->profileOrFail();
        $this->syncSchemeFees($profile);

        $perPage = max(1, (int) $request->query('limit', 20));
        $page    = max(1, (int) $request->query('page', 1));

        $dues = SchemeFeeDue::with('scheme')
            ->where('member_profile_id', $profile->id)
            ->whereHas('scheme')                        // skip dues of deleted schemes
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        $items = $dues->getCollection()
            ->filter(fn ($d) => $d->scheme)
            ->map(fn ($d) => [
                'id'        => 'si' . $d->id,
                'title'     => $d->scheme->title . ' · ' . Carbon::parse($d->due_date)->format('M Y'),
                'amount'    => (string) $d->amount,
                'due_date'  => $d->due_date->format('Y-m-d'),
                'status'    => $d->status,
                'paid_date' => $d->paid_date?->format('Y-m-d'),
            ])
            ->values();

        return ApiResponse::success(['items' => $items], 'Scheme fees fetched successfully.');
    }

    // ─────────────────────────────────
    // GET /api/dues
    // ─────────────────────────────────
    public function dues()
    {
        $profile = $this->profileOrFail();
        $this->syncOtherFees($profile);
        $this->syncSchemeFees($profile);
        $this->syncMonthlyDue($profile);
        $feeSetting = MonthlyFeeSetting::current();
        $scope      = $this->creatorScope($profile);

        $regTotal = (float) ($profile->total_registration_fee ?? 0);
        $regPaid  = (float) ($profile->registration_fee_paid ?? 0);
        $regDue   = strtoupper((string) $profile->registration_fee_status) === 'PAID'
            ? 0.0
            : max(0.0, $regTotal - $regPaid);

        $regItems = collect();
        if ($regDue > 0) {
            $regItems->push([
                'type'     => 'registration',
                'id'       => 'reg_fee_' . $profile->id,
                'title'    => 'Member & Partner Registration Fee',
                'amount'   => (string) (int) $regDue,
                'due_date' => $profile->created_at ? $profile->created_at->copy()->addDays(15)->format('Y-m-d') : Carbon::today()->addDays(7)->format('Y-m-d'),
            ]);
        }

        $monthlyItems = MonthlyFeeDue::where('member_profile_id', $profile->id)
            ->whereIn('status', ['DUE', 'OVERDUE'])
            ->get()
            ->map(fn ($d) => [
                'type'     => 'monthly',
                'id'       => 'mf_' . $d->due_date->format('Y_m'),
                'title'    => 'Monthly Membership Fee - ' . $d->due_date->format('M Y'),
                'amount'   => (string) (int) $d->amount,
                'due_date' => $d->due_date->format('Y-m-d'),
            ]);

        $otherItems = OtherFeePayment::with('otherFee')
            ->where('member_profile_id', $profile->id)
            ->whereIn('status', ['DUE', 'OVERDUE'])
            ->whereHas('otherFee', fn ($q) => $q->where($scope))
            ->get()
            ->filter(fn ($p) => $p->otherFee)
            ->map(fn ($p) => [
                'type'     => 'other',
                'id'       => 'of' . $p->other_fee_id,
                'title'    => $p->otherFee->title,
                'amount'   => (string) $p->otherFee->amount,
                'due_date' => $p->otherFee->due_date?->format('Y-m-d'),
            ]);

        $schemeItems = SchemeFeeDue::with('scheme')
            ->where('member_profile_id', $profile->id)
            ->whereIn('status', ['DUE', 'OVERDUE'])
            ->whereHas('scheme')
            ->get()
            ->filter(fn ($d) => $d->scheme)
            ->map(fn ($d) => [
                'type'     => 'scheme',
                'id'       => 'si' . $d->id,
                'title'    => $d->scheme->title . ' · ' . Carbon::parse($d->due_date)->format('M Y'),
                'amount'   => (string) $d->amount,
                'due_date' => $d->due_date->format('Y-m-d'),
            ]);

        $items    = $regItems->concat($monthlyItems)->concat($otherItems)->concat($schemeItems)->values();
        $totalDue = $items->sum(fn ($i) => (float) $i['amount']);

        return ApiResponse::success([
            'total_due' => (string) (int) $totalDue,
            'items'     => $items,
        ], 'Dues fetched');
    }

    // ─────────────────────────────────
    // POST /api/payments/confirm
    // ─────────────────────────────────
    public function confirm(Request $request)
    {
        $request->validate([
            'type'                   => 'required|in:1,2,3,4,5',
            'reference_id'           => 'required|string',
            'amount'                 => 'required|numeric|min:1',
            'payment_method'         => 'required|string',
            'gateway_transaction_id' => 'required|string',
        ]);

        $profile = $this->profileOrFail();
        $type    = (int) $request->type;

        // Idempotent guard: prevent duplicate payment processing by gateway_transaction_id
        $existingTx = PaymentTransaction::where('gateway_transaction_id', $request->gateway_transaction_id)->first();
        if ($existingTx) {
            return ApiResponse::success([
                'transaction_id' => 'TXN-' . $existingTx->paid_date->format('Y') . '-' . str_pad((string) $existingTx->id, 4, '0', STR_PAD_LEFT),
                'type'           => (string) $existingTx->type,
                'reference_id'   => $existingTx->reference_id,
                'title'          => $existingTx->title,
                'amount'         => (string) (int) $existingTx->amount,
                'method'         => $existingTx->method,
                'date'           => $existingTx->paid_date->format('Y-m-d'),
                'paid_date'      => $existingTx->paid_date->format('Y-m-d'),
                'status'         => 'PAID',
            ], 'Payment already confirmed');
        }

        return match ($type) {
            1 => $this->confirmMonthly($request, $profile),
            2 => $this->confirmOther($request, $profile),
            3 => $this->confirmFundraising($request, $profile),
            4 => $this->confirmScheme($request, $profile),
            5 => $this->confirmRegistration($request, $profile),
        };
    }

    private function confirmRegistration(Request $request, MemberProfile $profile)
    {
        $expectedRef = 'reg_fee_' . $profile->id;
        if ($request->reference_id !== $expectedRef) {
            return ApiResponse::error('Invalid registration fee reference for this member.', 403);
        }

        $total = (float) ($profile->total_registration_fee ?? 0);
        $paid  = (float) ($profile->registration_fee_paid ?? 0);
        $due   = max(0.0, $total - $paid);

        if ($due <= 0 || strtoupper((string) $profile->registration_fee_status) === 'PAID') {
            return ApiResponse::error('Registration fee is already fully paid.', 400);
        }

        $amount = round((float) $request->amount, 2);
        if ($amount > $due) {
            return ApiResponse::error("Amount exceeds remaining registration due (₹{$due}).", 422);
        }

        return DB::transaction(function () use ($request, $profile, $total, $paid, $amount) {
            $newPaid   = round($paid + $amount, 2);
            $newStatus = $newPaid >= $total ? 'PAID' : 'PARTIAL';
            $today     = Carbon::today();

            $profile->update([
                'registration_fee_paid'      => $newPaid,
                'registration_fee_status'    => $newStatus,
                'registration_fee_paid_date' => $today,
            ]);

            $title = 'Member & Partner Registration Fee';

            $tx = PaymentTransaction::create([
                'user_id'                => auth()->id(),
                'type'                   => 5,
                'reference_id'           => 'reg_fee_' . $profile->id,
                'title'                  => $title,
                'amount'                 => $amount,
                'method'                 => $request->payment_method,
                'gateway_transaction_id' => $request->gateway_transaction_id,
                'status'                 => 'SUCCESS',
                'paid_date'              => $today,
            ]);

            $txnCode = 'TXN-' . $today->format('Y') . '-' . str_pad((string) $tx->id, 4, '0', STR_PAD_LEFT);

            return ApiResponse::success([
                'transaction_id' => $txnCode,
                'type'           => '5',
                'reference_id'   => $tx->reference_id,
                'title'          => $tx->title,
                'amount'         => (string) (int) $tx->amount,
                'method'         => $tx->method,
                'date'           => $tx->paid_date->format('Y-m-d'),
                'paid_date'      => $today->format('Y-m-d'),
                'status'         => $newStatus,
            ], 'Payment confirmed');
        });
    }

    private function confirmMonthly(Request $request, MemberProfile $profile)
    {
        $ref = $request->reference_id;
        if (preg_match('/^mf_(\d{4})_(\d{2})$/', $ref, $m)) {
            $due = MonthlyFeeDue::where('member_profile_id', $profile->id)
                ->where('month_year', $m[1] . '-' . $m[2])
                ->firstOrFail();
        } else {
            $id  = (int) substr($ref, 2); // strip "mf"
            $due = MonthlyFeeDue::where('id', $id)
                ->where('member_profile_id', $profile->id)->firstOrFail();
        }

        if ($due->status === 'PAID') {
            return ApiResponse::error('This due has already been paid.', 400);
        }

        $due->update(['status' => 'PAID', 'paid_date' => Carbon::today()]);

        $title = MonthlyFeeSetting::current()->title . ' · ' . Carbon::parse($due->due_date)->format('M Y');

        $tx = PaymentTransaction::create([
            'user_id'                => auth()->id(),
            'type'                   => 1,
            'reference_id'           => 'mf' . $due->id,
            'title'                  => $title,
            'amount'                 => $due->amount,
            'method'                 => $request->payment_method,
            'gateway_transaction_id' => $request->gateway_transaction_id,
            'status'                 => 'SUCCESS',
            'paid_date'              => Carbon::today(),
        ]);

        return ApiResponse::success([
            'transaction_id' => 'txn_' . $tx->id,
            'type'           => '1',
            'reference_id'   => $tx->reference_id,
            'title'          => $tx->title,
            'amount'         => (string) $tx->amount,
            'method'         => $tx->method,
            'date'           => $tx->paid_date->format('Y-m-d'),
            'paid_date'      => $due->paid_date->format('Y-m-d'),
            'status'         => $due->status,
        ], 'Payment confirmed successfully.');
    }

    private function confirmOther(Request $request, MemberProfile $profile)
    {
        $id    = (int) substr($request->reference_id, 2); // strip "of"
        $scope = $this->creatorScope($profile);

        $payment = OtherFeePayment::with('otherFee')
            ->where('other_fee_id', $id)
            ->where('member_profile_id', $profile->id)
            ->whereHas('otherFee', fn ($q) => $q->where($scope))   // can't pay a fee you shouldn't see
            ->firstOrFail();

        if ($payment->status === 'PAID') {
            return ApiResponse::error('This fee has already been paid.', 400);
        }

        $payment->update(['status' => 'PAID', 'paid_date' => Carbon::today()]);

        $tx = PaymentTransaction::create([
            'user_id'                => auth()->id(),
            'type'                   => 2,
            'reference_id'           => 'of' . $payment->other_fee_id,
            'title'                  => $payment->otherFee->title,
            'amount'                 => $payment->otherFee->amount,
            'method'                 => $request->payment_method,
            'gateway_transaction_id' => $request->gateway_transaction_id,
            'status'                 => 'SUCCESS',
            'paid_date'              => Carbon::today(),
        ]);

        return ApiResponse::success([
            'transaction_id' => 'txn_' . $tx->id,
            'type'           => '2',
            'reference_id'   => $tx->reference_id,
            'title'          => $tx->title,
            'amount'         => (string) $tx->amount,
            'method'         => $tx->method,
            'date'           => $tx->paid_date->format('Y-m-d'),
            'paid_date'      => $payment->paid_date->format('Y-m-d'),
            'status'         => $payment->status,
        ], 'Payment confirmed successfully.');
    }

    private function confirmFundraising(Request $request, MemberProfile $profile)
    {
        $id    = (int) substr($request->reference_id, 1); // strip "c"
        $scope = $this->creatorScope($profile);

        // Can't donate to another district's / unit's campaign
        $campaign = FundraisingCampaign::where('id', $id)
            ->where($scope)
            ->firstOrFail();

        FundraisingDonation::create([
            'campaign_id'            => $campaign->id,
            'user_id'                => auth()->id(),
            'amount'                 => $request->amount,
            'status'                 => 'SUCCESS',
            'payment_method'         => $request->payment_method,
            'gateway_transaction_id' => $request->gateway_transaction_id,
        ]);

        $campaign->raised_amount += $request->amount;
        $campaign->save(); // triggers the saving() event, auto-sets status

        $tx = PaymentTransaction::create([
            'user_id'                => auth()->id(),
            'type'                   => 3,
            'reference_id'           => 'c' . $campaign->id,
            'title'                  => $campaign->title,
            'amount'                 => $request->amount,
            'method'                 => $request->payment_method,
            'gateway_transaction_id' => $request->gateway_transaction_id,
            'status'                 => 'SUCCESS',
            'paid_date'              => Carbon::today(),
        ]);

        return ApiResponse::success([
            'transaction_id'        => 'txn_' . $tx->id,
            'type'                  => '3',
            'reference_id'          => $tx->reference_id,
            'title'                 => $tx->title,
            'amount'                => (string) $tx->amount,
            'method'                => $tx->method,
            'date'                  => $tx->paid_date->format('Y-m-d'),
            'campaign_raised_total' => (string) $campaign->fresh()->raised_amount,
        ], 'Payment confirmed successfully.');
    }

    private function confirmScheme(Request $request, MemberProfile $profile)
    {
        $id  = (int) substr($request->reference_id, 2); // strip "si"
        $due = SchemeFeeDue::with('scheme')
            ->where('id', $id)
            ->where('member_profile_id', $profile->id)
            ->whereHas('scheme')
            ->firstOrFail();

        if ($due->status === 'PAID') {
            return ApiResponse::error('This due has already been paid.', 400);
        }

        $due->update(['status' => 'PAID', 'paid_date' => Carbon::today()]);

        $tx = PaymentTransaction::create([
            'user_id'                => auth()->id(),
            'type'                   => 4,
            'reference_id'           => 'si' . $due->id,
            'title'                  => $due->scheme->title . ' · ' . Carbon::parse($due->due_date)->format('M Y'),
            'amount'                 => $due->amount,
            'method'                 => $request->payment_method,
            'gateway_transaction_id' => $request->gateway_transaction_id,
            'status'                 => 'SUCCESS',
            'paid_date'              => Carbon::today(),
        ]);

        return ApiResponse::success([
            'transaction_id' => 'txn_' . $tx->id,
            'type'           => '4',
            'reference_id'   => $tx->reference_id,
            'title'          => $tx->title,
            'amount'         => (string) $tx->amount,
            'method'         => $tx->method,
            'date'           => $tx->paid_date->format('Y-m-d'),
            'paid_date'      => $due->paid_date->format('Y-m-d'),
            'status'         => $due->status,
        ], 'Payment confirmed successfully.');
    }

    // ─────────────────────────────────
    // POST /api/payments/history?page=1&limit=20
    // body: { "type": 1 }   // 1=all, 2=monthly, 3=other, 4=fundraising, 5=scheme
    // ─────────────────────────────────
    public function history(Request $request)
    {
        $request->validate([
            'type' => 'nullable|integer|in:1,2,3,4,5',
        ]);

        $filter  = (int) $request->input('type', 1);
        $perPage = max(1, (int) $request->query('limit', 20));
        $page    = max(1, (int) $request->query('page', 1));

        $query = PaymentTransaction::where('user_id', auth()->id())
            ->where('status', 'SUCCESS')
            ->latest();

        if ($filter !== 1) {
            $query->where('type', $filter);
        }

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        $items = $paginated->getCollection()->map(fn ($tx) => [
            'id'     => 'TXN-' . $tx->paid_date->format('Y') . '-' . str_pad((string) $tx->id, 4, '0', STR_PAD_LEFT),
            'title'  => $tx->title,
            'type'   => (string) $tx->type,
            'method' => $tx->method,
            'date'   => $tx->paid_date->format('Y-m-d'),
            'amount' => (string) (int) $tx->amount,
        ]);

        return ApiResponse::success([
            'page'        => (string) $paginated->currentPage(),
            'total_pages' => (string) $paginated->lastPage(),
            'items'       => $items,
        ], 'Payment history fetched');
    }
}