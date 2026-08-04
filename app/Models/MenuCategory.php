<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuCategory extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Fields that can be created or updated.
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'image',
        'sort_order',
        'is_active',
    ];

    /**
     * Convert database values to the correct PHP types.
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Add image_url to the JSON response.
     */
    protected $appends = [
        'image_url',
    ];

    /**
     * Automatically generate a unique slug when none is provided.
     */
    protected static function booted(): void
    {
        static::creating(function (MenuCategory $category) {
            if (empty($category->slug)) {
                $category->slug = static::generateUniqueSlug(
                    $category->name
                );
            }
        });

        static::updating(function (MenuCategory $category) {
            if (empty($category->slug)) {
                $category->slug = static::generateUniqueSlug(
                    $category->name,
                    $category->id
                );
            }
        });
    }

    /**
     * A category has many menu items.
     */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class)
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * Get only active and available menu items.
     */
    public function availableMenuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class)
            ->where('is_active', true)
            ->where('is_available', true)
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * Filter only active categories.
     *
     * Usage:
     * MenuCategory::active()->get();
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Order categories according to sort_order.
     *
     * Usage:
     * MenuCategory::ordered()->get();
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * Search categories by name or description.
     */
    public function scopeSearch(
        Builder $query,
        ?string $search
    ): Builder {
        if (blank($search)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($search) {
            $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    /**
     * Return the complete category image URL.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (blank($this->image)) {
            return null;
        }

        if (
            Str::startsWith(
                $this->image,
                ['http://', 'https://']
            )
        ) {
            return $this->image;
        }

        return Storage::disk('public')->url(
            ltrim($this->image, '/')
        );
    }

    /**
     * Use the category slug in route model binding.
     *
     * Example:
     * /api/menu-categories/main-dishes
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Generate a unique category slug.
     */
    private static function generateUniqueSlug(
        string $name,
        ?int $ignoreId = null
    ): string {
        $baseSlug = Str::slug($name);

        if (blank($baseSlug)) {
            $baseSlug = 'menu-category';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (
            static::withTrashed()
                ->when(
                    $ignoreId,
                    fn (Builder $query) =>
                        $query->where('id', '!=', $ignoreId)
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