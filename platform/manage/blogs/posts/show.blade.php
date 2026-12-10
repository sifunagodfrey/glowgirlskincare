@extends('manage.layouts.app')

@section('title', $post->title . ' · Blog Post')

@section('content')
    <div class="mx-auto max-w-7xl space-y-5">
        <nav aria-label="Breadcrumb" class="text-sm text-muted">
            <a class="hover:text-primary" href="{{ route('manage.blogs.posts.index') }}">Blog Posts</a>
            <span aria-hidden="true"> / </span><span>Post details</span>
        </nav>
        @if(session('success'))
            <p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900" role="status">{{ session('success') }}</p>
        @endif
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <h1 class="break-words text-2xl font-bold text-text sm:text-3xl">{{ $post->title }}</h1>
                <p class="mt-2 text-sm text-muted">
                    {{ $post->is_published ? 'Published' : 'Draft' }}
                    @if($post->category) · {{ $post->category->name }} @endif
                    · {{ number_format($post->views ?? 0) }} views in the original blog counter
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($post->is_published)
                    <a class="rounded-lg border border-border px-4 py-2 text-sm font-semibold text-text"
                       href="{{ rtrim(config('app.url'), '/').'/blog/'.$post->slug }}">View storefront post</a>
                @endif
                <a class="rounded-lg border border-border px-4 py-2 text-sm font-semibold text-primary"
                   href="{{ route('manage.blogs.posts.edit', $post->id) }}">Edit post</a>
            </div>
        </header>
        <div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <article class="min-w-0 rounded-xl border border-border bg-background p-5 shadow-sm">
                @if($post->excerpt)<p class="mb-4 text-base font-medium text-text">{{ $post->excerpt }}</p>@endif
                <div class="max-w-none overflow-x-auto break-words text-sm leading-relaxed text-text [&_h2]:mb-2 [&_h2]:mt-4 [&_h2]:text-xl [&_h2]:font-semibold [&_h3]:mt-4 [&_h3]:font-semibold [&_h4]:mt-3 [&_h4]:font-semibold [&_a]:text-primary [&_a]:underline [&_img]:max-w-full [&_ol]:list-decimal [&_ol]:pl-6 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-6">
                    {!! $previewContent !!}
                </div>
            </article>
        </div>
    </div>
@endsection
