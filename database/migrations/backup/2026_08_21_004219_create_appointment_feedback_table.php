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
        Schema::create('trans_appointment_feedback_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('brand_id');
            $table->foreignId('sent_by');
            $table->foreignId('sent_to');
            $table->text('message')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('is_sent')->default(0);
            $table->string('twilio_message_sid', 250)->nullable();
            $table->string('direction', 45)->nullable();
            $table->timestamps();

            $table->index('appointment_id');
            $table->index('customer_id');
            $table->index('sent_by');
            $table->index('sent_to');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trans_appointment_feedback_messages');
    }
};
