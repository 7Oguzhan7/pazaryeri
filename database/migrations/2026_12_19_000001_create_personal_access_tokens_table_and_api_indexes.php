<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            Schema::create('personal_access_tokens', function (Blueprint $table): void {
                $table->id();
                $table->morphs('tokenable');
                $table->string('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamps();
            });
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['user_id', 'payment_status'], 'orders_user_payment_status_index');
            $table->index('created_at', 'orders_created_at_index');
        });

        Schema::table('sub_orders', function (Blueprint $table): void {
            $table->index(['seller_id', 'status'], 'sub_orders_seller_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('sub_orders', function (Blueprint $table): void {
            $table->dropIndex('sub_orders_seller_status_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_user_payment_status_index');
            $table->dropIndex('orders_created_at_index');
        });

        Schema::dropIfExists('personal_access_tokens');
    }
};
