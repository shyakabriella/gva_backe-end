<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuCategoryResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'icon' => $this->icon,
            'image' => $this->image,

            'image_url' =>
                $this->resolveImageUrl(
                    $this->image
                ),

            'sort_order' =>
                (int) $this->sort_order,

            'is_active' =>
                (bool) $this->is_active,

            'menu_items_count' =>
                $this->whenCounted(
                    'menuItems'
                ),

            'available_menu_items_count' =>
                $this->whenCounted(
                    'availableMenuItems'
                ),

            'menu_items' =>
                MenuItemResource::collection(
                    $this->whenLoaded(
                        'menuItems'
                    )
                ),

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