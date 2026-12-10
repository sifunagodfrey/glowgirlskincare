<?php
namespace App\Http\Controllers\Manage\Content;

use App\Http\Controllers\Controller;
use App\Models\Core\Banner;
use App\Models\Manage\Products\Category;
use App\Models\Manage\Products\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BannersController extends Controller
{
    public function index() { return view('manage.content.banners.index', ['banners' => Banner::where('placement','homepage')->orderBy('position')->orderBy('id')->paginate(20)]); }
    public function create() { return view('manage.content.banners.create', ['nextPosition' => (int) Banner::where('placement','homepage')->max('position') + 1]); }
    public function edit($id) { return view('manage.content.banners.edit', ['banner' => Banner::where('placement','homepage')->findOrFail($id)]); }

    public function linkSearch(Request $request)
    {
        $q = trim((string)$request->query('q',''));
        $categories = Category::query()->when($q !== '', fn($query) => $query->where('name','like','%'.$q.'%'))
            ->orderBy('name')->limit(12)->get(['name','slug'])->map(fn($c) => ['label'=>'Category: '.$c->name,'url'=>route('frontend.categories.show',$c->slug)]);
        $products = Product::query()->where('is_active',1)->when($q !== '', fn($query) => $query->where('name','like','%'.$q.'%'))
            ->orderByDesc('id')->limit(12)->get(['name','slug'])->map(fn($p) => ['label'=>'Product: '.$p->name,'url'=>route('frontend.products.show',$p->slug)]);
        return response()->json($categories->concat($products)->values());
    }
    private function validated(Request $request, bool $new): array
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:150', 'subtitle'=>'nullable|string|max:255',
            'button_text'=>'nullable|string|max:40', 'link_url'=>'required|string|max:255',
            'image'=>[$new?'required':'nullable','image','mimes:jpeg,jpg,png,webp,avif','max:8192'],
            'position'=>'required|integer|min:0', 'is_active'=>'required|boolean',
        ]);
        foreach (['title'=>8,'subtitle'=>24,'button_text'=>5] as $field=>$max) {
            if (str_word_count((string)($data[$field]??'')) > $max) {
                throw ValidationException::withMessages([$field => "Maximum $max words allowed."]);
            }
        }
        if (!$this->safeLink($data['link_url'])) throw ValidationException::withMessages(['link_url'=>'Select a product/category or enter a site-relative path.']);
        return $data;
    }
    private function safeLink(string $url): bool
    {
        if (str_starts_with($url,'/') && !str_starts_with($url,'//')) return true;
        return str_starts_with($url, rtrim(config('app.url'), '/').'/') || str_starts_with($url, url('/').'/');
    }
    private function upload(Request $request): ?string
    {
        if (!$request->hasFile('image')) return null;
        $directory = base_path('public/uploads/banners');
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw ValidationException::withMessages(['image' => 'Unable to create the public banner upload directory. Check folder permissions.']);
        }
        $file=$request->file('image');
        $name=Str::uuid().'.'.$file->extension();
        try {
            $file->move($directory, $name);
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['image' => 'Could not save the banner in public/uploads/banners. Check folder permissions.']);
        }
        app(\App\Services\StorefrontImageOptimizer::class)->optimize($directory . DIRECTORY_SEPARATOR . $name, 1920, 1200);
        return 'public/uploads/banners/'.$name;
    }
    public function store(Request $request)
    {
        $data=$this->validated($request,true);
        unset($data['image']);
        $data['image']=$this->upload($request);
        $data['placement']='homepage';
        Banner::create($data);
        return redirect()->route('manage.content.banners.index')->with('success','Banner added.');
    }
    public function update(Request $request,$id)
    {
        $banner=Banner::where('placement','homepage')->findOrFail($id);
        $data=$this->validated($request,false);
        unset($data['image']);
        if ($request->hasFile('image')) $data['image']=$this->upload($request);
        $banner->update($data);
        return redirect()->route('manage.content.banners.index')->with('success','Banner updated.');
    }
    public function toggle($id)
    {
        $banner=Banner::where('placement','homepage')->findOrFail($id);
        $banner->update(['is_active'=>!$banner->is_active]);
        return back()->with('success','Banner status updated.');
    }
    public function destroy($id)
    {
        Banner::where('placement','homepage')->findOrFail($id)->delete();
        return back()->with('success','Banner deleted.');
    }
}
