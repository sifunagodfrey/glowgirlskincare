@php
    $value = $seoEntry?->score;
    $scorecard = $seoEntry?->findings ? json_decode($seoEntry->findings, true) : [];
    $band = $value === null ? 'Unscored' : ($scorecard['band'] ?? 'Scored');
    $color = match($band) {
        'Perfect' => 'bg-emerald-100 text-emerald-900',
        'Excellent' => 'bg-blue-100 text-blue-900',
        'Good' => 'bg-amber-100 text-amber-900',
        'Poor' => 'bg-rose-100 text-rose-900',
        default => 'bg-slate-100 text-slate-700',
    };
    $top = collect($scorecard['groups'] ?? [])->flatMap(fn ($group) => $group['checks'])
        ->first(fn ($check) => in_array($check['state'], ['failed', 'needs_review'], true));
@endphp
<div>
    @if(auth()->user()->hasPermission('edit_products'))
        <a href="{{ route('manage.products.seo.edit', $product->id) }}" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums {{ $color }} hover:underline">
            {{ $value !== null ? $value . '/100 · ' : '' }}{{ $band }}
        </a>
    @else
        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums {{ $color }}">
            {{ $value !== null ? $value . '/100 · ' : '' }}{{ $band }}
        </span>
    @endif
    @if($top && $value !== null)
        <p class="mt-1 max-w-44 text-xs text-slate-600">{{ $top['state'] === 'needs_review' ? 'Review: ' : 'Fix: ' }}{{ $top['label'] }}</p>
    @endif
</div>
