<?php

namespace App\Http\Controllers\Manage\Payments;

use App\Http\Controllers\Controller;
use App\Models\Manage\Payments\PaymentMethod;
use Illuminate\Http\Request;

class MethodsController extends Controller
{
    public function index()
    {
        $methods = PaymentMethod::orderBy('id')->get();
        return view('manage.payments.methods.index', compact('methods'));
    }

    public function edit($id)
    {
        $method = PaymentMethod::findOrFail($id);
        return view('manage.payments.methods.edit', compact('method'));
    }

    public function update(Request $request, $id)
    {
        $method = PaymentMethod::findOrFail($id);

        $data = $request->validate([
            'name'                   => 'required|string|max:100',
            'description'            => 'nullable|string',
            'config_key'             => 'nullable|array',
            'config_key.*'           => 'nullable|string|max:100',
            'config_value'           => 'nullable|array',
            'config_value.*'         => 'nullable|string',
            'user_input_label'       => 'nullable|string|max:255',
            'user_input_description' => 'nullable|string',
            'thumbnail'              => 'nullable|string|max:255',
        ]);

        // Unticked checkboxes are not submitted, so read them explicitly.
        $data['is_active']  = $request->boolean('is_active');
        $data['is_default'] = $request->boolean('is_default');

        // The form posts config as parallel key/value rows - rebuild the array.
        // If the rows were not submitted at all, keep the stored config as is.
        if ($request->has('config_key')) {
            $config = [];
            foreach ((array) $request->input('config_key', []) as $i => $key) {
                $key = trim((string) $key);
                if ($key === '') {
                    continue;
                }
                $config[$key] = (string) ($request->input('config_value', [])[$i] ?? '');
            }
            $data['config'] = $config;
        }
        unset($data['config_key'], $data['config_value']);

        // A default method must be active, and only one method can be default.
        if ($data['is_default']) {
            $data['is_active'] = true;
            PaymentMethod::where('id', '!=', $method->id)->update(['is_default' => false]);
        }

        // An inactive method cannot stay the default.
        if (! $data['is_active']) {
            $data['is_default'] = false;
        }

        $method->update($data);

        return redirect()->route('manage.payments.methods.index')
            ->with('success', 'Payment method updated.');
    }

    public function toggleStatus($id)
    {
        $method = PaymentMethod::findOrFail($id);
        $newActive = ! $method->is_active;
        $method->update([
            'is_active'  => $newActive,
            'is_default' => $newActive ? $method->is_default : false,
        ]);

        return redirect()->route('manage.payments.methods.index')
            ->with('success', 'Status toggled.');
    }
}
