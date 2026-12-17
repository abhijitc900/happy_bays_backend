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
            $table->index('appt_customer_id');
            $table->index('appt_service_id');
            $table->index('appointment_code');
        });

        Schema::table('trans_customer', function (Blueprint $table) {
            $table->index('customer_phone');
        });
        Schema::table('trans_invoice_customer_details', function (Blueprint $table) {
            $table->index('customer_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trans_appointment', function (Blueprint $table) {
            $table->dropIndex(['appt_customer_id']);
            $table->dropIndex(['appt_service_id']);
            $table->dropIndex(['appointment_code']);
        });

        Schema::table('trans_customer', function (Blueprint $table) {
            $table->dropIndex(['customer_phone']);
        });
    }
};
