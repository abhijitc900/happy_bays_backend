<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('trans_appointment')
        ->whereRaw("appointment_date LIKE '%-00'")
        ->orWhere('appointment_date', '0000-00-00')
        ->update(['appointment_date' => null]);
        Schema::table('trans_appointment', function (Blueprint $table) {
            $table->unsignedBigInteger('mast_invoice_brand_id')->nullable();
            $table->unsignedBigInteger('mast_price_tier_id')->nullable();
            $table->tinyInteger('approve_status')->default(0);
            $table->tinyInteger('appt_shop_status')->default(1);
            $table->string('source', 50)->default('Platform');
            $table->longText('customer_notes')->nullable();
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
