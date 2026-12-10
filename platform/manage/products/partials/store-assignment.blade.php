{{-- -------------------
     Store availability card for the product create / edit forms.
     Expects: $stores (id, name, code, country, status) and
              $assignedStoreIds (array of ticked store ids).
     Every store is ticked by default on create; the controller treats a
     missing stores_present field as "all stores".
------------------- --}}
@php
    $__selectedStores = old('stores_present')
        ? array_map('intval', (array) old('store_ids', []))
        : array_map('intval', $assignedStoreIds ?? []);
@endphp

<div class="rounded-[8px] border border-border bg-background p-5 space-y-3" id="storeAssignmentCard">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h3 class="text-sm font-semibold text-text">Store Availability</h3>
            <p class="text-xs text-muted mt-1">
                {{ $optionalAssignment ?? false ? 'Choose stores for this product, or leave them empty for now.' : 'Stores where this product can be sold, stocked and received. All stores are selected by default.' }}
            </p>
        </div>
        <div class="flex items-center gap-3 text-xs">
            <button type="button" class="text-primary hover:underline" data-store-all>Select all</button>
            <button type="button" class="text-muted hover:underline" data-store-none>Clear</button>
        </div>
    </div>

    <input type="hidden" name="stores_present" value="1">

    @if (($stores ?? collect())->isEmpty())
        <p class="text-sm text-muted">No stores have been created yet. New stores automatically get every product.</p>
    @else
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($stores as $store)
                <label class="flex items-center gap-2 rounded-[8px] border border-border bg-white px-3 py-2 text-sm text-text cursor-pointer hover:border-primary">
                    <input type="checkbox" name="store_ids[]" value="{{ $store->id }}" data-store-box
                        {{ in_array((int) $store->id, $__selectedStores, true) ? 'checked' : '' }}
                        class="h-4 w-4 rounded border-border text-primary focus:ring-primary" />
                    <span class="flex-1 truncate">{{ $store->name }}</span>
                    <span class="text-[11px] uppercase text-muted">{{ $store->country }}</span>
                    @if ($store->status !== 'active')
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-600">{{ $store->status }}</span>
                    @endif
                </label>
            @endforeach
        </div>
    @endif

    @error('store_ids')<p class="text-sm text-red-500">{{ $message }}</p>@enderror
    @error('store_ids.*')<p class="text-sm text-red-500">{{ $message }}</p>@enderror
</div>

<script>
    (function () {
        var card = document.getElementById('storeAssignmentCard');
        if (!card) return;
        function notifySelection() {
            card.dispatchEvent(new Event('stores-selection-updated', {bubbles: true}));
        }
        function setAll(state) {
            card.querySelectorAll('[data-store-box]').forEach(function (b) { b.checked = state; });
            notifySelection();
        }
        card.addEventListener('change', notifySelection);
        card.querySelector('[data-store-all]').addEventListener('click', function () { setAll(true); });
        card.querySelector('[data-store-none]').addEventListener('click', function () { setAll(false); });
    })();
</script>