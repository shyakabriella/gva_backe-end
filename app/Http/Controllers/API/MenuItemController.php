<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuItemRequest;
use App\Http\Requests\UpdateMenuItemRequest;
use App\Http\Resources\MenuItemResource;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MenuItemController extends Controller
{
    /**
     * Display a paginated listing of menu items.
     *
     * Supported filters:
     *
     * ?search=chicken
     * ?category=main-dishes
     * ?category=1
     * ?group=Chicken Dishes
     * ?is_active=1
     * ?is_available=1
     * ?is_featured=1
     * ?is_vegetarian=1
     * ?is_spicy=1
     * ?min_price=2000
     * ?max_price=10000
     * ?sort_by=price
     * ?sort_direction=asc
     * ?with_trashed=1
     * ?per_page=15
     */
    public function index(
        Request $request
    ): AnonymousResourceCollection {
        $query = MenuItem::query()
            ->with([
                'category:id,name,slug,description,icon,image,sort_order,is_active',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Include soft-deleted menu items
        |--------------------------------------------------------------------------
        */
        if ($request->boolean('with_trashed')) {
            $query->withTrashed();
        }

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */
        if ($request->filled('search')) {
            $query->search(
                trim((string) $request->input('search'))
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filter by category ID or slug
        |--------------------------------------------------------------------------
        */
        if (
            $request->filled('category') &&
            strtolower(
                (string) $request->input('category')
            ) !== 'all'
        ) {
            $query->category(
                $request->input('category')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filter by group
        |--------------------------------------------------------------------------
        */
        if ($request->filled('group')) {
            $query->group(
                trim((string) $request->input('group'))
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Boolean filters
        |--------------------------------------------------------------------------
        */
        foreach (
            [
                'is_active',
                'is_available',
                'is_featured',
                'is_vegetarian',
                'is_spicy',
            ] as $field
        ) {
            if ($request->has($field)) {
                $query->where(
                    $field,
                    $request->boolean($field)
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Price range
        |--------------------------------------------------------------------------
        */
        if ($request->filled('min_price')) {
            $query->where(
                'price',
                '>=',
                (float) $request->input('min_price')
            );
        }

        if ($request->filled('max_price')) {
            $query->where(
                'price',
                '<=',
                (float) $request->input('max_price')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Sorting
        |--------------------------------------------------------------------------
        */
        $allowedSortColumns = [
            'sort_order',
            'name',
            'price',
            'created_at',
            'updated_at',
        ];

        $requestedSort = (string) $request->input(
            'sort_by',
            ''
        );

        if (
            $requestedSort !== '' &&
            in_array(
                $requestedSort,
                $allowedSortColumns,
                true
            )
        ) {
            $sortDirection = strtolower(
                (string) $request->input(
                    'sort_direction',
                    'asc'
                )
            );

            $query->orderBy(
                $requestedSort,
                $sortDirection === 'desc'
                    ? 'desc'
                    : 'asc'
            );
        } else {
            $query->ordered();
        }

        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */
        $perPage = (int) $request->input(
            'per_page',
            15
        );

        $perPage = max(
            1,
            min($perPage, 100)
        );

        $menuItems = $query
            ->paginate($perPage)
            ->withQueryString();

        return MenuItemResource::collection(
            $menuItems
        )->additional([
            'success' => true,
            'message' =>
                'Menu items retrieved successfully.',
        ]);
    }

    /**
     * Store a newly created menu item.
     */
    public function store(
        StoreMenuItemRequest $request
    ): JsonResponse {
        $validated = $request->validated();

        $uploadedImage = null;

        /*
        |--------------------------------------------------------------------------
        | Process image
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('image')) {
            $uploadedImage = $request
                ->file('image')
                ->store(
                    'menu-items',
                    'public'
                );

            $validated['image'] =
                $uploadedImage;
        } elseif (
            filled(
                $validated['external_image_url']
                    ?? null
            )
        ) {
            $validated['image'] =
                $validated['external_image_url'];
        }

        unset($validated['external_image_url']);

        /*
        |--------------------------------------------------------------------------
        | Let the model generate the slug
        |--------------------------------------------------------------------------
        */
        if (blank($validated['slug'] ?? null)) {
            unset($validated['slug']);
        }

        /*
        |--------------------------------------------------------------------------
        | Default values
        |--------------------------------------------------------------------------
        */
        $validated = array_merge([
            'currency' => 'RWF',
            'is_featured' => false,
            'is_vegetarian' => false,
            'is_spicy' => false,
            'is_available' => true,
            'is_active' => true,
            'sort_order' => 0,
        ], $validated);

        try {
            $menuItem = MenuItem::create(
                $validated
            );
        } catch (Throwable $exception) {
            /*
             * Delete the uploaded image when saving
             * the database record fails.
             */
            $this->deleteStoredImage(
                $uploadedImage
            );

            throw $exception;
        }

        $menuItem->load([
            'category:id,name,slug,description,icon,image,sort_order,is_active',
        ]);

        return response()->json([
            'success' => true,
            'message' =>
                'Menu item created successfully.',
            'data' => new MenuItemResource(
                $menuItem
            ),
        ], 201);
    }

    /**
     * Display one menu item.
     */
    public function show(
        MenuItem $menuItem
    ): JsonResponse {
        $menuItem->load([
            'category:id,name,slug,description,icon,image,sort_order,is_active',
        ]);

        return response()->json([
            'success' => true,
            'message' =>
                'Menu item retrieved successfully.',
            'data' => new MenuItemResource(
                $menuItem
            ),
        ]);
    }

    /**
     * Update an existing menu item.
     */
    public function update(
        UpdateMenuItemRequest $request,
        MenuItem $menuItem
    ): JsonResponse {
        $validated = $request->validated();

        $oldImage = $menuItem->image;
        $newUploadedImage = null;

        $removeImage =
            $validated['remove_image'] ?? false;

        unset($validated['remove_image']);

        /*
        |--------------------------------------------------------------------------
        | Process image update
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('image')) {
            $newUploadedImage = $request
                ->file('image')
                ->store(
                    'menu-items',
                    'public'
                );

            $validated['image'] =
                $newUploadedImage;
        } elseif (
            filled(
                $validated['external_image_url']
                    ?? null
            )
        ) {
            $validated['image'] =
                $validated['external_image_url'];
        } elseif ($removeImage) {
            $validated['image'] = null;
        } else {
            /*
             * Keep the existing image.
             */
            unset($validated['image']);
        }

        unset($validated['external_image_url']);

        /*
        |--------------------------------------------------------------------------
        | Currency fallback
        |--------------------------------------------------------------------------
        */
        if (
            array_key_exists(
                'currency',
                $validated
            ) &&
            blank($validated['currency'])
        ) {
            $validated['currency'] = 'RWF';
        }

        /*
        |--------------------------------------------------------------------------
        | Regenerate slug when the name changes
        |--------------------------------------------------------------------------
        */
        if (
            array_key_exists('name', $validated) &&
            !array_key_exists('slug', $validated)
        ) {
            $validated['slug'] = null;
        }

        if (
            array_key_exists('slug', $validated) &&
            blank($validated['slug'])
        ) {
            $validated['slug'] = null;
        }

        try {
            $menuItem->update($validated);
        } catch (Throwable $exception) {
            /*
             * Delete the newly uploaded image when
             * the database update fails.
             */
            $this->deleteStoredImage(
                $newUploadedImage
            );

            throw $exception;
        }

        /*
        |--------------------------------------------------------------------------
        | Delete replaced local image
        |--------------------------------------------------------------------------
        */
        $imageChanged =
            array_key_exists('image', $validated) &&
            $oldImage !== $menuItem->image;

        if ($imageChanged) {
            $this->deleteStoredImage(
                $oldImage
            );
        }

        $menuItem->refresh();

        $menuItem->load([
            'category:id,name,slug,description,icon,image,sort_order,is_active',
        ]);

        return response()->json([
            'success' => true,
            'message' =>
                'Menu item updated successfully.',
            'data' => new MenuItemResource(
                $menuItem
            ),
        ]);
    }

    /**
     * Soft-delete a menu item.
     */
    public function destroy(
        MenuItem $menuItem
    ): JsonResponse {
        /*
         * The image is preserved because this is
         * a soft deletion.
         */
        $menuItem->delete();

        return response()->json([
            'success' => true,
            'message' =>
                'Menu item deleted successfully.',
            'data' => null,
        ]);
    }

    /**
     * Delete a local image from public storage.
     */
    private function deleteStoredImage(
        ?string $imagePath
    ): void {
        if (blank($imagePath)) {
            return;
        }

        /*
         * Do not delete external images.
         */
        if (
            Str::startsWith(
                $imagePath,
                [
                    'http://',
                    'https://',
                ]
            )
        ) {
            return;
        }

        Storage::disk('public')->delete(
            ltrim($imagePath, '/')
        );
    }
}