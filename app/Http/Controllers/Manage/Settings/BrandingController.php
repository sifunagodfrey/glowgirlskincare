<?php

namespace App\Http\Controllers\Manage\Settings;

use App\Http\Controllers\Controller;
use App\Models\Core\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class BrandingController extends Controller
{
    private const FILE_KEYS = ['logo_main', 'logo_white', 'logo_dark', 'site_icon', 'apple_touch_icon'];

    public function index(): View
    {
        return view('manage.settings.branding.index', [
            'values' => Setting::siteBranding(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_name'         => ['required', 'string', 'max:100'],
            'primary_color'     => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color'   => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'tertiary_color'    => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'background_color'          => ['sometimes', 'required', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'homepage_background_color' => ['sometimes', 'required', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'topbar_background_color'   => ['sometimes', 'required', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'logo_main'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'logo_white'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'logo_dark'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'site_icon'         => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,ico', 'max:1024'],
            'apple_touch_icon'  => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
        ]);

        foreach ([
            'site_name', 'primary_color', 'secondary_color', 'tertiary_color',
            'background_color', 'homepage_background_color', 'topbar_background_color',
        ] as $key) {
            if (array_key_exists($key, $validated)) {
                Setting::put($key, trim($validated[$key]));
            }
        }

        foreach (self::FILE_KEYS as $key) {
            if ($request->hasFile($key) && $request->file($key)->isValid()) {
                $oldPath = Setting::get($key);
                $newPath = $this->storeBrandAsset($request->file($key), $key);
                Setting::put($key, $newPath);
                $this->deleteOldBrandAsset($oldPath, $newPath);
            }
        }

        return redirect()->route('manage.settings.branding.index')
            ->with('success', 'Site branding updated successfully.');
    }

    private function storeBrandAsset(UploadedFile $file, string $key): string
    {
        $directory = base_path('public/uploads/branding');
        File::ensureDirectoryExists($directory);
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $filename = $key . '-' . now()->format('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $extension;
        $file->move($directory, $filename);
        app(\App\Services\StorefrontImageOptimizer::class)->optimize($directory . DIRECTORY_SEPARATOR . $filename, 1200, 1200);

        return 'public/uploads/branding/' . $filename;
    }

    private function deleteOldBrandAsset(?string $oldPath, string $newPath): void
    {
        if (!$oldPath || $oldPath === $newPath) {
            return;
        }

        if (str_starts_with($oldPath, 'public/uploads/branding/')) {
            $absolutePath = public_path(substr($oldPath, strlen('public/')));
        } elseif (str_starts_with($oldPath, 'uploads/branding/')) {
            // Compatibility with assets saved by the previous implementation.
            $absolutePath = base_path($oldPath);
        } else {
            return;
        }
        if (File::isFile($absolutePath)) {
            File::delete($absolutePath);
        }
    }
}
