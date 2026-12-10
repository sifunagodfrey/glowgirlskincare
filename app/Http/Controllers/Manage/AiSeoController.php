<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Manage\Products\Product;
use App\Services\AiSeo\Activity;
use App\Services\AiSeo\AiSeoStatus;
use App\Services\AiSeo\ProductDrafts;
use App\Services\AiSeo\ProviderCredentials;
use App\Services\AiSeo\Providers;
use App\Services\AiSeo\Rules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

final class AiSeoController extends Controller
{
    public const TABS = [
        'overview' => 'Overview', 'drafts' => 'Draft Lab', 'rules' => 'Scoring Rules',
        'examples' => 'Examples', 'providers' => 'Providers', 'activity' => 'Activity',
    ];
    public const TYPES = ['product' => 'Products', 'category' => 'Categories', 'blog' => 'Blogs', 'page' => 'Content pages'];
    public const EXAMPLE_FIELDS = [
        'meta_title' => 'Meta title', 'meta_description' => 'Meta description',
        'short_description' => 'Short description', 'detailed_description' => 'Long description',
        'description' => 'Category description', 'content' => 'Page or blog content', 'excerpt' => 'Excerpt',
        'image_alt' => 'Image alt text',
    ];

    public function index(
        Request $request,
        Rules $rules,
        ProductDrafts $drafts,
        Providers $providers,
        AiSeoStatus $status,
        ?string $section = null,
    ) {
        $query = $request->query();
        if ($section === null && array_key_exists('tab', $query)) {
            $legacyTab = $query['tab'];
            abort_unless(is_string($legacyTab) && isset(self::TABS[$legacyTab]), 404);
            unset($query['tab'], $query['section']);

            return redirect()->route('manage.ai-seo.section', ['section' => $legacyTab] + $query);
        }

        $enabled = $status->enabled();
        $tabs = $enabled ? self::TABS : array_intersect_key(self::TABS, ['providers' => true, 'activity' => true]);
        $tab = $section ?? ($enabled ? 'overview' : 'providers');
        if (!isset($tabs[$tab])) {
            return redirect()->route('manage.ai-seo.section', ['section' => 'providers']);
        }

        $data = ['tab' => $tab, 'tabs' => $tabs, 'types' => self::TYPES, 'enabled' => $enabled,
            'fields' => Providers::FIELDS, 'exampleFields' => self::EXAMPLE_FIELDS];

        if ($tab === 'overview') {
            $data['providers'] = $providers->settings();
            $data['stats'] = [
                'Private drafts' => $drafts->query()->count(),
                'Active examples' => DB::table('su_ai_seo_examples')->where('is_active', true)->count(),
                'Scoring profiles' => $rules->profiles()->count(),
            ];
            $data['events'] = $this->events()->limit(6)->get();
        } elseif ($tab === 'providers') {
            $data['providers'] = $providers->settings();
        } elseif ($tab === 'examples') {
            $data['examples'] = DB::table('su_ai_seo_examples')->latest('id')->paginate(12)->withQueryString();
            $data['example'] = DB::table('su_ai_seo_examples')->find($request->integer('example'));
        } elseif ($tab === 'rules') {
            $data['profiles'] = $rules->profiles();
            $data['profile'] = $data['profiles']->firstWhere('id', $request->integer('rule')) ?? $data['profiles']->first();
            $data['criteria'] = $this->decode($data['profile']?->criteria);
        } elseif ($tab === 'drafts') {
            $q = mb_substr(trim((string) $request->string('q')), 0, 80);
            $data['products'] = Product::where('is_active', true)->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
                ->orderBy('name')->limit(30)->get(['id', 'name']);
            $data['selectedProduct'] = Product::where('is_active', true)->find($request->integer('product'), ['id', 'name']);
            $data['q'] = $q;
            $data['draftList'] = $drafts->query()->leftJoin('su_products as products', 'products.id', '=', 'entries.content_id')
                ->addSelect('products.name as product_name')->latest('revisions.id')->paginate(8)->withQueryString();
            $data['draft'] = $request->integer('draft') ? $drafts->find($request->integer('draft')) : null;
            $data['payload'] = $this->decode($data['draft']?->payload);
            $data['previous'] = $this->decode($data['draft']?->previous_values);
            $data['report'] = $this->decode($data['draft']?->findings);
        } else {
            $data['events'] = $this->events()->paginate(25);
        }

        return view('manage.ai-seo.index', $data);
    }

    public function saveStatus(Request $request, AiSeoStatus $status, Activity $activity)
    {
        $enabled = (bool) $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        DB::transaction(function () use ($enabled, $status, $activity, $request) {
            $status->save($enabled);
            $activity->add($request->user()->getKey(), $enabled ? 'feature.enabled' : 'feature.disabled');
        });

        return $this->done('providers', $enabled ? 'AI SEO is on.' : 'AI SEO is off.');
    }

    public function saveProviders(Request $request, Providers $providers, Activity $activity)
    {
        $validation = [];
        foreach (Providers::LABELS as $id => $label) {
            $validation["providers.$id.enabled"] = ['required', 'boolean'];
            $validation["providers.$id.model"] = ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9_.:-]+$/'];
        }
        $settings = $request->validate($validation)['providers'];
        foreach ($settings as &$values) {
            $values['enabled'] = (bool) $values['enabled'];
        }
        unset($values);
        DB::transaction(function () use ($providers, $settings, $activity, $request) {
            $providers->save($settings);
            $activity->add($request->user()->getKey(), 'providers.saved');
        });

        return $this->done('providers', 'Provider settings saved.');
    }

    public function saveKey(Request $request, string $provider, ProviderCredentials $credentials, Activity $activity)
    {
        // Read from the POST body and discard the raw field before redirecting or writing.
        $submitted = $request->request->all()['password'] ?? null;
        $request->request->remove('password');
        $key = is_string($submitted) ? trim($submitted) : '';
        unset($submitted);

        if (!preg_match('/^[!-~]{12,1024}$/D', $key)) {
            return $this->providerError('Enter the API key without spaces or line breaks.');
        }

        DB::transaction(function () use ($credentials, $provider, $key, $request, $activity) {
            $credentials->store($provider, $key);
            $activity->add($request->user()->getKey(), 'provider.key_saved', ['provider' => $provider]);
        });

        return $this->done('providers', Providers::LABELS[$provider].' API key saved.');
    }

    public function removeKey(Request $request, string $provider, ProviderCredentials $credentials, Activity $activity)
    {
        $removed = DB::transaction(function () use ($credentials, $provider, $request, $activity) {
            if (!$credentials->remove($provider)) {
                return false;
            }

            $activity->add($request->user()->getKey(), 'provider.key_removed', ['provider' => $provider]);
            return true;
        });

        return $this->done('providers', $removed
            ? Providers::LABELS[$provider].' API key removed.'
            : 'There was no saved API key for this provider.');
    }

    public function test(Request $request, string $provider, Providers $providers, Activity $activity)
    {
        try {
            $providers->test($provider);
        } catch (RuntimeException|\JsonException|\Illuminate\Http\Client\ConnectionException|\Illuminate\Http\Client\RequestException $error) {
            $reason = $providers->failureCode($error);
            $activity->add($request->user()->getKey(), 'provider.test_failed', ['provider' => $provider, 'result' => $reason]);
            return back()->withErrors(['provider' => 'Connection test failed. '.$reason.'. Check the saved model, enablement, and API key.']);
        }

        $activity->add($request->user()->getKey(), 'provider.test_passed', ['provider' => $provider]);
        return $this->done('providers', Providers::LABELS[$provider].' connection verified.');
    }

    public function saveExample(Request $request, Activity $activity)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'min:1'], 'title' => ['required', 'string', 'max:160'],
            'content_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'field_key' => ['nullable', Rule::in(array_keys(self::EXAMPLE_FIELDS))],
            'example_text' => ['required', 'string', 'max:12000'],
            'source_url' => ['nullable', 'url:http,https', 'max:2000'], 'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($data, $request, $activity) {
            $table = DB::table('su_ai_seo_examples');
            $actor = $request->user()->getKey();
            $id = $data['id'] ?? null;
            unset($data['id']);
            $data += ['updated_by' => $actor, 'updated_at' => now()];
            if ($id) {
                abort_unless((clone $table)->where('id', $id)->lockForUpdate()->first(), 404);
                $table->where('id', $id)->update($data);
            } else {
                $id = $table->insertGetId($data + [
                    'created_by' => $actor, 'created_at' => now(), 'tags' => '["style-only"]',
                ]);
            }
            $activity->add($actor, 'example.saved', ['id' => $id]);
        });

        return $this->done('examples', 'Writing example saved.');
    }

    public function publishRule(Request $request, int $rule, Rules $rules)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'points' => ['required', 'array'],
            'parameters' => ['nullable', 'array']]);
        $rules->publish($rule, $data['name'], $data['points'], $data['parameters'] ?? [], $request->user()->getKey());

        return $this->done('rules', 'A new scoring profile version was published.');
    }

    public function generate(Request $request, ProductDrafts $drafts, Activity $activity)
    {
        $data = $request->validate(['product' => ['required', 'integer', 'min:1'],
            'field' => ['required', Rule::in(array_keys(Providers::FIELDS))]]);
        $product = Product::where('is_active', true)->findOrFail($data['product']);
        try {
            $id = $drafts->generate($product, $data['field'], $request->user()->getKey());
        } catch (\Illuminate\Database\QueryException $error) {
            throw $error;
        } catch (RuntimeException $error) {
            $activity->add($request->user()->getKey(), 'draft.generation_failed', ['product_id' => $product->id, 'field' => $data['field']]);
            return back()->withErrors(['draft' => 'Generation failed. Check provider access, model settings, and Activity.']);
        }

        return redirect()->route('manage.ai-seo.section', ['section' => 'drafts', 'draft' => $id, 'product' => $product->id])
            ->with('success', 'Private draft saved and scored.');
    }

    public function review(Request $request, int $draft, ProductDrafts $drafts)
    {
        $data = $request->validate(['review' => ['nullable', 'array'],
            'review.*.*' => ['nullable', Rule::in(['passed', 'failed'])]]);
        $drafts->review($draft, $data['review'] ?? [], $request->user()->getKey());
        return redirect()->route('manage.ai-seo.section', ['section' => 'drafts', 'draft' => $draft])
            ->with('success', 'Draft checks updated.');
    }

    private function events()
    {
        return DB::table('su_ai_seo_activity as activity')->leftJoin('su_users as users', 'users.id', '=', 'activity.actor_id')
            ->select('activity.*', 'users.first_name', 'users.last_name')->latest('activity.id');
    }

    private function providerError(string $message)
    {
        return redirect()->route('manage.ai-seo.section', ['section' => 'providers'])->withErrors(['provider' => $message]);
    }

    private function done(string $tab, string $message)
    {
        return redirect()->route('manage.ai-seo.section', ['section' => $tab])->with('success', $message);
    }

    private function decode(?string $value): array
    {
        return $value ? json_decode($value, true, 512, JSON_THROW_ON_ERROR) : [];
    }
}
