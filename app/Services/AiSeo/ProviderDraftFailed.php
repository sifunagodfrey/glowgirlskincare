<?php

namespace App\Services\AiSeo;

use RuntimeException;

final class ProviderDraftFailed extends RuntimeException
{
    public function __construct(array $attempts)
    {
        $results = array_unique(array_map(fn ($attempt) =>
            (Providers::LABELS[$attempt['provider']] ?? $attempt['provider']).': '.$attempt['result'], $attempts));

        parent::__construct($results
            ? 'The AI providers could not return a usable draft. '.implode('. ', $results).'.'
            : 'Enable a provider and save its API key to generate a draft.');
    }
}
