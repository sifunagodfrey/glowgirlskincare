<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds the 28 skincare products from the product catalog, plus any missing
 * brands and categories.
 *
 * Mirrors ProductsController@createProduct for every auto-generated field:
 *  - slug : Str::slug(name), with -1, -2 ... appended while taken
 *  - sku  : GGS- + 8-digit sequence continuing from the last GGS-% SKU
 *           (first one is GGS-00111000), via generateSku()
 *  - category_id = first category, all categories synced to su_product_category
 *  - condition 'new', is_active 1, is_variant 0, is_vat_exempt 0, is_backorder 0,
 *    stock 0, currency 'KES'; visibility / track_stock / low_stock_threshold
 *    fall back to the table defaults (the controller does not set them)
 *  - price, sale_price, cost_price, min_price, dimensions, weight, thumbnail
 *    are left null (not in the catalog)
 *
 * Safe to re-run: a product whose name already exists is skipped, and brands /
 * categories are matched by name or slug before anything is created.
 *
 * Run: php artisan db:seed --class=SkincareProductsSeeder
 */
class SkincareProductsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $created = 0;
            $skipped = 0;

            foreach ($this->products() as $row) {
                if (DB::table('su_products')->where('name', $row['name'])->exists()) {
                    $skipped++;
                    continue;
                }

                $categoryIds = [];
                foreach ($row['cats'] as $categoryName) {
                    $categoryIds[] = $this->categoryId($categoryName);
                }
                $categoryIds = array_values(array_unique($categoryIds));

                $productId = DB::table('su_products')->insertGetId([
                    'name'                 => $row['name'],
                    'slug'                 => $this->uniqueProductSlug($row['name']),
                    'category_id'          => $categoryIds[0] ?? $this->defaultCategoryId(),
                    'brand_id'             => $row['brand'] ? $this->brandId($row['brand']) : null,
                    'label_id'             => null,
                    'sku'                  => $this->generateSku($row['name']),
                    'price'                => null,
                    'sale_price'           => null,
                    'cost_price'           => null,
                    'min_price'            => null,
                    'stock_quantity'       => 0,
                    'currency'             => 'KES',
                    'condition'            => 'new',
                    'condition_notes'      => null,
                    'is_variant'           => 0,
                    'is_vat_exempt'        => 0,
                    'is_active'            => 1,
                    'is_backorder'         => 0,
                    'weight'               => null,
                    'length'               => null,
                    'width'                => null,
                    'height'               => null,
                    'short_description'    => $row['short'],
                    'detailed_description' => $this->detailedHtml($row['detailed'], $row['benefits']),
                    'thumbnail'            => null,
                ]);

                foreach ($categoryIds as $categoryId) {
                    DB::table('su_product_category')->insertOrIgnore([
                        'product_id'  => $productId,
                        'category_id' => $categoryId,
                    ]);
                }

                $created++;
            }

            $this->command?->info("Products created: {$created}, skipped (already exist): {$skipped}");
        });

        // Same cache bust the controller does after saving a product.
        if (class_exists(\App\Services\StorefrontCatalogCache::class)) {
            \App\Services\StorefrontCatalogCache::invalidate();
        }
    }

    // ---------------
    // Helpers (same rules as ProductsController)
    // ---------------

    /** Incrementing SKU: GGS- + 8 digits, starting at 111000 (see ProductsController::generateSku). */
    private function generateSku(string $name): string
    {
        $last   = DB::table('su_products')
            ->where('sku', 'like', 'GGS-%')
            ->orderByDesc('id')
            ->value('sku');
        $suffix = $last ? substr($last, 4) : null;
        $next   = ($suffix && ctype_digit($suffix)) ? ((int) $suffix + 1) : 111000;

        return 'GGS-' . str_pad($next, 8, '0', STR_PAD_LEFT);
    }

    private function uniqueProductSlug(string $name): string
    {
        $slug         = Str::slug($name);
        $originalSlug = $slug;
        $i            = 1;
        while (DB::table('su_products')->where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $i++;
        }

        return $slug;
    }

    private function defaultCategoryId(): ?int
    {
        return DB::table('su_product_categories')->where('is_default', 1)->value('id');
    }

    /** Find a category by name or slug, creating it when missing. */
    private function categoryId(string $name): int
    {
        $slug = Str::slug($name);

        $id = DB::table('su_product_categories')
            ->where('name', $name)
            ->orWhere('slug', $slug)
            ->value('id');

        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('su_product_categories')->insertGetId([
            'name'       => $name,
            'slug'       => $this->uniqueSlug('su_product_categories', $slug),
            'is_default' => 0,
        ]);
    }

    /** Find a brand by name or slug, creating it when missing. */
    private function brandId(string $name): int
    {
        $slug = Str::slug($name);

        $id = DB::table('su_brands')
            ->where('name', $name)
            ->orWhere('slug', $slug)
            ->value('id');

        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('su_brands')->insertGetId([
            'name' => $name,
            'slug' => $this->uniqueSlug('su_brands', $slug),
        ]);
    }

    private function uniqueSlug(string $table, string $slug): string
    {
        $original = $slug;
        $i        = 1;
        while (DB::table($table)->where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }

    /**
     * The Detailed Description field is a Quill (HTML) editor, so the description
     * and the key benefits are stored as HTML.
     */
    private function detailedHtml(string $detailed, array $benefits): string
    {
        $html = '<p>' . e($detailed) . '</p>';

        if ($benefits) {
            $html .= '<p><strong>Key Benefits</strong></p><ul>';
            foreach ($benefits as [$title, $text]) {
                $html .= '<li><strong>' . e($title) . ':</strong> ' . e($text) . '</li>';
            }
            $html .= '</ul>';
        }

        return $html;
    }

    // ---------------
    // Catalog data (from Skincare_Product_Catalog_and_Descriptions.pdf)
    // 'brand' => null leaves the product unbranded.
    // 'cats'  => first entry is the main category (su_products.category_id).
    // ---------------
    private function products(): array
    {
        return [
            [
                'name'     => 'Smooth Collagen Diamond Brightening Soap (with Collagen & Natural Extracts)',
                'brand'    => null,
                'cats'     => ['Cleansers'],
                'short'    => 'Reveal your natural glow with the Smooth Collagen Diamond Brightening Soap, a handcrafted, plant-based cleansing bar formulated for both the face and body. Infused with collagen and natural botanical extracts, this gentle daily soap deeply cleanses, moisturizes, and nourishes the skin to leave it feeling soft, refreshed, and luminous.',
                'detailed' => 'Reveal your natural glow with the Smooth Collagen Diamond Brightening Soap, a handcrafted, plant-based cleansing bar formulated for both the face and body. Infused with collagen and natural botanical extracts, this gentle daily soap deeply cleanses, moisturizes, and nourishes the skin to leave it feeling soft, refreshed, and luminous.',
                'benefits' => [
                ['Anti-Acne Care', 'Helps clear existing acne and prevents future breakouts.'],
                ['Targets Dark Spots', 'Fades dark marks, discoloration, and uneven skin tone for a balanced complexion.'],
                ['Glass Skin Radiance', 'Brightens and smoothens skin texture to deliver a healthy, glowing finish.'],
                ['Gentle & Hydrating', 'Made with pure plant extracts that moisturize while cleansing, making it safe for daily use on the face and body.'],
                ],
            ],
            [
                'name'     => 'Glow Girl Collagen Face Essence Cream (50ml)',
                'brand'    => 'Glow Girl',
                'cats'     => ['Moisturizers'],
                'short'    => 'Hydrate, firm, and brighten your complexion with the Glow Girl Collagen Face Essence Cream. This lightweight, collagen-infused daily moisturizer deeply nourishes the skin to smooth fine lines, restore elasticity, and leave your face with a soft, youthful glow.',
                'detailed' => 'Give your skin the daily care it deserves with the Glow Girl Collagen Face Essence Cream (50ml), a rich yet fast-absorbing formula designed to revitalize dull, tired skin. Infused with collagen essence, this cream locks in moisture without feeling greasy, helping to improve skin firmness and smooth uneven texture for a radiant complexion.',
                'benefits' => [
                ['Deep Hydration', 'Replenishes moisture to keep skin soft, supple, and plump all day.'],
                ['Anti-Aging & Firming', 'Boosts skin elasticity to reduce the appearance of fine lines and wrinkles.'],
                ['Brightening Glow', 'Revitalizes tired-looking skin for a brighter, more even complexion.'],
                ['Gentle Formula', 'Suitable for daily facial care across normal, dry, and sensitive skin types.'],
                ],
            ],
            [
                'name'     => 'Glowmol Brightening Face Cream (50gm)',
                'brand'    => 'Glowmol',
                'cats'     => ['Moisturizers'],
                'short'    => 'Achieve a radiant, even complexion with the Glowmol Brightening Face Cream. Formulated to deeply nourish and moisturize, this daily cream helps fade dark spots, brighten dull or yellowish skin tones, and leave your skin glowing and protected.',
                'detailed' => 'Revitalize your daily skincare routine with the Glowmol Brightening Face Cream (50gm), specifically crafted to target dullness, uneven tone, and dark spots. Its rich, nourishing formula absorbs smoothly into the skin to lock in moisture while working to brighten yellowish skin tones for a clearer, healthier-looking glow.',
                'benefits' => [
                ['Brightens Skin Tone', 'Helps lift dullness and enhance natural radiance for a vibrant look.'],
                ['Evens Skin Complexion', 'Balances uneven skin tones for a smoother, more uniform appearance.'],
                ['Reduces Dark Spots', 'Targets discoloration and blemishes to reveal clearer skin.'],
                ['Deeply Nourishes & Protects', 'Locks in essential hydration to keep skin soft, moisturized, and shielded against dryness.'],
                ],
            ],
            [
                'name'     => '+WIX+ Pure Essences Cream (50g / 1.76 fl. oz.)',
                'brand'    => '+WIX+',
                'cats'     => ['Moisturizers'],
                'short'    => 'Renew and brighten your complexion overnight with the +WIX+ Pure Essences Cream. Formulated for all skin types, this deeply hydrating nightly facial cream clears stubborn dark spots, smooths rough texture, and leaves your skin soft, supple, and glowing.',
                'detailed' => 'Transform dull, uneven skin while you sleep with the +WIX+ Pure Essences Cream (50g), a rich, fast-absorbing nightly renewal treatment. Infused with pure essences, it targets stubborn blemishes, dark spots, and rough patches while forming a breathable moisture barrier that leaves your face looking smooth, elastic, and naturally radiant without feeling greasy.',
                'benefits' => [
                ['Clears Dark Spots & Blemishes', 'Fades stubborn dark marks, hyperpigmentation, and uneven discoloration.'],
                ['Deep Nighttime Hydration', 'Locks in lasting moisture to soften rough skin and strengthen the skin barrier.'],
                ['Smooths & Firms', 'Supports skin elasticity to improve texture and minimize the look of fine lines.'],
                ['Non-Greasy Radiance', 'Revitalizes tired skin for a healthy, natural glow suitable for all skin types.'],
                ],
            ],
            [
                'name'     => 'Glass Skin Spring Oil Free Moisturizer — Divine Brightening (Niacinamide + Ceramide, 50g / 1.72 fl. oz.)',
                'brand'    => 'Glass Skin Spring',
                'cats'     => ['Moisturizers'],
                'short'    => 'Achieve a luminous, dewy glow without the grease with the Glass Skin Spring Oil Free Moisturizer. Powered by Niacinamide and Ceramides, this lightweight daily moisturizer deeply hydrates, brightens uneven skin tone, and strengthens your skin barrier for a smooth, radiant finish.',
                'detailed' => 'Give your skin weightless hydration and a healthy, translucent glow with the Glass Skin Spring Oil Free Moisturizer (50g). Formulated with Niacinamide and Ceramides, this fast-absorbing cream delivers essential moisture without clogging pores or leaving an oily residue, helping to fade dullness, refine skin texture, and reinforce your natural moisture barrier.',
                'benefits' => [
                ['Oil-Free Hydration', 'Delivers lightweight, non-greasy moisture that keeps skin fresh and balanced all day.'],
                ['Divine Brightening', 'Infused with Niacinamide to visibly brighten dull skin, fade dark marks, and even out complexion.'],
                ['Barrier Strengthening', 'Enriched with Ceramides to lock in hydration and protect the skin barrier from dryness.'],
                ['Smooth Glass-Skin Finish', 'Refines uneven texture to leave skin looking plump, clear, and naturally luminous.'],
                ],
            ],
            [
                'name'     => 'Vivida Firming & Brightening Face Cream (Vitamin C + E + Ginger + Turmeric + Ginseng)',
                'brand'    => 'Vivida',
                'cats'     => ['Moisturizers'],
                'short'    => 'Firm, brighten, and revitalize your skin with the Vivida Firming & Brightening Face Cream. Enriched with Vitamin C, Vitamin E, Ginger, Turmeric, and Ginseng, this nourishing daily cream boosts elasticity, fades dullness, and leaves your complexion smooth and radiant.',
                'detailed' => 'Awaken tired, aging skin with the Vivida Firming & Brightening Face Cream, a potent botanical and vitamin-rich formula designed to restore youthful firmness and glow. Combining antioxidant Vitamins C and E with natural extracts of Ginger, Turmeric, and Ginseng, it works to lift dullness, improve skin elasticity, and protect against environmental stressors.',
                'benefits' => [
                ['Firms & Tightens', 'Infused with Ginseng and Ginger to support skin elasticity and reduce sagging.'],
                ['Brightens Complexion', 'Powered by Vitamin C and Turmeric to fade dark spots and revive dull skin.'],
                ['Antioxidant Protection', 'Enriched with Vitamin E to nourish, soothe, and defend against daily skin damage.'],
                ['Smooth & Hydrating', 'Absorbs cleanly to leave skin feeling soft, supple, and refreshed.'],
                ],
            ],
            [
                'name'     => 'Royal Secret Glow Intensive Glow Brightening Cream (50g)',
                'brand'    => 'Royal Secret',
                'cats'     => ['Moisturizers'],
                'short'    => 'Unlock a luminous, youthful complexion with the Royal Secret Glow Intensive Glow Brightening Cream. Formulated to deeply hydrate and revitalize dull skin, this rich daily cream evens out skin tone and leaves your face with a soft, radiant glow.',
                'detailed' => 'Treat your skin to intensive radiance with the Royal Secret Glow Intensive Glow Brightening Cream (50g). Crafted to restore vibrancy and smoothness, this silky moisturizing cream melts effortlessly into the skin to fade uneven tone, soften fine lines, and deliver lasting hydration for a healthy, youthful finish.',
                'benefits' => [
                ['Intensive Brightening', 'Lifts dullness and enhances natural luminosity for a glowing complexion.'],
                ['Youthful Radiance', 'Nourishes and plumps skin to promote a smoother, younger-looking appearance.'],
                ['Evens Skin Tone', 'Helps balance discoloration and blotchiness for a uniform finish.'],
                ['Rich Daily Moisture', 'Locks in hydration to keep skin feeling velvety soft all day.'],
                ],
            ],
            [
                'name'     => 'Glow Plus Face Cream SPF 50 — For Glowing and Extra Whitening (50g)',
                'brand'    => 'Glow Plus',
                'cats'     => ['Moisturizers', 'Sun Care'],
                'short'    => 'Brighten, smooth, and protect your skin in one step with the Glow Plus Face Cream SPF 50. Formulated to target acne, dark spots, melasma, and wrinkles, this multi-action cream promotes skin renewal while shielding your face from harmful UV rays.',
                'detailed' => 'Give your skin complete daily care and sun defense with the Glow Plus Face Cream SPF 50 (50g). Designed to tackle stubborn pigmentation and signs of aging, its multi-benefit formula works to fade dark marks, calm redness, and support healthy cell renewal—all while providing high-level SPF 50 sun protection.',
                'benefits' => [
                ['Clears Acne & Dark Spots', 'Helps reduce breakouts, fade blemishes, and target stubborn melasma.'],
                ['High Sun Protection', 'Built-in SPF 50 shields skin against UV damage and prevents new dark spots from forming.'],
                ['Anti-Aging & Anti-Wrinkle', 'Supports skin cell renewal to smooth fine lines and maintain firmness.'],
                ['Calms Redness', 'Soothes irritated skin while promoting a brighter, clearer complexion.'],
                ],
            ],
            [
                'name'     => 'Speed Glow Brightening Face Cream — For Glowing and Yellow Skin Tone',
                'brand'    => 'Speed Glow',
                'cats'     => ['Moisturizers'],
                'short'    => 'Refresh dull, yellowish skin tones fast with the Speed Glow Brightening Face Cream. Designed to brighten and balance your complexion, this nourishing daily moisturizer restores natural radiance and leaves skin looking clear, smooth, and healthy.',
                'detailed' => 'Bring instant vitality back to tired-looking skin with the Speed Glow Brightening Face Cream. Specifically formulated to correct dull and yellowish skin tones, this smooth, fast-absorbing cream hydrates deeply while working to brighten discoloration and promote an even, luminous glow.',
                'benefits' => [
                ['Corrects Yellow & Dull Tones', 'Targets sallowness to reveal a fresher, brighter complexion.'],
                ['Fast Radiance Boost', 'Enhances skin clarity and natural glow with consistent daily use.'],
                ['Evens Complexion', 'Helps smooth out uneven patches and minor discoloration.'],
                ['Lightweight Hydration', 'Keeps skin soft, moisturized, and comfortable without heavy residue.'],
                ],
            ],
            [
                'name'     => 'DrLolo Lavenda Glow Cream (50g)',
                'brand'    => 'DrLolo',
                'cats'     => ['Moisturizers'],
                'short'    => 'Target blemishes, freckles, and uneven pigmentation with the DrLolo Lavenda Glow Cream. Formulated to treat acne and fade melasma and dark spots, this daily restorative cream leaves your skin clearer, smoother, and naturally glowing.',
                'detailed' => 'Achieve a clearer, more balanced complexion with the DrLolo Lavenda Glow Cream (50g). Specially formulated to address stubborn skin concerns, this targeted cream works to calm active acne while visibly fading freckles, melasma, and dark spots for a smooth, luminous finish.',
                'benefits' => [
                ['Treats Acne', 'Helps clear breakouts and prevent new blemishes from forming.'],
                ['Anti-Melasma Action', 'Targets deep pigmentation and patchy discoloration for a more uniform tone.'],
                ['Fades Freckles & Dark Spots', 'Lightens stubborn marks and sunspots to reveal brighter skin.'],
                ['Soothing Daily Care', 'Gently nourishes skin while restoring clarity and natural radiance.'],
                ],
            ],
            [
                'name'     => 'De Blanche Visible Whitening Cream (New Improved Formula, 50g / 1.7 oz.)',
                'brand'    => 'De Blanche',
                'cats'     => ['Moisturizers'],
                'short'    => 'Reveal a clearer, brighter, and younger-looking complexion with the De Blanche Visible Whitening Cream. Formulated to fade dark spots, dark circles, and fine lines, this daily cream refreshes and evens out your skin tone for a smooth, luminous glow.',
                'detailed' => 'Restore clarity and radiance to your skin with the De Blanche Visible Whitening Cream (50g), crafted with a new and improved formula for visible results. Designed to target stubborn discoloration and signs of fatigue, it helps fade dark spots, under-eye dark circles, and wrinkles while leaving your skin feeling hydrated, fresh, and rejuvenated.',
                'benefits' => [
                ['Fades Dark Spots & Circles', 'Targets stubborn dark marks, hyperpigmentation, and under-eye dark circles.'],
                ['Visible Brightening', 'Evens out skin tone to reveal a clearer, more radiant complexion.'],
                ['Anti-Wrinkle Care', 'Helps smooth fine lines for a firmer, younger-looking appearance.'],
                ['Refreshing Hydration', 'Nourishes skin to leave it feeling soft, revitalized, and fresh all day.'],
                ],
            ],
            [
                'name'     => 'Nax Glow & Moisture SPF 50 Sunscreen Cream (50g)',
                'brand'    => 'Nax',
                'cats'     => ['Sun Care'],
                'short'    => 'Shield and hydrate your skin every day with the Nax Glow & Moisture SPF 50 Sunscreen Cream. This lightweight, non-greasy formula blocks daily UV damage while keeping your skin soft, moisturized, and protected without feeling heavy.',
                'detailed' => 'Keep your skin safe from sun damage and dryness with the Nax Glow & Moisture SPF 50 Sunscreen Cream (50g). Built for comfortable everyday wear, its non-greasy texture absorbs cleanly into the skin to deliver high-level SPF 50 sun protection alongside lasting moisture for a healthy, natural glow.',
                'benefits' => [
                ['High SPF 50 Protection', 'Shields skin from daily UV rays to prevent sunburn and premature aging.'],
                ['Non-Greasy Formula', 'Absorbs smoothly without leaving a heavy, sticky, or oily residue.'],
                ['Glow & Moisture', 'Locks in hydration to leave skin feeling soft, supple, and refreshed.'],
                ['Everyday Defense', 'Protects the skin barrier against harsh sun exposure and environmental stress.'],
                ],
            ],
            [
                'name'     => 'Royal Secret Tinted Sunscreen SPF 50+ PA+++ (with Niacinamide & Vitamin E, 50ml)',
                'brand'    => 'Royal Secret',
                'cats'     => ['Sun Care'],
                'short'    => 'Protect and perfect your skin in one step with the Royal Secret Tinted Sunscreen SPF 50+. Enriched with Niacinamide and Vitamin E, this paraben-free, broad-spectrum tinted sunscreen shields against UVA/UVB rays while blending smoothly to even out your complexion.',
                'detailed' => 'Simplify your morning routine with the Royal Secret Tinted Sunscreen SPF 50+ (50ml), a skin-loving sun shield designed for all skin types. Offering broad-spectrum UVA+UVB and PA+++ protection, its lightweight tinted formula evens out skin tone while Niacinamide and Vitamin E work to brighten, nourish, and defend your skin without parabens.',
                'benefits' => [
                ['Broad-Spectrum SPF 50+ PA+++', 'Delivers strong daily defense against both UVA and UVB rays.'],
                ['Natural Tinted Coverage', 'Blends seamlessly to blur imperfections and even out skin tone.'],
                ['Niacinamide & Vitamin E', 'Brightens dullness, supports the skin barrier, and provides antioxidant care.'],
                ['Paraben-Free & Gentle', 'Clean, lightweight formula suitable for all skin types.'],
                ],
            ],
            [
                'name'     => 'La Purrona Sun Protection SPF 50+ PA++++ — High UV Protection All-Day Sun Shield (50ml)',
                'brand'    => 'La Purrona',
                'cats'     => ['Sun Care'],
                'short'    => 'Enjoy reliable, all-day sun defense with La Purrona Sun Protection SPF 50+ PA++++. Suitable for all skin types, this high-protection sunscreen shields your skin against intense UVA and UVB rays to prevent sun damage and keep your complexion healthy.',
                'detailed' => 'Step into the sun with confidence using La Purrona Sun Protection SPF 50+ PA++++ (50ml), an all-day sun shield engineered for high-performance UV defense. Formulated to suit all skin types, it provides maximum protection against sunburn, tanning, and sun-induced aging while keeping skin comfortable throughout the day.',
                'benefits' => [
                ['Maximum UV Defense', 'Rated SPF 50+ and PA++++ for superior protection against UVA and UVB rays.'],
                ['All-Day Sun Shield', 'Long-lasting formula helps prevent sunspots, sunburn, and premature skin aging.'],
                ['Suitable for All Skin Types', 'Gentle, well-balanced wear designed for daily facial and outdoor protection.'],
                ['Smooth Application', 'Glides on comfortably without clogging pores or feeling heavy.'],
                ],
            ],
            [
                'name'     => 'Glowmol SPF 50+ Gel PA+++ — Broad-Spectrum Sunscreen (50g / 1.7 oz.)',
                'brand'    => 'Glowmol',
                'cats'     => ['Sun Care'],
                'short'    => 'Stay protected even in heat and humidity with the Glowmol SPF 50+ Gel PA+++. Formulated with Micronized Zinc Oxide, this lightweight, non-greasy gel sunscreen resists sweat while delivering broad-spectrum UVA & UVB protection for all skin types.',
                'detailed' => 'Beat the heat without sacrificing sun protection using the Glowmol SPF 50+ Gel PA+++ (50g). Powered by Micronized Zinc Oxide, Avobenzone, and Sulisobenzone, this fast-absorbing gel is specially crafted to hold up in humid weather and during excessive sweating—leaving a breathable, non-greasy finish across all skin types.',
                'benefits' => [
                ['Sweat & Humidity Resistant', 'Ideal for hot, humid weather and active days with excessive sweating.'],
                ['Broad-Spectrum SPF 50+ PA+++', 'Combines Micronized Zinc Oxide with UV filters to block both UVA and UVB rays.'],
                ['Lightweight Gel Texture', 'Absorbs rapidly with zero greasiness, stickiness, or heavy white cast.'],
                ['For All Skin Types', 'Breathable, pore-friendly formula comfortable for oily, combination, and dry skin.'],
                ],
            ],
            [
                'name'     => 'Vivida Sunscreen Spray SPF 50+ PA+++ — Brighten Skin (100ml / 3.52 fl. oz.)',
                'brand'    => 'Vivida',
                'cats'     => ['Sun Care'],
                'short'    => 'Refresh, brighten, and protect your skin on the go with the Vivida Sunscreen Spray SPF 50+. Designed in a compact, portable spray bottle, this lightweight mist delivers high-level sun defense while boosting skin radiance anywhere, anytime.',
                'detailed' => 'Make sun protection effortless throughout the day with the Vivida Sunscreen Spray SPF 50+ PA+++ (100ml). Packaged in a travel-friendly spray bottle for easy, mess-free application, this fine mist shields your skin from harsh UV rays while helping to brighten your complexion without ruining makeup or leaving a heavy residue.',
                'benefits' => [
                ['High SPF 50+ PA+++ Protection', 'Guards skin against daily UV rays to prevent sunburn and sun damage.'],
                ['Brightens Skin', 'Enhances natural radiance for a fresh, luminous complexion.'],
                ['Compact & Portable', 'Convenient spray format fits easily in your bag for quick, mess-free reapplication on the go.'],
                ['Lightweight Mist', 'Absorbs quickly without feeling sticky, greasy, or heavy on the skin.'],
                ],
            ],
            [
                'name'     => 'Nax Glow & Moisture Sunscreen Stick SPF 50 (20g)',
                'brand'    => 'Nax',
                'cats'     => ['Sun Care'],
                'short'    => 'Swipe on effortless UV protection and hydration with the Nax Glow & Moisture Sunscreen Stick SPF 50. This portable, mess-free sun stick glides smoothly onto the skin to block harmful UV rays while locking in moisture for a healthy, natural glow.',
                'detailed' => 'Keep your skin protected and hydrated wherever you go with the Nax Glow & Moisture Sunscreen Stick SPF 50 (20g). Designed for zero-mess, hands-free application, this smooth-gliding stick forms an invisible shield against daily UV exposure while moisturizing dry areas to leave skin soft, comfortable, and radiant.',
                'benefits' => [
                ['Mess-Free Stick Application', 'Glides easily onto the face and body without getting your hands sticky.'],
                ['SPF 50 UV Protection', 'Shields skin from harmful sun exposure to help prevent sunburn and premature aging.'],
                ['Moisturizes & Glows', 'Hydrates dry skin while leaving a smooth, healthy-looking glow.'],
                ['Pocket-Sized Convenience', 'Compact 20g twist-up tube makes reapplying sunscreen effortless anywhere.'],
                ],
            ],
            [
                'name'     => '+WIX+ The Super Sunscreen — Multi-Defense UV Protector SPF 50+ PA++++ (60g / 2.1 fl. oz.)',
                'brand'    => '+WIX+',
                'cats'     => ['Sun Care'],
                'short'    => 'Defend your skin against intense sun exposure with +WIX+ The Super Sunscreen SPF 50+ PA++++. This broad-spectrum, multi-defense UV protector delivers maximum UVA and UVB coverage to shield your complexion from sunburn, dark spots, and premature aging.',
                'detailed' => 'Give your skin powerhouse daily defense with +WIX+ The Super Sunscreen (60g), a broad-spectrum multi-defense UV protector built for reliable sun care. Rated SPF 50+ and PA++++, its smooth, comfortable formula blocks both burning UVB rays and aging UVA rays to keep your skin protected, calm, and healthy under the sun.',
                'benefits' => [
                ['Broad-Spectrum SPF 50+ PA++++', 'Provides maximum-level defense against both UVA and UVB rays.'],
                ['Multi-Defense UV Protection', 'Helps prevent sunburn, sun-induced dark spots, and premature skin aging.'],
                ['Smooth Everyday Wear', 'Spreads evenly across the skin without feeling heavy or greasy.'],
                ['Generous 60g Size', 'Ideal for daily facial and neck sun protection.'],
                ],
            ],
            [
                'name'     => 'RYN Essence Perfect Sunscreen SPF 50 — UVA/UVB High Protection (50ml / 1.70 oz.)',
                'brand'    => 'RYN Essence',
                'cats'     => ['Sun Care'],
                'short'    => 'Calm, hydrate, and shield your skin daily with the RYN Essence Perfect Sunscreen SPF 50. Offering high UVA/UVB protection, this soothing and moisturizing sunscreen defends against sun damage while keeping your skin soft, comfortable, and balanced.',
                'detailed' => 'Protect and pamper your skin in a single step with the RYN Essence Perfect Sunscreen SPF 50 (50ml). Formulated to deliver high-level UVA and UVB defense alongside soothing hydration, this gentle daily sunscreen helps prevent sun irritation and dryness while leaving your complexion smooth and refreshed.',
                'benefits' => [
                ['High UVA/UVB Protection', 'Rated SPF 50 to guard skin against sunburn and daily UV damage.'],
                ['Soothing Formula', 'Calms sun-stressed skin to keep your complexion comfortable outdoors.'],
                ['Deeply Moisturizing', 'Replenishes hydration to prevent dryness and flakiness under the sun.'],
                ['Gentle Daily Care', 'Lightweight texture suitable for comfortable everyday wear.'],
                ],
            ],
            [
                'name'     => 'Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++ (100ml)',
                'brand'    => 'Glass Skin Spring',
                'cats'     => ['Sun Care'],
                'short'    => 'Prevent dark spots and achieve a radiant, invisible finish with the Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++. Infused with antioxidants, this hydrating daily sunscreen protects against UVA/UVB rays with zero white cast for a smooth glass-skin glow.',
                'detailed' => 'Shield your skin from sun-induced pigmentation while maintaining a luminous, natural look with the Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++ (100ml). Formulated with anti-aging antioxidants and hydrating ingredients, it blends seamlessly into all skin tones with an invisible, no-white-cast finish that leaves skin plump, protected, and radiant.',
                'benefits' => [
                ['Dark Spot & Pigment Control', 'High SPF 50+ PA++++ defense helps prevent sunspots, melasma, and uneven darkening.'],
                ['Invisible Finish (No White Cast)', 'Blends cleanly into all skin tones without leaving chalky residue.'],
                ['Hydrates & Moisturizes', 'Locks in moisture to create a smooth, dewy glass-skin complexion.'],
                ['Anti-Aging & Antioxidants', 'Protects skin against free radicals and premature sun-induced aging.'],
                ],
            ],
            [
                'name'     => 'Vivida Chamomile Beauty Soap — Firming & Brightening (120g)',
                'brand'    => 'Vivida',
                'cats'     => ['Cleansers'],
                'short'    => 'Cleanse, soothe, and brighten your skin with the Vivida Chamomile Beauty Soap. Infused with calming chamomile extracts, this gentle daily cleansing bar helps firm skin texture, lift dullness, and leave your complexion feeling soft, fresh, and radiant.',
                'detailed' => 'Elevate your daily cleansing routine with the Vivida Chamomile Beauty Soap (120g), crafted to purify while keeping skin calm and hydrated. Enriched with soothing chamomile, its rich lather gently washes away dirt and excess oil while supporting firmer, brighter, and more even-toned skin without stripping natural moisture.',
                'benefits' => [
                ['Calms & Soothes', 'Infused with chamomile extract to comfort sensitive or irritated skin.'],
                ['Firming & Brightening', 'Helps tone skin texture and revive dull complexions for a healthy glow.'],
                ['Gentle Daily Cleansing', 'Removes impurities cleanly without leaving skin tight or dry.'],
                ['Soft, Smooth Finish', 'Leaves face and body feeling refreshed, balanced, and velvety soft.'],
                ],
            ],
            [
                'name'     => 'Vivida Extra Glow Soap — Honey + Milk',
                'brand'    => 'Vivida',
                'cats'     => ['Cleansers'],
                'short'    => 'Nourish and illuminate your skin every wash with the Vivida Extra Glow Soap (Honey + Milk). Blended with moisturizing honey and creamy milk extracts, this rich bar gently cleanses, softens rough texture, and boosts natural radiance for a healthy, supple glow.',
                'detailed' => 'Treat your skin to deep nourishment and luminosity with the Vivida Extra Glow Soap. Combining the natural humectant power of honey with soothing milk proteins, this creamy cleansing bar melts away impurities while locking in moisture to leave dry, dull skin feeling silky smooth and visibly brighter.',
                'benefits' => [
                ['Extra Glow Radiance', 'Lifts dullness to reveal a brighter, more luminous complexion.'],
                ['Deep Honey & Milk Hydration', 'Replenishes lost moisture and softens dry, rough skin patches.'],
                ['Gentle Exfoliation & Renewal', 'Milk extracts help smooth uneven texture for a refined finish.'],
                ['Creamy, Nourishing Lather', 'Cleanses thoroughly while keeping skin barrier soft and conditioned.'],
                ],
            ],
            [
                'name'     => 'Original Saffron Soap',
                'brand'    => null,
                'cats'     => ['Cleansers'],
                'short'    => 'Brighten your complexion and fade dark marks naturally with the Original Saffron Soap. Enriched with pure saffron extracts, this revitalizing beauty bar helps even out skin tone, clear blemishes, and restore a warm, healthy glow.',
                'detailed' => 'Experience timeless herbal skincare with the Original Saffron Soap, formulated to rejuvenate tired, uneven skin. Packed with antioxidant-rich saffron extracts, this gentle cleansing bar works to fade stubborn dark spots, refine pores, and enhance skin clarity—leaving your face and body radiant and refreshed.',
                'benefits' => [
                ['Natural Skin Brightening', 'Infused with saffron to revive dull skin and boost natural luminosity.'],
                ['Fades Dark Spots & Blemishes', 'Targets uneven pigmentation, acne marks, and sun discoloration.'],
                ['Antioxidant Protection', 'Helps defend skin against environmental stressors and premature dullness.'],
                ['Daily Face & Body Care', 'Produces a rich, soothing lather suitable for everyday cleansing.'],
                ],
            ],
            [
                'name'     => 'Pearl Essence Soap — Skin Silk, Whitening and Nourish Series',
                'brand'    => null,
                'cats'     => ['Cleansers'],
                'short'    => 'Achieve silky-smooth, luminous skin with the Pearl Essence Soap. Formulated with nourishing pearl extracts, this brightening cleansing bar gently polishes away dullness, deeply hydrates, and leaves your skin soft, even-toned, and radiant.',
                'detailed' => 'Pamper your skin with the Pearl Essence Soap from the Skin Silk, Whitening and Nourish Series. Infused with mineral-rich pearl essence, this moisturizing bar creates a luxurious lather that cleanses impurities while helping to brighten uneven skin tone and leave your complexion feeling remarkably smooth and hydrated.',
                'benefits' => [
                ['Brightening Pearl Essence', 'Enhances skin clarity and promotes a luminous, even complexion.'],
                ['Silky-Smooth Texture', 'Gently conditions skin to leave it feeling soft, supple, and refined.'],
                ['Deeply Nourishing', 'Helps maintain moisture balance so skin never feels dry after washing.'],
                ['Gentle Everyday Formula', 'Suitable for daily use on both the face and body.'],
                ],
            ],
            [
                'name'     => 'La Vista Organic Glutathione & Kojic Lightening Soap',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Cleansers'],
                'short'    => 'Target stubborn dark spots and uneven skin tone with the La Vista Organic Glutathione & Kojic Lightening Soap. Powered by Glutathione and Kojic Acid, this dual-action cleansing bar gently exfoliates, brightens discoloration, and reveals a clearer, glowing complexion.',
                'detailed' => 'Reveal brighter, more even-toned skin with the La Vista Organic Glutathione & Kojic Lightening Soap. Combining two proven brightening ingredients—Glutathione and Kojic Acid—this dual-layered bar washes away dead skin cells and impurities while visibly fading dark marks, hyperpigmentation, and sunspots for a smooth, radiant finish.',
                'benefits' => [
                ['Dual Brightening Power', 'Combines Glutathione and Kojic Acid to fade stubborn dark spots and uneven tone.'],
                ['Gentle Exfoliation', 'Helps slough off dull surface skin cells to promote fresh, clear skin renewal.'],
                ['Evens Complexion', 'Targets hyperpigmentation, blemish marks, and discoloration across face and body.'],
                ['Clean & Refreshing Wash', 'Leaves skin feeling deeply cleansed, smooth, and luminous.'],
                ],
            ],
            [
                'name'     => '+WIX+ Natural Essence Bamboo Charcoal Soap — Cleaning and Moisturizing (3 x 100g)',
                'brand'    => '+WIX+',
                'cats'     => ['Cleansers'],
                'short'    => 'Deeply purify pores without drying out your skin with the +WIX+ Natural Essence Bamboo Charcoal Soap. Infused with activated bamboo charcoal, this 3-piece cleansing bar set draws out excess oil, dirt, and impurities while keeping your skin balanced, soft, and hydrated.',
                'detailed' => 'Give your skin a refreshing deep clean with the +WIX+ Natural Essence Bamboo Charcoal Soap (3 x 100g). Formulated with natural bamboo charcoal, these rich cleansing bars act like a magnet for daily grime, blackheads, and excess sebum—leaving your face and body clear, smooth, and comfortably moisturized after every wash.',
                'benefits' => [
                ['Deep Pore Detox', 'Activated bamboo charcoal draws out trapped dirt, toxins, and excess oil.'],
                ['Cleansing & Moisturizing', 'Purifies skin thoroughly while locking in essential moisture to prevent dryness.'],
                ['Controls Shine & Breakouts', 'Helps keep oily and acne-prone skin balanced, fresh, and clear.'],
                ['Value 3-Pack', 'Includes three 100g bars ideal for daily face and body care.'],
                ],
            ],
            [
                'name'     => '+WIX+ Cleansing Detox Pomegranate Soap — Antibacterial & Clarifying (3 x 100g)',
                'brand'    => '+WIX+',
                'cats'     => ['Cleansers'],
                'short'    => 'Detoxify, clarify, and brighten your skin with the +WIX+ Cleansing Detox Pomegranate Soap. Enriched with antioxidant pomegranate extracts, this antibacterial 3-piece soap set gently purifies pores, calms blemishes, and leaves your complexion fresh and radiant.',
                'detailed' => 'Revitalize dull, congested skin with the +WIX+ Cleansing Detox Pomegranate Soap (3 x 100g). Powered by natural pomegranate extracts, this clarifying and antibacterial cleansing bar washes away bacteria and daily buildup while delivering rich antioxidants to brighten your skin tone and restore a clean, healthy glow.',
                'benefits' => [
                ['Antibacterial & Clarifying', 'Helps fight blemish-causing bacteria to keep skin clean and breakout-free.'],
                ['Antioxidant Detox', 'Pomegranate extracts neutralize daily impurities and revive tired-looking skin.'],
                ['Natural Brightening', 'Promotes a clearer, more luminous complexion with regular use.'],
                ['Value 3-Pack', 'Comes with three 100g bars suitable for daily face and body cleansing.'],
                ],
            ],
            [
                'name'     => 'Manjano Soap — Enriched with Turmeric (Anti-Dark Spots & Anti-Aging)',
                'brand'    => 'Manjano',
                'cats'     => ['Cleansers'],
                'short'    => 'Fade stubborn dark areas and restore an even, youthful glow with Manjano Soap. Enriched with natural turmeric, this moisturizing cleansing bar targets dark spots, knuckles, underarms, and inner thighs while smoothing fine lines and keeping skin soft.',
                'detailed' => 'Achieve a clearer, more uniform skin tone from head to toe with Manjano Soap, a deeply moisturizing beauty bar enriched with pure turmeric. Formulated to tackle stubborn hyperpigmentation and early signs of aging, it gently fades dark marks on both the face and body while leaving skin nourished, supple, and radiant.',
                'benefits' => [
                ['Clears Stubborn Dark Areas', 'Targets dark spots, dark knuckles, underarms, necks, and inner thighs.'],
                ['Anti-Aging & Smoothing', 'Infused with antioxidant turmeric to help soften fine lines and improve skin elasticity.'],
                ['Extra Skin Moisturizing', 'Hydrates and conditions skin so it feels soft and smooth after every wash.'],
                ['Evens Complexion', 'Restores natural brightness and clarity across uneven skin tones.'],
                ],
            ],
        ];
    }
}
