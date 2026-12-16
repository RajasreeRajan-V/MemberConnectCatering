<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdvertisementManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = Advertisement::query()->latest('id');

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                  ->orWhere('advertiser_name', 'like', $term)
                  ->orWhere('description', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $advertisements = $query->paginate(15)->withQueryString();

        return view('admin.advertisements', compact('advertisements'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'           => 'required|string|max:255',
            'description'     => 'nullable|string',
            'advertiser_name' => 'required|string|max:255',
            'image'           => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'redirect_url'    => 'nullable|url|max:500',
            'valid_until'     => 'nullable|date',
            'is_active'       => 'nullable|in:0,1',
        ]);

        $imagePath = $request->file('image')->store('advertisements', 'public');

        Advertisement::create([
            'title'           => $request->title,
            'description'     => $request->description,
            'advertiser_name' => $request->advertiser_name,
            'image'           => $imagePath,
            'redirect_url'    => $request->redirect_url,
            'valid_until'     => $request->valid_until,
            'is_active'       => $request->input('is_active', '1') == '1',
        ]);

        return back()->with('success', 'Advertisement created successfully.');
    }

    public function update(Request $request)
    {
        $request->validate([
            'id'              => 'required|integer|exists:advertisements,id',
            'title'           => 'required|string|max:255',
            'description'     => 'nullable|string',
            'advertiser_name' => 'required|string|max:255',
            'image'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'redirect_url'    => 'nullable|url|max:500',
            'valid_until'     => 'nullable|date',
            'is_active'       => 'nullable|in:0,1',
        ]);

        $ad = Advertisement::findOrFail($request->id);
        $imagePath = $ad->image;

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            if ($imagePath && !str_starts_with($imagePath, 'http')) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('advertisements', 'public');
        }

        $ad->update([
            'title'           => $request->title,
            'description'     => $request->description,
            'advertiser_name' => $request->advertiser_name,
            'image'           => $imagePath,
            'redirect_url'    => $request->redirect_url,
            'valid_until'     => $request->valid_until,
            'is_active'       => $request->input('is_active', $ad->is_active ? '1' : '0') == '1',
        ]);

        return back()->with('success', 'Advertisement updated successfully.');
    }

    public function toggleStatus(Request $request)
    {
        $request->validate(['id' => 'required|integer|exists:advertisements,id']);

        $ad = Advertisement::findOrFail($request->id);
        $ad->update(['is_active' => !$ad->is_active]);

        return back()->with('success', $ad->is_active ? 'Advertisement activated.' : 'Advertisement deactivated.');
    }

    public function destroy(Request $request)
    {
        $request->validate(['id' => 'required|integer|exists:advertisements,id']);

        $ad = Advertisement::findOrFail($request->id);
        if ($ad->image && !str_starts_with($ad->image, 'http')) {
            Storage::disk('public')->delete($ad->image);
        }
        $ad->delete();

        return back()->with('success', 'Advertisement deleted successfully.');
    }
}
