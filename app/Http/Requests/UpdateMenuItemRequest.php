<?php

namespace App\Http\Requests;

use App\Models\MenuItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateMenuItemRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized
     * to update a menu item.
     *
     * Route middleware can later restrict this
     * operation to administrators.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare submitted values before validation.
     *
     * This helps when the frontend sends data using
     * multipart/form-data.
     */
    protected function prepareForValidation(): void
    {
        $preparedData = [];

        /*
        |--------------------------------------------------------------------------
        | Text values
        |--------------------------------------------------------------------------
        */
        if ($this->has('name')) {
            $preparedData['name'] = trim(
                (string) $this->input('name')
            );
        }

        if ($this->has('slug')) {
            $slug = trim(
                (string) $this->input('slug')
            );

            $preparedData['slug'] = filled($slug)
                ? Str::slug($slug)
                : null;
        }

        if ($this->has('group_name')) {
            $groupName = trim(
                (string) $this->input('group_name')
            );

            $preparedData['group_name'] = filled($groupName)
                ? $groupName
                : null;
        }

        if ($this->has('description')) {
            $description = trim(
                (string) $this->input('description')
            );

            $preparedData['description'] = filled($description)
                ? $description
                : null;
        }

        if ($this->has('currency')) {
            $currency = strtoupper(
                trim(
                    (string) $this->input('currency')
                )
            );

            $preparedData['currency'] = filled($currency)
                ? $currency
                : null;
        }

        if ($this->has('badge')) {
            $badge = trim(
                (string) $this->input('badge')
            );

            $preparedData['badge'] = filled($badge)
                ? $badge
                : null;
        }

        if ($this->has('external_image_url')) {
            $externalImageUrl = trim(
                (string) $this->input(
                    'external_image_url'
                )
            );

            $preparedData['external_image_url'] =
                filled($externalImageUrl)
                    ? $externalImageUrl
                    : null;
        }

        /*
        |--------------------------------------------------------------------------
        | Numeric values
        |--------------------------------------------------------------------------
        |
        | We trim these values without converting them.
        | This allows validation to reject invalid values
        | instead of converting them to zero.
        |
        */
        foreach (
            [
                'menu_category_id',
                'price',
                'sort_order',
            ] as $field
        ) {
            if ($this->has($field)) {
                $value = $this->input($field);

                $preparedData[$field] = is_string($value)
                    ? trim($value)
                    : $value;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Boolean values
        |--------------------------------------------------------------------------
        */
        $booleanFields = [
            'is_featured',
            'is_vegetarian',
            'is_spicy',
            'is_available',
            'is_active',
            'remove_image',
        ];

        foreach ($booleanFields as $field) {
            if ($this->has($field)) {
                $preparedData[$field] =
                    $this->normalizeBooleanValue(
                        $this->input($field)
                    );
            }
        }

        if ($preparedData !== []) {
            $this->merge($preparedData);
        }
    }

    /**
     * Get validation rules for updating a menu item.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $menuItem = $this->resolveMenuItem();

        $uniqueSlugRule = Rule::unique(
            'menu_items',
            'slug'
        )->whereNull('deleted_at');

        if ($menuItem !== null) {
            $uniqueSlugRule->ignore(
                $menuItem->getKey()
            );
        }

        return [
            /*
            |--------------------------------------------------------------------------
            | Category
            |--------------------------------------------------------------------------
            */
            'menu_category_id' => [
                'sometimes',
                'required',
                'integer',

                Rule::exists(
                    'menu_categories',
                    'id'
                )->whereNull('deleted_at'),
            ],

            /*
            |--------------------------------------------------------------------------
            | Basic information
            |--------------------------------------------------------------------------
            */
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:180',
            ],

            'slug' => [
                'sometimes',
                'nullable',
                'string',
                'max:220',
                'alpha_dash',
                $uniqueSlugRule,
            ],

            'group_name' => [
                'sometimes',
                'nullable',
                'string',
                'max:150',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:5000',
            ],

            /*
            |--------------------------------------------------------------------------
            | Price
            |--------------------------------------------------------------------------
            */
            'price' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'currency' => [
                'sometimes',
                'nullable',
                'string',
                'max:10',
                'regex:/^[A-Z]{3,10}$/',
            ],

            /*
            |--------------------------------------------------------------------------
            | Image
            |--------------------------------------------------------------------------
            */
            'image' => [
                'sometimes',
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'external_image_url' => [
                'sometimes',
                'nullable',
                'url',
                'max:2048',
            ],

            'remove_image' => [
                'sometimes',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Display information
            |--------------------------------------------------------------------------
            */
            'badge' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
                'max:999999',
            ],

            /*
            |--------------------------------------------------------------------------
            | Food properties
            |--------------------------------------------------------------------------
            */
            'is_featured' => [
                'sometimes',
                'boolean',
            ],

            'is_vegetarian' => [
                'sometimes',
                'boolean',
            ],

            'is_spicy' => [
                'sometimes',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Availability
            |--------------------------------------------------------------------------
            */
            'is_available' => [
                'sometimes',
                'boolean',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'menu_category_id.required' =>
                'Please select a menu category.',

            'menu_category_id.integer' =>
                'The selected menu category is invalid.',

            'menu_category_id.exists' =>
                'The selected menu category does not exist or has been deleted.',

            'name.required' =>
                'The menu item name is required.',

            'name.string' =>
                'The menu item name must be valid text.',

            'name.max' =>
                'The menu item name may not exceed 180 characters.',

            'slug.string' =>
                'The menu item slug must be valid text.',

            'slug.alpha_dash' =>
                'The slug may contain only letters, numbers, dashes and underscores.',

            'slug.unique' =>
                'Another menu item already uses this slug.',

            'slug.max' =>
                'The menu item slug may not exceed 220 characters.',

            'group_name.string' =>
                'The menu group must be valid text.',

            'group_name.max' =>
                'The menu group may not exceed 150 characters.',

            'description.string' =>
                'The description must be valid text.',

            'description.max' =>
                'The description may not exceed 5,000 characters.',

            'price.required' =>
                'The menu item price is required.',

            'price.numeric' =>
                'The menu item price must be a valid number.',

            'price.min' =>
                'The menu item price cannot be negative.',

            'price.max' =>
                'The menu item price is too large.',

            'currency.string' =>
                'The currency must be valid text.',

            'currency.regex' =>
                'The currency must contain uppercase letters, such as RWF, USD or EUR.',

            'currency.max' =>
                'The currency may not exceed 10 characters.',

            'image.file' =>
                'The menu item image must be an uploaded file.',

            'image.image' =>
                'The uploaded file must be a valid image.',

            'image.mimes' =>
                'The menu item image must be a JPG, JPEG, PNG or WebP file.',

            'image.max' =>
                'The menu item image may not be larger than 5 MB.',

            'external_image_url.url' =>
                'The external image URL must be a valid URL.',

            'external_image_url.max' =>
                'The external image URL is too long.',

            'remove_image.boolean' =>
                'The remove image option must be true or false.',

            'badge.string' =>
                'The menu item badge must be valid text.',

            'badge.max' =>
                'The menu item badge may not exceed 100 characters.',

            'sort_order.integer' =>
                'The display order must be a whole number.',

            'sort_order.min' =>
                'The display order cannot be negative.',

            'sort_order.max' =>
                'The display order is too large.',

            'is_featured.boolean' =>
                'The featured status must be true or false.',

            'is_vegetarian.boolean' =>
                'The vegetarian status must be true or false.',

            'is_spicy.boolean' =>
                'The spicy status must be true or false.',

            'is_available.boolean' =>
                'The availability status must be true or false.',

            'is_active.boolean' =>
                'The active status must be true or false.',
        ];
    }

    /**
     * Human-readable field names.
     */
    public function attributes(): array
    {
        return [
            'menu_category_id' => 'menu category',
            'name' => 'menu item name',
            'slug' => 'menu item slug',
            'group_name' => 'menu group',
            'description' => 'menu item description',
            'price' => 'menu item price',
            'currency' => 'currency',
            'image' => 'menu item image',
            'external_image_url' => 'external image URL',
            'remove_image' => 'remove image option',
            'badge' => 'menu item badge',
            'sort_order' => 'display order',
            'is_featured' => 'featured status',
            'is_vegetarian' => 'vegetarian status',
            'is_spicy' => 'spicy status',
            'is_available' => 'availability status',
            'is_active' => 'active status',
        ];
    }

    /**
     * Resolve the menu item currently being updated.
     *
     * Laravel API resource routes normally use:
     *
     * menu_item
     */
    private function resolveMenuItem(): ?MenuItem
    {
        $routeValue =
            $this->route('menu_item')
            ?? $this->route('menuItem');

        /*
         * Laravel route model binding already returned
         * the complete model.
         */
        if ($routeValue instanceof MenuItem) {
            return $routeValue;
        }

        if (blank($routeValue)) {
            return null;
        }

        /*
         * Fallback when the route contains an ID or slug.
         */
        return MenuItem::withTrashed()
            ->where(function ($query) use ($routeValue) {
                $query->where(
                    'slug',
                    (string) $routeValue
                );

                if (is_numeric($routeValue)) {
                    $query->orWhere(
                        'id',
                        (int) $routeValue
                    );
                }
            })
            ->first();
    }

    /**
     * Convert valid FormData boolean values to
     * actual boolean values.
     *
     * Unknown values are kept unchanged so that the
     * boolean validation rule can reject them.
     */
    private function normalizeBooleanValue(
        mixed $value
    ): mixed {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            if ($value === 1) {
                return true;
            }

            if ($value === 0) {
                return false;
            }

            return $value;
        }

        if (!is_string($value)) {
            return $value;
        }

        return match (strtolower(trim($value))) {
            '1',
            'true',
            'on',
            'yes' => true,

            '0',
            'false',
            'off',
            'no' => false,

            default => $value,
        };
    }
}