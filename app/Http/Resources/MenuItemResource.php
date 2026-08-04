<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(
        Request $request
    ): array {
        return [
            'id' => (int) $this->id,

            'menu_category_id' =>
                (int) $this->menu_category_id,

            'category' =>
                new MenuCategoryResource(
                    $this->whenLoaded(
                        'category'
                    )
                ),

            'name' => $this->name,
            'slug' => $this->slug,
            'group_name' => $this->group_name,
            'description' => $this->description,

            'price' =>
                (float) $this->price,

            'currency' =>
                $this->currency ?: 'RWF',

            'formatted_price' =>
                number_format(
                    (float) $this->price,
                    0,
                    '.',
                    ','
                ) .
                ' ' .
                ($this->currency ?: 'RWF'),

            'image' => $this->image,

            'image_url' =>
                $this->resolveImageUrl(
                    $this->image
                ),

            'badge' => $this->badge,

            'sort_order' =>
                (int) $this->sort_order,

            'is_featured' =>
                (bool) $this->is_featured,

            'is_vegetarian' =>
                (bool) $this->is_vegetarian,

            'is_spicy' =>
                (bool) $this->is_spicy,

            'is_available' =>
                (bool) $this->is_available,

            'is_active' =>
                (bool) $this->is_active,

            'created_at' =>
                $this->created_at
                    ?->toISOString(),

            'updated_at' =>
                $this->updated_at
                    ?->toISOString(),
        ];
    }

    /**
     * Resolve a local or external image URL.
     */
    private function resolveImageUrl(
        ?string $image
    ): ?string {
        if (blank($image)) {
            return null;
        }

        if (
            Str::startsWith(
                $image,
                [
                    'http://',
                    'https://',
                ]
            )
        ) {
            return $image;
        }

        $storageUrl = Storage::disk(
            'public'
        )->url(
            ltrim($image, '/')
        );

        if (
            Str::startsWith(
                $storageUrl,
                [
                    'http://',
                    'https://',
                ]
            )
        ) {
            return $storageUrl;
        }

        return url($storageUrl);
    }
}