<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TourImageResource;
use App\Http\Resources\TourResource;
use App\Models\Tour;
use App\Models\TourImage;
use App\Support\ApiCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Handles tour media: the featured image and the album (gallery) images.
 * Files live on the "public" disk under tours/{id}/.
 */
class TourImageController extends Controller
{
    /**
     * Upload an image. With featured=1 it becomes the tour's featured image,
     * otherwise it is appended to the album.
     */
    public function store(Request $request, Tour $tour): JsonResponse
    {
        $this->authorize('update', $tour);

        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'featured' => ['sometimes', 'boolean'],
            'caption' => ['nullable', 'string', 'max:255'],
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $path = $request->file('file')->store("tours/{$tour->id}", 'public');

        if ($request->boolean('featured')) {
            if ($tour->image) {
                Storage::disk('public')->delete($tour->image);
            }
            $tour->update(['image' => $path]);
            ApiCache::bumpTours();

            return (new TourResource($tour->load('images')))->response();
        }

        $image = $tour->images()->create([
            'path' => $path,
            'caption' => $request->input('caption'),
            'alt' => $request->input('alt'),
            'position' => (int) $tour->images()->max('position') + 1,
        ]);
        ApiCache::bumpTours();

        return (new TourImageResource($image))->response()->setStatusCode(201);
    }

    /**
     * Upload a small icon image for a detail-content row (facts / highlights /
     * itinerary / inclusions). Returns the public URL to store in the row's
     * `icon` field; the file lives under tours/{id}/icons/.
     */
    public function uploadIcon(Request $request, Tour $tour): JsonResponse
    {
        $this->authorize('update', $tour);

        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
        ]);

        $path = $request->file('file')->store("tours/{$tour->id}/icons", 'public');

        return response()->json(['url' => Storage::disk('public')->url($path)]);
    }

    /**
     * Delete an album image.
     */
    public function destroy(Tour $tour, TourImage $image): JsonResponse
    {
        $this->authorize('update', $tour);
        abort_unless($image->tour_id === $tour->id, 404);

        Storage::disk('public')->delete($image->path);
        $image->delete();
        ApiCache::bumpTours();

        return response()->json(status: 204);
    }

    /**
     * Clear the featured image.
     */
    public function destroyFeatured(Tour $tour): JsonResponse
    {
        $this->authorize('update', $tour);

        if ($tour->image) {
            Storage::disk('public')->delete($tour->image);
            $tour->update(['image' => null]);
            ApiCache::bumpTours();
        }

        return response()->json(status: 204);
    }
}
