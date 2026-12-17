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
        Schema::create('manage_events', function (Blueprint $table) {
            $table->increments('id');

            $table->string('month_letters')->nullable();
            $table->integer('month')->nullable();
            $table->integer('year')->nullable();
            $table->date('date')->nullable();
            $table->string('no_of_events')->nullable();
            $table->mediumText('note')->nullable();
            $table->string('day')->nullable();
            $table->string('service_id')->nullable();

            $table->boolean('status')
                ->default(1)
                ->comment('1 for Active & 0 for Inactive');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();

            $table->index('month', 'manage_events_month_index');
            $table->index('year', 'manage_events_year_index');
            $table->index('date', 'manage_events_date_index');

            $table->index('service_id', 'manage_events_service_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manage_events');
    }
};
