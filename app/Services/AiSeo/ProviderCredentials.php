<?php

namespace App\Services\AiSeo;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ProviderCredentials
{
    private const KEYS = [
        'openai' => 'ai_seo_openai_api_key_encrypted',
        'anthropic' => 'ai_seo_anthropic_api_key_encrypted',
    ];

    public function store(string $provider, string $secret): void
    {
        DB::table('su_settings')->upsert([[
            'setting_key' => $this->name($provider),
            'setting_value' => Crypt::encryptString($secret),
            'description' => 'Encrypted AI SEO provider credential',
            'updated_at' => now(),
        ]], ['setting_key'], ['setting_value', 'description', 'updated_at']);
    }

    public function remove(string $provider): bool
    {
        return DB::table('su_settings')->where('setting_key', $this->name($provider))->delete() > 0;
    }

    public function status(string $provider): string
    {
        $encrypted = $this->read($provider);
        if ($encrypted === null) {
            return 'missing';
        }

        return $this->decrypt($encrypted) !== null ? 'saved' : 'unreadable';
    }

    public function key(string $provider): ?string
    {
        $encrypted = $this->read($provider);

        return $encrypted === null ? null : $this->decrypt($encrypted);
    }

    private function read(string $provider): ?string
    {
        $value = DB::table('su_settings')->where('setting_key', $this->name($provider))->value('setting_value');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function decrypt(string $encrypted): ?string
    {
        try {
            $value = Crypt::decryptString($encrypted);

            return filled($value) ? $value : null;
        } catch (DecryptException) {
            return null;
        }
    }

    private function name(string $provider): string
    {
        return self::KEYS[$provider] ?? throw new InvalidArgumentException('Unknown AI provider.');
    }
}
