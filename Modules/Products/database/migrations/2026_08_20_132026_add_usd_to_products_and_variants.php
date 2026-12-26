<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('price_is_usd')->default(false)->after('price');
            $table->unsignedBigInteger('price_usd')->nullable()->after('price_is_usd');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->boolean('price_is_usd')->default(false)->after('price');
            $table->unsignedBigInteger('price_usd')->nullable()->after('price_is_usd');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_is_usd', 'price_usd']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['price_is_usd', 'price_usd']);
        });
    }
};
