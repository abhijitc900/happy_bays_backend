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
            $table->tinyInteger('highlight_comment')->default(0);
            $table->tinyInteger('show_note')->default(0);
            $table->longText('work_order_notes')->nullable();
        });

        Schema::table('trans_invoice_customer_details', function (Blueprint $table) {
            $table->longText('customer_notes')->nullable();
            $table->tinyInteger('highlight_comment')->default(0);
            $table->unsignedBigInteger('customer_note_updated_by')->nullable();
            $table->timestamp('customer_note_updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trans_appointment', function (Blueprint $table) {
            $table->dropColumn(['highlight_comment', 'show_note', 'work_order_notes']);
        });

        Schema::table('trans_invoice_customer_details', function (Blueprint $table) {
            $table->dropColumn([
                'customer_notes',
                'highlight_comment',
                'customer_note_updated_by',
                'customer_note_updated_at',
            ]);
        });
    }
};
