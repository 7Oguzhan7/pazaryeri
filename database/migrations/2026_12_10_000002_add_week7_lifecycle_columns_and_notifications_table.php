<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('sub_orders', function (Blueprint $table): void {
            $table->timestamp('shipped_at')->nullable()->after('tracking_number');
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
        });

        DB::table('sub_orders')
            ->where('status', 'teslim_edildi')
            ->whereNull('delivered_at')
            ->update([
                'delivered_at' => DB::raw('updated_at'),
            ]);

        Schema::table('returns', function (Blueprint $table): void {
            $table->text('seller_note')->nullable()->after('refund_amount');
            $table->timestamp('decided_at')->nullable()->after('seller_note');
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->unique('order_item_id', 'reviews_order_item_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropUnique('reviews_order_item_id_unique');
        });

        Schema::table('returns', function (Blueprint $table): void {
            $table->dropColumn(['seller_note', 'decided_at']);
        });

        Schema::table('sub_orders', function (Blueprint $table): void {
            $table->dropColumn(['shipped_at', 'delivered_at']);
        });

        Schema::dropIfExists('notifications');
    }
};
