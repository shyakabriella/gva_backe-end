<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuItem extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Fields allowed for mass assignment.
     */
    protected $fillable = [
        'menu_category_id',
        'name',
        'slug',
        'group_name',
        'description',
        'price',
        'currency',
        'image',
        'badge',
        'is_featured',
        'is_vegetarian',
        'is_spicy',
        'is_available',
        'is_active',
        'sort_order',
    ];

    /**
     * Fields added automatically to JSON responses.
     */
    protected $appends = [
        'image_url',
        'formatted_price',
    ];

    /**
     * Convert database values to correct PHP types.
     */
    protected function casts(): array
    {
        return [
            'menu_category_id' => 'integer',
            'price' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_vegetarian' => 'boolean',
            'is_spicy' => 'boolean',
            'is_available' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Automatically create a unique slug.
     */
    protected static function booted(): void
    {
        static::creating(function (MenuItem $menuItem) {
            if (blank($menuItem->slug)) {
                $menuItem->slug = static::generateUniqueSlug(
                    $menuItem->name
                );
            }

            if (blank($menuItem->currency)) {
                $menuItem->currency = 'RWF';
            }
        });

        static::updating(function (MenuItem $menuItem) {
            /*
             * Generate a new slug when:
             * - the slug is empty, or
             * - the item name has changed and the slug was not
             *   manually provided.
             */
            if (blank($menuItem->slug)) {
                $menuItem->slug = static::generateUniqueSlug(
                    $menuItem->name,
                    $menuItem->id
                );
            }
        });
    }

    /**
     * A menu item belongs to one category.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(
            MenuCategory::class,
            'menu_category_id'
        );
    }

    /**
     * Filter active menu items.
     *
     * Example:
     * MenuItem::active()->get();
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Filter available menu items.
     *
     * Example:
     * MenuItem::available()->get();
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /**
     * Filter featured menu items.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Filter vegetarian menu items.
     */
    public function scopeVegetarian(Builder $query): Builder
    {
        return $query->where('is_vegetarian', true);
    }

    /**
     * Filter spicy menu items.
     */
    public function scopeSpicy(Builder $query): Builder
    {
        return $query->where('is_spicy', true);
    }

    /**
     * Filter items by category.
     *
     * Accepts a category ID or category slug.
     */
    public function scopeCategory(
        Builder $query,
        int|string|null $category
    ): Builder {
        if (blank($category)) {
            return $query;
        }

        if (is_numeric($category)) {
            return $query->where(
                'menu_category_id',
                (int) $category
            );
        }

        return $query->whereHas(
            'category',
            function (Builder $builder) use ($category) {
                $builder->where('slug', $category);
            }
        );
    }

    /**
     * Filter items by their group.
     *
     * Examples:
     * Beef Dishes
     * Chicken Dishes
     * Coffee
     */
    public function scopeGroup(
        Builder $query,
        ?string $groupName
    ): Builder {
        if (blank($groupName)) {
            return $query;
        }

        return $query->where(
            'group_name',
            $groupName
        );
    }

    /**
     * Search menu items by name, description,
     * group, badge, or category.
     */
    public function scopeSearch(
        Builder $query,
        ?string $search
    ): Builder {
        if (blank($search)) {
            return $query;
        }

        $search = trim($search);

        return $query->where(
            function (Builder $builder) use ($search) {
                $builder
                    ->where(
                        'name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'description',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'group_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'badge',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhereHas(
                        'category',
                        function (Builder $categoryQuery) use ($search) {
                            $categoryQuery->where(
                                'name',
                                'like',
                                "%{$search}%"
                            );
                        }
                    );
            }
        );
    }

    /**
     * Order menu items by sort order and name.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * Return items that can be displayed publicly.
     */
    public function scopePubliclyVisible(
        Builder $query
    ): Builder {
        return $query
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereHas(
                'category',
                function (Builder $categoryQuery) {
                    $categoryQuery->where(
                        'is_active',
                        true
                    );
                }
            );
    }

    /**
     * Return the complete public image URL.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (blank($this->image)) {
            return null;
        }

        /*
         * Return external image URLs without modification.
         */
        if (
            Str::startsWith(
                $this->image,
                ['http://', 'https://']
            )
        ) {
            return $this->image;
        }

        /*
         * Return images stored in storage/app/public.
         */
        return Storage::disk('public')->url(
            ltrim($this->image, '/')
        );
    }

    /**
     * Return a readable price.
     *
     * Example:
     * 7,000 RWF
     */
    public function getFormattedPriceAttribute(): string
    {
        return number_format(
            (float) $this->price,
            0,
            '.',
            ','
        ) . ' ' . $this->currency;
    }

    /**
     * Use the slug for route model binding.
     *
     * Example:
     * /api/menu-items/beef-steak
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Generate a unique slug for a menu item.
     */
    private static function generateUniqueSlug(
        string $name,
        ?int $ignoreId = null
    ): string {
        $baseSlug = Str::slug($name);

        if (blank($baseSlug)) {
            $baseSlug = 'menu-item';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (
            static::withTrashed()
                ->when(
                    $ignoreId,
                    function (
                        Builder $query
                    ) use ($ignoreId) {
                        $query->where(
                            'id',
                            '!=',
                            $ignoreId
                        );
                    }
                )
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}