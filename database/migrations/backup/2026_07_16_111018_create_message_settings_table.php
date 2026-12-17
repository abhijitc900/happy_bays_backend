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
        Schema::create('message_template_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('auto_booking_confirmation')->default(true);
            $table->boolean('auto_ready_for_pickup')->default(true);
            $table->longText('booking_confirmation_text')->lullable();
            $table->longText('ready_for_pickup_text')->lullable();
            $table->longText('reminder_text')->lullable();
            $table->longText('review_request_text')->lullable();
            $table->longText('feedback_request_text')->lullable();
            $table->longText('feedback_autoreply_text')->lullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_template_settings');
    }
};
