<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->unique()->after('order_number');
            $table->foreignId('coupon_id')->nullable()->after('user_id')->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code', 50)->nullable()->after('coupon_id');
        });

        Schema::table('sub_orders', function (Blueprint $table): void {
            $table->decimal('subtotal', 10, 2)->default(0.00)->after('status');
            $table->decimal('shipping_cost', 10, 2)->default(0.00)->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('sub_orders', function (Blueprint $table): void {
            $table->dropColumn(['subtotal', 'shipping_cost']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key', 'coupon_code']);
        });
    }
};
