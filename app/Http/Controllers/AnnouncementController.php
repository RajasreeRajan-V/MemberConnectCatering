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
            $images = $this->formatImages($a->images ?? []);
            $fallbackThumb = $images[0] ?? '';

            return [
                'id'           => (string) $a->id,
                'title'        => $a->title,
                'description'  => (string) ($a->description ?? ''),
                'published_at' => $a->published_at
                    ? $a->published_at->format('Y-m-d H:i:s')
                    : ($a->created_at ? $a->created_at->format('Y-m-d H:i:s') : ''),
                'is_read'      => $readIds->has($a->id) ? '1' : '0',
                'images'       => $images,
                'pdfs'         => $this->formatPdfs($a->pdfs ?? []),
                'videos'       => $this->formatVideos($a->videos ?? [], $fallbackThumb),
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

    private function formatVideos(array $videos, string $fallbackThumb = ''): array
    {
        return collect($videos)->map(function ($video) use ($fallbackThumb) {
            if (is_string($video)) {
                return [
                    'title'         => basename($video),
                    'url'           => $this->toAssetUrl($video),
                    'thumbnail_url' => $this->youtubeThumbnail($video) ?: $fallbackThumb,
                ];
            }

            $url = (string) ($video['url'] ?? $video['path'] ?? '');
            $thumb = (string) ($video['thumbnail_url'] ?? $video['thumbnail'] ?? '');
            $thumbUrl = $thumb !== ''
                ? $this->toAssetUrl($thumb)
                : ($this->youtubeThumbnail($url) ?: $fallbackThumb);

            return [
                'title'         => (string) ($video['title'] ?? basename($url)),
                'url'           => $this->toAssetUrl($url),
                'thumbnail_url' => $thumbUrl,
            ];
        })->values()->all();
    }

    private function toAssetUrl(string $path): string
    {
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url('/media/' . ltrim($path, '/'));
    }

    private function youtubeThumbnail(string $url): string
    {
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
            return 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
        }

        return '';
    }
}
