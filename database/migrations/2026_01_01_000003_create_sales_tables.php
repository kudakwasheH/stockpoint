<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->decimal('balance', 14, 2)->default(0);
            $table->decimal('credit_limit', 14, 2)->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'name']);
            $table->index(['shop_id', 'phone']);
        });

        Schema::create('register_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            /* Equals user_id while open and NULL once closed, so one open till per person is enforced by the database. */
            $table->unsignedBigInteger('open_marker')->nullable()->unique();
            $table->string('status', 10);
            $table->decimal('opening_float', 14, 2);
            $table->decimal('expected_cash', 14, 2)->nullable();
            $table->decimal('counted_cash', 14, 2)->nullable();
            $table->decimal('variance', 14, 2)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'user_id', 'created_at']);
            $table->index(['shop_id', 'status', 'closed_at']);
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('register_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number', 20);
            $table->string('checkout_token', 64);
            $table->string('status', 10);
            $table->boolean('tax_inclusive');
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount_total', 14, 2);
            $table->decimal('tax_total', 14, 2);
            $table->decimal('total', 14, 2);
            $table->decimal('cost_total', 14, 2);
            $table->decimal('tendered', 14, 2);
            $table->decimal('change_due', 14, 2);
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('void_reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['shop_id', 'number']);
            $table->unique(['shop_id', 'checkout_token']);
            $table->index(['shop_id', 'created_at']);
            $table->index(['shop_id', 'status', 'created_at']);
            $table->index(['shop_id', 'user_id', 'created_at']);
            $table->index(['shop_id', 'branch_id', 'created_at']);
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('sku', 64);
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('unit_cost', 14, 4);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2);
            $table->decimal('net_amount', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->decimal('cost_total', 14, 2);
            $table->timestamps();
            $table->index(['product_id', 'sale_id']);
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('method', 20);
            $table->decimal('amount', 14, 2);
            $table->string('reference', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('customer_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('register_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('method', 20);
            $table->decimal('amount', 14, 2);
            $table->string('reference', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('daily_sales_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('transactions')->default(0);
            $table->decimal('items_sold', 16, 3)->default(0);
            $table->decimal('revenue', 16, 2)->default(0);
            $table->decimal('tax', 16, 2)->default(0);
            $table->decimal('discounts', 16, 2)->default(0);
            $table->decimal('cogs', 16, 2)->default(0);
            $table->decimal('gross_profit', 16, 2)->default(0);
            $table->timestamps();
            $table->unique(['shop_id', 'branch_id', 'date']);
            $table->index(['shop_id', 'date']);
        });

        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('report', 40);
            $table->json('filters');
            $table->string('status', 10)->default('pending');
            $table->string('path')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['report_exports', 'daily_sales_summaries', 'customer_payments', 'sale_payments', 'sale_items', 'sales', 'register_sessions', 'customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
