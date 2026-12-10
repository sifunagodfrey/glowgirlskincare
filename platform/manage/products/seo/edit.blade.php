@extends('manage.layouts.app')

@section('title', 'Product SEO · ' . $product->name)

@section('content')
    @include('manage.ai-seo.reporting.summary-card', ['reportKind' => 'product', 'reportRecord' => $product])
@php
    $card = 'min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm';
    $input = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-primary focus:outline-none';
    $primary = 'inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark disabled:opacity-50';
    $secondary = 'inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50';
    $savedText = $payload['text'] ?? '';
    $previewText = $draft?->field_key === 'meta_title' ? \App\Services\AiSeo\ProductMetaTitle::clean($savedText) : $savedText;
    $workingText = old('text', $previewText);
    $currentText = collect($values)->map(fn ($value) => app(\App\Services\AiSeo\Scorecard::class)->plain($value))->all();
    $searchUrl = config('app.url') ? rtrim(config('app.url'), '/') . '/product/' . rawurlencode($product->slug) : route('frontend.products.show', $product->slug);
@endphp
<div class="mx-auto max-w-7xl space-y-5" x-data="{ working: @js($workingText), baseline: @js($savedText), existing: @js($currentText), active: @js($draft?->field_key), busy: false }">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <nav aria-label="Products" class="flex flex-wrap gap-2 text-sm text-slate-600">
                <a class="hover:text-primary" href="{{ route('manage.products.all.index') }}">Products</a><span aria-hidden="true">/</span>
                <a class="hover:text-primary" href="{{ route('manage.products.all.show', $product->id) }}">{{ $product->name }}</a><span aria-hidden="true">/</span><span>SEO</span>
            </nav>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $product->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">Review search preview, content checks, and approved copy.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="{{ $secondary }}" href="{{ route('manage.products.all.edit', $product->id) }}">Edit product details</a>
            <a class="{{ $secondary }}" href="{{ route('manage.ai-seo.import.index', $product) }}">Import references</a>
        </div>
    </header>

    @if(session('success'))
        <p role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">{{ session('success') }}</p>
    @endif
    @if($errors->any())
        <ul role="alert" class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    <div class="grid items-start gap-4 lg:grid-cols-3">
        <div class="min-w-0 space-y-4 lg:col-span-2">
            <section class="{{ $card }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-slate-900">Search preview</h2>
                    <span class="text-xs text-slate-500">{{ $draft && in_array($draft->field_key, ['meta_title','meta_description'], true) ? 'Draft preview' : 'Published preview' }}</span>
                </div>
                <div class="mt-3 max-w-2xl rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="break-all text-xs text-slate-600">{{ $searchUrl }}</div>
                    <div class="mt-1 break-words text-xl font-medium text-blue-800" x-text="active === 'meta_title' ? working : existing.meta_title">{{ $draft?->field_key === 'meta_title' ? $workingText : $currentText['meta_title'] }}</div>
                    <p class="mt-1 break-words text-sm text-slate-700" x-text="active === 'meta_description' ? working : existing.meta_description">{{ $currentText['meta_description'] }}</p>
                </div>
            </section>

            @if($draft)
                <section class="{{ $card }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">{{ $fields[$draft->field_key][0] }} draft</h2>
                            <p class="text-sm text-slate-600">Private draft {{ $draft->provider ? 'from ' . (\App\Services\AiSeo\Providers::LABELS[$draft->provider] ?? $draft->provider) : 'written by an editor' }}</p>
                        </div>
                        <a class="text-sm font-semibold text-primary hover:underline" href="{{ route('manage.products.seo.edit', $product->id) }}">Close draft</a>
                    </div>
                    @php
                        $currentPoints = $currentReport['groups'][$draft->field_key] ?? null;
                        $draftPoints = $report['groups'][$draft->field_key] ?? null;
                    @endphp
                    <p class="mt-3 text-sm font-semibold">Page score {{ $currentReport['score'] ?? '—' }}/100 → {{ $report['score'] ?? '—' }}/100</p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <div class="min-w-0 rounded-lg bg-slate-50 p-3">
                            <h3 class="text-xs font-semibold">Current value @if($currentPoints) · {{ $currentPoints['earned'] }}/{{ $currentPoints['possible'] }} @endif</h3>
                            <p class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap break-words text-sm">{{ $currentText[$draft->field_key] ?: 'Empty' }}</p>
                        </div>
                        <div class="min-w-0 rounded-lg bg-slate-50 p-3">
                            <h3 class="text-xs font-semibold">Saved suggestion @if($draftPoints) · {{ $draftPoints['earned'] }}/{{ $draftPoints['possible'] }} @endif</h3>
                            <p class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap break-words text-sm">{{ $previewText }}</p>
                        </div>
                    </div>
                    @if(!empty($payload['formatted_html']))
                        <details class="mt-3 rounded-lg border border-slate-200 p-3">
                            <summary class="cursor-pointer text-sm font-semibold">Formatted preview</summary>
                            <div class="prose mt-2 max-w-none">{!! app(\App\Services\AiSeo\ContentHtml::class)->clean($payload['formatted_html']) !!}</div>
                        </details>
                    @endif
                    @if(!empty($payload['internal_links']))
                        <p class="mt-3 text-xs text-slate-600">Related links included</p>
                        <ul class="list-disc pl-5 text-sm">
                            @foreach($payload['internal_links'] as $link)
                                <li><a href="{{ $link['href'] }}" class="text-primary hover:underline">{{ $link['title'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                    <form id="product-seo-review" method="post" action="{{ route('manage.products.seo.review', [$product, $draft->id]) }}" class="mt-4">
                        @csrf
                        <label class="block text-sm font-semibold">Draft text
                            <textarea name="text" rows="{{ $draft->field_key === 'detailed_description' ? 10 : 4 }}" maxlength="{{ $fields[$draft->field_key][1] }}" required class="{{ $input }}" x-model="working">{{ $workingText }}</textarea>
                        </label>
                        @if($draft->field_key === 'meta_title')
                            <p class="mt-1 text-xs text-slate-600">Use the product model and a useful verified detail. Leave out location and store-name endings.</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-600"><span x-text="working.length">{{ mb_strlen($workingText) }}</span> / {{ $fields[$draft->field_key][1] }} characters</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button class="{{ $secondary }}">Save draft and rescore</button>
                        </div>
                    </form>
                    @if(isset($targets[$draft->field_key]))
                        <p class="mt-2 text-xs text-slate-600">Configured target: {{ $targets[$draft->field_key] }}.</p>
                    @endif
                    <form method="post" action="{{ route('manage.products.seo.publish', [$product, $draft->id]) }}" class="mt-3" x-data="{ applying: false }"
                          @pageshow.window="applying = false"
                          @submit="if (applying || working !== baseline) { $event.preventDefault(); } else { applying = true; }">
                        @csrf
                        <input type="hidden" name="reviewed_hash" value="{{ hash('sha256', $draft->payload) }}">
                        <button type="submit" class="{{ $primary }}" @disabled($previewText !== $savedText) :disabled="applying || working !== baseline" x-text="applying ? 'Applying…' : 'Apply reviewed draft'">Apply reviewed draft</button>
                        <p class="mt-2 text-xs text-slate-600" x-show="working !== baseline">Save the edited draft before applying it.</p>
                    </form>
                </section>
            @else
                <section class="{{ $card }}" x-data="{ field: @js(old('field', $initialField)), copy: @js(old('text','')), targets: @js($targets) }">
                    <h2 class="text-lg font-bold text-slate-900">Create a field draft</h2>
                    <p class="mt-1 text-sm text-slate-600">Choose one field. AI uses saved product information and uses the actual thumbnail for alt text.</p>
                    <form method="post" action="{{ route('manage.products.seo.draft', $product) }}" class="mt-3 space-y-3" @submit="busy = true">
                        @csrf
                        <label class="block text-sm font-semibold">Field
                            <select name="field" class="{{ $input }}" x-model="field">
                                @foreach($fields as $key => [$label, $limit])
                                    <option value="{{ $key }}" @selected(old('field', $initialField) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <p class="text-xs text-slate-600" x-show="targets[field]" x-text="'Configured target: ' + (targets[field] || '')"></p>
                        <div class="flex flex-wrap gap-2">
                            <button name="action" value="generate" class="{{ $primary }}" :aria-busy="busy" x-text="busy ? 'Working…' : 'Regenerate with AI'">Regenerate with AI</button>
                            <button type="button" class="{{ $secondary }}" @click="copy = existing[field] || ''; $refs.manual.focus()">Copy current text</button>
                        </div>
                        <label class="block text-sm font-semibold">Or write your own draft
                            <textarea name="text" rows="4" maxlength="8500" class="{{ $input }}" x-model="copy" x-ref="manual">{{ old('text') }}</textarea>
                        </label>
                        <button name="action" value="manual" class="{{ $secondary }}">Save manual draft</button>
                    </form>
                </section>
            @endif
        </div>

        <aside class="min-w-0 space-y-4">
            <section class="{{ $card }}">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <h2 class="text-lg font-bold text-slate-900">{{ $draft ? 'Draft score' : 'Current product score' }}</h2>
                    <span class="rounded-full bg-primary-light px-2.5 py-1 text-xs font-bold tabular-nums text-primary-dark">
                        {{ isset($report['score']) ? $report['score'] . '/100 · ' : '' }}{{ $report['band'] ?? 'Unscored' }}
                    </span>
                </div>
                @if(!$report['groups'])
                    <p class="mt-2 text-sm text-slate-600">Load the starter scoring profiles before auditing products.</p>
                @endif
                <div class="mt-3 space-y-2">
                    @foreach($report['groups'] as $field => $group)
                        <details id="seo-group-{{ $field }}" class="scroll-mt-24 rounded-lg border border-slate-200 p-2" @if(($draft?->field_key ?? $initialField) === ($field === 'media' ? 'image_alt' : $field)) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold text-slate-900">{{ $fields[$field][0] ?? ucfirst(str_replace('_',' ',$field)) }} · {{ $group['earned'] }}/{{ $group['possible'] }}</summary>
                            @if($field === 'specifications')
                                <a class="mt-2 inline-block text-xs font-semibold text-primary hover:underline"
                                    href="{{ route('manage.products.all.edit', $product->id) }}#productSpecifications">Edit or regenerate specifications</a>
                            @endif
                            <ul class="mt-2 space-y-2">
                                @foreach($group['checks'] as $check)
                                    <li class="flex flex-wrap items-center justify-between gap-1 text-xs text-slate-700">
                                        <span>{{ $check['label'] }}@isset($check['measurement']) ({{ $check['measurement'] }})@endisset</span>
                                        @php($reviewKey = $field . '.' . $check['key'])
                                        @if($draft && (($check['state'] === 'needs_review' && in_array($check['key'], \App\Services\AiSeo\Scorecard::MANUAL, true)) || isset($payload['reviews'][$reviewKey])))
                                            <select form="product-seo-review" name="review[{{ $field }}][{{ $check['key'] }}]" aria-label="{{ $check['label'] }}" class="rounded border border-slate-300 px-1 py-1 text-xs">
                                                <option value="">Needs review</option>
                                                <option value="passed" @selected(($payload['reviews'][$reviewKey] ?? null) === 'passed')>Confirmed</option>
                                                <option value="failed" @selected(($payload['reviews'][$reviewKey] ?? null) === 'failed')>Needs changes</option>
                                            </select>
                                        @else
                                            <span class="font-medium {{ $check['state'] === 'failed' ? 'text-rose-800' : 'text-slate-600' }}">{{ ucfirst(str_replace('_', ' ', $check['state'])) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endforeach
                </div>
                @if(!$draft)
                    <form method="post" action="{{ route('manage.products.seo.refresh', $product) }}" class="mt-3">@csrf
                        <button class="{{ $secondary }}">Save score to product list</button>
                    </form>
                @endif
            </section>
            <section class="{{ $card }}">
                <h2 class="text-lg font-bold text-slate-900">Revision history</h2>
                <ul class="mt-2 divide-y divide-slate-100">
                    @forelse($revisions as $revision)
                        <li class="py-2 text-sm">
                            @if($revision->status === 'draft')
                                <a class="font-semibold text-primary hover:underline" href="{{ route('manage.products.seo.edit', ['product' => $product, 'draft' => $revision->id, 'page' => $revisions->currentPage()]) }}">{{ $fields[$revision->field_key][0] }}</a>
                            @else
                                <span class="font-semibold text-slate-900">{{ $fields[$revision->field_key][0] }}</span>
                            @endif
                            <div class="text-xs text-slate-600">{{ ucfirst($revision->status) }} · {{ $revision->published_at ?? $revision->created_at }}</div>
                            @if($revision->status === 'published')
                                <form method="post" action="{{ route('manage.products.seo.undo', [$product, $revision->id]) }}" x-data="{}"
                                    @submit="if (!window.confirm('Restore the previous value for this field?')) $event.preventDefault()">
                                    @csrf
                                    <button class="mt-1 text-xs font-semibold text-rose-800 hover:underline">Undo publication</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="py-2 text-sm text-slate-600">No drafts or publications for this product yet.</li>
                    @endforelse
                </ul>
                <div class="mt-2">{{ $revisions->links() }}</div>
            </section>
        </aside>
    </div>
</div>
@endsection
