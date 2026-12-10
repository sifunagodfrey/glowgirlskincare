<?php

namespace App\Http\Requests\Manage\Products;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    use ValidatesProductSpecifications;
    use ValidatesMerchandising;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // --------------- Exclude current product from unique SKU check ---------------
        $productId = $this->route('id');

        return [
            ...$this->specificationRules(),
            ...$this->merchandisingRules(),

            // --------------- Core Required Fields ---------------
            'name'           => 'required|string|max:255',
            'category_ids'   => 'nullable|array',
            'category_ids.*' => 'integer|exists:su_product_categories,id',
            'selling_price'  => [Rule::requiredIf(! $this->boolean('is_variant') && $this->input('publish_action') !== 'draft'), 'nullable', 'numeric', 'min:0'],
            'currency'       => 'required|in:KES,USD',
            'stock_quantity' => 'nullable|integer|min:0|max:2147483647',
            'stock_before'   => 'nullable|integer|min:0|max:2147483647',

            // --------------- Optional Core Fields ---------------
            'brand_id'       => 'nullable|exists:su_brands,id',
            'label_ids'      => 'nullable|array',
            'label_ids.*'    => 'integer|exists:su_product_labels,id',

            // --------------- Store availability ---------------
            'stores_present' => 'nullable|boolean',
            'store_ids'      => 'nullable|array',
            'store_ids.*'    => 'integer|exists:su_stores,id',
            'sku'            => 'nullable|string|max:100|unique:su_products,sku,' . $productId,
            'strikethrough_price' => 'nullable|numeric|min:0|gt:selling_price',
            'cost_price'          => 'nullable|numeric|min:0',
            'min_price'           => 'nullable|numeric|min:0|lte:selling_price',

            // --------------- Boolean Toggles ---------------
            'is_variant'      => 'boolean',
            'is_vat_exempt'   => 'boolean',
            'is_active'       => 'boolean',
            'is_backorder'    => 'sometimes|boolean',
            'publish_action'  => 'nullable|in:draft,publish',

            // --------------- Dimensions & Weight ---------------
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width'  => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',

            // --------------- Descriptions ---------------
            'short_description'    => 'nullable|string|max:3000',
            'detailed_description' => 'nullable|string',

            // --------------- Thumbnail ---------------
            'thumbnail' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:2048',

            // --------------- Gallery Images ---------------
            'gallery'           => 'nullable|array',
            'gallery.*'         => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:2048',
            'gallery_library'   => 'nullable|array',
            'gallery_library.*' => 'nullable|string|max:500',

            // --------------- Thumbnail from Media Library ---------------
            'thumbnail_library' => 'nullable|string|max:500',

            // --------------- Variant Images ---------------
            'variants.*.image' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:2048',

            // --------------- Gift Wrapping ---------------

            // --------------- Variants & Attributes ---------------
            'attributes'              => 'required_if:is_variant,1|nullable|array',
            'attributes.*.name'       => 'required_with:attributes|string|max:100',
            'attributes.*.values'     => 'required_with:attributes|string|max:500',
            'variants'                => 'required_if:is_variant,1|nullable|array',
            'variants.*.variant_code' => 'required|string|max:255|distinct:strict',
            'variants.*.sku'          => 'nullable|string|max:100',
            'variants.*.stock'        => 'nullable|integer|min:0|max:2147483647',
            'variants.*.stock_before' => 'nullable|integer|min:0|max:2147483647',
            'variants.*.selling_price'       => [Rule::requiredIf($this->input('publish_action') !== 'draft'), 'nullable', 'numeric', 'min:0'],
            'variants.*.strikethrough_price'  => 'nullable|numeric|min:0|gt:variants.*.selling_price',
            'variants.*.cost_price'           => 'nullable|numeric|min:0',
            'variants.*.min_price'            => 'nullable|numeric|min:0|lte:variants.*.selling_price',
            
            // --------------- Bulk Pricing ---------------
        ];
    }
}
