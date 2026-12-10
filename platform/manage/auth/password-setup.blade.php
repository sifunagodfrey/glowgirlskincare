@extends('manage.layouts.auth')

@section('title', 'Set Your Password | Glowgirl Skincare Kenya')
@section('content')
<div class="mx-auto my-12 max-w-md px-5">
    <div class="space-y-5 rounded-xl border border-border bg-white p-7">
        @include('frontend.partials.wordmark')
        @if (! empty($completed))
            <h1 class="text-2xl font-bold text-text">Password set</h1>
            <p>Use your new password to sign in once your account is active.</p>
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('manage.auth.login') }}" class="underline">Admin sign-in</a>
                <a href="{{ route('login') }}" class="underline">Store sign-in</a>
            </div>
        @else
            <h1 class="text-2xl font-bold text-text">Set your password</h1>
            @if ($errors->any())
                <p class="rounded-lg bg-red-50 px-4 py-2 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
            @endif
            <form method="POST" action="{{ request()->fullUrl() }}" class="space-y-4">
                @csrf
                <label class="block text-sm font-medium">New password
                    <input name="password" type="password" minlength="12" required autocomplete="new-password"
                        class="mt-1 block w-full rounded-lg border-border">
                </label>
                <label class="block text-sm font-medium">Confirm password
                    <input name="password_confirmation" type="password" minlength="12" required autocomplete="new-password"
                        class="mt-1 block w-full rounded-lg border-border">
                </label>
                <button type="submit" class="rounded-full bg-text px-5 py-2.5 font-semibold text-white">Set Password</button>
            </form>
        @endif
    </div>
</div>
@endsection
