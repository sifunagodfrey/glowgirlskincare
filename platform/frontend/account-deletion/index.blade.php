@extends('frontend.layouts.app')

@section('title', 'Account Deletion | Glowgirl Skincare Kenya')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5 px-5 py-12">
        <h1 class="text-3xl font-bold text-text">Request Account Deletion</h1>
        <p>Contact Glowgirl Skincare Kenya to request deletion of your account. Include the email address associated with the account so we can identify it.</p>
        <a href="{{ route('frontend.contact') }}" class="inline-flex rounded-full bg-text px-5 py-2 font-semibold text-white">Contact Support</a>
    </section>
@endsection
