<?php

namespace App\Services\AiSeo\Reporting;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JsonException;
use RuntimeException;

final class Reports
{
    private const PRODUCT_QUERY = 'SELECT id, offer_id, feed_label, language_code, channel, title, aggregated_reporting_context_status, item_issues FROM product_view';

    public function __construct(private Settings $settings, private Google $google) {}

    public function ready(): bool
    {
        return Schema::hasTable('su_seo_report_snapshots') && Schema::hasTable('su_seo_merchant_mappings')
            && Schema::hasTable('su_content_daily_metrics');
    }

    public function lock(string $source)
    {
        return Cache::lock('ai-seo:report:'.$source, 420);
    }

    public function test(string $source, array $settings): void
    {
        $this->requireConnection($settings);
        $token = $this->google->token($source, $settings['credentials']);
        [$from, $to] = $this->dates($source);
        if ($source === 'search') {
            $this->google->search($settings['reference'], $token, $from, $to, [], 1);
        } else {
            $this->google->merchant($settings['reference'], $token, self::PRODUCT_QUERY, 1, 1);
        }
    }

    public function syncDue(string $source): bool
    {
        $lock = $this->lock($source);
        if (!$lock->get()) {
            return false;
        }

        try {
            $configuration = $this->settings->get($source);
            $state = $this->settings->get($source.'_state');
            if (empty($configuration['credentials']) || empty($configuration['reference'])) {
                return false;
            }
            $due = !empty($configuration['daily']) && time() - ($state['attempted'] ?? 0) >= 86400;
            if (empty($state['queued']) && !$due) {
                return false;
            }
            $state['queued'] = false;
            $state['attempted'] = time();
            $this->settings->save($source.'_state', $state);
            try {
                $this->sync($source, $configuration);
                $state['error'] = null;
            } catch (RuntimeException | JsonException $error) {
                // Persist only our sanitized Google errors, never HTTP request or credential details.
                $state['error'] = $error::class === RuntimeException::class
                    ? $error->getMessage()
                    : 'The report could not be saved. Check the database and application logs.';
            }
            $this->settings->save($source.'_state', $state);

            return true;
        } finally {
            $lock->release();
        }
    }

    public function latest(string $source, array $configuration): ?object
    {
        if (empty($configuration['reference'])) {
            return null;
        }

        $snapshot = DB::table('su_seo_report_snapshots')
            ->where('source', $source)->where('report_type', 'performance_28d')
            ->where('scope_key', hash('sha256', $configuration['reference']))
            ->orderByDesc('period_end')->first();
        if ($snapshot) {
            $snapshot->data = json_decode($snapshot->payload, true) ?: [];
            unset($snapshot->payload);
        }

        return $snapshot;
    }

    public function pageHistory(string $canonical, object $latest): array
    {
        $history = DB::table('su_seo_report_snapshots')
            ->where('source', 'search')->where('report_type', 'performance_28d')
            ->where('scope_key', $latest->scope_key)->orderByDesc('period_end')->limit(8)
            ->get(['period_start', 'period_end', 'payload']);
        $rows = [];
        foreach ($history as $snapshot) {
            $data = json_decode($snapshot->payload, true);
            if (isset($data['pages'][$canonical])) {
                $rows[] = ['from' => $snapshot->period_start, 'to' => $snapshot->period_end] + $data['pages'][$canonical];
            }
        }

        return $rows;
    }

    public function pageData(object $snapshot, string $canonical): array
    {
        $page = $snapshot->data['pages'][$canonical] ?? null;

        return ['metrics' => $page, 'queries' => $snapshot->data['queries'][$canonical] ?? []];
    }

    public function merchantData(object $snapshot, string $account, int $product): array
    {
        $mappings = DB::table('su_seo_merchant_mappings')->where('merchant_account_id', $account)
            ->where('product_id', $product)->get();
        $listings = $snapshot->data['listings'] ?? [];
        $performance = $snapshot->data['performance'] ?? [];
        $rows = [];
        foreach ($mappings as $mapping) {
            $listing = $listings[$mapping->merchant_product_id] ?? null;
            $ambiguous = ($snapshot->data['offer_counts'][$mapping->offer_id] ?? 0) > 1
                || !empty($snapshot->data['listings_partial']);
            $rows[] = [
                'mapping' => $mapping, 'listing' => $listing, 'ambiguous' => $ambiguous,
                'performance' => $listing && !$ambiguous ? ($performance[$mapping->offer_id] ?? null) : null,
            ];
        }

        return $rows;
    }

    private function requireConnection(array $configuration): void
    {
        if (empty($configuration['credentials']) || empty($configuration['reference'])) {
            throw new RuntimeException('Save the Google service account key and property or account ID first.');
        }
    }

    private function sync(string $source, array $configuration): void
    {
        $this->requireConnection($configuration);
        $reference = $configuration['reference'];
        $token = $this->google->token($source, $configuration['credentials']);
        [$from, $to] = $this->dates($source);
        $data = $source === 'search'
            ? $this->searchData($reference, $token, $from, $to)
            : $this->shoppingData($reference, $token, $from, $to);
        $now = now();
        DB::table('su_seo_report_snapshots')->upsert([[
            'source' => $source, 'report_type' => 'performance_28d', 'scope_key' => hash('sha256', $reference),
            'scope_reference' => $reference, 'period_start' => $from, 'period_end' => $to,
            'payload' => json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            'synced_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]], ['source', 'report_type', 'scope_key', 'period_start', 'period_end'], ['payload', 'synced_at', 'updated_at']);
    }

    private function dates(string $source): array
    {
        $end = CarbonImmutable::today($source === 'search' ? 'America/Los_Angeles' : config('app.timezone', 'UTC'))
            ->subDays($source === 'search' ? 3 : 2);

        return [$end->subDays(27)->toDateString(), $end->toDateString()];
    }

    private function searchData(string $property, string $token, string $from, string $to): array
    {
        $total = $this->google->search($property, $token, $from, $to, [], 1);
        $daily = $this->google->search($property, $token, $from, $to, ['date'], 28);
        $pages = $this->google->search($property, $token, $from, $to, ['page'], 2500);
        $queries = $this->google->search($property, $token, $from, $to, ['page', 'query'], 5000);
        $dateRows = $pageRows = $queryRows = [];
        foreach ($daily as $row) {
            if (isset($row['keys'][0])) {
                $dateRows[$row['keys'][0]] = $this->searchMetrics($row);
            }
        }
        foreach ($pages as $row) {
            if (isset($row['keys'][0])) {
                $pageRows[$row['keys'][0]] = $this->searchMetrics($row);
            }
        }
        foreach ($queries as $row) {
            if (!isset($row['keys'][0], $row['keys'][1])) {
                continue;
            }
            [$url, $query] = $row['keys'];
            if (count($queryRows[$url] ?? []) < 8) {
                $queryRows[$url][] = ['query' => $query] + $this->searchMetrics($row);
            }
        }

        return [
            'summary' => isset($total[0]) ? $this->searchMetrics($total[0]) : null,
            'daily' => $dateRows, 'pages' => $pageRows, 'queries' => $queryRows,
        ];
    }

    private function searchMetrics(array $row): array
    {
        return [
            'clicks' => (int) ($row['clicks'] ?? 0), 'impressions' => (int) ($row['impressions'] ?? 0),
            'ctr' => (float) ($row['ctr'] ?? 0), 'position' => (float) ($row['position'] ?? 0),
        ];
    }

    private function shoppingData(string $account, string $token, string $from, string $to): array
    {
        $items = $this->google->merchant($account, $token, self::PRODUCT_QUERY);
        $metrics = $this->google->merchant($account, $token,
            "SELECT offer_id, clicks, impressions FROM product_performance_view WHERE date BETWEEN '$from' AND '$to'");
        $listings = $counts = $performance = [];
        foreach ($items['rows'] as $row) {
            $entry = $row['productView'] ?? [];
            if (empty($entry['id']) || !isset($entry['offerId'])) {
                continue;
            }
            $listingId = $entry['id'];
            $offer = $entry['offerId'];
            if (!isset($listings[$listingId])) {
                $counts[$offer] = ($counts[$offer] ?? 0) + 1;
            }
            $listings[$listingId] = [
                'offer_id' => $offer, 'title' => $entry['title'] ?? '',
                'feed' => $entry['feedLabel'] ?? '', 'language' => $entry['languageCode'] ?? '',
                'channel' => $entry['channel'] ?? '',
                'status' => $entry['aggregatedReportingContextStatus'] ?? 'UNKNOWN',
                'issues' => array_map(fn ($issue) => [
                    'type' => $issue['type']['code'] ?? '',
                    'attribute' => $issue['type']['canonicalAttribute'] ?? '',
                    'severity' => $issue['severity']['aggregatedSeverity'] ?? '',
                    'resolution' => $issue['resolution'] ?? '',
                ], array_slice($entry['itemIssues'] ?? [], 0, 12)),
            ];
        }
        foreach ($metrics['rows'] as $row) {
            $entry = $row['productPerformanceView'] ?? [];
            if (isset($entry['offerId'])) {
                $offer = $entry['offerId'];
                $performance[$offer] = ['clicks' => (int) ($entry['clicks'] ?? 0), 'impressions' => (int) ($entry['impressions'] ?? 0)];
            }
        }

        return [
            'listings' => $listings, 'offer_counts' => $counts, 'performance' => $performance,
            'listings_partial' => $items['truncated'], 'performance_partial' => $metrics['truncated'],
        ];
    }
}
