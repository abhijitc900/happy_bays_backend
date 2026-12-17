<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('trans_invoice', function (Blueprint $table) {
            $table->tinyInteger('is_paid')->default(0);
            $table->timestamps();
            $table->index('appt_id');
        });

        DB::statement("UPDATE trans_invoice SET invoice_code = NULLIF(REPLACE(TRIM(invoice_code), ',', ''), '')");

        Schema::table('trans_invoice', function (Blueprint $table) {
            $table->integer('invoice_code')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trans_invoice', function (Blueprint $table) {
            $table->dropColumn(['is_paid', 'created_at', 'updated_at']);
        });
    }
};
