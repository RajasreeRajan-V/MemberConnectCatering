<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\District;
use App\Models\Unit;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AnnouncementManagementController extends Controller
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
                'user'        => $user,
                'district_id' => $da->district_id,
                'unit_id'     => null,
                'zone_id'     => null,
                'scope_label' => $da->district->name ?? 'District',
            ];
        }

        if (str_starts_with($name, 'unit-admin.')) {
            $user = Auth::guard('unit_admin')->user();
            $ua = $user?->unitAdmin()->with('unit.district')->first();
            abort_if(!$ua, 403, 'Meghala Admin profile not found.');

            return [
                'role'        => 'unit_admin',
                'routePrefix' => 'unit-admin.',
                'layout'      => 'unit-admin.layout',
                'user'        => $user,
                'district_id' => $ua->unit->district_id ?? null,
                'unit_id'     => $ua->unit_id,
                'zone_id'     => null,
                'scope_label' => $ua->unit->name ?? 'Meghala',
            ];
        }

        if (str_starts_with($name, 'zone-admin.')) {
            $user = Auth::guard('zone_admin')->user();
            $za = $user?->zoneAdmin()->with('zone.unit.district')->first();
            abort_if(!$za || !$za->zone, 403, 'Zone Admin profile not found.');

            return [
                'role'        => 'zone_admin',
                'routePrefix' => 'zone-admin.',
                'layout'      => 'zone-admin.layout',
                'user'        => $user,
                'district_id' => $za->zone->unit->district_id ?? null,
                'unit_id'     => $za->zone->unit_id ?? null,
                'zone_id'     => $za->zone_id,
                'scope_label' => $za->zone->name ?? 'Zone',
            ];
        }

        return [
            'role'        => 'super_admin',
            'routePrefix' => 'admin.',
            'layout'      => 'layouts.admin',
            'user'        => Auth::guard('super_admin')->user() ?? Auth::user(),
            'district_id' => null,
            'unit_id'     => null,
            'zone_id'     => null,
            'scope_label' => 'All Association',
        ];
    }

    private function scopedQuery(array $ctx)
    {
        $q = Announcement::with(['district', 'unit', 'zone', 'createdBy']);

        return match ($ctx['role']) {
            'district_admin' => $q->where(function ($sub) use ($ctx) {
                $unitIds = Unit::where('district_id', $ctx['district_id'])->pluck('id');
                $zoneIds = Zone::whereIn('unit_id', $unitIds)->pluck('id');
                $sub->where('district_id', $ctx['district_id'])
                    ->orWhereIn('unit_id', $unitIds)
                    ->orWhereIn('zone_id', $zoneIds);
            }),
            'unit_admin' => $q->where(function ($sub) use ($ctx) {
                $zoneIds = Zone::where('unit_id', $ctx['unit_id'])->pluck('id');
                $sub->where('unit_id', $ctx['unit_id'])
                    ->orWhereIn('zone_id', $zoneIds);
            }),
            'zone_admin' => $q->where('zone_id', $ctx['zone_id']),
            default      => $q,
        };
    }

    public function index(Request $request)
    {
        $ctx = $this->resolveContext($request);
        $announcements = $this->scopedQuery($ctx)->latest('id')->paginate(15);

        $districts = match ($ctx['role']) {
            'super_admin' => District::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            default       => District::where('id', $ctx['district_id'])->get(['id', 'name']),
        };

        $meghalas = match ($ctx['role']) {
            'super_admin'    => Unit::where('is_active', true)->orderBy('name')->get(['id', 'district_id', 'name']),
            'district_admin' => Unit::where('district_id', $ctx['district_id'])->where('is_active', true)->orderBy('name')->get(['id', 'district_id', 'name']),
            default          => Unit::where('id', $ctx['unit_id'])->get(['id', 'district_id', 'name']),
        };

        $zones = match ($ctx['role']) {
            'super_admin'    => Zone::where('is_active', true)->orderBy('name')->get(['id', 'unit_id', 'name']),
            'district_admin' => Zone::whereIn('unit_id', $meghalas->pluck('id'))->where('is_active', true)->orderBy('name')->get(['id', 'unit_id', 'name']),
            'unit_admin'     => Zone::where('unit_id', $ctx['unit_id'])->where('is_active', true)->orderBy('name')->get(['id', 'unit_id', 'name']),
            'zone_admin'     => Zone::where('id', $ctx['zone_id'])->get(['id', 'unit_id', 'name']),
        };

        return view('announcements.manage', compact('announcements', 'ctx', 'districts', 'meghalas', 'zones'));
    }

    public function store(Request $request)
    {
        $ctx = $this->resolveContext($request);

        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'target_type' => 'nullable|in:all,district,meghala,zone',
            'district_id' => 'nullable|exists:districts,id',
            'unit_id'     => 'nullable|exists:units,id',
            'zone_id'     => 'nullable|exists:zones,id',
            'images.*'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'pdf'         => 'nullable|file|mimes:pdf|max:10240',
            'pdfs.*'      => 'nullable|file|mimes:pdf|max:10240',
            'video'           => 'nullable|file|mimes:mp4,webm,mov|max:2048',
            'videos.*'        => 'nullable|file|mimes:mp4,webm,mov|max:2048',
            'video_thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'video_urls'      => 'nullable|string',
        ]);

        $target = $this->resolveTarget($request, $ctx);
        $isActive = $request->boolean('is_active', true);

        Announcement::create([
            'title'        => $request->title,
            'description'  => $request->description,
            'target_type'  => $target['target_type'],
            'district_id'  => $target['district_id'],
            'unit_id'      => $target['unit_id'],
            'zone_id'      => $target['zone_id'],
            'images'       => $this->storeImages($request),
            'pdfs'         => $this->storePdfs($request),
            'videos'       => $this->storeVideos($request),
            'is_active'    => $isActive,
            'published_at' => $isActive ? now() : null,
            'created_by'   => $ctx['user']?->id,
            'creator_role' => $ctx['role'],
        ]);

        return back()->with('success', 'Announcement created successfully.');
    }

    public function update(Request $request)
    {
        $ctx = $this->resolveContext($request);

        $request->validate([
            'id'          => 'required|integer',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'target_type' => 'nullable|in:all,district,meghala,zone',
            'district_id' => 'nullable|exists:districts,id',
            'unit_id'     => 'nullable|exists:units,id',
            'zone_id'     => 'nullable|exists:zones,id',
            'images.*'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'pdf'         => 'nullable|file|mimes:pdf|max:10240',
            'pdfs.*'      => 'nullable|file|mimes:pdf|max:10240',
            'video'           => 'nullable|file|mimes:mp4,webm,mov|max:2048',
            'videos.*'        => 'nullable|file|mimes:mp4,webm,mov|max:2048',
            'video_thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'video_urls'      => 'nullable|string',
        ]);

        $announcement = $this->scopedQuery($ctx)->findOrFail($request->id);
        $target = $this->resolveTarget($request, $ctx);

        $removeImages = (array) $request->input('remove_images', []);
        $images = collect($announcement->images ?? [])->reject(function ($path) use ($removeImages) {
            if (in_array($path, $removeImages, true)) {
                Storage::disk('public')->delete($path);
                return true;
            }
            return false;
        })->values()->merge($this->storeImages($request))->all();

        $removePdfs = (array) $request->input('remove_pdfs', []);
        $pdfs = collect($announcement->pdfs ?? [])->reject(function ($pdf) use ($removePdfs) {
            $path = is_array($pdf) ? ($pdf['path'] ?? $pdf['url'] ?? '') : $pdf;
            if (in_array($path, $removePdfs, true)) {
                if ($path && !str_starts_with($path, 'http')) {
                    Storage::disk('public')->delete($path);
                }
                return true;
            }
            return false;
        })->values()->merge($this->storePdfs($request))->all();

        $newVideos = $this->storeVideos($request);
        $uploadedThumb = collect($newVideos)->pluck('thumbnail_url')->filter()->first() ?? '';
        if ($uploadedThumb === '' && $request->hasFile('video_thumbnail') && $request->file('video_thumbnail')->isValid()) {
            $uploadedThumb = $request->file('video_thumbnail')->store('announcements/thumbnails', 'public');
        }

        $removeVideos = (array) $request->input('remove_videos', []);
        $videos = collect($announcement->videos ?? [])->reject(function ($video) use ($removeVideos) {
            $path = is_array($video) ? ($video['path'] ?? $video['url'] ?? '') : $video;
            if (in_array($path, $removeVideos, true)) {
                if ($path && !str_starts_with($path, 'http')) {
                    Storage::disk('public')->delete($path);
                }
                return true;
            }
            return false;
        })->map(function ($video) use ($uploadedThumb) {
            if ($uploadedThumb !== '' && is_array($video)) {
                $video['thumbnail_url'] = $uploadedThumb;
            }
            return $video;
        })->values()->merge($newVideos)->all();

        $isActive = $request->boolean('is_active', $announcement->is_active);

        $announcement->update([
            'title'        => $request->title,
            'description'  => $request->description,
            'target_type'  => $target['target_type'],
            'district_id'  => $target['district_id'],
            'unit_id'      => $target['unit_id'],
            'zone_id'      => $target['zone_id'],
            'images'       => $images,
            'pdfs'         => $pdfs,
            'videos'       => $videos,
            'is_active'    => $isActive,
            'published_at' => $isActive ? ($announcement->published_at ?? now()) : null,
        ]);

        return back()->with('success', 'Announcement updated successfully.');
    }

    public function toggleStatus(Request $request)
    {
        $ctx = $this->resolveContext($request);
        $request->validate(['id' => 'required|integer']);

        $announcement = $this->scopedQuery($ctx)->findOrFail($request->id);
        $newState = !$announcement->is_active;

        $announcement->update([
            'is_active'    => $newState,
            'published_at' => $newState ? ($announcement->published_at ?? now()) : null,
        ]);

        return back()->with('success', $newState ? 'Announcement published.' : 'Announcement unpublished.');
    }

    public function destroy(Request $request)
    {
        $ctx = $this->resolveContext($request);
        $request->validate(['id' => 'required|integer']);

        $announcement = $this->scopedQuery($ctx)->findOrFail($request->id);

        foreach ($announcement->images ?? [] as $img) {
            if (is_string($img) && !str_starts_with($img, 'http')) {
                Storage::disk('public')->delete($img);
            }
        }
        foreach ($announcement->pdfs ?? [] as $pdf) {
            $path = is_array($pdf) ? ($pdf['path'] ?? $pdf['url'] ?? '') : $pdf;
            if ($path && !str_starts_with($path, 'http')) {
                Storage::disk('public')->delete($path);
            }
        }
        foreach ($announcement->videos ?? [] as $video) {
            $path = is_array($video) ? ($video['path'] ?? $video['url'] ?? '') : $video;
            if ($path && !str_starts_with($path, 'http')) {
                Storage::disk('public')->delete($path);
            }
        }

        $announcement->delete();

        return back()->with('success', 'Announcement deleted successfully.');
    }

    private function resolveTarget(Request $request, array $ctx): array
    {
        if ($ctx['role'] === 'zone_admin') {
            return [
                'target_type' => 'zone',
                'district_id' => $ctx['district_id'],
                'unit_id'     => $ctx['unit_id'],
                'zone_id'     => $ctx['zone_id'],
            ];
        }

        if ($ctx['role'] === 'unit_admin') {
            $type = $request->input('target_type', 'meghala');
            if ($type === 'zone' && $request->filled('zone_id')) {
                $zone = Zone::where('id', $request->zone_id)->where('unit_id', $ctx['unit_id'])->firstOrFail();
                return [
                    'target_type' => 'zone',
                    'district_id' => $ctx['district_id'],
                    'unit_id'     => $ctx['unit_id'],
                    'zone_id'     => $zone->id,
                ];
            }

            return [
                'target_type' => 'meghala',
                'district_id' => $ctx['district_id'],
                'unit_id'     => $ctx['unit_id'],
                'zone_id'     => null,
            ];
        }

        if ($ctx['role'] === 'district_admin') {
            $type = $request->input('target_type', 'district');
            if ($type === 'zone' && $request->filled('zone_id')) {
                $zone = Zone::whereHas('unit', fn ($q) => $q->where('district_id', $ctx['district_id']))
                    ->findOrFail($request->zone_id);
                return [
                    'target_type' => 'zone',
                    'district_id' => $ctx['district_id'],
                    'unit_id'     => $zone->unit_id,
                    'zone_id'     => $zone->id,
                ];
            }
            if ($type === 'meghala' && $request->filled('unit_id')) {
                $unit = Unit::where('district_id', $ctx['district_id'])->findOrFail($request->unit_id);
                return [
                    'target_type' => 'meghala',
                    'district_id' => $ctx['district_id'],
                    'unit_id'     => $unit->id,
                    'zone_id'     => null,
                ];
            }

            return [
                'target_type' => 'district',
                'district_id' => $ctx['district_id'],
                'unit_id'     => null,
                'zone_id'     => null,
            ];
        }

        // super_admin
        $type = $request->input('target_type', 'all');
        if ($type === 'zone' && $request->filled('zone_id')) {
            $zone = Zone::with('unit')->findOrFail($request->zone_id);
            return [
                'target_type' => 'zone',
                'district_id' => $zone->unit->district_id ?? null,
                'unit_id'     => $zone->unit_id,
                'zone_id'     => $zone->id,
            ];
        }
        if ($type === 'meghala' && $request->filled('unit_id')) {
            $unit = Unit::findOrFail($request->unit_id);
            return [
                'target_type' => 'meghala',
                'district_id' => $unit->district_id,
                'unit_id'     => $unit->id,
                'zone_id'     => null,
            ];
        }
        if ($type === 'district' && $request->filled('district_id')) {
            return [
                'target_type' => 'district',
                'district_id' => (int) $request->district_id,
                'unit_id'     => null,
                'zone_id'     => null,
            ];
        }

        return [
            'target_type' => 'all',
            'district_id' => null,
            'unit_id'     => null,
            'zone_id'     => null,
        ];
    }

    private function storeImages(Request $request): array
    {
        $paths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                if ($file && $file->isValid()) {
                    $paths[] = $file->store('announcements/images', 'public');
                }
            }
        }
        return $paths;
    }

    private function storePdfs(Request $request): array
    {
        $items = [];
        if ($request->hasFile('pdf')) {
            $file = $request->file('pdf');
            if ($file && $file->isValid()) {
                $items[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $file->store('announcements/pdfs', 'public'),
                ];
            }
        }
        if ($request->hasFile('pdfs')) {
            foreach ((array) $request->file('pdfs') as $file) {
                if ($file && $file->isValid()) {
                    $items[] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $file->store('announcements/pdfs', 'public'),
                    ];
                }
            }
        }
        return $items;
    }

    private function storeVideos(Request $request): array
    {
        $items = [];
        $thumbPath = '';
        if ($request->hasFile('video_thumbnail') && $request->file('video_thumbnail')->isValid()) {
            $thumbPath = $request->file('video_thumbnail')->store('announcements/thumbnails', 'public');
        }

        if ($request->hasFile('video')) {
            $file = $request->file('video');
            if ($file && $file->isValid()) {
                $items[] = [
                    'title'         => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'path'          => $file->store('announcements/videos', 'public'),
                    'thumbnail_url' => $thumbPath,
                ];
            }
        }
        if ($request->hasFile('videos')) {
            foreach ((array) $request->file('videos') as $file) {
                if ($file && $file->isValid()) {
                    $items[] = [
                        'title'         => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                        'path'          => $file->store('announcements/videos', 'public'),
                        'thumbnail_url' => $thumbPath,
                    ];
                }
            }
        }

        if ($request->filled('video_urls')) {
            $lines = preg_split('/\r\n|\r|\n/', (string) $request->video_urls);
            foreach ($lines as $line) {
                $url = trim($line);
                if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
                    $items[] = [
                        'title'         => basename(parse_url($url, PHP_URL_PATH) ?: 'Video'),
                        'url'           => $url,
                        'thumbnail_url' => $thumbPath,
                    ];
                }
            }
        }

        return $items;
    }
}
