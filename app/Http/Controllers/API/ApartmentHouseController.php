<?php

namespace App\Http\Controllers\API;

use App\Models\ApartmentHouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApartmentHouseController extends BaseController
{
    /**
     * Public apartment list.
     *
     * This endpoint is used by the website.
     */
    public function publicIndex(): JsonResponse
    {
        $apartments = ApartmentHouse::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('number')
            ->get();

        $statistics = [
            'apartment_houses' => $apartments->count(),
            'guest_rooms' => $apartments->sum('rooms'),
            'private_bathrooms' => $apartments->sum('bathrooms'),
            'guest_capacity' => $apartments->sum('guests'),
        ];

        return $this->sendResponse([
            'apartments' => $apartments,
            'statistics' => $statistics,
        ], 'Apartment houses retrieved successfully.');
    }

    /**
     * Admin apartment list.
     *
     * Supports search, status filtering and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ApartmentHouse::query()
            ->with([
                'createdBy:id,name,email',
                'updatedBy:id,name,email',
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('number', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            100
        );

        $apartments = $query
            ->orderBy('sort_order')
            ->orderBy('number')
            ->paginate($perPage);

        return $this->sendResponse(
            $apartments,
            'Apartment houses retrieved successfully.'
        );
    }

    /**
     * Create a new apartment house.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'number' => [
                'required',
                'string',
                'max:20',
                'unique:apartment_houses,number',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'type' => [
                'required',
                'string',
                'max:255',
            ],

            'rooms' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            'bathrooms' => [
                'required',
                'integer',
                'min:0',
                'max:100',
            ],

            'guests' => [
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'features' => [
                'nullable',
                'array',
            ],

            'features.*' => [
                'required',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    ApartmentHouse::STATUS_ACTIVE,
                    ApartmentHouse::STATUS_INACTIVE,
                ]),
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                $validator->errors(),
                'Validation failed.'
            );
        }

        $validated = $validator->validated();

        $validated['slug'] = $this->generateUniqueSlug(
            $validated['name'],
            $validated['number']
        );

        if ($request->hasFile('image')) {
            $validated['image'] = $request
                ->file('image')
                ->store('apartment-houses', 'public');
        }

        $validated['status'] = $validated['status']
            ?? ApartmentHouse::STATUS_ACTIVE;

        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $validated['created_by'] = $request->user()?->id;
        $validated['updated_by'] = $request->user()?->id;

        $apartment = ApartmentHouse::create($validated);

        $apartment->load([
            'createdBy:id,name,email',
            'updatedBy:id,name,email',
        ]);

        return $this->sendCreated(
            $apartment,
            'Apartment house created successfully.'
        );
    }

    /**
     * Display one apartment house.
     */
    public function show(int $id): JsonResponse
    {
        $apartment = ApartmentHouse::query()
            ->with([
                'createdBy:id,name,email',
                'updatedBy:id,name,email',
            ])
            ->find($id);

        if (!$apartment) {
            return $this->sendNotFound(
                'Apartment house not found.'
            );
        }

        return $this->sendResponse(
            $apartment,
            'Apartment house retrieved successfully.'
        );
    }

    /**
     * Public apartment details.
     */
    public function publicShow(int $id): JsonResponse
    {
        $apartment = ApartmentHouse::query()
            ->active()
            ->find($id);

        if (!$apartment) {
            return $this->sendNotFound(
                'Apartment house not found.'
            );
        }

        return $this->sendResponse(
            $apartment,
            'Apartment house retrieved successfully.'
        );
    }

    /**
     * Update an apartment house.
     */
    public function update(
        Request $request,
        int $id
    ): JsonResponse {
        $apartment = ApartmentHouse::find($id);

        if (!$apartment) {
            return $this->sendNotFound(
                'Apartment house not found.'
            );
        }

        $validator = Validator::make($request->all(), [
            'number' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('apartment_houses', 'number')
                    ->ignore($apartment->id),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'type' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'rooms' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            'bathrooms' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
                'max:100',
            ],

            'guests' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'features' => [
                'sometimes',
                'nullable',
                'array',
            ],

            'features.*' => [
                'required',
                'string',
                'max:255',
            ],

            'status' => [
                'sometimes',
                Rule::in([
                    ApartmentHouse::STATUS_ACTIVE,
                    ApartmentHouse::STATUS_INACTIVE,
                ]),
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                $validator->errors(),
                'Validation failed.'
            );
        }

        $validated = $validator->validated();

        /*
         * Regenerate the slug when the apartment name
         * or apartment number changes.
         */
        if (
            array_key_exists('name', $validated) ||
            array_key_exists('number', $validated)
        ) {
            $name = $validated['name'] ?? $apartment->name;
            $number = $validated['number'] ?? $apartment->number;

            $validated['slug'] = $this->generateUniqueSlug(
                $name,
                $number,
                $apartment->id
            );
        }

        /*
         * Replace the previous image.
         */
        if ($request->hasFile('image')) {
            $this->deleteImage($apartment->image);

            $validated['image'] = $request
                ->file('image')
                ->store('apartment-houses', 'public');
        }

        $validated['updated_by'] = $request->user()?->id;

        $apartment->update($validated);

        $apartment->refresh()->load([
            'createdBy:id,name,email',
            'updatedBy:id,name,email',
        ]);

        return $this->sendResponse(
            $apartment,
            'Apartment house updated successfully.'
        );
    }

    /**
     * Delete an apartment house.
     */
    public function destroy(int $id): JsonResponse
    {
        $apartment = ApartmentHouse::find($id);

        if (!$apartment) {
            return $this->sendNotFound(
                'Apartment house not found.'
            );
        }

        /*
         * The database record is soft-deleted.
         * The image is kept until permanent deletion.
         */
        $apartment->delete();

        return $this->sendDeleted(
            'Apartment house deleted successfully.'
        );
    }

    /**
     * Restore a soft-deleted apartment house.
     */
    public function restore(int $id): JsonResponse
    {
        $apartment = ApartmentHouse::onlyTrashed()->find($id);

        if (!$apartment) {
            return $this->sendNotFound(
                'Deleted apartment house not found.'
            );
        }

        $apartment->restore();

        return $this->sendResponse(
            $apartment->fresh(),
            'Apartment house restored successfully.'
        );
    }

    /**
     * Permanently delete an apartment house.
     */
    public function forceDelete(int $id): JsonResponse
    {
        $apartment = ApartmentHouse::onlyTrashed()->find($id);

        if (!$apartment) {
            return $this->sendNotFound(
                'Deleted apartment house not found.'
            );
        }

        $this->deleteImage($apartment->image);

        $apartment->forceDelete();

        return $this->sendDeleted(
            'Apartment house permanently deleted successfully.'
        );
    }

    /**
     * Create a unique slug.
     */
    private function generateUniqueSlug(
        string $name,
        string $number,
        ?int $ignoreId = null
    ): string {
        $baseSlug = Str::slug("{$name}-{$number}");
        $slug = $baseSlug;
        $counter = 1;

        while (
            ApartmentHouse::query()
                ->when(
                    $ignoreId,
                    fn ($query) => $query->where('id', '!=', $ignoreId)
                )
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Delete an uploaded image from storage.
     */
    private function deleteImage(?string $image): void
    {
        if (!$image) {
            return;
        }

        /*
         * Do not delete public images such as /room.jpg
         * or external image URLs.
         */
        if (
            str_starts_with($image, '/') ||
            str_starts_with($image, 'http://') ||
            str_starts_with($image, 'https://')
        ) {
            return;
        }

        if (Storage::disk('public')->exists($image)) {
            Storage::disk('public')->delete($image);
        }
    }
}