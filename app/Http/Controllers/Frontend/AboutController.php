<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Core\Page;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function index(): View
    {
        $page = Page::active()->where('slug', 'about')->first();

        if ($page && trim(strip_tags((string) $page->content, '<img><iframe><video>')) === '') {
            $page = null;
        }

        return view('frontend.about.index', compact('page'));
    }
}
