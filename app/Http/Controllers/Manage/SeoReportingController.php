<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Services\AiSeo\AiSeoStatus;
use App\Services\AiSeo\Reporting\Google;
use App\Services\AiSeo\Reporting\Reports;
use App\Services\AiSeo\Reporting\Settings;
use App\Services\AiSeo\Reporting\StoreViews;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class SeoReportingController extends Controller
{
    public function index(Settings $settings, Reports $reports, StoreViews $views)
    {
        $ready = $reports->ready();
        $tracking = $settings->tracking();
        $local = $ready ? $views->summary() : null;
        $sources = [];
        foreach (Settings::SOURCES as $source => $label) {
            $configuration = $settings->get($source);
            $sources[$source] = [
                'label' => $label, 'reference' => $configuration['reference'] ?? '',
                'email' => $configuration['credentials']['client_email'] ?? null,
                'daily' => $configuration['daily'] ?? false, 'state' => $settings->get($source.'_state'),
                'report' => $ready ? $reports->latest($source, $configuration) : null,
            ];
        }
        $top = $ready && auth()->user()->hasPermission('view_products') ? DB::table('su_seo_entries as seo')->join('su_products as products', 'products.id', '=', 'seo.content_id')
            ->where('seo.content_type', 'product')->where('products.is_active', true)->whereNotNull('seo.score')
            ->orderBy('seo.score')->orderBy('products.name')->limit(10)->get(['products.id', 'products.name', 'seo.score', 'seo.scored_at']) : collect();
        $catalogScoring = $settings->get(Settings::TRACKING)['catalog'] ?? false;

        return view('manage.ai-seo.reporting.index', compact('ready', 'tracking', 'local', 'sources', 'top', 'catalogScoring'));
    }

    public function configure(Request $request, string $source, Settings $settings, Reports $reports, Google $google)
    {
        abort_unless($reports->ready(), 503);
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:255'],
            'key_file' => ['nullable', 'file', 'max:16'],
            'daily' => ['required', 'boolean'],
        ]);
        $reference = trim($data['reference']);
        if (!$this->validReference($source, $reference)) {
            return back()->withErrors([$source => 'Enter the exact Search Console property or numeric Merchant Center account ID.']);
        }
        $credentials = null;
        if ($request->hasFile('key_file')) {
            try {
                $json = json_decode($request->file('key_file')->get(), true, 16, JSON_THROW_ON_ERROR);
                if (!is_array($json)) {
                    throw new RuntimeException();
                }
                $credentials = $google->credentials($json);
            } catch (RuntimeException | \JsonException) {
                return back()->withErrors([$source => 'Select the JSON key file downloaded for the Google service account.']);
            }
        }

        $lock = $reports->lock($source);
        if (!$lock->get()) {
            return back()->withErrors([$source => 'A connection or sync is running. Try again shortly.']);
        }
        try {
            $previous = $settings->get($source);
            $credentials ??= $previous['credentials'] ?? null;
            if (!$credentials) {
                return back()->withErrors([$source => 'Upload the service account JSON key when setting up the connection.']);
            }
            $settings->save($source, ['reference' => $reference, 'credentials' => $credentials, 'daily' => (bool) $data['daily']]);
            if ($reference !== ($previous['reference'] ?? null) || $request->hasFile('key_file')) {
                $settings->save($source.'_state', []);
            }
        } finally {
            $lock->release();
        }

        return back()->with('success', Settings::SOURCES[$source].' settings saved.');
    }

    public function test(string $source, Settings $settings, Reports $reports)
    {
        abort_unless($reports->ready(), 503);
        $lock = $reports->lock($source);
        if (!$lock->get()) {
            return back()->withErrors([$source => 'A connection or sync is running. Try again shortly.']);
        }
        try {
            $state = $settings->get($source.'_state');
            try {
                $reports->test($source, $settings->get($source));
            } catch (RuntimeException $error) {
                $state['test_error'] = $error->getMessage();
                $settings->save($source.'_state', $state);
                return back()->withErrors([$source => $state['test_error']]);
            }
            $state['test_error'] = null;
            $settings->save($source.'_state', $state);
        } finally {
            $lock->release();
        }

        return back()->with('success', Settings::SOURCES[$source].' connection verified.');
    }

    public function queue(string $source, Settings $settings, Reports $reports)
    {
        abort_unless($reports->ready(), 503);
        $lock = $reports->lock($source);
        if (!$lock->get()) {
            return back()->withErrors([$source => 'A sync is already in progress.']);
        }
        try {
            $configuration = $settings->get($source);
            if (empty($configuration['credentials']) || empty($configuration['reference'])) {
                return back()->withErrors([$source => 'Save the connection settings before requesting a sync.']);
            }
            $state = $settings->get($source.'_state');
            $state['queued'] = true;
            $settings->save($source.'_state', $state);
        } finally {
            $lock->release();
        }

        return back()->with('success', 'Sync requested. Refresh this page after the reporting worker runs.');
    }

    public function tracking(Request $request, Settings $settings, Reports $reports)
    {
        abort_unless($reports->ready(), 503);
        $data = $request->validate(['enabled' => ['required', 'boolean'], 'catalog' => ['required', 'boolean']]);
        $settings->save(Settings::TRACKING, ['enabled' => (bool) $data['enabled'], 'catalog' => (bool) $data['catalog']]);

        return back()->with('success', 'Reporting preferences saved.');
    }

    public function item(Request $request, string $kind, int $item, Settings $settings, Reports $reports, StoreViews $views)
    {
        abort_unless($reports->ready(), 503);
        [$record, $label, $path] = $this->record($request, $kind, $item);
        $local = $views->summary($kind, $item);
        $canonical = rtrim((string) config('app.url'), '/').$path.rawurlencode($record->slug);
        $search = $reports->latest('search', $settings->get('search'));
        $searchData = $search ? $reports->pageData($search, $canonical) : null;
        $history = $search ? $reports->pageHistory($canonical, $search) : [];
        $merchant = null;
        $offers = $choices = [];
        $canMap = $kind === 'product' && $request->user()->hasPermission('manage_settings')
            && $request->user()->hasPermission('edit_products');
        $variants = collect();
        $term = mb_substr(trim((string) $request->string('offer')), 0, 120);
        if ($kind === 'product') {
            $merchant = $reports->latest('merchant', $settings->get('merchant'));
            if ($merchant) {
                $offers = $reports->merchantData($merchant, $merchant->scope_reference, $item);
                if ($canMap) {
                    $variants = DB::table('su_product_variants')->where('product_id', $item)->get(['id', 'sku', 'variant_code']);
                    $codes = array_filter([$record->sku, ...$variants->pluck('sku')->all(), ...$variants->pluck('variant_code')->all()]);
                    $choices = array_slice(array_filter($merchant->data['listings'] ?? [], function ($entry, $id) use ($codes, $term) {
                        return $term !== '' ? (stripos($id, $term) !== false || stripos($entry['title'], $term) !== false)
                            : in_array($entry['offer_id'], $codes, true);
                    }, ARRAY_FILTER_USE_BOTH), 0, 40, true);
                }
            }
        }
        $entry = DB::table('su_seo_entries')->where('content_type', $kind)->where('content_id', $item)->first(['score', 'scored_at', 'findings']);
        $blogScore = $kind === 'blog' && app(AiSeoStatus::class)->enabled()
            ? app(\App\Services\AiSeo\ContentSeo::class)->editorReport('blog', $record)['score'] : null;
        $publications = DB::table('su_seo_revisions as revisions')->join('su_seo_entries as entry', 'entry.id', '=', 'revisions.entry_id')
            ->where('entry.content_type', $kind)->where('entry.content_id', $item)->whereNotNull('revisions.published_at')
            ->latest('revisions.published_at')->limit(8)->get(['revisions.field_key', 'revisions.published_at', 'revisions.status']);
        $editable = $kind !== 'product' || $request->user()->hasPermission('edit_products');
        $editUrl = $editable && app(AiSeoStatus::class)->enabled()
            ? ($kind === 'product' ? route('manage.products.seo.edit', $item) : route('manage.ai-seo.content.edit', [$kind, $item]))
            : null;

        $draftField = $editUrl && $kind === 'product' ? $this->nextDraftField($entry?->findings) : null;

        return view('manage.ai-seo.reporting.item', compact(
            'kind', 'item', 'record', 'label', 'local', 'canonical', 'search', 'searchData', 'merchant',
            'offers', 'choices', 'canMap', 'variants', 'term', 'entry', 'publications', 'editUrl', 'draftField', 'history', 'blogScore'
        ));
    }

    public function map(Request $request, int $item, Settings $settings, Reports $reports)
    {
        abort_unless($reports->ready(), 503);
        $this->record($request, 'product', $item);
        $data = $request->validate(['listing' => ['required', 'string', 'max:500'], 'variant' => ['nullable', 'integer', 'min:1']]);
        $variant = $data['variant'] ?? null;
        if ($variant && !DB::table('su_product_variants')->where('product_id', $item)->where('id', $variant)->exists()) {
            return back()->withErrors(['offer' => 'Choose a variant belonging to this product.']);
        }

        $lock = $reports->lock('merchant');
        if (!$lock->get()) {
            return back()->withErrors(['offer' => 'A Merchant Center sync is in progress. Try again shortly.']);
        }
        try {
            $snapshot = $reports->latest('merchant', $settings->get('merchant'));
            $listingId = $data['listing'];
            $listing = $snapshot->data['listings'][$listingId] ?? null;
            if (!$listing) {
                return back()->withErrors(['offer' => 'The listing is unavailable in the latest Merchant Center report.']);
            }
            $match = ['merchant_account_id' => $snapshot->scope_reference, 'offer_key' => hash('sha256', $listingId)];
            $table = DB::table('su_seo_merchant_mappings');
            $existing = (clone $table)->where($match)->first();
            if ($existing && (int) $existing->product_id !== $item) {
                return back()->withErrors(['offer' => 'This listing is already linked to another product. Remove that mapping first.']);
            }
            $table->updateOrInsert($match, [
                'merchant_product_id' => $listingId, 'offer_id' => $listing['offer_id'], 'feed_label' => $listing['feed'],
                'content_language' => $listing['language'], 'channel' => $listing['channel'], 'product_id' => $item,
                'variant_id' => $variant, 'match_method' => 'manual', 'approved_by' => $request->user()->getKey(),
                'verified_at' => now(), 'created_at' => $existing->created_at ?? now(), 'updated_at' => now(),
            ]);
        } finally {
            $lock->release();
        }

        return back()->with('success', 'Merchant listing linked to this product.');
    }

    public function unmap(Request $request, int $item, int $mapping, Settings $settings, Reports $reports)
    {
        abort_unless($reports->ready(), 503);
        $this->record($request, 'product', $item);
        $lock = $reports->lock('merchant');
        if (!$lock->get()) {
            return back()->withErrors(['offer' => 'A Merchant Center sync is in progress. Try again shortly.']);
        }
        try {
            $account = $settings->get('merchant')['reference'] ?? '';
            DB::table('su_seo_merchant_mappings')->where('id', $mapping)->where('product_id', $item)
                ->where('merchant_account_id', $account)->delete();
        } finally {
            $lock->release();
        }

        return back()->with('success', 'Merchant listing unlinked from this product.');
    }

    private function record(Request $request, string $kind, int $id): array
    {
        abort_unless(isset(StoreViews::TYPES[$kind]), 404);
        $allowed = match ($kind) {
            'product' => $request->user()->hasPermission('view_products'),
            'category' => $request->user()->hasPermission('view_products') && $request->user()->hasPermission('edit_products'),
            'blog' => $request->user()->hasPermission('manage_blog'),
            'page' => $request->user()->hasPermission('manage_pages'),
        };
        abort_unless($allowed, 403);
        [$table, $label, $path] = StoreViews::TYPES[$kind];
        $record = DB::table($table)->where('id', $id)->first();
        abort_unless($record, 404);

        return [$record, $label, $path];
    }

    private function nextDraftField(?string $findings): ?string
    {
        $groups = json_decode($findings ?? '{}', true)['groups'] ?? [];
        $best = null;
        $points = 0;
        // Limit to fields that can be drafted from the saved product data.
        foreach (['meta_title', 'meta_description', 'short_description', 'detailed_description'] as $field) {
            $missing = array_sum(array_column(array_filter($groups[$field]['checks'] ?? [],
                fn ($check) => $check['state'] === 'failed'), 'points'));
            if ($missing > $points) {
                $best = $field;
                $points = $missing;
            }
        }

        return $best;
    }

    private function validReference(string $source, string $reference): bool
    {
        if ($source === 'merchant') {
            return (bool) preg_match('/^[0-9]{1,32}$/D', $reference);
        }
        if (preg_match('/^sc-domain:(?:[a-z0-9-]+\.)+[a-z0-9-]+$/iD', $reference)) {
            return true;
        }

        return filter_var($reference, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($reference, PHP_URL_SCHEME), ['https', 'http'], true)
            && parse_url($reference, PHP_URL_USER) === null && parse_url($reference, PHP_URL_PASS) === null
            && parse_url($reference, PHP_URL_QUERY) === null && parse_url($reference, PHP_URL_FRAGMENT) === null;
    }
}
