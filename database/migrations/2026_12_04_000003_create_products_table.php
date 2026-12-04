<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->unsignedBigInteger('erp_produto_id')->nullable()->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku', 100)->unique();
            $table->string('gtin', 32)->nullable()->index();
            $table->string('subcategory')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('wholesale_price', 10, 2)->nullable();
            $table->integer('stock')->default(0);
            $table->text('description')->nullable();
            $table->json('specifications')->nullable();
            $table->boolean('featured')->default(false)->index();
            $table->boolean('is_new')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('lock_image')->default(false);
            $table->boolean('lock_copy')->default(false);
            $table->timestamp('erp_updated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
