<?php

/* -------------------
   Validation for a stock adjustment. Shared by the Store and Manage
   adjustment controllers. When the route carries a {store} parameter
   it overrides store_id. Permission is checked in the controller
   (per-store), not here.
------------------- */

namespace App\Http\Requests\Store;

use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;
use App\Models\Store\StockAdjustment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('store')) {
            $this->merge(['store_id' => $this->route('store')]);
        }
    }

    public function rules(): array
    {
        return [
            'store_id'        => ['required', 'integer', 'exists:su_stores,id'],
            'product_id'      => ['required', 'integer', 'exists:su_products,id'],
            'variant_id'      => ['nullable', 'integer', 'exists:su_product_variants,id'],
            'quantity_change' => ['required', 'integer', 'not_in:0'],
            'reason'          => ['required', Rule::in(StockAdjustment::REASONS)],
            'notes'           => ['nullable', 'string', 'max:500', 'required_if:reason,other'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $qty = (int) $this->quantity_change;

            // damaged / expired / lost remove stock, found adds it
            if (in_array($this->reason, ['damaged', 'expired', 'lost'], true) && $qty > 0) {
                $v->errors()->add('quantity_change', 'A ' . $this->reason . ' adjustment must reduce stock (use a negative number).');
            }

            if ($this->reason === 'found' && $qty < 0) {
                $v->errors()->add('quantity_change', 'A "found" adjustment must add stock (use a positive number).');
            }

            $product = Product::find($this->product_id);

            if ($product && $product->is_variant && ! $this->variant_id) {
                $v->errors()->add('variant_id', 'Choose the variant this adjustment applies to.');
            }

            if ($this->variant_id && ! ProductVariant::where('id', $this->variant_id)->where('product_id', $this->product_id)->exists()) {
                $v->errors()->add('variant_id', 'That variant does not belong to the selected product.');
            }
        });
    }
}
