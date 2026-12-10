<?php

namespace App\Services\AiSeo;

final class AiSeoStatus
{
    public const KEY = 'AI_SEO_ENABLED';

    public function enabled(): bool
    {
        return false;
    }

    public function save(bool $enabled): void
    {
        // Retained for older callers. The module cannot be re-enabled.
    }
}
