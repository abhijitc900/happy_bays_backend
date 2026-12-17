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
        Schema::create('admin_assigned_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mast_admin_id');
            $table->unsignedBigInteger('mast_service_id');
            $table->timestamps();

            // $table->foreign('mast_admin_id')->references('emp_id')->on('mast_admin');
            // $table->foreign('mast_service_id')->references('id')->on('mast_services');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_assigned_services');
    }
};
