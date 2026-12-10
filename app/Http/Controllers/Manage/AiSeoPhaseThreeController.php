<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Manage\Products\Product;
use App\Services\AiSeo\ContentSeo;
use App\Services\AiSeo\ProductImport;
use App\Services\AiSeo\Providers;
use App\Services\AiSeo\TechnicalAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

final class AiSeoPhaseThreeController extends Controller
{
    public function import(Request $request, Product $product, ProductImport $imports)
    {
        $revision = $request->integer('revision') ? $imports->draft($product->id, $request->integer('revision')) : null;
        $payload = $revision ? json_decode($revision->payload, true, 512, JSON_THROW_ON_ERROR) : [];
        $saved = [];
        foreach ($product->specifications ?? [] as $spec) {
            if (is_array($spec) && is_scalar($spec['name'] ?? null) && is_scalar($spec['value'] ?? null)) {
                $saved[$imports->key((string) $spec['name'])] = (string) $spec['value'];
            }
        }

        $history = DB::table('su_seo_revisions as r')->join('su_seo_entries as e','e.id','=','r.entry_id')
            ->where(['e.content_type'=>'product','e.content_id'=>$product->id,'r.field_key'=>'product_import'])
            ->latest('r.id')->limit(8)->get(['r.id','r.status','r.created_at']);
        return view('manage.ai-seo.phase-three.import', compact('product','revision','payload','saved','history'));
    }

    public function prepareImport(Request $request, Product $product, ProductImport $imports)
    {
        $data = $request->validate([
            'url' => ['nullable','url:https','max:1000'], 'references' => ['nullable','array','max:3'],
            'references.*' => ['nullable','string','max:9000'], 'generate' => ['nullable','boolean'],
        ]);
        try {
            $revision = $imports->prepare($product, $data, $request->user()->getKey());
        } catch (\Illuminate\Database\QueryException $error) {
            throw $error;
        } catch (RuntimeException $error) {
            return back()->withInput()->withErrors(['import' => 'The source or AI service could not complete this import. Check the host, use the final HTTPS URL, or paste the source text.']);
        }

        return redirect()->route('manage.ai-seo.import.index', ['product'=>$product,'revision'=>$revision])
            ->with('success','Import prepared for review.');
    }

    public function applyImport(Request $request, Product $product, int $revision, ProductImport $imports)
    {
        $data = $request->validate([
            'name'=>['nullable','string','max:180'],'description'=>['nullable','string','max:8500'],
            'specs'=>['nullable','array','max:60'],'specs.*'=>['nullable','string','max:240'],
        ]);
        $imports->apply($product->id,$revision,$data,$request->user()->getKey());

        return redirect()->route('manage.products.seo.edit',$product)->with('success','Reviewed import applied. Store price, stock and URL were preserved.');
    }

    public function undoImport(Request $request, Product $product, int $revision, ProductImport $imports)
    {
        $imports->undo($product->id, $revision, $request->user()->getKey());
        return redirect()->route('manage.ai-seo.import.index', ['product'=>$product,'revision'=>$revision])
            ->with('success','Previous imported fields restored.');
    }

    public function contentIndex(Request $request, string $kind, ContentSeo $service)
    {
        $this->authorizeType($request,$kind);
        $label = $kind === 'category' ? 'name' : 'title';
        $term = mb_substr(trim((string)$request->string('q')),0,100);
        $items = DB::table(ContentSeo::TABLES[$kind].' as items')
            ->leftJoin('su_seo_entries as e',fn($join)=>$join->on('items.id','=','e.content_id')->where('e.content_type',$kind))
            ->when($term !== '',fn($q)=>$q->where('items.'.$label,'like','%'.$term.'%'))
            ->orderBy('items.'.$label)->select('items.id','items.'.$label.' as name','e.score')
            ->when($kind === 'blog', fn ($query) => $query->addSelect('items.title', 'items.excerpt', 'items.content', 'items.banner', 'items.thumbnail'))
            ->paginate(18)->withQueryString();
        if ($kind === 'blog') {
            $items->through(function ($item) use ($service) {
                $item->score = $service->editorReport('blog', $item)['score'];

                return $item;
            });
        }

        return view('manage.ai-seo.phase-three.content-index',compact('kind','items','term'));
    }

    public function content(Request $request, string $kind, int $item, ContentSeo $service)
    {
        $this->authorizeType($request,$kind);
        $record=$service->item($kind,$item);
        $entry=$service->entry($kind,$item)->first();
        $values=$service->view($kind,$record);
        $links=$service->links($kind,$item);
        $revisions=DB::table('su_seo_revisions')->where('entry_id',$entry?->id ?? 0)->orderByDesc('id')->paginate(10)->withQueryString();
        $revision=$request->integer('revision') ? $service->revision($kind,$item,$request->integer('revision')) : null;
        $payload=$revision ? json_decode($revision->payload,true,512,JSON_THROW_ON_ERROR) : [];
        $currentReport = $service->editorReport($kind, $record);
        $report = $revision?->findings ? json_decode($revision->findings, true, 512, JSON_THROW_ON_ERROR) : $currentReport;
        $fields=array_intersect_key(Providers::FIELDS + Providers::CONTENT_FIELDS,array_flip(ContentSeo::FIELDS[$kind]));
        $url=route(match($kind) {'blog'=>'frontend.blog.show','category'=>'frontend.categories.show','page'=>'frontend.pages.show'},$record->slug,false);

        return view('manage.ai-seo.phase-three.content',compact('kind','record','values','links','revisions','revision','payload','report','fields','url','currentReport'));
    }

    public function createContent(Request $request, string $kind, int $item, ContentSeo $service)
    {
        $this->authorizeType($request,$kind);
        $data=$request->validate(['field'=>['required',Rule::in(ContentSeo::FIELDS[$kind])],
            'action'=>['required',Rule::in(['generate','manual'])],
            'text'=>['nullable','string','max:15000','required_if:action,manual']]);
        try {
            $rev=$service->create($kind,$service->item($kind,$item),$data['field'],
                $data['action']==='manual' ? $data['text'] : null,$request->user()->getKey());
        } catch (\Illuminate\Database\QueryException $error) {
            throw $error;
        } catch (\App\Services\AiSeo\ProductCopyMismatch|\App\Services\AiSeo\BlogCriteriaMismatch $error) {
            return back()->withInput()->withErrors(['seo' => $error->getMessage()]);
        } catch (RuntimeException $error) {
            return back()->withInput()->withErrors(['seo'=>'The provider could not create a draft. Check its connection or add a manual draft.']);
        }

        return $this->contentRedirect($kind,$item,$rev,'Private content draft saved.');
    }

    public function reviewContent(Request $request, string $kind, int $item, int $revision, ContentSeo $service)
    {
        $this->authorizeType($request,$kind);
        $data=$request->validate(['text'=>['required','string','max:15000'],
            'review'=>['nullable','array'],'review.*.*'=>['nullable',Rule::in(['passed','failed'])]]);
        $service->review($kind,$item,$revision,$data['text'],$data['review']??[]);
        return $this->contentRedirect($kind,$item,$revision,'Draft checked and saved.');
    }

    public function changeContent(Request $request, string $kind, int $item, int $revision, ContentSeo $service)
    {
        $this->authorizeType($request,$kind);
        $data=$request->validate(['action'=>['required',Rule::in(['publish','undo'])],
            'hash'=>['nullable','regex:/^[a-f0-9]{64}$/D','required_if:action,publish']]);
        $undo=$data['action']==='undo';
        $service->change($kind,$item,$revision,$request->user()->getKey(),$data['hash']??null,$undo);

        return $this->contentRedirect($kind,$item,null,$undo?'Previous content restored.':'Reviewed field applied.');
    }

    public function bulk(Request $request)
    {
        $term=mb_substr(trim((string)$request->string('q')),0,80);
        $products=Product::query()->where('is_active',true)->when($term!=='',fn($q)=>$q->where('name','like','%'.$term.'%'))
            ->orderBy('name')->limit(60)->get(['id','name']);
        $ready=Schema::hasTable('su_ai_seo_bulk_items');
        $items=$ready?DB::table('su_ai_seo_bulk_items as batches')
            ->leftJoin('su_products as products','products.id','=','batches.product_id')
            ->leftJoin('su_seo_revisions as revisions','revisions.id','=','batches.revision_id')
            ->where('batches.actor_id',$request->user()->getKey())->orderByDesc('batches.id')
            ->select('batches.*','products.name as product_name','revisions.status as revision_status')->paginate(20)->withQueryString():null;
        $fields=array_intersect_key(Providers::FIELDS,array_flip(['meta_title','meta_description','short_description','detailed_description']));
        return view('manage.ai-seo.phase-three.bulk',compact('items','products','term','fields','ready'));
    }

    public function queue(Request $request)
    {
        abort_unless(Schema::hasTable('su_ai_seo_bulk_items'),503);
        $data=$request->validate(['products'=>['required','array','min:1','max:15'],
            'products.*'=>['required','integer','distinct','min:1'],
            'field'=>['required',Rule::in(['meta_title','meta_description','short_description','detailed_description'])]]);
        $actor=$request->user()->getKey();
        $products=Product::where('is_active',true)->whereKey($data['products'])->pluck('id');
        if ($products->count()!==count($data['products'])) {
            return back()->withErrors(['bulk'=>'Some products are unavailable. Select them again.']);
        }
        $lock=Cache::lock('seo-bulk-submit:'.$actor,15);
        if (!$lock->get()) return back()->withErrors(['bulk'=>'Another batch is being recorded. Try again shortly.']);
        try {
            $count=DB::table('su_ai_seo_bulk_items')->where('actor_id',$actor)->where('created_at','>=',now()->startOfDay())->count();
            if ($count+$products->count()>40) return back()->withErrors(['bulk'=>'Daily bulk limit reached (40 product drafts).']);
            $batch=Str::uuid()->toString();
            $now=now();
            $rows=$products->map(fn($id)=>['batch_id'=>$batch,'actor_id'=>$actor,'product_id'=>$id,
                'field_key'=>$data['field'],'created_at'=>$now,'updated_at'=>$now])->all();
            DB::table('su_ai_seo_bulk_items')->insert($rows);
        } finally {
            $lock->release();
        }
        return back()->with('success','Batch submitted. Refresh the list to see worker progress.');
    }

    public function audit(Request $request, TechnicalAudit $audit)
    {
        $results=[];
        if ($request->isMethod('post')) {
            $data=$request->validate(['html'=>['required','string','max:500000'],'expected'=>['nullable','url:http,https','max:1500']]);
            $results=$audit->check($data['html'],$data['expected']??null);
        }
        return view('manage.ai-seo.phase-three.audit',['results'=>$results,'duplicates'=>$audit->duplicateTitles()]);
    }

    private function authorizeType(Request $request, string $kind): void
    {
        abort_unless(isset(ContentSeo::TABLES[$kind]),404);
        $user=$request->user();
        $allowed=match($kind){
            'blog'=>$user->hasPermission('manage_blog'),
            'page'=>$user->hasPermission('manage_pages'),
            'category'=>$user->hasPermission('view_products') && $user->hasPermission('edit_products'),
        };
        abort_unless($allowed,403);
    }

    private function contentRedirect(string $kind,int $item,?int $revision,string $message)
    {
        return redirect()->route('manage.ai-seo.content.edit',array_filter(['kind'=>$kind,'item'=>$item,'revision'=>$revision]))
            ->with('success',$message);
    }
}
