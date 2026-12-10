@php
    $report = app(\App\Services\AiSeo\ProductDrafts::class)->currentReport($product);
    $seoEntry = (object) ['score' => $report['score'], 'findings' => json_encode($report)];
    $canEditSeo = auth()->user()->hasPermission('edit_products');
    $fieldLabels = [
        'meta_title' => 'Meta title',
        'meta_description' => 'Meta description',
        'short_description' => 'Short description',
        'detailed_description' => 'Long description',
        'specifications' => 'Specifications',
        'media' => 'Media',
    ];
@endphp
<section class="mb-5 space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Product SEO</h2>
            <div class="mt-2">@include('manage.products.seo.score')</div>
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <div class="text-sm text-slate-600"><span class="font-semibold text-slate-900">{{ number_format($product->views) }}</span> store views</div>
            @if($canEditSeo)
                <a class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark" href="{{ route('manage.products.seo.edit', $product->id) }}">Open SEO editor</a>
            @endif
        </div>
    </div>
    @if($report['groups'])
        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6" aria-label="SEO scores by field">
            @foreach($report['groups'] as $field => $group)
                @php
                    $label = $fieldLabels[$field] ?? ucfirst(str_replace('_', ' ', $field));
                    $tone = !$group['possible'] ? 'text-slate-600' : ($group['earned'] === $group['possible'] ? 'text-emerald-700' : 'text-primary');
                    $points = $group['possible'] ? $group['earned'].'/'.$group['possible'] : 'Not applicable';
                    $url = $field === 'specifications'
                        ? route('manage.products.all.edit', $product->id).'#productSpecifications'
                        : route('manage.products.seo.edit', ['product' => $product->id, 'field' => $field === 'media' ? 'image_alt' : $field]).'#seo-group-'.$field;
                @endphp
                <li class="rounded-lg border border-slate-200 px-3 py-2">
                    @if($canEditSeo)
                        <a href="{{ $url }}" class="block text-xs font-semibold text-slate-700 hover:underline">{{ $label }}</a>
                    @else
                        <span class="block text-xs font-semibold text-slate-700">{{ $label }}</span>
                    @endif
                    <span class="text-sm font-bold tabular-nums {{ $tone }}">{{ $points }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
