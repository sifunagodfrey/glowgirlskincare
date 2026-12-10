@extends('manage.layouts.app')
@section('title', 'Product SEO Opportunities')
@section('content')
    <div class="mx-auto max-w-6xl space-y-4">
        <a class="text-sm font-semibold text-primary hover:underline" href="{{ route('manage.products.all.index') }}">Back to products</a>
        <h1 class="text-2xl font-bold text-slate-900">Product SEO opportunities</h1>
        <p class="text-sm text-slate-600">Start with the lowest saved scores. Unscored products are listed next, ordered by store views.</p>
        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b border-slate-200"><th scope="col" class="p-2">Product</th><th scope="col" class="p-2">SEO and top finding</th><th scope="col" class="p-2">Store views</th><th scope="col" class="p-2">Score checked</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $product)
                        <tr>
                            <td class="p-2 font-semibold"><a class="text-primary hover:underline" href="{{ route('manage.products.seo.edit', $product->id) }}">{{ $product->name }}</a></td>
                            <td class="p-2">@include('manage.products.seo.score', ['seoEntry' => $product])</td>
                            <td class="p-2 tabular-nums">{{ number_format($product->views) }}</td>
                            <td class="p-2 whitespace-nowrap text-slate-600">{{ $product->scored_at ?? 'Not checked' }}</td>
                        </tr>
                    @empty
                        <tr><td class="p-3 text-slate-600" colspan="4">No active products need an SEO review.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $items->links() }}</div>
        </section>
    </div>
@endsection
