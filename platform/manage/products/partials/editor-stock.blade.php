<div id="productInventory" data-simple-stock class="space-y-2"
    @if (old('is_variant', $product->is_variant ?? false)) hidden @endif>
    <label class="block text-sm font-semibold text-text" for="stock_quantity">
        {{ isset($product) ? 'Stock quantity' : 'Opening stock' }}
    </label>
    @php
        $currentStock = isset($product) && ! $product->is_variant ? $product->stock_quantity : null;
        $simpleStockDisabled = (bool) old('is_variant', $product->is_variant ?? false);
    @endphp
    @if (isset($product))
        <input type="hidden" name="stock_before" value="{{ old('stock_before', $currentStock) }}" @disabled($simpleStockDisabled)>
    @endif
    <input id="stock_quantity" name="stock_quantity" type="number" min="0" max="2147483647" step="1"
        value="{{ old('stock_quantity', $currentStock) }}" @disabled($simpleStockDisabled)
        class="w-full max-w-xs rounded-[4px] border border-border bg-background px-4 py-3 text-sm text-text">
    <p class="text-xs text-muted">Leave blank to always show as in stock. Enter 0 to show as out of stock.</p>
    @error('stock_quantity')<p class="text-sm text-red-500">{{ $message }}</p>@enderror
</div>
