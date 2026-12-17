<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = 'trans_appointment_requests';

        Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
            if (! Schema::hasColumn($tableName, 'customer_name')) {
                $table->string('customer_name', 150)->nullable();
            }
            if (! Schema::hasColumn($tableName, 'customer_phone')) {
                $table->string('customer_phone', 20)->nullable()->index();
            }
            if (! Schema::hasColumn($tableName, 'customer_email')) {
                $table->string('customer_email', 150)->nullable();
            }
            if (! Schema::hasColumn($tableName, 'service_id')) {
                $table->unsignedBigInteger('service_id')->nullable()->index();
            }
            if (! Schema::hasColumn($tableName, 'appointment_date')) {
                $table->date('appointment_date')->nullable();
            }
            if (! Schema::hasColumn($tableName, 'vehicle_year')) {
                $table->unsignedSmallInteger('vehicle_year')->nullable();
            }
            if (! Schema::hasColumn($tableName, 'vehicle_make')) {
                $table->string('vehicle_make', 150)->nullable();
            }
            if (! Schema::hasColumn($tableName, 'vehicle_model')) {
                $table->string('vehicle_model', 150)->nullable();
            }
            if (! Schema::hasColumn($tableName, 'comment')) {
                $table->text('comment')->nullable();
            }
            if (! Schema::hasColumn($tableName, 'request_from')) {
                $table->unsignedTinyInteger('request_from')->default(1);
            }
            if (! Schema::hasColumn($tableName, 'approve_status')) {
                $table->unsignedTinyInteger('approve_status')->default(0);
            }

            $table->unsignedBigInteger('appointment_id')->nullable()->change();
        });

        DB::table($tableName)
            ->select(['id', 'request_data'])
            ->orderBy('id')
            ->chunkById(100, function ($requests) use ($tableName): void {
                foreach ($requests as $request) {
                    $data = json_decode($request->request_data, true, 512, JSON_THROW_ON_ERROR);

                    DB::table($tableName)
                        ->where('id', $request->id)
                        ->update([
                            'customer_name' => $data['customer_name'] ?? null,
                            'customer_phone' => $data['customer_phone'] ?? null,
                            'customer_email' => $data['customer_email'] ?? null,
                            'service_id' => $data['service_id'] ?? null,
                            'appointment_date' => filled($data['appointment_date'] ?? null)
                                ? Carbon::parse($data['appointment_date'])->toDateString()
                                : null,
                            'vehicle_year' => $data['vehicle_year'] ?? null,
                            'vehicle_make' => $data['vehicle_make'] ?? null,
                            'vehicle_model' => $data['vehicle_model'] ?? null,
                            'comment' => $data['comment'] ?? null,
                            'request_from' => $data['request_from'] ?? 1,
                        ]);
                }
            });

        Schema::table($tableName, function (Blueprint $table): void {
            $table->string('customer_name', 150)->nullable(false)->change();
            $table->string('customer_phone', 20)->nullable(false)->change();
            $table->unsignedBigInteger('service_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('trans_appointment_requests', function (Blueprint $table): void {
            $table->dropColumn([
                'customer_name',
                'customer_phone',
                'customer_email',
                'service_id',
                'appointment_date',
                'vehicle_year',
                'vehicle_make',
                'vehicle_model',
                'comment',
                'request_from',
                'approve_status',
            ]);
        });
    }
};
