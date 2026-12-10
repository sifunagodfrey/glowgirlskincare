@extends('frontend.layouts.app')

@section('title', 'Newsletter Preferences | Glowgirl Skincare Kenya')
@section('content')
<section class="mx-auto max-w-xl px-5 py-14">
    <h1 class="mb-4 text-3xl font-bold text-text">Newsletter Preferences</h1>
    @if ($unsubscribed)
        <p>You’re unsubscribed from the Glowgirl newsletter.</p>
    @else
        <p class="mb-5">Confirm that you want to stop receiving the Glowgirl newsletter.</p>
        <form method="POST" action="{{ request()->fullUrl() }}">
            @csrf
            <button type="submit" class="rounded-full bg-text px-6 py-3 font-semibold text-white">Unsubscribe</button>
        </form>
    @endif
</section>
@endsection
