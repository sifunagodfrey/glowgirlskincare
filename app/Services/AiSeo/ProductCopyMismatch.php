<?php

namespace App\Services\AiSeo;

use RuntimeException;

final class ProductCopyMismatch extends RuntimeException
{
    public function __construct(public readonly array $checks)
    {
        parent::__construct('The draft still misses the saved criteria. '.implode(' ', $checks).' Add more confirmed product details if the source lacks facts.');
    }
}
