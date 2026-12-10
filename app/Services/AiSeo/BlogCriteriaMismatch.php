<?php

namespace App\Services\AiSeo;

use RuntimeException;

final class BlogCriteriaMismatch extends RuntimeException
{
    public function __construct(public readonly array $checks)
    {
        parent::__construct('The AI draft still misses these SEO checks: '.implode('; ', $checks).'.');
    }
}
