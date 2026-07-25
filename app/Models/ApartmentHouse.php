<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class ApartmentHouse extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /**
     * Fields allowed during create and update operations.
     */
    protected $fillable = [
        'number',
        'name',
        'slug',
        'type',
        'rooms',
        'bathrooms',
        'guests',
        'image',
        'features',
        'status',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    /**
     * Extra fields included in API responses.
     */
    protected $appends = [
        'image_url',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'rooms' => 'integer',
            'bathrooms' => 'integer',
            'guests' => 'integer',
            'features' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Return only active apartment houses.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Admin who created the apartment.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Admin who last updated the apartment.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Return the complete apartment image URL.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }

        /*
         * Return external image URLs without changing them.
         */
        if (
            str_starts_with($this->image, 'http://') ||
            str_starts_with($this->image, 'https://')
        ) {
            return $this->image;
        }

        /*
         * Support existing public images such as /room.jpg.
         */
        if (str_starts_with($this->image, '/')) {
            return url($this->image);
        }

        /*
         * Return images uploaded to storage/app/public.
         */
        return url(Storage::disk('public')->url($this->image));
    }
}