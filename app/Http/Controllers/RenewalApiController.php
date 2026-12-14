<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Services\LicenceService;
use Illuminate\Http\Request;

class RenewalApiController extends Controller
{
    // GET /api/renewals/status
    public function status(Request $request)
    {
        $user = auth()->user();
        $memberProfile = $user->memberProfile;

        if (!$memberProfile) {
            return ApiResponse::error('Member profile not found.', 404);
        }

        $licenceService = app(LicenceService::class);
        $items = $licenceService->getLicences($memberProfile);
        $summary = $licenceService->getSummary($items);

        return ApiResponse::success([
            'summary' => $summary,
            'items'   => $items,
        ], 'Licence status fetched');
    }
}
