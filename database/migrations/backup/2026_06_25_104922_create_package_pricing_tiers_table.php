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
        Schema::create('package_pricing_tiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mast_package_id');
            $table->unsignedBigInteger('mast_pricing_tier_id');
            $table->decimal('pricing_tier_price', 10, 2);
            $table->timestamps();

            // $table->foreign('mast_package_id')->references('id')->on('mast_packages');
            // $table->foreign('mast_pricing_tier_id')->references('id')->on('mast_pricing_tiers');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('package_pricing_tiers');
    }
};
