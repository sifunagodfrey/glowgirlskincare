<?php

namespace App\Services\AiSeo;

final class BlogGrade
{
    public const TARGET = 75;

    public static function label(?int $score): string
    {
        return $score === null ? 'Unscored' : ($score >= self::TARGET ? 'Perfect' : 'Needs improvement');
    }
}
