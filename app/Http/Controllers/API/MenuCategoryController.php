<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuCategoryRequest;
use App\Http\Requests\UpdateMenuCategoryRequest;
use App\Http\Resources\MenuCategoryResource;
use App\Http\Resources\MenuItemResource;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MenuCategoryController extends Controller
{
    /**
     * Display the complete public restaurant menu.
     *
     * This route returns:
     *
     * - Active categories
     * - Active and available menu items
     * - Menu items grouped under their categories
     * - A separate complete menu_items collection
     *
     * GET /api/restaurant-menu/public
     */
    public function publicMenu(
        Request $request
    ): JsonResponse {
        /*
        |--------------------------------------------------------------------------
        | Retrieve active categories
        |--------------------------------------------------------------------------
        */

        $categories = MenuCategory::query()
            ->where('is_active', true)
            ->ordered()
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Retrieve active and available menu items
        |--------------------------------------------------------------------------
        |
        | Menu items are queried directly from the MenuItem model.
        | This avoids depending only on the category relationship.
        |
        */

        $menuItems = MenuItem::query()
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereIn(
                'menu_category_id',
                $categories->pluck('id')
            )
            ->with([
                'category:id,name,slug,description,icon,image,sort_order,is_active',
            ])
            ->orderBy('sort_order')
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Attach related menu items to each category
        |--------------------------------------------------------------------------
        */

        $categories->each(
            function (
                MenuCategory $category
            ) use ($menuItems): void {
                $relatedItems = $menuItems
                    ->filter(
                        function (
                            MenuItem $menuItem
                        ) use ($category): bool {
                            return (int) $menuItem
                                ->menu_category_id ===
                                (int) $category->id;
                        }
                    )
                    ->values();

                /*
                 * Make menu_items available to
                 * MenuCategoryResource::whenLoaded().
                 */
                $category->setRelation(
                    'menuItems',
                    $relatedItems
                );

                /*
                 * Make the count fields available to
                 * MenuCategoryResource::whenCounted().
                 */
                $category->setAttribute(
                    'menu_items_count',
                    $relatedItems->count()
                );

                $category->setAttribute(
                    'available_menu_items_count',
                    $relatedItems->count()
                );
            }
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Public restaurant menu retrieved successfully.',

            'data' => [
                /*
                 * Categories with their related menu_items.
                 */
                'categories' =>
                    MenuCategoryResource::collection(
                        $categories
                    )->resolve($request),

                /*
                 * Complete menu item collection used by
                 * the frontend for searching and filtering.
                 */
                'menu_items' =>
                    MenuItemResource::collection(
                        $menuItems
                    )->resolve($request),
            ],
        ]);
    }

    /**
     * Display a paginated listing of menu categories.
     *
     * Supported query parameters:
     *
     * ?search=main
     * ?is_active=1
     * ?with_trashed=1
     * ?per_page=15
     */
    public function index(
        Request $request
    ): AnonymousResourceCollection {
        $query = MenuCategory::query()
            ->withCount([
                'menuItems',
                'availableMenuItems',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Include soft-deleted categories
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
                trim(
                    (string) $request->input(
                        'search'
                    )
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filter by active status
        |--------------------------------------------------------------------------
        */

        if ($request->has('is_active')) {
            $query->where(
                'is_active',
                $request->boolean('is_active')
            );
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

        $categories = $query
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();

        return MenuCategoryResource::collection(
            $categories
        )->additional([
            'success' => true,

            'message' =>
                'Menu categories retrieved successfully.',
        ]);
    }

    /**
     * Store a newly created menu category.
     */
    public function store(
        StoreMenuCategoryRequest $request
    ): JsonResponse {
        $validated = $request->validated();

        $uploadedImage = null;

        /*
        |--------------------------------------------------------------------------
        | Upload category image
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('image')) {
            $uploadedImage = $request
                ->file('image')
                ->store(
                    'menu-categories',
                    'public'
                );

            $validated['image'] =
                $uploadedImage;
        }

        /*
        |--------------------------------------------------------------------------
        | Allow the model to generate the slug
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

        $validated['sort_order'] =
            $validated['sort_order'] ?? 0;

        $validated['is_active'] =
            $validated['is_active'] ?? true;

        try {
            $menuCategory = MenuCategory::create(
                $validated
            );
        } catch (Throwable $exception) {
            /*
             * Delete the uploaded image if database
             * creation fails.
             */

            $this->deleteStoredImage(
                $uploadedImage
            );

            throw $exception;
        }

        $menuCategory->loadCount([
            'menuItems',
            'availableMenuItems',
        ]);

        return response()->json([
            'success' => true,

            'message' =>
                'Menu category created successfully.',

            'data' => new MenuCategoryResource(
                $menuCategory
            ),
        ], 201);
    }

    /**
     * Display one menu category.
     */
    public function show(
        MenuCategory $menuCategory
    ): JsonResponse {
        /*
        |--------------------------------------------------------------------------
        | Load category counts
        |--------------------------------------------------------------------------
        */

        $menuCategory->loadCount([
            'menuItems',
            'availableMenuItems',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Load related menu items
        |--------------------------------------------------------------------------
        */

        $menuCategory->load([
            'menuItems' => function ($query) {
                $query
                    ->with([
                        'category:id,name,slug,description,icon,image,sort_order,is_active',
                    ])
                    ->orderBy('sort_order')
                    ->orderBy('group_name')
                    ->orderBy('name');
            },
        ]);

        return response()->json([
            'success' => true,

            'message' =>
                'Menu category retrieved successfully.',

            'data' => new MenuCategoryResource(
                $menuCategory
            ),
        ]);
    }

    /**
     * Update an existing menu category.
     */
    public function update(
        UpdateMenuCategoryRequest $request,
        MenuCategory $menuCategory
    ): JsonResponse {
        $validated = $request->validated();

        $oldImage = $menuCategory->image;

        $newUploadedImage = null;

        $removeImage =
            $validated['remove_image'] ?? false;

        unset($validated['remove_image']);

        /*
        |--------------------------------------------------------------------------
        | Upload replacement image
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('image')) {
            $newUploadedImage = $request
                ->file('image')
                ->store(
                    'menu-categories',
                    'public'
                );

            $validated['image'] =
                $newUploadedImage;
        } elseif ($removeImage) {
            /*
             * Remove the current category image.
             */

            $validated['image'] = null;
        } else {
            /*
             * Keep the existing image.
             */

            unset($validated['image']);
        }

        /*
        |--------------------------------------------------------------------------
        | Regenerate slug when name changes
        |--------------------------------------------------------------------------
        */

        if (
            array_key_exists(
                'name',
                $validated
            ) &&
            !array_key_exists(
                'slug',
                $validated
            )
        ) {
            $validated['slug'] = null;
        }

        if (
            array_key_exists(
                'slug',
                $validated
            ) &&
            blank($validated['slug'])
        ) {
            $validated['slug'] = null;
        }

        try {
            $menuCategory->update(
                $validated
            );
        } catch (Throwable $exception) {
            /*
             * Delete the newly uploaded image if
             * the database update fails.
             */

            $this->deleteStoredImage(
                $newUploadedImage
            );

            throw $exception;
        }

        /*
        |--------------------------------------------------------------------------
        | Delete replaced image
        |--------------------------------------------------------------------------
        */

        $imageChanged =
            array_key_exists(
                'image',
                $validated
            ) &&
            $oldImage !==
                $menuCategory->image;

        if ($imageChanged) {
            $this->deleteStoredImage(
                $oldImage
            );
        }

        $menuCategory->refresh();

        $menuCategory->loadCount([
            'menuItems',
            'availableMenuItems',
        ]);

        return response()->json([
            'success' => true,

            'message' =>
                'Menu category updated successfully.',

            'data' => new MenuCategoryResource(
                $menuCategory
            ),
        ]);
    }

    /**
     * Soft-delete a menu category.
     */
    public function destroy(
        MenuCategory $menuCategory
    ): JsonResponse {
        /*
         * Related menu items and the category image
         * are preserved because this is a soft delete.
         */

        $menuCategory->delete();

        return response()->json([
            'success' => true,

            'message' =>
                'Menu category deleted successfully.',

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