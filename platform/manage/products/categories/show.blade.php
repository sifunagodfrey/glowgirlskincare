@extends('manage.layouts.app')
@section('title', $category->name . ' — Category Details')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <nav class="mb-3 text-sm text-muted"><a class="hover:text-primary" href="{{ route('manage.products.categories.index') }}">Categories</a> / Details</nav>
        <h1 class="text-2xl font-bold text-black">{{ $category->name }}</h1>
        <p class="mt-1 text-sm text-muted">Category details and description</p>
    </div>
    <div class="flex gap-2">
        <a class="rounded-lg border border-border px-4 py-2 text-sm" href="{{ route('manage.products.categories.index') }}">Back to Categories</a>
        <a class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white" href="{{ route('manage.products.categories.edit', $category->id) }}"><i class="fa-solid fa-pencil mr-1"></i>Edit Category</a>
    </div>
</div>
<div class="grid gap-6 lg:grid-cols-3">
    <section class="lg:col-span-2 rounded-xl border border-border bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold">Description</h2>
        @if ($category->description)
            <div class="prose max-w-none text-sm leading-relaxed text-text category-rich-description">{!! $category->description !!}</div>
        @else
            <p class="text-sm text-muted">No description has been added.</p>
        @endif
    </section>
    <aside class="space-y-5">
        <div class="rounded-xl border border-border bg-white p-6 text-sm">
            <h2 class="mb-4 font-semibold">Category information</h2>
            <dl class="space-y-3">
                <div><dt class="text-muted">ID</dt><dd class="font-medium">{{ $category->id }}</dd></div>
                <div><dt class="text-muted">Slug</dt><dd class="font-medium">{{ $category->slug }}</dd></div>
                <div><dt class="text-muted">Parent</dt><dd class="font-medium">{{ $category->parent->name ?? 'Root category' }}</dd></div>
                <div><dt class="text-muted">Products</dt><dd class="font-medium">{{ $category->products_count }}</dd></div>
                <div><dt class="text-muted">Default category</dt><dd class="font-medium">{{ $category->is_default ? 'Yes' : 'No' }}</dd></div>
            </dl>
        </div>
        @foreach (['featured_image' => ['Featured image','featured'], 'icon' => ['Icon','icons'], 'banner_image' => ['Banner image','banners']] as $field => $details)
            @if ($category->$field)
                <div class="rounded-xl border border-border bg-white p-4">
                    <h3 class="mb-2 text-sm font-semibold">{{ $details[0] }}</h3>
                    <img class="max-h-48 w-full rounded-lg object-contain" src="{{ url('public/categories/' . $details[1] . '/' . $category->$field) }}" alt="{{ $category->name }} {{ strtolower($details[0]) }}">
                </div>
            @endif
        @endforeach
        @if($category->children->isNotEmpty())
            <div class="rounded-xl border border-border bg-white p-4">
                <h3 class="mb-2 font-semibold">Subcategories</h3>
                @foreach($category->children as $child)
                    <a class="block py-1 text-sm text-primary hover:underline" href="{{ route('manage.products.categories.show', $child->id) }}">{{ $child->name }}</a>
                @endforeach
            </div>
        @endif
    </aside>
</div>
@endsection
