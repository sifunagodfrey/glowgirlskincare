@if($seoPanel['enabled'] && !empty($seoLinks))
    <div id="blog-link-tools" class="mt-3 space-y-2 rounded-lg border border-border bg-white p-3">
        <label for="blog-link-target" class="block text-sm font-semibold">Store link</label>
        <div class="flex flex-wrap items-center gap-2">
            <select id="blog-link-target" class="min-w-0 flex-1 rounded-lg border border-border px-3 py-2 text-sm">
                @foreach($seoLinks as $link)
                    <option value="{{ $link['href'] }}" data-preview="{{ \App\Services\AiSeo\StorefrontUrls::absolute($link['href']) }}">{{ $link['title'] }}</option>
                @endforeach
            </select>
            <button type="button" data-blog-insert-link class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary">Insert link</button>
            <button type="button" data-blog-insert-link="cta" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary">Insert call to action</button>
            <a data-blog-open-link target="_blank" rel="noopener" class="text-sm font-semibold text-primary underline"
               href="{{ \App\Services\AiSeo\StorefrontUrls::absolute($seoLinks[0]['href']) }}">Open page</a>
        </div>
        <p class="text-xs text-muted">Select a phrase in the article first to use it as the link text.</p>
    </div>
@endif
