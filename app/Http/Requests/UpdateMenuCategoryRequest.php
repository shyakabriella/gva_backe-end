<?php

namespace App\Http\Requests;

use App\Models\MenuCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateMenuCategoryRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized
     * to update a menu category.
     *
     * Authentication and role permissions can be
     * controlled through route middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare request values before validation.
     *
     * This is especially useful for multipart/form-data,
     * where boolean values normally arrive as strings.
     */
    protected function prepareForValidation(): void
    {
        $preparedData = [];

        /*
        |--------------------------------------------------------------------------
        | Category name
        |--------------------------------------------------------------------------
        */
        if ($this->has('name')) {
            $preparedData['name'] = trim(
                (string) $this->input('name')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Category slug
        |--------------------------------------------------------------------------
        |
        | An empty slug becomes null. The model can then
        | automatically generate a slug from the category name.
        |
        */
        if ($this->has('slug')) {
            $slug = trim(
                (string) $this->input('slug')
            );

            $preparedData['slug'] = filled($slug)
                ? Str::slug($slug)
                : null;
        }

        /*
        |--------------------------------------------------------------------------
        | Category description
        |--------------------------------------------------------------------------
        */
        if ($this->has('description')) {
            $description = trim(
                (string) $this->input('description')
            );

            $preparedData['description'] = filled($description)
                ? $description
                : null;
        }

        /*
        |--------------------------------------------------------------------------
        | Lucide icon name
        |--------------------------------------------------------------------------
        */
        if ($this->has('icon')) {
            $icon = trim(
                (string) $this->input('icon')
            );

            $preparedData['icon'] = filled($icon)
                ? $icon
                : null;
        }

        /*
        |--------------------------------------------------------------------------
        | Display order
        |--------------------------------------------------------------------------
        */
        if ($this->has('sort_order')) {
            $preparedData['sort_order'] = (int) $this->input(
                'sort_order'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Boolean values
        |--------------------------------------------------------------------------
        */
        if ($this->has('is_active')) {
            $preparedData['is_active'] = $this->boolean(
                'is_active'
            );
        }

        if ($this->has('remove_image')) {
            $preparedData['remove_image'] = $this->boolean(
                'remove_image'
            );
        }

        if ($preparedData !== []) {
            $this->merge($preparedData);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $menuCategory = $this->resolveMenuCategory();

        return [
            /*
            |--------------------------------------------------------------------------
            | Category name
            |--------------------------------------------------------------------------
            */
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',

                Rule::unique(
                    'menu_categories',
                    'name'
                )
                    ->when(
                        $menuCategory !== null,
                        fn ($rule) => $rule->ignore(
                            $menuCategory
                        )
                    )
                    ->withoutTrashed(),
            ],

            /*
            |--------------------------------------------------------------------------
            | Category slug
            |--------------------------------------------------------------------------
            */
            'slug' => [
                'sometimes',
                'nullable',
                'string',
                'max:180',
                'alpha_dash',

                Rule::unique(
                    'menu_categories',
                    'slug'
                )
                    ->when(
                        $menuCategory !== null,
                        fn ($rule) => $rule->ignore(
                            $menuCategory
                        )
                    )
                    ->withoutTrashed(),
            ],

            /*
            |--------------------------------------------------------------------------
            | Description
            |--------------------------------------------------------------------------
            */
            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:3000',
            ],

            /*
            |--------------------------------------------------------------------------
            | Frontend icon
            |--------------------------------------------------------------------------
            |
            | Example values:
            | UtensilsCrossed
            | Coffee
            | Beer
            | Wine
            |
            */
            'icon' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            /*
            |--------------------------------------------------------------------------
            | Category image
            |--------------------------------------------------------------------------
            |
            | Maximum file size: 5 MB.
            |
            */
            'image' => [
                'sometimes',
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            /*
            |--------------------------------------------------------------------------
            | Remove the current image
            |--------------------------------------------------------------------------
            */
            'remove_image' => [
                'sometimes',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Display order
            |--------------------------------------------------------------------------
            */
            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
                'max:999999',
            ],

            /*
            |--------------------------------------------------------------------------
            | Active status
            |--------------------------------------------------------------------------
            */
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Custom validation error messages.
     */
    public function messages(): array
    {
        return [
            'name.required' =>
                'The menu category name is required.',

            'name.string' =>
                'The menu category name must be valid text.',

            'name.max' =>
                'The menu category name may not exceed 150 characters.',

            'name.unique' =>
                'Another menu category already uses this name.',

            'slug.string' =>
                'The category slug must be valid text.',

            'slug.max' =>
                'The category slug may not exceed 180 characters.',

            'slug.alpha_dash' =>
                'The category slug may contain only letters, numbers, dashes and underscores.',

            'slug.unique' =>
                'Another menu category already uses this slug.',

            'description.string' =>
                'The category description must be valid text.',

            'description.max' =>
                'The category description may not exceed 3,000 characters.',

            'icon.string' =>
                'The category icon must be valid text.',

            'icon.max' =>
                'The category icon name may not exceed 100 characters.',

            'image.file' =>
                'The category image must be an uploaded file.',

            'image.image' =>
                'The selected file must be a valid image.',

            'image.mimes' =>
                'The category image must be a JPG, JPEG, PNG or WebP file.',

            'image.max' =>
                'The category image may not be larger than 5 MB.',

            'remove_image.boolean' =>
                'The remove image value must be true or false.',

            'sort_order.integer' =>
                'The display order must be a whole number.',

            'sort_order.min' =>
                'The display order cannot be negative.',

            'sort_order.max' =>
                'The display order is too large.',

            'is_active.boolean' =>
                'The active status must be true or false.',
        ];
    }

    /**
     * Human-readable field names used in validation errors.
     */
    public function attributes(): array
    {
        return [
            'name' => 'category name',
            'slug' => 'category slug',
            'description' => 'category description',
            'icon' => 'category icon',
            'image' => 'category image',
            'remove_image' => 'remove image option',
            'sort_order' => 'display order',
            'is_active' => 'active status',
        ];
    }

    /**
     * Resolve the category currently being updated.
     *
     * Laravel API resource routes normally use:
     *
     * menu_category
     *
     * This method also supports menuCategory in case
     * the route parameter was customized.
     */
    private function resolveMenuCategory(): ?MenuCategory
    {
        $routeValue =
            $this->route('menu_category')
            ?? $this->route('menuCategory');

        /*
         * Normal implicit route model binding returns
         * the complete MenuCategory model.
         */
        if ($routeValue instanceof MenuCategory) {
            return $routeValue;
        }

        /*
         * Fallback when the route contains only an ID
         * or slug instead of a bound model.
         */
        if (blank($routeValue)) {
            return null;
        }

        return MenuCategory::withTrashed()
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
}