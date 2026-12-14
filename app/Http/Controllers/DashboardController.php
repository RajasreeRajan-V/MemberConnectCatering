<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Models\Event;
use App\Models\MemberProfile;
use App\Models\MonthlyFeeDue;
use App\Models\OtherFeePayment;
use App\Models\SchemeFeeDue;
use App\Services\LicenceService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user    = auth()->user();
        $profile = MemberProfile::with(['unit', 'zone', 'district', 'state'])
            ->where('user_id', $user->id)->first();

        if (!$profile) {
            return ApiResponse::error('Profile not found.', 404);
        }

        if ($profile->status === 'ACTIVE'
            && $profile->expiry_date
            && Carbon::parse($profile->expiry_date)->isPast()) {
            $profile->update(['status' => 'EXPIRED']);
        }

        // Pending dues calculation (registration + monthly + other + scheme)
        $regDue = max(0, (float) ($profile->total_registration_fee ?? 0) - (float) ($profile->registration_fee_paid ?? 0));
        if (strtoupper((string) $profile->registration_fee_status) === 'PAID') {
            $regDue = 0;
        }
        $monthlyDue = (float) MonthlyFeeDue::where('member_profile_id', $profile->id)
            ->whereIn('status', ['DUE', 'OVERDUE'])->sum('amount');
        $otherDue = (float) OtherFeePayment::where('member_profile_id', $profile->id)
            ->whereIn('other_fee_payments.status', ['DUE', 'OVERDUE'])
            ->join('other_fees', 'other_fee_payments.other_fee_id', '=', 'other_fees.id')
            ->sum('other_fees.amount');
        $schemeDue = (float) SchemeFeeDue::where('member_profile_id', $profile->id)
            ->whereIn('status', ['DUE', 'OVERDUE'])->sum('amount');

        $pendingDuesAmount = $regDue + $monthlyDue + $otherDue + $schemeDue;

        $licences = app(LicenceService::class)->getLicences($profile);
        $expiringCount = collect($licences)->where('status', 'EXPIRING_SOON')->count();

        $registeredEventIds = \App\Models\EventRegistration::where('user_id', $user->id)
            ->pluck('event_id');

        $events = Event::where('status', 'UPCOMING')
            ->where('event_date', '>=', now()->toDateString())
            ->whereNotIn('id', $registeredEventIds)
            ->orderBy('event_date')
            ->limit(2)
            ->get()
            ->map(function ($event) {
                return [
                    'id'                    => (string) $event->id,
                    'title'                 => $event->title,
                    'event_date'            => Carbon::parse($event->event_date)->format('Y-m-d'),
                    'event_time'            => $event->event_time ? Carbon::parse($event->event_time)->format('h:i A') : '',
                    'location'              => $event->is_online
                        ? ($event->location ? $event->location . ', Online' : 'Online')
                        : ($event->location ?? ''),
                    'total_seats'           => (string) $event->total_seats,
                    'registered_count'      => (string) $event->registered_count,
                    'remaining_seats'       => $event->total_seats == 0
                        ? 'Unlimited'
                        : (string) max(0, $event->total_seats - $event->registered_count),
                    'status'                => $event->status,
                    'image'                 => $event->image ? asset('storage/' . $event->image) : '',
                    'description'           => (string) ($event->description ?? ''),
                    'registration_deadline' => $event->registration_deadline
                        ? $event->registration_deadline->format('d M Y')
                        : '',
                ];
            });

        $visibility = app(\App\Services\ContentVisibility::class);

        $news = $visibility->news($user->id)
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(function ($n) {
                return [
                    'id'           => (string) $n->id,
                    'title'        => $n->title,
                    'content'      => $n->content,
                    'image'        => $n->image ? asset('storage/' . $n->image) : '',
                    'status'       => $n->status,
                    'published_at' => $n->published_at ? $n->published_at->format('d M Y') : '',
                    'created_at'   => $n->created_at ? $n->created_at->toIso8601String() : '',
                ];
            });

        $joinedDate = $profile->joined_date ? Carbon::parse($profile->joined_date)->format('Y-m-d') : '';

        $unreadAnnouncements = $visibility->unreadAnnouncementsCount($user->id);

        return ApiResponse::success([
            'member' => [
                'name'                => $user->name,
                'membership_id'       => (string) ($profile->membership_id ?? ''),
                'status'              => $profile->status,
                'is_active'           => $user->is_active ? '1' : '0',
                'inactive_message'    => (string) ($profile->inactive_message ?? ''),
                'pending_dues_amount' => (string) (int) $pendingDuesAmount,
                'state_name'          => (string) ($profile->state->name ?? ''),
                'district_name'       => (string) ($profile->district->name ?? ''),
                'meghala_name'        => (string) ($profile->unit->name ?? ''),
                'zone_name'           => (string) ($profile->zone->name ?? ''),
                'joined_date'         => $joinedDate,
                'welcome_message'     => [
                    'show'          => $profile->membership_id ? '1' : '0',
                    'title'         => 'Welcome to ' . config('app.name', 'ServeNet') . '!',
                    'name'          => $user->name,
                    'membership_id' => (string) ($profile->membership_id ?? ''),
                    'joined_date'   => $joinedDate,
                ],
            ],
            'expiring_licences_count' => (string) $expiringCount,
            'unread_counts' => [
                'news'          => (string) $visibility->unreadNewsCount($user->id),
                'gallery'       => (string) $visibility->unreadGalleryCount($user->id),
                'announcements' => (string) $unreadAnnouncements,
            ],
            'upcoming_events' => $events,
            'latest_news'     => $news,
        ], 'Dashboard loaded');
    }
}
