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
        Schema::table('trans_appointment', function (Blueprint $table) {
            $table->unsignedBigInteger('mast_invoice_brand_id')->nullable();
            $table->unsignedBigInteger('mast_price_tier_id')->nullable();
            $table->tinyInteger('approve_status')->default(0);
            $table->tinyInteger('appt_shop_status')->default(1);
            $table->string('source', 50)->default('Platform');
            $table->longText('customer_notes')->nullable();
            $table->tinyInteger('is_send_message')->default(0);
            $table->timestamps();
            $table->timestamp('deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trans_appointment', function (Blueprint $table) {
            $table->dropColumn(['mast_invoice_brand_id', 'approve_status', 'source', 'customer_notes', 'created_at', 'updated_at']);
        });
    }
};
