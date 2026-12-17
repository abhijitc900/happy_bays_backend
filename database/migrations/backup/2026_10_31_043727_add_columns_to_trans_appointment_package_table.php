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
        Schema::table('trans_appointment_package', function (Blueprint $table) {
            $table->unsignedBigInteger('pricing_tier_id')->nullable();
            $table->string('pricing_tier_name', 100)->nullable();
            $table->decimal('pricing_tier_price', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trans_appointment_package', function (Blueprint $table) {
            $table->dropColumn(['pricing_tier_id', 'pricing_tier_name', 'pricing_tier_price', 'created_at', 'updated_at']);
        });
    }
};
