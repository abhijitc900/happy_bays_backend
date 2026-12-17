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
        Schema::create('mast_appointment_statuses', function (Blueprint $table) {
            $table->id();

            $table->string('name', 50)
                ->nullable();

            $table->string('color_code', 25)
                ->nullable();

            $table->boolean('status')
                ->nullable()
                ->default(1);

            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mast_appointment_statuses');
    }
};
