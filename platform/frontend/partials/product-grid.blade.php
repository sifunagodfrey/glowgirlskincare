{{-- -------------------
     Product grid (wraps onto several rows instead of the single scrolling rail).
     4 columns x 4 rows = 16 products per page on desktop; 2 columns on mobile.
------------------- --}}
<ul class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-4">
    @foreach ($railProducts as $railProduct)
        <li class="min-w-0">
            @include('frontend.partials.product-card', ['product' => $railProduct])
        </li>
    @endforeach
</ul>
