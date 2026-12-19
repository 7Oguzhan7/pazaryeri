<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->index('status', 'sellers_status_index');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->index(['parent_id', 'sort'], 'categories_parent_sort_index');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'products_status_created_at_index');
            $table->index(['category_id', 'status'], 'products_category_status_index');
            $table->index(['seller_id', 'status'], 'products_seller_status_index');
            $table->index('name', 'products_name_index');
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->index(['product_id', 'stock'], 'product_variants_product_stock_index');
            $table->index('color', 'product_variants_color_index');
            $table->index('size', 'product_variants_size_index');
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->index(['product_id', 'is_approved'], 'reviews_product_approved_index');
        });

        Schema::table('banners', function (Blueprint $table): void {
            $table->index(['is_active', 'sort'], 'banners_active_sort_index');
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            $table->dropIndex('banners_active_sort_index');
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropIndex('reviews_product_approved_index');
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropIndex('product_variants_product_stock_index');
            $table->dropIndex('product_variants_color_index');
            $table->dropIndex('product_variants_size_index');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_status_created_at_index');
            $table->dropIndex('products_category_status_index');
            $table->dropIndex('products_seller_status_index');
            $table->dropIndex('products_name_index');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex('categories_parent_sort_index');
        });

        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropIndex('sellers_status_index');
        });
    }
};
