<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->decimal('expected_amount', 10, 2)->nullable()->after('initial_balance');
            $table->decimal('difference', 10, 2)->nullable()->after('final_balance');
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignUuid('cash_register_id')->constrained('cash_registers')->onDelete('cascade');
            $table->foreignUuid('user_id')->constrained('users');
            $table->string('type'); // income, expense
            $table->decimal('amount', 10, 2);
            $table->string('description');
            $table->string('category')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('cash_movements');
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->dropColumn(['expected_amount', 'difference']);
        });
    }
};
