<?php

namespace App\Http\Middleware;

use App\Services\AiSeo\AiSeoStatus;
use Closure;
use Illuminate\Http\Request;

final class AiSeoEnabled
{
    public function __construct(private AiSeoStatus $status) {}

    public function handle(Request $request, Closure $next)
    {
        abort_unless($this->status->enabled(), 403, 'AI SEO is turned off. Enable it from the Providers screen.');

        return $next($request);
    }
}
