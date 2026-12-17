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
        Schema::create('mast_invoice_brands', function (Blueprint $table) {
            $table->id();
            $table->string('brand_name', 100);
            $table->string('brand_logo', 255)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->string('sms_sender', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mast_invoice_brands');
    }
};
