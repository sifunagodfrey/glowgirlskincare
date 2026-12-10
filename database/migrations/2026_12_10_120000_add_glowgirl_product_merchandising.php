<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Include constraints in each CREATE so retries can reuse complete tables.
        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS su_product_relationships (
                product_id INT UNSIGNED NOT NULL,
                related_product_id INT UNSIGNED NOT NULL,
                relationship_type ENUM('related', 'complementary') NOT NULL,
                position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (product_id, related_product_id, relationship_type),
                CHECK (product_id <> related_product_id),
                KEY su_product_relationships_display_idx (product_id, relationship_type, position),
                CONSTRAINT su_product_relationships_product_fk
                    FOREIGN KEY (product_id) REFERENCES su_products (id) ON DELETE CASCADE,
                CONSTRAINT su_product_relationships_related_fk
                    FOREIGN KEY (related_product_id) REFERENCES su_products (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS su_product_purposes (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL UNIQUE,
                position SMALLINT UNSIGNED NOT NULL DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS su_product_purpose (
                product_id INT UNSIGNED NOT NULL,
                purpose_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (product_id, purpose_id),
                KEY su_product_purpose_filter_idx (purpose_id, product_id),
                CONSTRAINT su_product_purpose_product_fk
                    FOREIGN KEY (product_id) REFERENCES su_products (id) ON DELETE CASCADE,
                CONSTRAINT su_product_purpose_purpose_fk
                    FOREIGN KEY (purpose_id) REFERENCES su_product_purposes (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        // One MariaDB/MySQL ALTER preserves existing media and can be skipped on retry.
        if (! Schema::hasColumn('su_media', 'youtube_video_id')) {
            DB::statement(<<<'SQL'
                ALTER TABLE su_media
                    MODIFY file_path VARCHAR(255) NULL,
                    ADD source ENUM('upload', 'youtube') NOT NULL DEFAULT 'upload',
                    ADD youtube_video_id CHAR(11) NULL
                SQL);
        }

        DB::transaction(function () {
            DB::table('su_product_purposes')->insertOrIgnore([
                ['name' => 'Face', 'slug' => 'face', 'position' => 10],
                ['name' => 'Body', 'slug' => 'body', 'position' => 20],
                ['name' => 'Lips', 'slug' => 'lips', 'position' => 30],
                ['name' => 'Eye Area', 'slug' => 'eye-area', 'position' => 40],
                ['name' => 'Hands & Feet', 'slug' => 'hands-and-feet', 'position' => 50],
            ]);

            // Seed by slug so the migration also works without the starter catalog.
            $faceProductSlugs = [
                'collagen-night-wrapping-mask',
                'soothing-oat-sheet-mask',
                'gentle-pha-exfoliating-toner',
                'gentle-low-ph-gel-cleanser',
                'centella-cleansing-oil',
                'niacinamide-zinc-serum',
                'vitamin-c-glow-serum',
                'hyaluronic-acid-panthenol-serum',
                'ceramide-barrier-cream',
                'lightweight-cica-gel-cream',
            ];

            $productIds = DB::table('su_products')
                ->whereIn('slug', $faceProductSlugs)
                ->pluck('id', 'slug');
            $faceId = DB::table('su_product_purposes')->where('slug', 'face')->value('id');

            foreach ($productIds as $productId) {
                DB::table('su_product_purpose')->insertOrIgnore([
                    'product_id' => $productId,
                    'purpose_id' => $faceId,
                ]);
            }

            $maskId = $productIds->get('collagen-night-wrapping-mask');
            if ($maskId === null) {
                return;
            }

            $recommendations = [
                ['soothing-oat-sheet-mask', 'related', 10],
                ['gentle-low-ph-gel-cleanser', 'complementary', 10],
                ['ceramide-barrier-cream', 'complementary', 20],
            ];

            foreach ($recommendations as [$slug, $type, $position]) {
                $relatedProductId = $productIds->get($slug);
                if ($relatedProductId !== null) {
                    DB::table('su_product_relationships')->insertOrIgnore([
                        'product_id' => $maskId,
                        'related_product_id' => $relatedProductId,
                        'relationship_type' => $type,
                        'position' => $position,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('su_media', 'youtube_video_id')) {
            // Keep YouTube media references when restoring the old file_path column.
            DB::table('su_media')
                ->where('source', 'youtube')
                ->whereNotNull('youtube_video_id')
                ->whereNull('file_path')
                ->update([
                    'file_path' => DB::raw("CONCAT('https://www.youtube.com/watch?v=', youtube_video_id)"),
                ]);

            if (DB::table('su_media')->whereNull('file_path')->exists()) {
                throw new \RuntimeException('Resolve media rows without a file path before rolling back.');
            }

            DB::statement(<<<'SQL'
                ALTER TABLE su_media
                    MODIFY file_path VARCHAR(255) NOT NULL,
                    DROP COLUMN youtube_video_id,
                    DROP COLUMN source
                SQL);
        }

        Schema::dropIfExists('su_product_purpose');
        Schema::dropIfExists('su_product_purposes');
        Schema::dropIfExists('su_product_relationships');
    }
};
