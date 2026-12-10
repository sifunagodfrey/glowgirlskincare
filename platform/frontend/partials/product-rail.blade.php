@component('frontend.partials.scroll-rail', ['railLabel' => 'products'])
    @foreach ($railProducts as $railProduct)
        <li class="min-w-0 snap-start scroll-ml-1">
            @include('frontend.partials.product-card', ['product' => $railProduct])
        </li>
    @endforeach
@endcomponent
