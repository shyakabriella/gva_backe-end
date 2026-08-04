<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreMenuItemRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized
     * to create a menu item.
     *
     * Authentication and permissions can be handled
     * using middleware in routes/api.php.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare incoming data before validation.
     *
     * This also converts FormData string values such as
     * "1", "0", "true" and "false" into real booleans.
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

        if ($this->has('group_name')) {
            $groupName = trim(
                (string) $this->input('group_name')
            );

            $data['group_name'] = filled($groupName)
                ? $groupName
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

        if ($this->has('currency')) {
            $currency = strtoupper(
                trim(
                    (string) $this->input('currency')
                )
            );

            $data['currency'] = filled($currency)
                ? $currency
                : 'RWF';
        }

        if ($this->has('badge')) {
            $badge = trim(
                (string) $this->input('badge')
            );

            $data['badge'] = filled($badge)
                ? $badge
                : null;
        }

        if ($this->has('external_image_url')) {
            $externalImageUrl = trim(
                (string) $this->input(
                    'external_image_url'
                )
            );

            $data['external_image_url'] =
                filled($externalImageUrl)
                    ? $externalImageUrl
                    : null;
        }

        if ($this->has('menu_category_id')) {
            $data['menu_category_id'] = (int) $this->input(
                'menu_category_id'
            );
        }

        if ($this->has('price')) {
            $data['price'] = (float) $this->input(
                'price'
            );
        }

        if ($this->has('sort_order')) {
            $data['sort_order'] = (int) $this->input(
                'sort_order'
            );
        }

        $booleanFields = [
            'is_featured',
            'is_vegetarian',
            'is_spicy',
            'is_available',
            'is_active',
        ];

        foreach ($booleanFields as $field) {
            if ($this->has($field)) {
                $data[$field] = $this->boolean(
                    $field
                );
            }
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    /**
     * Validation rules for creating a menu item.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Category
            |--------------------------------------------------------------------------
            */
            'menu_category_id' => [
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
                'required',
                'string',
                'max:180',
            ],

            'slug' => [
                'nullable',
                'string',
                'max:220',
                'alpha_dash',
                Rule::unique(
                    'menu_items',
                    'slug'
                )->whereNull('deleted_at'),
            ],

            'group_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'description' => [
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
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'currency' => [
                'nullable',
                'string',
                'max:10',
                'regex:/^[A-Z]{3,10}$/',
            ],

            /*
            |--------------------------------------------------------------------------
            | Image
            |--------------------------------------------------------------------------
            |
            | The frontend can send either:
            | - an uploaded image in "image"
            | - an online URL in "external_image_url"
            |
            */
            'image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'external_image_url' => [
                'nullable',
                'url',
                'max:2048',
            ],

            /*
            |--------------------------------------------------------------------------
            | Display information
            |--------------------------------------------------------------------------
            */
            'badge' => [
                'nullable',
                'string',
                'max:100',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:999999',
            ],

            /*
            |--------------------------------------------------------------------------
            | Food attributes and status
            |--------------------------------------------------------------------------
            */
            'is_featured' => [
                'nullable',
                'boolean',
            ],

            'is_vegetarian' => [
                'nullable',
                'boolean',
            ],

            'is_spicy' => [
                'nullable',
                'boolean',
            ],

            'is_available' => [
                'nullable',
                'boolean',
            ],

            'is_active' => [
                'nullable',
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
            'menu_category_id.required' =>
                'Please select a menu category.',

            'menu_category_id.integer' =>
                'The selected menu category is invalid.',

            'menu_category_id.exists' =>
                'The selected menu category does not exist or has been deleted.',

            'name.required' =>
                'The menu item name is required.',

            'name.max' =>
                'The menu item name may not exceed 180 characters.',

            'slug.unique' =>
                'This menu item slug is already being used.',

            'slug.alpha_dash' =>
                'The slug may contain only letters, numbers, dashes and underscores.',

            'group_name.max' =>
                'The menu group name may not exceed 150 characters.',

            'description.max' =>
                'The menu item description may not exceed 5,000 characters.',

            'price.required' =>
                'The menu item price is required.',

            'price.numeric' =>
                'The menu item price must be a valid number.',

            'price.min' =>
                'The menu item price cannot be negative.',

            'price.max' =>
                'The menu item price is too large.',

            'currency.regex' =>
                'The currency must contain uppercase letters, for example RWF or USD.',

            'image.image' =>
                'The uploaded file must be a valid image.',

            'image.mimes' =>
                'The image must be a JPG, JPEG, PNG or WebP file.',

            'image.max' =>
                'The menu item image may not be larger than 5 MB.',

            'external_image_url.url' =>
                'The external image URL must be a valid URL.',

            'badge.max' =>
                'The badge may not exceed 100 characters.',

            'sort_order.integer' =>
                'The display order must be a whole number.',

            'sort_order.min' =>
                'The display order cannot be negative.',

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
            'badge' => 'menu item badge',
            'sort_order' => 'display order',
            'is_featured' => 'featured status',
            'is_vegetarian' => 'vegetarian status',
            'is_spicy' => 'spicy status',
            'is_available' => 'availability status',
            'is_active' => 'active status',
        ];
    }
}