<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trans_appointment_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('appointment_id')->nullable()->index();
            $table->string('customer_name', 150);
            $table->string('customer_phone', 20)->index();
            $table->string('customer_email', 150)->nullable();
            $table->unsignedBigInteger('service_id')->index();
            $table->date('appointment_date')->nullable();
            $table->unsignedSmallInteger('vehicle_year')->nullable();
            $table->string('vehicle_make', 150)->nullable();
            $table->string('vehicle_model', 150)->nullable();
            $table->text('comment')->nullable();
            $table->unsignedTinyInteger('request_from')->default(1);
            $table->json('request_data');
            $table->unsignedTinyInteger('approve_status')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_appointment_requests');
    }
};
