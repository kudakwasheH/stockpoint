<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['shop_id', 'name']);
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->unsignedSmallInteger('lead_time_days')->default(7);
            $table->timestamps();
            $table->unique(['shop_id', 'name']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('sku', 64);
            $table->string('barcode', 64)->nullable();
            $table->string('unit', 20)->default('each');
            $table->decimal('cost_price', 14, 4)->default(0);
            $table->decimal('avg_cost', 14, 4)->default(0);
            $table->decimal('sell_price', 14, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('reorder_level', 14, 3)->default(0);
            $table->decimal('reorder_qty', 14, 3)->default(0);
            $table->boolean('track_stock')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['shop_id', 'sku']);
            $table->unique(['shop_id', 'barcode']);
            $table->index(['shop_id', 'name']);
            $table->index(['shop_id', 'created_at']);
        });

        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3)->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'branch_id']);
            $table->index(['shop_id', 'branch_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('quantity', 14, 3);
            $table->decimal('balance_after', 14, 3);
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['shop_id', 'created_at']);
            $table->index(['shop_id', 'user_id', 'created_at']);
            $table->index(['shop_id', 'branch_id', 'created_at']);
            $table->index(['product_id', 'branch_id', 'created_at']);
            $table->index(['shop_id', 'type', 'created_at']);
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('number', 20);
            $table->string('status', 30);
            $table->decimal('total', 16, 2)->default(0);
            $table->date('expected_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->unique(['shop_id', 'number']);
            $table->index(['shop_id', 'status', 'created_at']);
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_ordered', 14, 3);
            $table->decimal('quantity_received', 14, 3)->default(0);
            $table->decimal('unit_cost', 14, 4);
            $table->timestamps();
            $table->index(['product_id', 'purchase_order_id']);
        });
    }

    public function down(): void
    {
        foreach (['purchase_order_items', 'purchase_orders', 'stock_movements', 'stock_levels', 'products', 'suppliers', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
