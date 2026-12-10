@extends('frontend.layouts.app')

@section('title', 'Payment Options | Glowgirl Skincare Kenya')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5 px-5 py-12">
        <h1 class="text-3xl font-bold text-text">Payment Options</h1>
        <p>See the payment options available for your order at checkout. Contact us for help before sending payment.</p>
        <a href="{{ route('frontend.products') }}" class="inline-flex rounded-full bg-text px-5 py-2 font-semibold text-white">Shop Skincare</a>
    </section>
@endsection
