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
        Schema::create('mast_admin_login_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mast_admin_id');
            $table->timestamp('login_at');
            $table->string('ip_address', 50);
            $table->string('latitude', 50)->nullable();
            $table->string('longitude', 50)->nullable();
            $table->string('user_device_info', 250)->nullable();
            $table->timestamps();            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mast_admin_login_logs');
    }
};
