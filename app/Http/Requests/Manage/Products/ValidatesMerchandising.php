<?php

namespace App\Http\Requests\Manage\Products;

use App\Rules\YouTubeProductUrl;
use App\Services\Catalog\ProductMerchandising;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesMerchandising
{
    protected function merchandisingRules(): array
    {
        if (! $this->boolean('merchandising_present')) {
            return ['merchandising_present' => ['sometimes', 'boolean']];
        }

        if (! ProductMerchandising::available()) {
            return ['merchandising_present' => [function ($attribute, $value, $fail) {
                $fail('Run the product merchandising migration before saving these fields.');
            }]];
        }

        $productId = (int) $this->route('id');
        $targetRules = ['required', 'integer', 'distinct', Rule::exists('su_products', 'id')];
        if ($productId > 0) {
            $targetRules[] = Rule::notIn([$productId]);
        }

        return [
            'merchandising_present' => ['required', 'boolean'],
            'purpose_ids' => ['nullable', 'array', 'list', 'max:30'],
            'purpose_ids.*' => ['required', 'integer', 'distinct', Rule::exists('su_product_purposes', 'id')],
            'related_ids' => ['nullable', 'array', 'list', 'max:4'],
            'related_ids.*' => $targetRules,
            'complementary_ids' => ['nullable', 'array', 'list', 'max:4'],
            'complementary_ids.*' => $targetRules,
            'video_youtube_url' => ['nullable', 'string', 'max:2048', 'prohibits:video_upload', new YouTubeProductUrl],
            'video_upload' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:51200', 'prohibits:video_youtube_url'],
            'video_caption' => ['nullable', 'string', 'max:255'],
            'remove_video_ids' => ['nullable', 'array', 'list'],
            'remove_video_ids.*' => [
                'required', 'integer', 'distinct',
                Rule::exists('su_media', 'id')->where(fn ($query) => $query
                    ->where('product_id', $productId)->whereNull('variant_id')->where('type', 'video')),
            ],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->boolean('merchandising_present')) {
                return;
            }

            if (array_intersect($this->input('related_ids', []) ?? [], $this->input('complementary_ids', []) ?? [])) {
                $validator->errors()->add('complementary_ids', 'Choose each recommendation in only one list.');
            }
        }];
    }
}
