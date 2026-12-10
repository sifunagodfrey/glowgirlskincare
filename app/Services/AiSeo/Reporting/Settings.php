<?php

namespace App\Services\AiSeo\Reporting;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;

final class Settings
{
    public const SOURCES = ['search' => 'Search Console', 'merchant' => 'Merchant Center'];
    public const TRACKING = 'store_views';

    public function get(string $key): array
    {
        // Select individual rows so the storefront never loads the Google private keys.
        $value = DB::table('su_settings')->where('setting_key', $this->key($key))->value('setting_value');
        try {
            $decoded = is_string($value) ? json_decode(Crypt::decryptString($value), true, 32, JSON_THROW_ON_ERROR) : [];

            return is_array($decoded) ? $decoded : [];
        } catch (DecryptException | JsonException) {
            return [];
        }
    }

    public function save(string $key, array $value): void
    {
        DB::table('su_settings')->upsert([[
            'setting_key' => $this->key($key), 'setting_value' => Crypt::encryptString(json_encode($value, JSON_THROW_ON_ERROR)),
            'description' => 'Encrypted SEO reporting setting', 'updated_at' => now(),
        ]], ['setting_key'], ['setting_value', 'description', 'updated_at']);
        if ($key === self::TRACKING) {
            Cache::forget('ai-seo:store-views');
        }
    }

    public function tracking(): bool
    {
        return (bool) Cache::remember('ai-seo:store-views', 60, fn () => $this->get(self::TRACKING)['enabled'] ?? false);
    }

    private function key(string $key): string
    {
        if (!in_array($key, ['search', 'merchant', 'search_state', 'merchant_state', self::TRACKING], true)) {
            throw new InvalidArgumentException('Unknown SEO reporting setting.');
        }

        return 'ai_seo_reporting_'.$key;
    }
}
