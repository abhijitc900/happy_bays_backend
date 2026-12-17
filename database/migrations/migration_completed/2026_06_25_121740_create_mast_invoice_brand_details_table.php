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
        Schema::create('mast_invoice_brand_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mast_invoice_brand_id');
            $table->string('company_name', 250);
            $table->string('subtitle', 250);
            $table->string('company_logo', 250)->nullable();
            $table->string('company_phone', 20);
            $table->string('company_email', 250);
            $table->text('website')->nullable();
            $table->text('header_message')->nullable();
            $table->text('footer_message')->nullable();
            $table->text('quote_footer_message')->nullable();
            $table->text('business_address');
            $table->text('gst_reg_no');
            $table->text('google_review_link')->nullable();
            $table->string('jotform_id', 100)->nullable();
            $table->timestamps();

            // $table->foreign('mast_invoice_brand_id')->references('id')->on('mast_invoice_brands');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mast_invoice_brand_details');
    }
};
