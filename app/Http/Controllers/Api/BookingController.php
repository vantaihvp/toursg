<?php

namespace App\Http\Controllers\Api;

use App\DataTransferObjects\BookingData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Booking\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\RecaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public store (creates a booking + fires emails); CMS management is guarded
 * by BookingPolicy.
 */
class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
    ) {}

    public function store(StoreBookingRequest $request, RecaptchaService $recaptcha): JsonResponse
    {
        if (! $recaptcha->verify($request->input('recaptcha_token'), $request->ip())) {
            return response()->json([
                'message' => 'Spam verification failed. Please reload the page and try again.',
            ], 422);
        }

        $booking = $this->bookings->create(BookingData::fromArray($request->validated()));

        return (new BookingResource($booking))->response()->setStatusCode(201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Booking::class);

        $bookings = $this->bookings->list(
            filters: $request->only('status', 'search'),
            perPage: (int) $request->integer('per_page', 20),
        );

        // Global status counts for the CMS filter tabs (independent of the page).
        return BookingResource::collection($bookings)->additional(['counts' => [
            'all' => Booking::query()->count(),
            'pending' => Booking::query()->where('status', 'pending')->count(),
            'confirmed' => Booking::query()->where('status', 'confirmed')->count(),
            'completed' => Booking::query()->where('status', 'completed')->count(),
            'cancelled' => Booking::query()->where('status', 'cancelled')->count(),
        ]]);
    }

    public function show(Booking $booking): BookingResource
    {
        $this->authorize('view', $booking);

        return new BookingResource($booking);
    }

    /**
     * Public confirmation lookup by reference (the random RP-XXXX token acts as
     * a capability URL — used by the standalone booking-success page).
     */
    public function showByReference(string $reference): BookingResource
    {
        $booking = Booking::query()->where('reference', $reference)->firstOrFail();

        return new BookingResource($booking);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): BookingResource
    {
        $this->authorize('update', $booking);

        $booking = $this->bookings->updateStatus($booking, $request->validated('status'));

        return new BookingResource($booking);
    }

    public function destroy(Booking $booking): JsonResponse
    {
        $this->authorize('delete', $booking);

        $this->bookings->delete($booking);

        return response()->json(status: 204);
    }
}
