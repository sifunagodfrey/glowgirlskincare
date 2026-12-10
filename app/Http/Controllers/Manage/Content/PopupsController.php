<?php
namespace App\Http\Controllers\Manage\Content;
use App\Http\Controllers\Controller;
use App\Models\Core\StorefrontPopup;
use App\Models\Core\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PopupsController extends Controller {
    public function index(){return view('manage.content.popups.index',['popups'=>StorefrontPopup::orderBy('position')->get(), 'popupEnabled'=>Setting::get('storefront_whatsapp_popup_enabled','1') === '1']);}
    public function create(){return view('manage.content.popups.form',['popup'=>new StorefrontPopup(), 'editing'=>false]);}
    public function edit(StorefrontPopup $popup){return view('manage.content.popups.form',['popup'=>$popup,'editing'=>true]);}
    private function fields(Request $request): array {
        $data=$request->validate(['name'=>'required|string|max:120',
        'image'=>'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:8192',
        'heading'=>'nullable|string|max:150','description'=>'nullable|string|max:255',
        'position'=>'required|integer|min:0','is_active'=>'required|boolean']);
        $data['type'] = 'promotion';
        $data['button_text'] = null;
        $data['link_url'] = null;
        unset($data['image']);
        if($request->hasFile('image')) {
            $dir=public_path('uploads/popups'); if(!is_dir($dir)) mkdir($dir,0755,true);
            $file=$request->file('image'); $name=Str::uuid().'.'.$file->extension(); $file->move($dir,$name);
            $data['image']='public/uploads/popups/'.$name;
        }
        return $data;
    }
    private function checkLimit(array $data,?StorefrontPopup $except=null):void {
        if(!($data['is_active']??false))return;
        $count=StorefrontPopup::where('is_active',true)->where('type','promotion')->when($except,fn($q)=>$q->where('id','!=',$except->id))->count();
        if($count>=4) throw ValidationException::withMessages(['is_active'=>'Only four popups can be active. Deactivate one first.']);
    }
    public function store(Request $request){
        $data=$this->fields($request);
        DB::transaction(function()use($data){ $this->checkLimit($data);StorefrontPopup::create($data); });
        return redirect()->route('manage.content.popups.index')->with('success','Popup created.');
    }
    public function update(Request $request,StorefrontPopup $popup){
        $data=$this->fields($request);
        DB::transaction(function()use($data,$popup){$this->checkLimit($data,$popup);$popup->update($data);});
        return redirect()->route('manage.content.popups.index')->with('success','Popup updated.');
    }
    public function toggle(StorefrontPopup $popup){
        DB::transaction(function()use($popup){
            if (!$popup->is_active && $popup->type !== 'promotion') {
                throw ValidationException::withMessages(['popup' => 'Save this popup as a WhatsApp promotion before activating it.']);
            }
            if (!$popup->is_active) $this->checkLimit(['is_active'=>true],$popup);
            $popup->update(['is_active'=>!$popup->is_active]);
        });
        return back()->with('success','Popup status updated.');
    }
    public function switchWhatsappPopup(Request $request)
    {
        $request->validate(['enabled' => ['required', 'boolean']]);
        Setting::put('storefront_whatsapp_popup_enabled', $request->boolean('enabled') ? '1' : '0');

        return back()->with('success', 'WhatsApp popup setting saved.');
    }

    public function destroy(StorefrontPopup $popup){$popup->delete();return back()->with('success','Popup deleted.');}
}
