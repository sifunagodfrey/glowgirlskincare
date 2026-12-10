<div id="productSpecifications" class="scroll-mt-24 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-sm font-semibold text-text">Product specifications</h3>
    </div>
    <p class="text-xs text-muted">Add the details customers should see in the product’s Description table.</p>
    <input type="hidden" name="specifications_json" value="{{ json_encode(old('specifications', $product->specifications ?? []) ?: [], JSON_INVALID_UTF8_SUBSTITUTE) }}">
    <div data-specification-rows class="space-y-3"></div>
    <button type="button" data-add-specification class="rounded-lg border border-border bg-background px-3 py-2 text-sm font-semibold text-primary">
        Add specification
    </button>
    <template data-specification-template>
        <div class="product-specification-row grid items-end gap-3">
            <label class="space-y-1 text-sm">
                <span class="block font-medium">Field name <span class="text-red-500">*</span></span>
                <input required type="text" maxlength="100" placeholder="e.g. Volume" data-spec-name
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-text">
            </label>
            <label class="space-y-1 text-sm">
                <span class="block font-medium">Value <span class="text-red-500">*</span></span>
                <input required type="text" maxlength="500" placeholder="e.g. 50 ml" data-spec-value
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-text">
            </label>
            <button type="button" data-remove-specification class="justify-self-start rounded-lg border border-border px-3 py-2 text-sm text-muted hover:text-red-600">Remove</button>
        </div>
    </template>
</div>

@push('styles')
<style>
    @media (min-width: 640px) {
        .product-specification-row {
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.5fr) auto;
        }
    }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const editor = document.getElementById('productSpecifications');
    const payload = editor.querySelector('[name="specifications_json"]');
    const rows = editor.querySelector('[data-specification-rows]');
    const template = editor.querySelector('[data-specification-template]');
    const add = editor.querySelector('[data-add-specification]');

    function sync() {
        payload.value = JSON.stringify(Array.from(rows.children, row => ({
            name: row.querySelector('[data-spec-name]').value.trim(),
            value: row.querySelector('[data-spec-value]').value.trim(),
        })));
    }

    function appendRow(data = {}) {
        const row = template.content.firstElementChild.cloneNode(true);
        const name = row.querySelector('[data-spec-name]');
        name.value = data?.name ?? '';
        row.querySelector('[data-spec-value]').value = data?.value ?? '';
        row.querySelector('[data-remove-specification]').addEventListener('click', () => {
            const sibling = row.nextElementSibling ?? row.previousElementSibling;
            row.remove();
            sync();
            (sibling?.querySelector('[data-spec-name]') ?? add).focus();
        });
        rows.append(row);
        return name;
    }

    const saved = JSON.parse(payload.value || '[]');
    if (Array.isArray(saved)) saved.forEach(appendRow);
    rows.addEventListener('input', sync);
    editor.closest('form').addEventListener('submit', sync);
    add.addEventListener('click', () => {
        appendRow().focus();
        sync();
    });
})();
</script>
@endpush
