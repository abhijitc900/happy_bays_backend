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
        Schema::create('mast_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mast_service_id');
            $table->unsignedBigInteger('mast_package_type_id')->default(0);
            $table->unsignedBigInteger('mast_package_group_id')->default(0);
            $table->unsignedBigInteger('mast_color_id')->default(0);
            $table->string('package_name', 150);
            $table->decimal('package_price', 10, 2);
            $table->tinyInteger('price_tier_status')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            // $table->foreign('mast_service_id')->references('id')->on('mast_services');
            // $table->foreign('mast_package_type_id')->references('id')->on('mast_package_types');
            // $table->foreign('mast_color_id')->references('id')->on('mast_colors');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mast_packages');
    }
};
