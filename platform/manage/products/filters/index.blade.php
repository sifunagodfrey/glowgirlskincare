@extends('manage.layouts.app')

@section('title', 'Product Filters')

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-text">Product Filters</h1>
                <p class="text-sm text-muted">Manage the standard options used for product variants and category filtering.</p>
            </div>
            <a href="{{ route('manage.products.categories.index') }}" class="text-sm text-primary">Categories</a>
        </div>

        @if (session('success'))
            <div class="rounded-lg bg-green-50 p-3 text-green-800">{{ session('success') }}</div>
        @endif
        @if (session('error') || $errors->any())
            <div class="rounded-lg bg-red-50 p-3 text-red-800">{{ session('error') ?? $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('manage.products.filters.group') }}"
            class="flex flex-wrap gap-2 rounded-xl border border-border bg-white p-4">
            @csrf
            <input name="name" required maxlength="100" placeholder="New filter name (e.g. Screen Size)"
                class="flex-1 rounded-lg border border-border px-3 py-2">
            <button class="rounded-lg bg-primary px-4 py-2 text-white">Add Filter</button>
        </form>

        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($groups as $group)
                @php $isColor = \App\Support\ColorSwatch::isColorGroup($group->name); @endphp
                <section data-filter-group class="min-w-0 space-y-4 rounded-xl border border-border bg-white p-5">
                    <div class="flex items-start justify-between gap-3">
                        <form method="POST" action="{{ route('manage.products.filters.rename', $group->id) }}"
                            class="flex flex-1 gap-2">
                            @csrf
                            @method('PUT')
                            <input name="name" aria-label="Filter name"
                                class="w-full min-w-0 rounded-lg border border-border px-3 py-2 font-bold" value="{{ $group->name }}">
                            <button class="text-sm text-primary">Save</button>
                        </form>
                        <form method="POST" action="{{ route('manage.products.filters.deleteGroup', $group->id) }}"
                            onsubmit="return confirm('Delete this filter and its available options?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-sm text-red-600">Delete</button>
                        </form>
                    </div>

                    @if ($isColor)
                        <p class="text-xs text-muted">Paste a hex value or use the picker. Clear the field and save to use the automatic color.</p>
                    @endif

                    <div data-filter-search-controls hidden>
                        <label for="filter-search-{{ $group->id }}" class="sr-only">Search {{ $group->name }} values</label>
                        <input id="filter-search-{{ $group->id }}" type="search" data-filter-search autocomplete="off"
                            placeholder="Search {{ $group->name }} values"
                            aria-controls="filter-values-{{ $group->id }}"
                            class="w-full rounded-lg border border-border px-3 py-2 text-sm">
                        <p data-filter-status role="status" class="mt-1.5 text-xs text-muted"></p>
                    </div>

                    <div class="max-h-72 overflow-auto">
                        <table id="filter-values-{{ $group->id }}" class="w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-muted">
                                    <th class="py-2">Value</th>
                                    @if ($isColor)
                                        <th class="py-2 pl-2">Swatch</th>
                                    @endif
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($options->get($group->id, collect()) as $opt)
                                    <tr data-filter-value="{{ $opt->value }}" class="border-b border-border">
                                        <td class="py-2">{{ $opt->value }}</td>
                                        @if ($isColor)
                                            <td class="p-2">
                                                <form method="POST" action="{{ route('manage.products.filters.swatch', $opt->id) }}"
                                                    class="flex items-center gap-2">
                                                    @csrf
                                                    @method('PUT')
                                                    @include('manage.products.filters.swatch-fields', [
                                                        'swatchHex' => $opt->swatch_hex,
                                                        'automaticHex' => \App\Support\ColorSwatch::resolve($opt->value),
                                                        'swatchLabel' => $opt->value,
                                                    ])
                                                    <button class="text-xs font-semibold text-primary hover:underline"
                                                        aria-label="Save swatch for {{ $opt->value }}">Save</button>
                                                </form>
                                            </td>
                                        @endif
                                        <td class="text-right">
                                            <form method="POST" action="{{ route('manage.products.filters.deleteOption', $opt->id) }}"
                                                onsubmit="return confirm('Delete this value?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="text-red-600 hover:underline">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <form method="POST" action="{{ route('manage.products.filters.option', $group->id) }}"
                        class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="value" required maxlength="120" placeholder="Add option"
                            class="min-w-[8rem] flex-1 rounded-lg border border-border px-3 py-2 text-sm">
                        @if ($isColor)
                            @include('manage.products.filters.swatch-fields', [
                                'swatchHex' => null,
                                'automaticHex' => null,
                                'swatchLabel' => 'new option',
                            ])
                        @endif
                        <button class="rounded-lg bg-primary px-4 py-2 text-sm text-white">Add</button>
                    </form>
                </section>
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const normalizeFilterValue = value => value.toLowerCase().normalize('NFKD')
            .replace(/[\p{M}\s]/gu, '');

        document.querySelectorAll('[data-filter-group]').forEach(group => {
            const controls = group.querySelector('[data-filter-search-controls]');
            const search = controls.querySelector('[data-filter-search]');
            const status = controls.querySelector('[data-filter-status]');
            const values = Array.from(group.querySelectorAll('[data-filter-value]'), row => ({
                row,
                label: normalizeFilterValue(row.dataset.filterValue),
            }));

            function updateValues() {
                const term = normalizeFilterValue(search.value);
                let shown = 0;

                values.forEach(({ row, label }, index) => {
                    row.hidden = term ? !label.includes(term) : index >= 5;
                    if (!row.hidden) shown++;
                });

                if (term) {
                    status.textContent = shown === 0 ? 'No matching values.' : shown + (shown === 1 ? ' match' : ' matches');
                } else {
                    status.textContent = shown === 0 ? 'No values added yet.' : 'Showing ' + shown + ' of ' + values.length + ' values';
                }
            }

            search.addEventListener('input', updateValues);
            updateValues();
            controls.hidden = false;
        });

        document.querySelectorAll('[data-swatch-fields]').forEach(fields => {
            const picker = fields.querySelector('[data-swatch-picker]');
            const input = fields.querySelector('[data-swatch-hex]');

            picker.addEventListener('input', () => {
                input.value = picker.value.toUpperCase();
            });

            input.addEventListener('input', () => {
                const value = input.value.trim().replace(/^#/, '');
                if (!value) {
                    picker.value = fields.dataset.fallback || '#808080';
                } else if (/^[0-9a-f]{3}$/i.test(value)) {
                    picker.value = '#' + value.replace(/./g, digit => digit + digit);
                } else if (/^[0-9a-f]{6}$/i.test(value)) {
                    picker.value = '#' + value;
                }
            });
        });
    </script>
@endpush
