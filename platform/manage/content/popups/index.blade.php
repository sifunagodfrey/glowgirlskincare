@extends('manage.layouts.app')
@section('title','Popups - Glowgirl Skincare Kenya Admin')
@section('content')
<div class="mb-6 flex items-center justify-between gap-3"><div><h1 class="text-2xl font-semibold">Popups</h1><p class="text-sm text-muted">The first active WhatsApp promotion by display order appears once per browser tab. The built-in design appears when no promotion is active.</p></div><a href="{{ route('manage.content.popups.create') }}" class="rounded-lg bg-primary px-5 py-3 text-white">Add popup</a></div>
<form method="POST" action="{{ route('manage.content.popups.whatsapp-setting') }}" class="mb-4">
    @csrf
    <input type="hidden" name="enabled" value="{{ $popupEnabled ? 0 : 1 }}">
    <button type="submit" class="rounded-lg border border-border px-4 py-2 text-sm font-semibold">
        {{ $popupEnabled ? 'Turn off WhatsApp popup' : 'Turn on WhatsApp popup' }}
    </button>
</form>
@if(session('success'))<p class="mb-4 rounded-lg bg-green-50 p-3">{{ session('success') }}</p>@endif
@if($errors->any())<p class="mb-4 rounded-lg bg-red-50 p-3 text-red-700">{{ $errors->first() }}</p>@endif
<div class="overflow-x-auto rounded-xl border border-border bg-white"><table class="w-full min-w-[650px] text-left text-sm"><thead class="bg-slate-50"><tr><th class="p-4">Order</th><th class="p-4">Popup</th><th class="p-4">Type</th><th class="p-4">Status</th><th class="p-4">Actions</th></tr></thead><tbody>
@forelse($popups as $popup)<tr class="border-t"><td class="p-4">{{ $popup->position }}</td><td class="p-4"><div class="flex items-center gap-3">@if($popup->image)<img class="h-12 w-20 rounded object-cover" src="{{ $popup->image_url }}" alt="">@endif<span>{{ $popup->name }}</span></div></td><td class="p-4">{{ $popup->type === 'promotion' ? 'WhatsApp' : 'Retired newsletter' }}</td><td class="p-4">{{ $popup->is_active?'Active':'Inactive' }}</td><td class="p-4"><div class="flex flex-wrap gap-3"><a class="text-primary underline" href="{{ route('manage.content.popups.edit',$popup) }}">Edit</a><form action="{{ route('manage.content.popups.toggle',$popup) }}" method="POST">@csrf<button class="text-primary underline">{{ $popup->is_active?'Deactivate':'Activate' }}</button></form><form action="{{ route('manage.content.popups.destroy',$popup) }}" method="POST" onsubmit="return confirm('Delete popup?')">@csrf @method('DELETE')<button class="text-red-600 underline">Delete</button></form></div></td></tr>
@empty<tr><td colspan="5" class="p-8 text-center text-muted">No custom popups yet. Add a WhatsApp promotion to override the built-in design.</td></tr>@endforelse
</tbody></table></div>
@endsection
