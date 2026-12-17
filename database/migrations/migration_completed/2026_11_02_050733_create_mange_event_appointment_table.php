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
        Schema::create('mange_event_appointment', function (Blueprint $table) {
            $table->increments('id');

            $table->string('month_letters')->nullable();
            $table->string('month')->nullable();
            $table->integer('year')->nullable();
            $table->date('date')->nullable();
            $table->string('no_of_events')->nullable();
            $table->text('note')->nullable();
            $table->string('day')->nullable();
            $table->string('service_id')->nullable();

            $table->char('status', 1)
                ->default('1')
                ->comment('1 for Active & 0 for Inactive');

            $table->dateTime('created_date')->nullable();
            $table->dateTime('modified_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mange_event_appointment');
    }
};
