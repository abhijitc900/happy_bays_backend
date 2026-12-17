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
        Schema::create('trans_work_orders', function (Blueprint $table) {
            $table->id();
            $table->integer('work_order_id');
            $table->unsignedBigInteger('appointment_id');
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            $table->longText('form_data')->nullable();
            $table->longText('link')->nullable();
            $table->tinyinteger('status')->default(0)->comment('0=pending, 1=approved, 2=rejected, 3=in progress, 4=completed');
            $table->datetime('signed_at')->nullable();
            $table->json('webhook_response')->nullable();
            $table->longText('qr_code')->nullable();
            $table->string('formID')->nullable();
            $table->string('submissionID')->nullable();
            $table->timestamps();

            $table->index('appointment_id');
            $table->index('work_order_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trans_work_orders');
    }
};
