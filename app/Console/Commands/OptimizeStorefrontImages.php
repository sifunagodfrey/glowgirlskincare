<?php
namespace App\Console\Commands;

use App\Services\StorefrontImageOptimizer;
use Illuminate\Console\Command;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

class OptimizeStorefrontImages extends Command
{
    protected $signature = 'glowgirl:images:optimize {--limit=500 : Maximum files per run} {--dry-run : Count candidates only}';
    protected $description = 'Optimize existing storefront JPEG/PNG/WebP images without changing their URLs';

    public function handle(StorefrontImageOptimizer $optimizer): int
    {
        $roots = [base_path('public/uploads'),base_path('public/categories'),base_path('uploads'),base_path('categories')];
        $limit = max(1,min(10000,(int)$this->option('limit')));
        $seen = []; $checked = 0; $optimized = 0; $saved = 0;
        foreach ($roots as $root) {
            if (!is_dir($root)) continue;
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $item) {
                if ($checked >= $limit) break 2;
                if (!$item->isFile() || $item->isLink() || !preg_match('/\.(jpe?g|png|webp)$/i',$item->getFilename())) continue;
                $path = $item->getRealPath();
                if (!$path || isset($seen[$path])) continue;
                $seen[$path] = true; $checked++;
                if ($this->option('dry-run')) continue;
                $before = filesize($path);
                if ($optimizer->optimize($path,1920,1920)) { $optimized++; clearstatcache(true,$path); $saved += max(0,$before-filesize($path)); }
            }
        }
        $this->info("Checked {$checked} images; optimized {$optimized}; saved " . round($saved/1048576,2) . ' MB.');
        return self::SUCCESS;
    }
}
