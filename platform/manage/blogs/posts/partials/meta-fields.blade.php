@if($seoPanel['enabled'])
<section class="rounded-xl border border-border bg-background p-5 shadow-sm">
    <h2 class="text-base font-semibold text-text">Search metadata</h2>
        <input type="hidden" name="seo_baseline" value="{{ old('seo_baseline', $seoPanel['fingerprint']) }}">
        <label for="blog-meta-title" class="mt-3 block text-sm font-medium text-text">Meta title</label>
        <input id="blog-meta-title" name="seo_meta_title" maxlength="160"
               value="{{ old('seo_meta_title', $seoPanel['meta']['meta_title']) }}"
               class="mt-1 w-full rounded-lg border border-border bg-white px-3 py-2 text-sm">
        <label for="blog-meta-description" class="mt-3 block text-sm font-medium text-text">Meta description</label>
        <textarea id="blog-meta-description" name="seo_meta_description" rows="3" maxlength="255"
                  class="mt-1 w-full rounded-lg border border-border bg-white px-3 py-2 text-sm">{{ old('seo_meta_description', $seoPanel['meta']['meta_description']) }}</textarea>
        <p class="mt-1 text-xs text-muted">Leave a field blank to use the default title or excerpt.</p>
    <div class="mt-3 flex flex-wrap gap-2">
        <button class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary" type="button" data-blog-regenerate="meta_title">Regenerate title</button>
        <button class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary" type="button" data-blog-regenerate="meta_description">Regenerate description</button>
    </div>
</section>
@endif
