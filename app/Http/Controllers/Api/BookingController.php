<?php

namespace App\Http\Controllers\Api;

use App\DataTransferObjects\BookingData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Booking\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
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

    public function store(StoreBookingRequest $request): JsonResponse
    {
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

        return BookingResource::collection($bookings);
    }

    public function show(Booking $booking): BookingResource
    {
        $this->authorize('view', $booking);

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
