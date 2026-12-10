<?php

namespace App\Services\AiSeo\Reporting;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class StoreViews
{
    public const TYPES = [
        'product' => ['su_products', 'name', '/product/'],
        'blog' => ['su_blog_posts', 'title', '/blog/'],
        'category' => ['su_product_categories', 'name', '/categories/'],
        'page' => ['su_pages', 'title', '/pages/'],
    ];

    public function __construct(private Settings $settings) {}

    public function beacon(string $type, int $id): ?string
    {
        if ($id < 1 || !isset(self::TYPES[$type]) || !$this->settings->tracking()
            || !request()->isMethod('GET') || request()->ajax()) {
            return null;
        }

        return Crypt::encryptString($type.':'.$id.':'.(time() + 86400));
    }

    public function collect(string $token, string $visit, ?int $milliseconds): void
    {
        $cookies = (string) request()->headers->get('Cookie');
        if (!preg_match('/(?:^|;\s*)glowgirl_cookie_consent=accepted\.(\d{10})(?:;|$)/', $cookies, $consent)
            || (int) $consent[1] <= time() || !$this->settings->tracking()) {
            return;
        }
        try {
            $identity = Crypt::decryptString($token);
        } catch (DecryptException) {
            return;
        }

        $parts = explode(':', $identity);
        if (count($parts) !== 3 || !isset(self::TYPES[$parts[0]]) || (int) $parts[1] < 1 || (int) $parts[2] < time()
            || !Schema::hasTable('su_content_daily_metrics')) {
            return;
        }
        [$type, $rawId] = $parts;
        $id = (int) $rawId;
        $key = 'seo-view:'.hash('sha256', $type.':'.$id.':'.$visit);
        if ($milliseconds === null) {
            if (!Cache::add($key, time(), 7200)) {
                return;
            }
            try {
                $this->increase($type, $id, now('Africa/Nairobi')->toDateString(), null);
            } catch (\Throwable $error) {
                Cache::forget($key);
                throw $error;
            }

            return;
        }

        $start = Cache::get($key);
        $milliseconds = is_numeric($start) ? min((time() - (int) $start) * 1000, $milliseconds, 1_800_000) : 0;
        if ($milliseconds < 9000 || !Cache::add($key.':engaged', true, 7200)) {
            return;
        }
        try {
            $this->increase($type, $id, now('Africa/Nairobi')->setTimestamp((int) $start)->toDateString(), $milliseconds);
        } catch (\Throwable $error) {
            Cache::forget($key.':engaged');
            throw $error;
        }
    }

    public function summary(?string $type = null, ?int $id = null): array
    {
        $query = DB::table('su_content_daily_metrics')
            ->where('metric_date', '>=', now('Africa/Nairobi')->subDays(27)->toDateString());
        if ($type !== null) {
            $query->where('content_type', $type)->where('content_id', $id);
        }
        $totals = (clone $query)->selectRaw('SUM(views) AS views, SUM(engaged_views) AS engaged, SUM(engaged_milliseconds) AS milliseconds')->first();
        $daily = $query->selectRaw('metric_date, SUM(views) AS views')
            ->groupBy('metric_date')->orderBy('metric_date')->pluck('views', 'metric_date');

        return [
            'views' => (int) ($totals->views ?? 0), 'engaged' => (int) ($totals->engaged ?? 0),
            'seconds' => $totals->engaged ? round($totals->milliseconds / $totals->engaged / 1000) : null,
            'daily' => $daily,
        ];
    }

    private function increase(string $type, int $id, string $date, ?int $milliseconds): void
    {
        $key = ['content_type' => $type, 'content_id' => $id, 'metric_date' => $date];
        DB::transaction(function () use ($key, $milliseconds): void {
            if ($milliseconds === null) {
                DB::table('su_content_daily_metrics')->insertOrIgnore($key + ['created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('su_content_daily_metrics')->where($key)->incrementEach(
                $milliseconds === null ? ['views' => 1] : ['engaged_views' => 1, 'engaged_milliseconds' => $milliseconds],
                ['updated_at' => now()]
            );
        }, 3);
    }
}
