<?php

namespace App\Http\Controllers\API;

use App\Models\ApartmentHouse;
use App\Models\BookingRequest;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BookingRequestController extends BaseController
{
    /**
     * Receive a booking request from the public website.
     */
    public function publicStore(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'apartment_house_id' => [
                'required',
                'integer',
                'exists:apartment_houses,id',
            ],

            'booking_type' => [
                'required',
                Rule::in([
                    BookingRequest::TYPE_FULL_HOUSE,
                    BookingRequest::TYPE_ROOM,
                ]),
            ],

            'rooms_requested' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            'check_in' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'check_out' => [
                'required',
                'date',
                'after:check_in',
            ],

            'adults' => [
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],

            'children' => [
                'nullable',
                'integer',
                'min:0',
                'max:1000',
            ],

            'guest_name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'phone' => [
                'required',
                'string',
                'max:50',
            ],

            'country' => [
                'nullable',
                'string',
                'max:100',
            ],

            'arrival_time' => [
                'nullable',
                'date_format:H:i',
            ],

            'meal_plan' => [
                'required',
                Rule::in([
                    BookingRequest::MEAL_SELF_CATERING,
                    BookingRequest::MEAL_RESTAURANT,
                    BookingRequest::MEAL_MIXED,
                ]),
            ],

            'meals' => [
                'nullable',
                'array',
            ],

            'meals.*' => [
                'string',
                Rule::in([
                    'breakfast',
                    'lunch',
                    'dinner',
                ]),
            ],

            'services' => [
                'nullable',
                'array',
            ],

            'services.*' => [
                'string',
                Rule::in([
                    'airport_pickup',
                    'sauna',
                    'laundry',
                    'housekeeping',
                    'grocery_support',
                    'restaurant_reservation',
                    'coffee_shop',
                ]),
            ],

            'special_requests' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'terms_accepted' => [
                'required',
                'accepted',
            ],
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                $validator->errors(),
                'Validation failed.'
            );
        }

        $validated = $validator->validated();

        $apartment = ApartmentHouse::query()
            ->active()
            ->find($validated['apartment_house_id']);

        if (!$apartment) {
            return $this->sendNotFound(
                'The selected apartment is not available.'
            );
        }

        $children = (int) ($validated['children'] ?? 0);
        $totalGuests = (int) $validated['adults'] + $children;

        if ($totalGuests > $apartment->guests) {
            $capacityValidator = Validator::make([], []);
            $capacityValidator->errors()->add(
                'guests',
                "This apartment accepts a maximum of {$apartment->guests} guests."
            );

            return $this->sendValidationError(
                $capacityValidator->errors(),
                'Validation failed.'
            );
        }

        if (
            $validated['booking_type'] === BookingRequest::TYPE_ROOM &&
            (int) $validated['rooms_requested'] > $apartment->rooms
        ) {
            $roomValidator = Validator::make([], []);
            $roomValidator->errors()->add(
                'rooms_requested',
                "This apartment has only {$apartment->rooms} rooms."
            );

            return $this->sendValidationError(
                $roomValidator->errors(),
                'Validation failed.'
            );
        }

        $checkIn = Carbon::parse($validated['check_in'])->startOfDay();
        $checkOut = Carbon::parse($validated['check_out'])->startOfDay();

        $booking = BookingRequest::create([
            'booking_number' => $this->generateBookingNumber(),
            'apartment_house_id' => $apartment->id,
            'booking_type' => $validated['booking_type'],
            'rooms_requested' =>
                $validated['booking_type'] === BookingRequest::TYPE_FULL_HOUSE
                    ? $apartment->rooms
                    : (int) $validated['rooms_requested'],
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkOut->toDateString(),
            'nights' => $checkIn->diffInDays($checkOut),
            'adults' => (int) $validated['adults'],
            'children' => $children,
            'guest_name' => trim($validated['guest_name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'country' => isset($validated['country'])
                ? trim($validated['country'])
                : null,
            'arrival_time' => $validated['arrival_time'] ?? null,
            'meal_plan' => $validated['meal_plan'],
            'meals' =>
                $validated['meal_plan'] === BookingRequest::MEAL_SELF_CATERING
                    ? []
                    : ($validated['meals'] ?? []),
            'services' => $validated['services'] ?? [],
            'special_requests' => $validated['special_requests'] ?? null,
            'status' => BookingRequest::STATUS_PENDING,
        ]);

        $booking->load('apartmentHouse');

        return $this->sendCreated([
            'booking' => $booking,
        ], 'Booking request submitted successfully.');
    }

    /**
     * Dashboard booking request list.
     */
    public function index(Request $request): JsonResponse
    {
        $query = BookingRequest::query()
            ->with('apartmentHouse:id,number,name,type,image,status');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('booking_number', 'like', "%{$search}%")
                    ->orWhere('guest_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('booking_type')) {
            $query->where('booking_type', $request->booking_type);
        }

        if ($request->filled('check_in')) {
            $query->whereDate('check_in', $request->check_in);
        }

        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            100
        );

        $bookings = $query
            ->latest()
            ->paginate($perPage);

        return $this->sendResponse(
            $bookings,
            'Booking requests retrieved successfully.'
        );
    }

    /**
     * Display one dashboard booking request.
     */
    public function show(int $id): JsonResponse
    {
        $booking = BookingRequest::query()
            ->with('apartmentHouse')
            ->find($id);

        if (!$booking) {
            return $this->sendNotFound(
                'Booking request not found.'
            );
        }

        return $this->sendResponse(
            $booking,
            'Booking request retrieved successfully.'
        );
    }

    /**
     * Update booking request status from the dashboard.
     */
    public function updateStatus(
        Request $request,
        int $id
    ): JsonResponse {
        $booking = BookingRequest::find($id);

        if (!$booking) {
            return $this->sendNotFound(
                'Booking request not found.'
            );
        }

        $validator = Validator::make($request->all(), [
            'status' => [
                'required',
                Rule::in([
                    BookingRequest::STATUS_PENDING,
                    BookingRequest::STATUS_CONFIRMED,
                    BookingRequest::STATUS_CANCELLED,
                    BookingRequest::STATUS_COMPLETED,
                ]),
            ],
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                $validator->errors(),
                'Validation failed.'
            );
        }

        $booking->update([
            'status' => $validator->validated()['status'],
        ]);

        return $this->sendResponse(
            $booking->fresh('apartmentHouse'),
            'Booking request status updated successfully.'
        );
    }

    /**
     * Generate a unique readable booking number.
     */
    private function generateBookingNumber(): string
    {
        do {
            $bookingNumber = sprintf(
                'GVA-%s-%s',
                now()->format('Ymd'),
                strtoupper(Str::random(6))
            );
        } while (
            BookingRequest::query()
                ->where('booking_number', $bookingNumber)
                ->exists()
        );

        return $bookingNumber;
    }
}