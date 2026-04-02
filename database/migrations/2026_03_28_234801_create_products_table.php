<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('internal_code');
            $table->string('name');
            $table->string('category');
            $table->string('brand')->nullable();
            $table->foreignUuid('supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->decimal('selling_price', 10, 2)->default(0);
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(5);
            $table->boolean('is_active')->default(true);

            // Búsqueda cruzada y compatibilidad VIN / Catálogos
            $table->string('external_k_type')->nullable()->index();
            $table->string('vin_index')->nullable()->index();
            $table->string('oe_code')->nullable()->index();
            $table->json('aftermarket_codes')->nullable();

            $table->timestamps();

            $table->unique(['tenant_id', 'internal_code']); // Unico por tienda
        });
    }
    public function down(): void {
        Schema::dropIfExists('products');
    }
};
