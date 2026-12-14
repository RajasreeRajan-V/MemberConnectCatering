<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Models\Advertisement;
use Illuminate\Http\Request;

class AdvertisementController extends Controller
{
    public function index(Request $request)
    {
        $limit = min(50, max(1, (int) $request->query('limit', 20)));

        $paginator = Advertisement::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_until')
                  ->orWhereDate('valid_until', '>=', now()->toDateString());
            })
            ->orderByDesc('id')
            ->paginate($limit);

        $items = $paginator->getCollection()->map(function ($ad) {
            $img = (string) ($ad->image ?? '');
            if ($img !== '' && !str_starts_with($img, 'http://') && !str_starts_with($img, 'https://')) {
                $img = asset('storage/' . ltrim($img, '/'));
            }

            return [
                'id'              => (string) $ad->id,
                'title'           => $ad->title,
                'description'     => (string) ($ad->description ?? ''),
                'advertiser_name' => (string) ($ad->advertiser_name ?? ''),
                'image_url'       => $img,
                'redirect_url'    => (string) ($ad->redirect_url ?? ''),
                'valid_until'     => $ad->valid_until ? $ad->valid_until->format('Y-m-d') : '',
            ];
        })->values();

        return ApiResponse::success([
            'current_page' => (string) $paginator->currentPage(),
            'last_page'    => (string) $paginator->lastPage(),
            'items'        => $items,
        ], 'Advertisements fetched');
    }
}
