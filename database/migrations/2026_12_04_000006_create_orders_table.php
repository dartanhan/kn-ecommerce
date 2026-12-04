<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 32)->unique();
            $table->string('codigo_origem', 64)->unique();
            $table->unsignedBigInteger('erp_venda_id')->nullable()->index();
            $table->string('erp_codigo', 64)->nullable();
            $table->string('status', 40)->default('aguardando_pagamento')->index();
            $table->string('erp_sync_status', 30)->default('pending')->index();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_document', 20)->nullable();
            $table->json('shipping_address')->nullable();
            $table->string('delivery_type', 60)->default('ENTREGA_ECOMMERCE');
            $table->string('payment_method', 40);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
