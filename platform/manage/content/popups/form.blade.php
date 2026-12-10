@extends('manage.layouts.app')
@section('title',$editing?'Edit Popup':'Add Popup')
@section('content')
<p class="mb-4 text-sm text-muted">The button opens the WhatsApp number in your site contact settings.</p>
<h1 class="mb-5 text-2xl font-semibold">{{ $editing?'Edit Popup':'Add Popup' }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $editing?route('manage.content.popups.update',$popup):route('manage.content.popups.store') }}" class="max-w-4xl space-y-5 rounded-xl border border-border bg-white p-6">
@csrf @if($editing) @method('PUT') @endif
@if($errors->any())<div class="rounded-lg bg-red-50 p-3 text-red-700">{{ $errors->first() }}</div>@endif
<div class="grid gap-5 sm:grid-cols-2">
<label class="text-sm font-semibold">Internal name *<input name="name" required maxlength="120" value="{{ old('name',$popup->name) }}" class="mt-2 w-full rounded-lg border p-3"></label>
<label class="text-sm font-semibold">Heading (optional)<input name="heading" maxlength="150" value="{{ old('heading',$popup->heading) }}" class="mt-2 w-full rounded-lg border p-3"></label>
<label class="text-sm font-semibold sm:col-span-2">Description (optional)<textarea name="description" maxlength="255" rows="2" class="mt-2 w-full rounded-lg border p-3">{{ old('description',$popup->description) }}</textarea></label>
<label class="text-sm font-semibold sm:col-span-2">Image (optional, leave blank to use the Glowgirl portrait) @if($popup->image)<img class="my-2 max-h-44 rounded" src="{{ $popup->image_url }}" alt="">@endif<input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/avif" class="mt-2 block w-full rounded-lg border p-3"></label>
<label class="text-sm font-semibold">Display order<input type="number" min="0" name="position" value="{{ old('position',$popup->position??0) }}" required class="mt-2 w-full rounded-lg border p-3"></label>
<label class="text-sm font-semibold">Status<select name="is_active" class="mt-2 w-full rounded-lg border p-3"><option value="0" @selected(!old('is_active',$popup->is_active??false))>Inactive</option><option value="1" @selected(old('is_active',$popup->is_active??false))>Active</option></select></label>
</div><div class="flex justify-end gap-3"><a class="rounded-lg border px-5 py-3" href="{{ route('manage.content.popups.index') }}">Cancel</a><button class="rounded-lg bg-primary px-5 py-3 text-white">Save popup</button></div></form>

@endsection
