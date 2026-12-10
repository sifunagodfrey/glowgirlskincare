@extends('frontend.layouts.app')

@php
    $policyTitle = request()->routeIs('frontend.terms') ? 'Terms and Conditions' : 'Privacy Policy';
@endphp

@section('title', $policyTitle . ' | ' . config('app.name'))

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-16 text-center" aria-labelledby="policy-heading">
        <h1 id="policy-heading" class="text-3xl font-bold text-text">{{ $policyTitle }}</h1>
        <p class="mt-4 text-sm text-muted">This page is currently unavailable.</p>
        <a href="{{ route('frontend.contact') }}" class="mt-5 inline-block text-sm font-semibold text-text underline">
            Contact Us
        </a>
    </section>
@endsection
