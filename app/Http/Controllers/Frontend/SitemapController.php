<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Core\Page;
use App\Models\Frontend\Blog;
use App\Models\Manage\Products\Brand;
use App\Models\Manage\Products\Category;
use App\Models\Manage\Products\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SitemapController extends Controller
{
    private const MAX_URLS = 10000;

    private const SECTIONS = [
        'categories' => 'frontend.categories.show',
        'pages' => 'frontend.pages.show',
        'products' => 'frontend.products.show',
        'brands' => 'frontend.brands.show',
        'blog' => 'frontend.blog.show',
    ];

    private const SECTION_LANDING_PAGES = [
        'categories' => ['frontend.categories'],
        'pages' => [
            'frontend.home',
            'frontend.about',
            'frontend.contact',
            'frontend.faq',
            'frontend.testimonials',
            'frontend.downloads',
            'frontend.account-deletion',
        ],
        'products' => ['frontend.products', 'frontend.limited-offers'],
        'brands' => ['frontend.brands'],
        'blog' => ['frontend.blog'],
    ];

    // These CMS slugs have their own public URLs under Pages.
    private const STANDALONE_PAGE_SLUGS = [
        'about', 'account-deletion',
    ];

    public function index(Request $request): StreamedResponse
    {
        $this->requireStorefront($request);

        $counts = [];
        foreach (array_keys(self::SECTIONS) as $section) {
            if ($section !== 'blog' || Schema::hasTable('su_blog_posts')) {
                $counts[$section] = $this->query($section)->count();
            }
        }

        return $this->xml('sitemapindex', function () use ($counts) {
            foreach ($counts as $section => $count) {
                $firstPageLimit = $this->pageLimit($section, 1);
                $pages = 1 + (int) ceil(max(0, $count - $firstPageLimit) / self::MAX_URLS);

                for ($page = 1; $page <= $pages; $page++) {
                    $this->writeLocation('sitemap', route('frontend.sitemap.section', compact('section', 'page')));
                }
            }
        });
    }

    public function section(Request $request, string $section, string $page): StreamedResponse
    {
        $this->requireStorefront($request);

        abort_unless(isset(self::SECTIONS[$section]), 404);
        abort_if($section === 'blog' && ! Schema::hasTable('su_blog_posts'), 404);
        $page = (int) $page;
        abort_if($page < 1 || $page > 50000, 404);
        $offset = $page === 1 ? 0 : $this->pageLimit($section, 1) + ($page - 2) * self::MAX_URLS;
        $query = $this->query($section);
        abort_if($page > 1 && $offset >= $query->count(), 404);

        return $this->xml('urlset', function () use ($section, $page, $offset, $query) {
            if ($page === 1) {
                foreach (self::SECTION_LANDING_PAGES[$section] as $route) {
                    $this->writeLocation('url', route($route));
                }
            }

            $records = $query->select(['id', 'slug'])->orderBy('id')
                ->offset($offset)->limit($this->pageLimit($section, $page))->cursor();
            $this->writeRecords(self::SECTIONS[$section], $records);
        });
    }

    private function pageLimit(string $section, int $page): int
    {
        return self::MAX_URLS - ($page === 1 ? count(self::SECTION_LANDING_PAGES[$section]) : 0);
    }

    private function query(string $section): Builder
    {
        $query = match ($section) {
            'products' => Product::where('is_active', true),
            'categories' => Category::query(),
            'brands' => Brand::query(),
            'blog' => Blog::published(),
            'pages' => Page::active()->whereNotIn('slug', self::STANDALONE_PAGE_SLUGS),
        };

        return $query->whereNotNull('slug')->where('slug', '!=', '');
    }

    private function writeRecords(string $route, iterable $records): void
    {
        foreach ($records as $record) {
            $this->writeLocation('url', route($route, ['slug' => $record->slug]));
        }
    }

    private function writeLocation(string $element, string $location): void
    {
        $escaped = htmlspecialchars($location, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo "  <$element><loc>$escaped</loc></$element>\n";
    }

    private function xml(string $root, callable $write): StreamedResponse
    {
        return response()->stream(function () use ($root, $write) {
            echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            echo "<$root xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
            $write();
            echo "</$root>\n";
        }, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }

    private function requireStorefront(Request $request): void
    {
        abort_if($request->getHost() === config('app.admin_domain'), 404);
    }
}
