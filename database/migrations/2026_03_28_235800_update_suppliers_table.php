<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn('contact_info');
            $table->string('contact_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
        });
    }

    public function down(): void {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('contact_info')->nullable();
            $table->dropColumn(['contact_name', 'phone', 'email', 'notes']);
        });
    }
};
