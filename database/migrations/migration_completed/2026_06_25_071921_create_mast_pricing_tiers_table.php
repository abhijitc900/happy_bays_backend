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
        Schema::create('mast_pricing_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('tier_name', 100);
            $table->decimal('baseline_price', 8, 2);
            $table->tinyInteger('is_baseline')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mast_pricing_tiers');
    }
};
