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
        Schema::create('trans_appointment_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('customer_id');
            // Customer Information (Snapshot)
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            // Brand/Business
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('brand_name')->nullable();
            // Reminder Details
            $table->enum('channel', ['sms', 'email', 'whatsapp']);
            $table->text('message');
            $table->smallinteger('status')->default(0);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->enum('message_type', [
                'reminder',
                'review',
                'feedback'
            ])->default('reminder');
             // API Response
            $table->text('provider_response')->nullable();
            $table->string('provider_message_id')->nullable();
            // Who Sent It
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->timestamps();
            $table->index('appointment_id');
            $table->index('status');
            $table->index('channel');
            $table->index('scheduled_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trans_appointment_messages');
    }
};
