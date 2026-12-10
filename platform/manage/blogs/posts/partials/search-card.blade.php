@php($editable = $editable ?? false)
<section id="blog-search-preview" class="rounded-xl border border-border bg-background p-5 shadow-sm" aria-labelledby="blog-search-heading">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <h2 id="blog-search-heading" class="text-base font-semibold text-text">Search preview</h2>
        @if($seoPanel['enabled'])
            @php($scoreValue = $seoPanel['report']['score'] ?? null)
            <span data-blog-score data-target="{{ \App\Services\AiSeo\BlogGrade::TARGET }}"
                  aria-label="Overall blog SEO score"
                  class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $scoreValue !== null && $scoreValue >= \App\Services\AiSeo\BlogGrade::TARGET ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-50 text-amber-900' }}">
                @if($scoreValue !== null){{ $scoreValue }}/100 · @endif{{ \App\Services\AiSeo\BlogGrade::label($scoreValue) }}
            </span>
        @endif
    </div>
    @if($seoPanel['enabled'])
        <p class="mt-1 text-xs text-muted">Aim for {{ \App\Services\AiSeo\BlogGrade::TARGET }}/100 or higher. Open the checks to see remaining improvements.</p>
    @endif
    <div class="mt-3 rounded-lg border border-border bg-white p-3">
        <p class="break-all text-xs text-muted">{{ isset($post) ? rtrim(config('app.url'), '/').'/blog/'.$post->slug : 'URL assigned when you save' }}</p>
        <p data-blog-snippet-title class="mt-1 break-words text-lg font-medium text-blue-800">{{ $seoPanel['preview']['meta_title'] ?: 'Post title' }}</p>
        <p data-blog-snippet-description class="mt-1 break-words text-sm text-slate-700">{{ $seoPanel['preview']['meta_description'] ?: 'Add a description or excerpt.' }}</p>
    </div>
    @if($editable && $seoPanel['enabled'])
        <button type="button" data-blog-check class="mt-3 rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary disabled:opacity-60">Check SEO</button>
        <p data-blog-score-status aria-live="polite" class="mt-2 text-xs text-muted"></p>
    @endif
    @if($seoPanel['enabled'])
        <ul data-blog-checks class="mt-3 space-y-1 text-xs text-muted">
            @foreach($seoPanel['report']['groups'] ?? [] as $key => $group)
                <li>
                    @php($fieldId = ['meta_title' => 'blog-meta-title', 'meta_description' => 'blog-meta-description', 'excerpt' => 'excerpt', 'content' => 'quill-editor', 'media' => 'thumbnail'][$key] ?? 'blog-search-preview')
                    <a class="font-semibold text-primary hover:underline" data-blog-field="{{ $key }}"
                       href="{{ $editable ? '' : route('manage.blogs.posts.edit', $post->id) }}#{{ $fieldId }}">
                        {{ \App\Services\AiSeo\BlogEditorSeo::FIELDS[$key] ?? ucfirst($key) }} · {{ $group['earned'] }}/{{ $group['possible'] }}
                    </a>
                    <details>
                        <summary class="cursor-pointer">Checks</summary>
                        <ul class="ml-4 mt-1 space-y-1">
                            @foreach($group['checks'] as $check)
                                <li>{{ $check['label'] }}@isset($check['measurement']) ({{ $check['measurement'] }})@endisset · {{ ucfirst(str_replace('_', ' ', $check['state'])) }}</li>
                            @endforeach
                        </ul>
                    </details>
                </li>
            @endforeach
        </ul>
        @if(isset($post) && \Illuminate\Support\Facades\Route::has('manage.ai-seo.content.edit'))
            <a class="mt-3 inline-block text-sm font-semibold text-primary hover:underline"
               href="{{ route('manage.ai-seo.content.edit', ['blog', $post->id]) }}">SEO revisions and detailed checks</a>
        @endif
    @endif
</section>
