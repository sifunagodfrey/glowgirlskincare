{{-- -------------------
     Admin Google Sign-In Settings
     Turn "Continue with Google" on or off and store the OAuth credentials
------------------- --}}
@extends('manage.layouts.app')

@section('title', 'Google Sign-In - Glowgirl Skincare Kenya Admin')

@section('content')

    {{-- ---------------
    -- Breadcrumb & Page Header
    -- --------------- --}}
    <div class="mb-6">
        <nav class="text-sm text-muted mb-4" aria-label="Breadcrumb">
            <ol class="inline-flex items-center gap-2">
                <li><a href="{{ route('manage.dashboard.index') }}" class="hover:text-primary">Dashboard</a></li>
                <li>/</li>
                <li><a href="{{ route('manage.settings.security.index') }}" class="hover:text-primary">Settings</a></li>
                <li>/</li>
                <li class="text-black font-semibold">Google Sign-In</li>
            </ol>
        </nav>

        <div>
            <h1 class="text-2xl font-semibold text-black">Google Sign-In</h1>
            <p class="text-sm text-muted">Let customers sign up and log in with their Google account. The credentials are stored in the database and the secret is kept encrypted.</p>
        </div>
    </div>

    {{-- ---------------
    -- Alerts
    -- --------------- --}}
    @if (session('success'))
        <div class="mb-6 rounded-[12px] border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-[12px] border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('manage.settings.google.update') }}" enctype="multipart/form-data">
        @csrf

        {{-- On / off --}}
        <div class="bg-background border border-border rounded-[12px] p-6 shadow-sm mb-6">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="enabled" value="1" {{ old('enabled', $enabled) ? 'checked' : '' }}
                       class="mt-1 h-4 w-4 accent-primary">
                <span>
                    <span class="block text-sm font-semibold text-black">Enable Continue with Google</span>
                    <span class="block text-xs text-muted mt-0.5">Shows a Google button on the customer login and sign-up pages. Admin accounts keep using the admin login.</span>
                </span>
            </label>
        </div>

        {{-- Redirect URI --}}
        <div class="bg-background border border-border rounded-[12px] p-6 shadow-sm mb-6"
             x-data="{ copied: false }">
            <h2 class="text-lg font-semibold text-black">Authorised redirect URI</h2>
            <p class="text-sm text-muted mt-1">Add this exact address under <strong>Authorised redirect URIs</strong> on your OAuth client in Google Cloud Console.</p>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <input type="text" readonly value="{{ $redirectUri }}" x-ref="uri"
                       class="w-full rounded-[8px] border border-border bg-white px-4 py-2.5 text-sm text-text">
                <button type="button"
                        @click="navigator.clipboard.writeText($refs.uri.value); copied = true; setTimeout(() => copied = false, 1500)"
                        class="rounded-[8px] border border-border bg-background px-4 py-2.5 text-sm font-medium text-text hover:bg-slate-100">
                    <span x-show="!copied">Copy</span><span x-show="copied" x-cloak>Copied</span>
                </button>
            </div>
        </div>

        {{-- Credentials --}}
        <div class="bg-background border border-border rounded-[12px] p-6 shadow-sm mb-6 space-y-5">
            <h2 class="text-lg font-semibold text-black">Credentials</h2>

            <div>
                <label for="client_id" class="block text-sm font-medium text-text mb-1.5">Client ID</label>
                <input id="client_id" name="client_id" type="text" value="{{ old('client_id', $clientId) }}"
                       autocomplete="off" placeholder="1234567890-abc123.apps.googleusercontent.com"
                       class="w-full rounded-[8px] border border-border bg-background px-4 py-3 text-sm text-text outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
            </div>

            <div>
                <label for="client_secret" class="block text-sm font-medium text-text mb-1.5">Client Secret</label>
                <input id="client_secret" name="client_secret" type="password" autocomplete="new-password"
                       placeholder="{{ $hasSecret ? 'A secret is saved. Leave blank to keep it.' : 'Paste the client secret' }}"
                       class="w-full rounded-[8px] border border-border bg-background px-4 py-3 text-sm text-text outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                @if ($hasSecret)
                    <p class="mt-1 text-xs text-emerald-700"><i class="fas fa-lock text-[10px]"></i> Saved (encrypted). It is never displayed again.</p>
                @endif
            </div>

            <div class="border-t border-border pt-5">
                <label for="credentials_file" class="block text-sm font-medium text-text mb-1.5">Or upload the Google credentials file (.json)</label>
                <input id="credentials_file" name="credentials_file" type="file" accept=".json,application/json"
                       class="w-full rounded-[8px] border border-border bg-background px-4 py-3 text-sm text-text file:mr-3 file:rounded-[8px] file:border-none file:bg-primary file:px-3 file:py-2 file:text-white file:font-semibold file:cursor-pointer">
                <p class="mt-1 text-xs text-muted">The file you download from Google Cloud Console (Credentials &gt; your OAuth client &gt; Download JSON). It fills in the Client ID and Secret above, and the file itself is not kept.</p>
            </div>
        </div>

        {{-- How to get credentials --}}
        <div class="bg-background border border-border rounded-[12px] p-6 shadow-sm mb-6">
            <h2 class="text-lg font-semibold text-black">How to get the credentials</h2>
            <ol class="mt-3 list-decimal list-inside space-y-1.5 text-sm text-text">
                <li>Open Google Cloud Console, create or choose a project, and set up the OAuth consent screen.</li>
                <li>Go to <strong>Credentials &gt; Create credentials &gt; OAuth client ID</strong> and choose <strong>Web application</strong>.</li>
                <li>Under <strong>Authorised redirect URIs</strong>, add the address shown above.</li>
                <li>Copy the Client ID and Client Secret here, or download the JSON and upload it.</li>
                <li>Tick <strong>Enable Continue with Google</strong> and save.</li>
            </ol>
        </div>

        <div class="flex items-center justify-between">
            @if ($clientId || $hasSecret)
                <button type="submit" form="clear-google" onclick="return confirm('Remove the saved Google credentials and switch Google sign-in off?')"
                        class="rounded-[8px] border border-red-200 px-4 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50">
                    Remove credentials
                </button>
            @else
                <span></span>
            @endif

            <button type="submit"
                    class="rounded-[8px] bg-primary px-6 py-2.5 text-sm font-semibold text-white hover:opacity-90">
                Save Settings
            </button>
        </div>
    </form>

    <form id="clear-google" method="POST" action="{{ route('manage.settings.google.clear') }}" class="hidden">
        @csrf
    </form>

@endsection
