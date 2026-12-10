{{-- ---------------
-- Client Wishlist
-- --------------- --}}
@extends('client.layouts.app')

@section('title', 'My Wishlist | Glowgirl Skincare Kenya')

@section('content')

    {{-- ---------------
    -- Page Header
    -- --------------- --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-lg font-bold text-gray-900">My Wishlist</h2>
            <p class="text-sm text-gray-500 mt-0.5">
                {{ $items->count() }} {{ Str::plural('item', $items->count()) }} saved
            </p>
        </div>
        <a href="{{ route('frontend.products') }}"
            class="text-sm font-medium text-primary hover:underline flex items-center gap-1.5">
            <i class="fas fa-plus text-xs"></i>
            Browse Products
        </a>
    </div>

    {{-- ---------------
    -- Flash Message
    -- --------------- --}}
    @if (session('success'))
        <div class="mb-5 flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 text-sm rounded-[8px] px-4 py-3">
            <i class="fas fa-check-circle text-green-500"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- ---------------
    -- Wishlist Items
    -- --------------- --}}
    @if ($items->isNotEmpty())

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                <div class="relative">
                    @include('frontend.partials.product-card', [
                        'product' => $item->product,
                        'cardVariant' => $item->variant,
                        'cardCta' => 'visible',
                        'cardLabel' => 'View product',
                    ])

                    <form method="POST" action="{{ route('client.wishlist.remove', $item->product_id) }}"
                        class="absolute right-2 top-2 z-20">
                        @csrf
                        @if ($item->variant_id !== null)
                            <input type="hidden" name="variant_id" value="{{ $item->variant_id }}">
                        @endif
                        <button type="submit" title="Remove from wishlist"
                            aria-label="Remove {{ $item->product->name }} {{ $item->variant?->storefront_variant_label }} from wishlist"
                            class="flex h-9 w-9 items-center justify-center rounded-full border border-border bg-white text-red-600 transition hover:bg-red-50">
                            <i class="fas fa-heart text-xs" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

    @else

        {{-- ---------------
        -- Empty State
        -- --------------- --}}
        <div class="text-center py-20">

            <div class="w-20 h-20 rounded-[12px] bg-red-50 flex items-center justify-center mx-auto mb-5">
                <i class="fas fa-heart text-3xl text-red-300"></i>
            </div>

            <h3 class="text-lg font-bold text-gray-900 mb-2">Your wishlist is empty</h3>

            <p class="text-sm text-gray-500 mb-6 max-w-sm mx-auto">
                Browse products and click the heart icon to save items you love.
                They'll show up here for easy access.
            </p>

            <a href="{{ route('frontend.products') }}"
                class="inline-block px-6 py-3 bg-primary text-white rounded-[12px] text-sm font-semibold hover:opacity-90 transition">
                Browse Products
            </a>

        </div>

    @endif

@endsection
