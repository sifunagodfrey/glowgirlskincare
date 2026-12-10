<div class="flex flex-col gap-3">
    @isset($product)
        <p class="text-xs text-muted">{{ $product->is_active ? 'Published on the storefront' : 'Draft' }}</p>
    @endisset
    <div>
        <input type="hidden" name="is_backorder" value="0">
        <label class="flex items-center gap-2 text-sm font-semibold text-text">
            <input type="checkbox" name="is_backorder" value="1" class="rounded border-border text-primary"
                aria-describedby="preorder-help" @checked(old('is_backorder', $product->is_backorder ?? false))>
            Preorder
        </label>
        <p id="preorder-help" class="mt-1 text-xs text-muted">Customers can preorder this product on WhatsApp.</p>
        @error('is_backorder')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <button type="submit" name="publish_action" value="draft" formnovalidate
        class="inline-flex items-center justify-center rounded-[4px] border border-border bg-background px-5 py-3 text-sm font-semibold text-text hover:bg-border transition">
        Save as Draft
    </button>
    <button type="submit" name="publish_action" value="publish"
        class="inline-flex items-center justify-center rounded-[4px] bg-primary px-5 py-3 text-sm font-semibold text-white hover:bg-primary/90 transition">
        Publish
    </button>
    <a href="{{ $cancelUrl }}"
        class="inline-flex items-center justify-center rounded-[4px] px-5 py-2 text-sm font-medium text-muted hover:text-text transition">
        Cancel
    </a>
</div>
