<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trans_quotes', function (Blueprint $table) {
            $table->id();
            $table->string('quote_number')->nullable()->unique();
            $table->date('quote_date');
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('customer_name');
            $table->string('customer_phone', 40);
            $table->string('customer_email')->nullable();
            $table->unsignedBigInteger('service_id');
            $table->string('service_name');
            $table->unsignedBigInteger('mast_invoice_brand_id')->nullable();
            $table->unsignedSmallInteger('vehicle_year')->nullable();
            $table->unsignedBigInteger('make_id')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('license_plate', 50)->nullable();
            $table->unsignedBigInteger('pricing_tier_id')->nullable();
            $table->string('discount_type', 20);
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('gst_percent', 5, 2)->default(5);
            $table->decimal('gst_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('modified_by')->nullable();
            $table->timestamps();

            $table->index(['quote_date', 'id']);
            $table->index('customer_phone');
            $table->index('customer_name');
        });

        Schema::create('trans_quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained('trans_quotes')->cascadeOnDelete();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->string('package_type', 20);
            $table->string('package_name', 150);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('pricing_tier_id')->nullable();
            $table->string('pricing_tier_name')->nullable();
            $table->decimal('pricing_tier_price', 10, 2)->default(0);
            $table->decimal('line_total', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_quote_items');
        Schema::dropIfExists('trans_quotes');
    }
};
