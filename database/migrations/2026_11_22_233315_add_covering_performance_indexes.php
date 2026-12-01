<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shopee_orders', function (Blueprint $table) {
            $table->index(['order_status', 'total_amount'], 'shopee_orders_status_amount_index');
            $table->index(['order_status', 'updated_at'], 'shopee_orders_status_updated_at_index');
            $table->index(['order_status', 'logistics_status', 'created_at'], 'shopee_orders_status_logistics_created_index');
            $table->index(['order_sn', 'order_status'], 'shopee_orders_sn_status_index');
        });

        Schema::table('stock_mutations', function (Blueprint $table) {
            $table->index(['created_at', 'type', 'qty'], 'stock_mutations_created_type_qty_index');
        });

        Schema::table('packing_records', function (Blueprint $table) {
            $table->index(['shopee_order_id', 'status'], 'packing_records_order_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packing_records', function (Blueprint $table) {
            $table->dropIndex('packing_records_order_status_index');
        });

        Schema::table('stock_mutations', function (Blueprint $table) {
            $table->dropIndex('stock_mutations_created_type_qty_index');
        });

        Schema::table('shopee_orders', function (Blueprint $table) {
            $table->dropIndex('shopee_orders_sn_status_index');
            $table->dropIndex('shopee_orders_status_logistics_created_index');
            $table->dropIndex('shopee_orders_status_updated_at_index');
            $table->dropIndex('shopee_orders_status_amount_index');
        });
    }
};
