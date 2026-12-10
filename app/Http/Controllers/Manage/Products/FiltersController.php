<?php
namespace App\Http\Controllers\Manage\Products;

use App\Http\Controllers\Controller;
use App\Support\ColorSwatch;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FiltersController extends Controller {
    public function index() {
        $groups = DB::table('su_filter_groups')->orderBy('sort_order')->orderBy('id')->get();
        $options = DB::table('su_filter_options')->orderBy('sort_order')->orderBy('id')->get()->groupBy('filter_group_id');
        return view('manage.products.filters.index', compact('groups','options'));
    }
    public function session(Request $request)
    {
        return response()->json(['token' => $request->session()->token()])
            ->header('Cache-Control', 'no-store');
    }

    public function group(Request $request)
    {
        $inline = $request->expectsJson();
        $rules = ['required', 'string', 'max:100'];
        if (! $inline) {
            $rules[] = Rule::unique('su_filter_groups', 'name');
        }

        $name = trim($request->validate(['name' => $rules])['name']);
        if ($inline && strcasecmp($name, 'Price') === 0) {
            throw ValidationException::withMessages(['name' => 'Price is reserved for the price filter.']);
        }

        $groups = DB::table('su_filter_groups');
        $matching = fn () => DB::table('su_filter_groups')->where('name', $name)->first(['id', 'name']);
        if ($inline && ($existing = $matching())) {
            return $this->groupResponse($existing->id, $existing->name, false);
        }

        try {
            $id = $groups->insertGetId([
                'name' => $name,
                'sort_order' => $groups->max('sort_order') + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($inline && ($existing = $matching())) {
                return $this->groupResponse($existing->id, $existing->name, false);
            }

            throw $exception;
        }

        return $inline ? $this->groupResponse($id, $name, true) : back()->with('success', 'Filter added.');
    }

    private function groupResponse(int $id, string $name, bool $created)
    {
        return response()->json([
            'name' => $name,
            'options' => DB::table('su_filter_options')->where('filter_group_id', $id)
                ->orderBy('sort_order')->pluck('value')->all(),
            'option_url' => route('manage.products.filters.option', $id),
            'created' => $created,
        ], $created ? 201 : 200);
    }

    public function rename(Request $request, int $id) {
        $data=$request->validate(['name'=>['required','string','max:100',Rule::unique('su_filter_groups','name')->ignore($id)]]);
        DB::transaction(function () use ($id, $data) {
            $previous=DB::table('su_filter_groups')->where('id',$id)->value('name');
            abort_unless($previous,404);
            DB::table('su_filter_groups')->where('id',$id)->update(['name'=>trim($data['name']),'updated_at'=>now()]);
            DB::table('su_product_attributes')->where('name',$previous)->update(['name'=>trim($data['name']),'slug'=>\Illuminate\Support\Str::slug($data['name'])]);
        });
        return back()->with('success','Filter and associated product attributes renamed.');
    }
    public function option(Request $request, int $id)
    {
        $group = DB::table('su_filter_groups')->where('id', $id)->first(['name']);
        abort_unless($group, 404);
        $inline = $request->expectsJson();
        $rules = ['required', 'string', 'max:120'];
        if (! $inline) {
            $rules[] = Rule::unique('su_filter_options', 'value')->where('filter_group_id', $id);
        }

        $data = $request->validate([
            'value' => $rules,
            'swatch_hex' => ['nullable', 'string', 'regex:' . ColorSwatch::HEX_PATTERN],
        ]);
        $value = trim($data['value']);
        $hex = ColorSwatch::normalize($data['swatch_hex'] ?? null);
        if ($hex !== null && !ColorSwatch::isColorGroup($group->name)) {
            throw ValidationException::withMessages(['swatch_hex' => 'Hex values are available for color filters only.']);
        }
        if ($inline && (str_contains($value, ',') || str_contains($value, ' / '))) {
            throw ValidationException::withMessages(['value' => 'Enter one value without commas or a spaced slash.']);
        }

        $options = DB::table('su_filter_options')->where('filter_group_id', $id);
        $matching = fn () => (clone $options)->where('value', $value)->value('value');
        if ($inline && ($existing = $matching()) !== null) {
            return response()->json(['value' => $existing, 'created' => false]);
        }

        try {
            DB::table('su_filter_options')->insert([
                'filter_group_id' => $id,
                'value' => $value,
                'swatch_hex' => $hex,
                'sort_order' => $options->max('sort_order') + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($inline && ($existing = $matching()) !== null) {
                return response()->json(['value' => $existing, 'created' => false]);
            }

            throw $exception;
        }

        return $inline
            ? response()->json(['value' => $value, 'created' => true], 201)
            : back()->with('success', 'Filter option added.');
    }
    public function updateSwatch(Request $request, int $id)
    {
        $option = DB::table('su_filter_options as fo')
            ->join('su_filter_groups as fg', 'fg.id', '=', 'fo.filter_group_id')
            ->where('fo.id', $id)->first(['fg.name']);
        abort_unless($option && ColorSwatch::isColorGroup($option->name), 404);

        $data = $request->validate([
            'swatch_hex' => ['present', 'nullable', 'string', 'regex:' . ColorSwatch::HEX_PATTERN],
        ]);

        DB::table('su_filter_options')->where('id', $id)->update([
            'swatch_hex' => ColorSwatch::normalize($data['swatch_hex']),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Color swatch saved.');
    }

    public function deleteOption(int $id) {
        // Do not delete values referenced by existing product attributes; these records remain usable on existing products.
        $option=DB::table('su_filter_options')->where('id',$id)->first(); abort_unless($option,404);
        $group=DB::table('su_filter_groups')->where('id',$option->filter_group_id)->first();
        if (DB::table('su_product_attribute_values as v')->join('su_product_attributes as a','a.id','=','v.attribute_id')->where('a.name',$group->name)->where('v.value',$option->value)->exists()) {
            return back()->with('error','This option is already used on a product. Remove or change the product variant first.');
        }
        DB::table('su_filter_options')->where('id',$id)->delete(); return back()->with('success','Option deleted.');
    }
    public function deleteGroup(int $id) {
        $group=DB::table('su_filter_groups')->where('id',$id)->first();abort_unless($group,404);
        if(DB::table('su_product_attributes')->where('name',$group->name)->exists()) return back()->with('error','This filter is used by products and cannot be deleted yet.');
        DB::table('su_filter_groups')->where('id',$id)->delete();return back()->with('success','Filter deleted.');
    }
}
