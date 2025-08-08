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
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->onDelete('cascade');
            $table->string('phone_number');
            $table->string('name');
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            // Add unique constraint to prevent duplicate participants in same group
            $table->unique(['group_id', 'phone_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
