<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Imports the products from all_recovered_skincare_products.xlsx (47 rows).
 * This REPLACES the earlier ProductCatalogueImportSeeder (10 products) - run only this one.
 *
 * Only columns that exist on su_products are used: Product Name (name), Short
 * Description (short_description) and Long Description (detailed_description).
 * Size, Key Benefits, How to Use, Key Ingredients and the Source / Verification
 * Notes are intentionally skipped. Internal editing remarks inside the long
 * descriptions ("not recoverable", "supplied image" ...) were removed.
 *
 * Auto-generated fields follow ProductsController, same as the earlier seeders:
 *  - slug : Str::slug(name), with -1, -2 ... appended while taken
 *  - sku  : GGS- + 8 digits continuing from the last GGS-% SKU
 *  - category_id = first category; every category is also saved to su_product_category
 *  - condition 'new', active, not a variant, not VAT-exempt, no backorder, currency 'KES'
 *
 * Duplicates are skipped (and reported) when a product already exists with the
 * same name ignoring case, spaces and punctuation, the same slug, or one of the
 * listed 'aliases' (earlier names of the same product).
 *
 * Run: php artisan db:seed --class=ProductCatalogueImportSeeder
 */
class ProductCatalogueImportSeeder extends Seeder
{
    /** Opening stock for the imported products (the controller default is 0). */
    private const STOCK = 0;

    public function run(): void
    {
        DB::transaction(function () {
            // Every existing product, as normalised names + slugs, so duplicates are caught
            // against the database and against products inserted earlier in this run.
            $known = [];
            foreach (DB::table('su_products')->get(['name', 'slug']) as $p) {
                $known[$this->norm($p->name)] = true;
                $known[$this->norm($p->slug)] = true;
            }

            $created = 0;
            $skipped = [];

            foreach ($this->products() as $row) {
                $keys = array_map([$this, 'norm'], array_merge([$row['name'], Str::slug($row['name'])], $row['aliases']));

                if (array_intersect_key(array_flip($keys), $known)) {
                    $skipped[] = $row['name'];
                    continue;
                }

                $categoryIds = [];
                foreach ($row['cats'] as $categoryName) {
                    $categoryIds[] = $this->categoryId($categoryName);
                }
                $categoryIds = array_values(array_unique($categoryIds));

                $slug      = $this->uniqueProductSlug($row['name']);
                $productId = DB::table('su_products')->insertGetId([
                    'name'                 => $row['name'],
                    'slug'                 => $slug,
                    'category_id'          => $categoryIds[0] ?? $this->defaultCategoryId(),
                    'brand_id'             => $row['brand'] ? $this->brandId($row['brand']) : null,
                    'label_id'             => null,
                    'sku'                  => $this->generateSku(),
                    'price'                => null,
                    'sale_price'           => null,
                    'cost_price'           => null,
                    'min_price'            => null,
                    'stock_quantity'       => self::STOCK,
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
                    'detailed_description' => '<p>' . e($row['detailed']) . '</p>',
                    'thumbnail'            => null,
                ]);

                foreach ($categoryIds as $categoryId) {
                    DB::table('su_product_category')->insertOrIgnore([
                        'product_id'  => $productId,
                        'category_id' => $categoryId,
                    ]);
                }

                foreach ($keys as $key) {
                    $known[$key] = true;
                }
                $known[$this->norm($slug)] = true;
                $created++;
            }

            $this->command?->info("Created {$created} product(s).");
            foreach ($skipped as $name) {
                $this->command?->warn("Skipped duplicate: {$name}");
            }
        });

        if (class_exists(\App\Services\StorefrontCatalogCache::class)) {
            \App\Services\StorefrontCatalogCache::invalidate();
        }
    }

    // ---------------
    // Helpers (same rules as ProductsController / SkincareProductsSeeder)
    // ---------------

    /** Lower-case letters and digits only, so spacing / punctuation / case never hide a duplicate. */
    private function norm(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($value));
    }

    private function generateSku(): string
    {
        $last   = DB::table('su_products')->where('sku', 'like', 'GGS-%')->orderByDesc('id')->value('sku');
        $suffix = $last ? substr($last, 4) : null;
        $next   = ($suffix && ctype_digit($suffix)) ? ((int) $suffix + 1) : 111000;

        return 'GGS-' . str_pad($next, 8, '0', STR_PAD_LEFT);
    }

    private function uniqueProductSlug(string $name): string
    {
        $slug = Str::slug($name);
        $base = $slug;
        $i    = 1;
        while (DB::table('su_products')->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function defaultCategoryId(): ?int
    {
        return DB::table('su_product_categories')->where('is_default', 1)->value('id');
    }

    /** New categories this import may need, and the parent each one goes under. */
    private const NEW_CATEGORY_PARENTS = [
        'Face Serums' => 'face-care',
        'Hand Care'   => 'body-care',
    ];

    /** Find a category by name or slug; create it only when missing. */
    private function categoryId(string $name): int
    {
        $slug = Str::slug($name);
        $id   = DB::table('su_product_categories')->where('name', $name)->orWhere('slug', $slug)->value('id');

        if ($id) {
            return (int) $id;
        }

        $parentSlug = self::NEW_CATEGORY_PARENTS[$name] ?? null;
        $parentId   = $parentSlug ? DB::table('su_product_categories')->where('slug', $parentSlug)->value('id') : null;

        return (int) DB::table('su_product_categories')->insertGetId([
            'name'       => $name,
            'slug'       => $slug,
            'parent_id'  => $parentId,
            'is_default' => 0,
        ]);
    }

    /** Find a brand by name or slug; create it only when missing. */
    private function brandId(string $name): int
    {
        $slug = Str::slug($name);
        $id   = DB::table('su_brands')->where('name', $name)->orWhere('slug', $slug)->value('id');

        return $id
            ? (int) $id
            : (int) DB::table('su_brands')->insertGetId(['name' => $name, 'slug' => $slug]);
    }

    // ---------------
    // Products from all_recovered_skincare_products.xlsx
    // 'cats'    : first entry is the main category (category_id)
    // 'aliases' : other names the same product may already be saved under
    // ---------------
    private function products(): array
    {
        return [
            [
                'name'     => 'Nax Luxury Body Oil',
                'brand'    => 'Nax',
                'cats'     => ['Body Oils', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Luxury body oil for body care.',
                'detailed' => 'Nax Luxury Body Oil is a body oil intended for use as part of a body care routine.',
            ],
            [
                'name'     => 'Nax Vitamin C Anti Aging Serum',
                'brand'    => 'Nax',
                'cats'     => ['Face Serums', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Vitamin C serum for facial skincare.',
                'detailed' => 'Nax Vitamin C Anti Aging Serum is a facial serum with Vitamin C and anti ageing benefits.',
            ],
            [
                'name'     => 'Nax Retinol Hand Cream',
                'brand'    => 'Nax',
                'cats'     => ['Hand Care', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Retinol hand cream for hand care.',
                'detailed' => 'Nax Retinol Hand Cream is a hand care cream with retinol benefits.',
            ],
            [
                'name'     => 'Nax Anti Acne Soap',
                'brand'    => 'Nax',
                'cats'     => ['Soaps'],
                'aliases'  => [],
                'short'    => 'Soap for acne care routines.',
                'detailed' => 'Nax Anti Acne Soap is a cleansing soap with acne care benefits.',
            ],
            [
                'name'     => 'Nax Vitamin E Brightening Serum',
                'brand'    => 'Nax',
                'cats'     => ['Face Serums', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Vitamin E serum for brightening skincare.',
                'detailed' => 'Nax Vitamin E Brightening Serum is a facial serum with Vitamin E and brightening benefits.',
            ],
            [
                'name'     => 'Nax Treatment Cream',
                'brand'    => 'Nax',
                'cats'     => ['Face Creams', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Treatment cream for skincare routines.',
                'detailed' => 'Nax Treatment Cream is a skincare cream.',
            ],
            [
                'name'     => 'Nax SPF 50 Sunscreen Stick',
                'brand'    => 'Nax',
                'cats'     => ['Sun Care'],
                'aliases'  => ['Nax Glow & Moisture Sunscreen Stick SPF 50 (20g)'],
                'short'    => 'SPF 50 sunscreen stick for sun care.',
                'detailed' => 'Nax SPF 50 Sunscreen Stick is a sun care product identified by its SPF 50 label and stick format.',
            ],
            [
                'name'     => 'Nax Acne Solution Face Wash',
                'brand'    => 'Nax',
                'cats'     => ['Facewash', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Face wash for acne care routines.',
                'detailed' => 'Nax Acne Solution Face Wash is a facial cleanser with acne solution benefits.',
            ],
            [
                'name'     => 'La Vista Organic Vitamin C Cleanser',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Cleansers', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Vitamin C cleanser for facial cleansing.',
                'detailed' => 'La Vista Organic Vitamin C Cleanser is a facial cleanser with Vitamin C benefits.',
            ],
            [
                'name'     => 'La Vista Organic Serum',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Face Serums', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Organic facial serum for skincare routines.',
                'detailed' => 'La Vista Organic Serum is a facial serum.',
            ],
            [
                'name'     => 'La Vista Dark Knees Knuckles and Elbows Cream',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Cream for knees, knuckles and elbows.',
                'detailed' => 'La Vista Dark Knees, Knuckles and Elbows Cream is a targeted skincare cream for the areas named on its packaging.',
            ],
            [
                'name'     => 'La Vista Organic Vitamin C Face Cream',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Face Creams', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Vitamin C face cream for facial skincare.',
                'detailed' => 'La Vista Organic Vitamin C Face Cream is a facial cream with Vitamin C benefits.',
            ],
            [
                'name'     => 'La Vista Plus Face Cream',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Face Creams', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Face cream for everyday facial skincare.',
                'detailed' => 'La Vista Plus Face Cream is a facial cream.',
            ],
            [
                'name'     => 'La Vista Wart and Skin Tags Remover',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Body Care'],
                'aliases'  => [],
                'short'    => 'Topical product for wart and skin tag care.',
                'detailed' => 'La Vista Wart and Skin Tags Remover is a topical product for warts and skin tags.',
            ],
            [
                'name'     => 'La Vista Luminous Glow Body Oil',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Body Oils', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Body oil for a luminous looking glow.',
                'detailed' => 'La Vista Luminous Glow Body Oil is a body oil.',
            ],
            [
                'name'     => 'La Vista Organic Turmeric Body Butter',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => ['La Vista Turmeric Body Butter'],
                'short'    => 'Turmeric body butter for skin nourishment.',
                'detailed' => 'La Vista Organic Turmeric Body Butter is presented as a body butter featuring turmeric.',
            ],
            [
                'name'     => '99% Aloe Vera Soothing Gel',
                'brand'    => null,
                'cats'     => ['Face Care', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Aloe vera gel for soothing skin care.',
                'detailed' => '99% Aloe Vera Soothing Gel is a soothing gel made with 99% aloe vera.',
            ],
            [
                'name'     => 'WIX Refresh Rose Toner',
                'brand'    => '+WIX+',
                'cats'     => ['Toner', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Rose toner for refreshing skincare.',
                'detailed' => 'WIX Refresh Rose Toner is a facial toner.',
            ],
            [
                'name'     => 'WIX Refreshingly Clear Face Scrub',
                'brand'    => '+WIX+',
                'cats'     => ['Cleansers', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Face scrub for cleansing skincare routines.',
                'detailed' => 'WIX Refreshingly Clear Face Scrub is a facial scrub.',
            ],
            [
                'name'     => 'KOEC Firming Butt and Thigh Cream',
                'brand'    => 'KOEC',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Firming cream for buttocks and thighs.',
                'detailed' => 'KOEC Firming Butt and Thigh Cream is a firming body cream for the buttocks and thighs.',
            ],
            [
                'name'     => 'La Purrona Hyaluronic Acid Serum 30ml',
                'brand'    => 'La Purrona',
                'cats'     => ['Face Serums', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Hyaluronic acid serum for skin hydration.',
                'detailed' => 'La Purrona Hyaluronic Acid Serum is a facial serum with hyaluronic acid benefits.',
            ],
            [
                'name'     => 'La Purrona Hyaluronic Acid Serum 45ml',
                'brand'    => 'La Purrona',
                'cats'     => ['Face Serums', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Hyaluronic acid serum for skin hydration.',
                'detailed' => 'La Purrona Hyaluronic Acid Serum is a facial serum with hyaluronic acid benefits.',
            ],
            [
                'name'     => 'La Purrona Niacinamide Serum',
                'brand'    => 'La Purrona',
                'cats'     => ['Face Serums', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Niacinamide serum for facial skincare.',
                'detailed' => 'La Purrona Niacinamide Serum is a facial serum with niacinamide benefits.',
            ],
            [
                'name'     => 'La Purrona Retinol Serum',
                'brand'    => 'La Purrona',
                'cats'     => ['Face Serums', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Retinol serum for facial skincare.',
                'detailed' => 'La Purrona Retinol Serum is a facial serum with retinol benefits.',
            ],
            [
                'name'     => 'La Purrona Rose Intense Hydrating and Brightening Body Cream',
                'brand'    => 'La Purrona',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Rose body cream for hydration and brightening care.',
                'detailed' => 'La Purrona Rose Intense Hydrating and Brightening Body Cream is a rose body moisturiser for hydration and brightening care.',
            ],
            [
                'name'     => 'La Purrona Body Therapy Oil',
                'brand'    => 'La Purrona',
                'cats'     => ['Body Oils', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Body oil for body care routines.',
                'detailed' => 'La Purrona Body Therapy Oil is a body oil.',
            ],
            [
                'name'     => 'La Purrona Salicylic Acid Soap',
                'brand'    => 'La Purrona',
                'cats'     => ['Soaps'],
                'aliases'  => [],
                'short'    => 'Salicylic acid soap for cleansing routines.',
                'detailed' => 'La Purrona Salicylic Acid Soap is a cleansing soap with salicylic acid benefits.',
            ],
            [
                'name'     => 'La Purrona Essences Whitening Face Cream',
                'brand'    => 'La Purrona',
                'cats'     => ['Face Creams', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Whitening face cream for facial skincare.',
                'detailed' => 'La Purrona Essences Whitening Face Cream is a facial cream.',
            ],
            [
                'name'     => 'La Purrona Moisturizing Hand Cream',
                'brand'    => 'La Purrona',
                'cats'     => ['Hand Care', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Hand cream for everyday moisture care.',
                'detailed' => 'La Purrona Moisturizing Hand Cream is a hand care cream.',
            ],
            [
                'name'     => 'Tivida Vitamin C Face Wash',
                'brand'    => null,
                'cats'     => ['Facewash', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Vitamin C face wash for facial cleansing.',
                'detailed' => 'Tivida Vitamin C Face Wash is a facial cleanser.',
            ],
            [
                'name'     => 'RYN Clarifying Cleanser',
                'brand'    => 'RYN Essence',
                'cats'     => ['Cleansers', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Clarifying cleanser for facial cleansing.',
                'detailed' => 'RYN Clarifying Cleanser is a facial cleanser.',
            ],
            [
                'name'     => 'RYN Exfoliating Toner',
                'brand'    => 'RYN Essence',
                'cats'     => ['Toner', 'Face Care'],
                'aliases'  => [],
                'short'    => 'Exfoliating toner for facial skincare.',
                'detailed' => 'RYN Exfoliating Toner is a facial toner.',
            ],
            [
                'name'     => 'RYN Essence Skin Brightening Body Cream',
                'brand'    => 'RYN Essence',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Body cream for moisturising and brightening care.',
                'detailed' => 'RYN Essence Skin Brightening Body Cream is a body cream with skin brightening benefits. It is described as a nourishing moisturiser for softer and more radiant looking skin.',
            ],
            [
                'name'     => 'WIX Cocoa Butter Moisturizing Cream',
                'brand'    => '+WIX+',
                'cats'     => ['Body Creams & Lotions', 'Body Care', 'Cracked & Dry Skin Care'],
                'aliases'  => [],
                'short'    => 'Cocoa butter cream for dry skin care.',
                'detailed' => 'WIX Cocoa Butter Moisturizing Cream is a moisturising cream with cocoa butter benefits. It is described as a nourishing cream for soft and supple skin.',
            ],
            [
                'name'     => 'Olivia Turmeric C E Body Cream',
                'brand'    => null,
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Turmeric body cream with vitamins C and E.',
                'detailed' => 'Olivia Turmeric C E Body Cream is a body cream with turmeric, Vitamin C and Vitamin E benefits. It is described as a nourishing moisturiser for softer and radiant looking skin.',
            ],
            [
                'name'     => 'La Purrona Rose Body Cream',
                'brand'    => 'La Purrona',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Rose body cream for daily moisturising.',
                'detailed' => 'La Purrona Rose Body Cream is a rose variant body cream. It is described as an intensely hydrating and nourishing body moisturiser.',
            ],
            [
                'name'     => 'De Blanche Mango Glow Brightening Cream',
                'brand'    => 'De Blanche',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Mango glow cream with cocoa butter and shea butter.',
                'detailed' => 'De Blanche Mango Glow Brightening Cream is a body cream with cocoa butter, shea butter, mango and natural oils. It is described as a nourishing moisturiser for softer and radiant looking skin.',
            ],
            [
                'name'     => 'Glowmol Brightening Cream',
                'brand'    => 'Glowmol',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => '400gm body cream featuring amla and cocoa butter.',
                'detailed' => 'Glowmol Brightening Cream is a body cream labelled with amla and cocoa butter. The packaging describes moisturising care for brighter looking skin and states 400gm.',
            ],
            [
                'name'     => 'Extra Glow Brightening Body Cream',
                'brand'    => null,
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Brightening body cream in a 300g jar.',
                'detailed' => 'Extra Glow Brightening Body Cream is presented in a jar and labelled as a brightening body cream. The stated net weight is 300g.',
            ],
            [
                'name'     => 'Vita B3 Body Cream',
                'brand'    => null,
                'cats'     => ['Face Creams', 'Face Care', 'Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => '500ml face and body cream labelled with niacinamide, glutathione and alpha arbutin.',
                'detailed' => 'Vita B3 Body Cream is labelled as a brightening and moisturising cream for face and body. The visible ingredient panel lists niacinamide, glutathione, alpha arbutin, jojoba oil, shea butter, Vitamin E, glycerin and hyaluronic acid.',
            ],
            [
                'name'     => 'Orange Bliss Specific Brightening Cream',
                'brand'    => null,
                'cats'     => ['Face Creams', 'Face Care', 'Body Creams & Lotions', 'Body Care'],
                'aliases'  => ['Orange Bliss Brightening Cream'],
                'short'    => '300ml face and body cream for brightening and moisturising.',
                'detailed' => 'Orange Bliss Specific Brightening Cream is presented as a face and body cream. The label describes brightening, moisturising, softening and care for the appearance of dark spots.',
            ],
            [
                'name'     => 'Goddess Glow Brightening Body Cream',
                'brand'    => null,
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => '300ml brightening body cream.',
                'detailed' => 'Goddess Glow Brightening Body Cream is presented in a white jar with gold branding.',
            ],
            [
                'name'     => 'Orina Glow Active Intense Cream',
                'brand'    => null,
                'cats'     => ['Face Creams', 'Face Care', 'Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Face and body cream presented as an active intense cream.',
                'detailed' => 'Orina Glow Active Intense Cream is presented in a white jar with gold detailing. The front label identifies it as a face and body active intense cream.',
            ],
            [
                'name'     => 'Glass Skin Spring Moisturizing Cream',
                'brand'    => 'Glass Skin Spring',
                'cats'     => ['Face Creams', 'Face Care', 'Body Creams & Lotions', 'Body Care'],
                'aliases'  => ['Glass Skin Spring Cream'],
                'short'    => '300g face and body cream for softening and moisturising.',
                'detailed' => 'Glass Skin Spring Face and Body Cream is presented in a jar and matching box. The packaging describes a softening and moisturising cream and includes the phrases Glass Skin and Ageless Beauty.',
            ],
            [
                'name'     => 'Vivida Extra Glow Body Butter',
                'brand'    => 'Vivida',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => 'Body butter labelled with collagen, niacinamide and Vitamin C.',
                'detailed' => 'Vivida Extra Glow Body Butter is presented in a gold and orange jar. The front label highlights collagen, niacinamide and Vitamin C.',
            ],
            [
                'name'     => 'Vivida Extra Glow Brightening Lotion',
                'brand'    => 'Vivida',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => [],
                'short'    => '500ml brightening lotion labelled with collagen, niacinamide and Vitamin E.',
                'detailed' => 'Vivida Extra Glow Brightening Lotion is presented in a white pump bottle. The label identifies it as a brightening lotion and highlights collagen, niacinamide and Vitamin E.',
            ],
            [
                'name'     => 'La Vista Organic Turmeric Body Butter',
                'brand'    => 'La Vista Organic',
                'cats'     => ['Body Creams & Lotions', 'Body Care'],
                'aliases'  => ['La Vista Turmeric Body Butter'],
                'short'    => '350g turmeric body butter for nourishing and softening skin.',
                'detailed' => 'La Vista Organic Turmeric Body Butter is presented in a jar with turmeric imagery. The label describes a body butter that nourishes, softens and calms.',
            ],
        ];
    }
}
