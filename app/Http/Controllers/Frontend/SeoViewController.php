<?php

namespace App\Http\Controllers\Frontend;

use App\Services\AiSeo\Reporting\StoreViews;
use Illuminate\Http\Request;

final class SeoViewController
{
    public function __invoke(Request $request, StoreViews $views)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:700'],
            'visit' => ['required', 'regex:/^[a-f0-9]{32}$/D'],
            'engaged' => ['sometimes', 'required', 'integer', 'min:10000', 'max:1800000'],
        ]);
        $views->collect($data['token'], $data['visit'], isset($data['engaged']) ? (int) $data['engaged'] : null);

        return response()->noContent();
    }
}
