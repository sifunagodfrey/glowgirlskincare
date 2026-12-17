<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // NULL = stock not tracked (in stock). 0 = out of stock.
    public function up(): void
    {
        foreach (['su_products', 'su_product_variants'] as $table) {
            $type = collect(Schema::getColumns($table))->firstWhere('name', 'stock_quantity')['type'];
            DB::statement("ALTER TABLE `$table` MODIFY `stock_quantity` $type NULL DEFAULT NULL");
        }
    }

    public function down(): void
    {
        foreach (['su_products', 'su_product_variants'] as $table) {
            $type = collect(Schema::getColumns($table))->firstWhere('name', 'stock_quantity')['type'];
            DB::table($table)->whereNull('stock_quantity')->update(['stock_quantity' => 0]);
            DB::statement("ALTER TABLE `$table` MODIFY `stock_quantity` $type NOT NULL DEFAULT 0");
        }
    }
};
