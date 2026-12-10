<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-5 rounded-xl border border-border bg-white p-6">
    @csrf
    @if($method === 'PUT') @method('PUT') @endif
    <p class="text-sm text-muted">Recommended image size: <strong>1440 × 864 px</strong> (5:3 ratio). Other image dimensions are accepted; images may be cropped to fit the hero area. Headline (max 8 words), description (max 24 words), and button label (max 5 words) are optional. Destination is required.</p>
    @if($errors->any()) <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div> @endif
    <div class="grid gap-5 md:grid-cols-2">
        <label class="block text-sm font-medium">H1 / Headline (optional)
            <input name="title" maxlength="150" value="{{ old('title',$banner?->title) }}" class="mt-2 w-full rounded-lg border border-border p-3" placeholder="Explore Moto G phones">
        </label>
        <label class="block text-sm font-medium">Button label (optional)
            <input name="button_text" maxlength="40" value="{{ old('button_text',$banner?->button_text) }}" class="mt-2 w-full rounded-lg border border-border p-3" placeholder="Shop now">
        </label>
        <label class="block text-sm font-medium md:col-span-2">Description / H2 (optional)
            <textarea name="subtitle" maxlength="255" rows="2" class="mt-2 w-full rounded-lg border border-border p-3">{{ old('subtitle',$banner?->subtitle) }}</textarea>
        </label>
        <div class="md:col-span-2" x-data="destinationPicker('{{ route('manage.content.link-search') }}')">
            <label class="block text-sm font-semibold">Destination URL <span class="text-red-600">*</span></label>
            <p class="my-1 text-xs text-muted">Search your categories or products and click a result; or enter a relative URL.</p>
            <input x-model="query" @input.debounce.300ms="search" placeholder="Search products or categories..." class="w-full rounded-lg border border-border p-3" autocomplete="off">
            <div x-show="results.length" class="max-h-48 overflow-y-auto rounded-lg border border-border bg-white shadow">
                <template x-for="item in results" :key="item.url">
                    <button type="button" @click="choose(item)" class="block w-full px-4 py-2 text-left text-sm hover:bg-slate-100" x-text="item.label"></button>
                </template>
            </div>
            <input name="link_url" x-model="selected" value="{{ old('link_url',$banner?->link_url) }}" required maxlength="255" placeholder="/categories/..." class="mt-2 w-full rounded-lg border border-border p-3 text-sm">
        </div>
        <label class="block text-sm font-medium md:col-span-2">Right-side hero image (1440 × 864 recommended) @if(!$banner) * @endif
            @if($banner?->image) <img src="{{ $banner->image_url }}" class="mt-2 w-full max-w-lg rounded-lg" alt="Banner preview"> @endif
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/avif" @if(!$banner) required @endif class="mt-2 block w-full rounded-lg border border-border p-3">
        </label>
        <label class="block text-sm font-medium">Display order
            <input type="number" name="position" min="0" required value="{{ old('position',$banner?->position ?? $nextPosition ?? 1) }}" class="mt-2 w-full rounded-lg border border-border p-3">
        </label>
        <label class="block text-sm font-medium">Visibility
            <select name="is_active" class="mt-2 w-full rounded-lg border border-border p-3"><option value="1" @selected(old('is_active',$banner?->is_active ?? 1)==1)>Active</option><option value="0" @selected(old('is_active',$banner?->is_active ?? 1)==0)>Inactive</option></select>
        </label>
    </div>
    <div class="flex justify-end gap-3"><a href="{{ route('manage.content.banners.index') }}" class="rounded-lg border px-5 py-3">Cancel</a><button type="submit" class="rounded-lg bg-primary px-5 py-3 font-medium text-white">Save banner</button></div>
</form>
<script>
function destinationPicker(endpoint) {
 return { query:'', selected:@json(old('link_url',$banner?->link_url)), results:[], async search(){
  if(this.query.trim().length<2){this.results=[];return;}
  try { let r=await fetch(endpoint+'?q='+encodeURIComponent(this.query),{headers:{Accept:'application/json'}});this.results= r.ok?await r.json():[]; }catch(e){this.results=[];}
 },choose(item){this.selected=item.url;this.query=item.label;this.results=[];} };
}
</script>
