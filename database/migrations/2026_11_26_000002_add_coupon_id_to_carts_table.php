<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', function (Blueprint $table): void {
            $table->foreignId('coupon_id')
                ->nullable()
                ->after('session_id')
                ->constrained('coupons')
                ->nullOnDelete();
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->unique(['cart_id', 'variant_id'], 'cart_items_cart_variant_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropUnique('cart_items_cart_variant_unique');
        });

        Schema::table('carts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coupon_id');
        });
    }
};
