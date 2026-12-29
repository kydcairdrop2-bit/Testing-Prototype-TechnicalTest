<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->unsignedInteger('stock');
            $table->unsignedInteger('min_price');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('flash_sales', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('state')->default('draft')->index();
            $table->json('items');
            $table->json('audit')->nullable();
            $table->string('owner')->default('Marketing Editor');
            $table->timestamps();
            $table->index(['starts_at', 'ends_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('flash_sales'); Schema::dropIfExists('products'); }
};
