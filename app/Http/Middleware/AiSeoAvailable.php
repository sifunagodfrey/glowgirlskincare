<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

final class AiSeoAvailable
{
    public function handle(Request $request, Closure $next)
    {
        $required = [
            'su_settings', 'su_ai_seo_rules', 'su_ai_seo_examples', 'su_seo_entries',
            'su_seo_revisions', 'su_seo_image_alt', 'su_ai_seo_activity',
        ];
        $missing = array_values(array_filter($required, fn ($table) => !Schema::hasTable($table)));
        if ($missing !== []) {
            return response()->view('manage.ai-seo.setup', ['missing' => $missing], 503);
        }

        return $next($request);
    }
}
