<?php

namespace App\Providers;

use App\Models\Manage\Products\Category;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewComposerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // ---------------
        // Parent categories with their children, shared with the header,
        // footer and storefront layouts. Loaded once per request even though
        // several views ask for it.
        // ---------------
        $parentCategories = null;

        View::composer(
            [
                'frontend.partials.header',
                'frontend.partials.footer',
                'frontend.layouts.app',
                'frontend.layouts.home',
            ],
            function ($view) use (&$parentCategories) {
                $parentCategories ??= Category::whereNull('parent_id')
                    ->with(['children' => fn ($q) => $q
                        ->select('id', 'name', 'slug', 'parent_id', 'featured_image')
                        ->orderBy('name')])
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug']);

                $view->with('parentCategories', $parentCategories);
            }
        );
    }
}
