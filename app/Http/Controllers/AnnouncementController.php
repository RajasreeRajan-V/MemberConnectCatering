<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Models\AnnouncementRead;
use App\Services\ContentVisibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 10)));
        $userId = $request->user()->id;

        $readIds = AnnouncementRead::where('user_id', $userId)
            ->pluck('announcement_id')
            ->flip();

        $paginator = app(ContentVisibility::class)
            ->announcements($userId)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function ($a) use ($readIds) {
            return [
                'id'           => (string) $a->id,
                'title'        => $a->title,
                'description'  => (string) ($a->description ?? ''),
                'published_at' => $a->published_at
                    ? $a->published_at->format('Y-m-d H:i:s')
                    : ($a->created_at ? $a->created_at->format('Y-m-d H:i:s') : ''),
                'is_read'      => $readIds->has($a->id) ? '1' : '0',
                'images'       => $this->formatImages($a->images ?? []),
                'pdfs'         => $this->formatPdfs($a->pdfs ?? []),
                'videos'       => $this->formatVideos($a->videos ?? []),
            ];
        })->values();

        return ApiResponse::success([
            'current_page' => (string) $paginator->currentPage(),
            'last_page'    => (string) $paginator->lastPage(),
            'total'        => (string) $paginator->total(),
            'items'        => $items,
        ], 'Announcements fetched');
    }

    public function markRead(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'announcement_id' => 'required|exists:announcements,id',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422);
        }

        $userId = $request->user()->id;

        AnnouncementRead::firstOrCreate(
            [
                'user_id'         => $userId,
                'announcement_id' => $request->announcement_id,
            ],
            [
                'read_at' => now(),
            ]
        );

        $unreadCount = app(ContentVisibility::class)->unreadAnnouncementsCount($userId);

        return ApiResponse::success([
            'unread_announcements_count' => (string) $unreadCount,
        ], 'Marked as read');
    }

    private function formatImages(array $images): array
    {
        return collect($images)
            ->filter()
            ->map(fn ($img) => $this->toAssetUrl((string) $img))
            ->values()
            ->all();
    }

    private function formatPdfs(array $pdfs): array
    {
        return collect($pdfs)->map(function ($pdf) {
            if (is_string($pdf)) {
                return [
                    'name' => basename($pdf),
                    'url'  => $this->toAssetUrl($pdf),
                ];
            }

            $path = (string) ($pdf['url'] ?? $pdf['path'] ?? '');
            return [
                'name' => (string) ($pdf['name'] ?? basename($path)),
                'url'  => $this->toAssetUrl($path),
            ];
        })->values()->all();
    }

    private function formatVideos(array $videos): array
    {
        return collect($videos)->map(function ($video) {
            if (is_string($video)) {
                return [
                    'title'         => basename($video),
                    'url'           => $this->toAssetUrl($video),
                    'thumbnail_url' => '',
                ];
            }

            $url = (string) ($video['url'] ?? $video['path'] ?? '');
            $thumb = (string) ($video['thumbnail_url'] ?? $video['thumbnail'] ?? '');

            return [
                'title'         => (string) ($video['title'] ?? basename($url)),
                'url'           => $this->toAssetUrl($url),
                'thumbnail_url' => $thumb !== '' ? $this->toAssetUrl($thumb) : '',
            ];
        })->values()->all();
    }

    private function toAssetUrl(string $path): string
    {
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
