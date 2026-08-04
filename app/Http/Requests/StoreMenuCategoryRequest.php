<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class StoreMenuCategoryRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized
     * to make this request.
     *
     * Authentication and admin permission can be
     * controlled through route middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare incoming values before validation.
     *
     * This is useful when data is submitted using
     * multipart/form-data.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('name')) {
            $data['name'] = trim(
                (string) $this->input('name')
            );
        }

        if ($this->has('slug')) {
            $slug = trim(
                (string) $this->input('slug')
            );

            $data['slug'] = filled($slug)
                ? Str::slug($slug)
                : null;
        }

        if ($this->has('description')) {
            $description = trim(
                (string) $this->input('description')
            );

            $data['description'] = filled($description)
                ? $description
                : null;
        }

        if ($this->has('icon')) {
            $icon = trim(
                (string) $this->input('icon')
            );

            $data['icon'] = filled($icon)
                ? $icon
                : null;
        }

        if ($this->has('sort_order')) {
            $data['sort_order'] = (int) $this->input(
                'sort_order'
            );
        }

        if ($this->has('is_active')) {
            $data['is_active'] = $this->boolean(
                'is_active'
            );
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    /**
     * Get the validation rules that apply
     * to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique(
                    'menu_categories',
                    'name'
                )->whereNull('deleted_at'),
            ],

            'slug' => [
                'nullable',
                'string',
                'max:180',
                'alpha_dash',
                Rule::unique(
                    'menu_categories',
                    'slug'
                )->whereNull('deleted_at'),
            ],

            'description' => [
                'nullable',
                'string',
                'max:3000',
            ],

            /*
             * Lucide icon name, for example:
             * UtensilsCrossed, Coffee, Beer or Wine.
             */
            'icon' => [
                'nullable',
                'string',
                'max:100',
            ],

            /*
             * Supported image types:
             * JPG, JPEG, PNG and WebP.
             *
             * Maximum image size: 5 MB.
             */
            'image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:999999',
            ],

            'is_active' => [
                'nullable',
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
            'name.required' =>
                'The menu category name is required.',

            'name.unique' =>
                'A menu category with this name already exists.',

            'name.max' =>
                'The category name may not exceed 150 characters.',

            'slug.unique' =>
                'This category slug is already being used.',

            'slug.alpha_dash' =>
                'The slug may contain only letters, numbers, dashes and underscores.',

            'description.max' =>
                'The description may not exceed 3,000 characters.',

            'image.image' =>
                'The selected file must be a valid image.',

            'image.mimes' =>
                'The image must be a JPG, JPEG, PNG or WebP file.',

            'image.max' =>
                'The category image may not be larger than 5 MB.',

            'sort_order.integer' =>
                'The display order must be a whole number.',

            'sort_order.min' =>
                'The display order cannot be negative.',

            'is_active.boolean' =>
                'The active status must be true or false.',
        ];
    }

    /**
     * Human-readable validation field names.
     */
    public function attributes(): array
    {
        return [
            'name' => 'category name',
            'slug' => 'category slug',
            'description' => 'category description',
            'icon' => 'category icon',
            'image' => 'category image',
            'sort_order' => 'display order',
            'is_active' => 'active status',
        ];
    }
}