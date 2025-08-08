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
        Schema::table('participants', function (Blueprint $table) {
            $table->string('business_name')->nullable()->after('is_business');
            $table->json('catalog_data')->nullable()->after('business_name');
            $table->timestamp('catalog_fetched_at')->nullable()->after('catalog_data');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn(['business_name', 'catalog_data', 'catalog_fetched_at']);
        });
    }
};
