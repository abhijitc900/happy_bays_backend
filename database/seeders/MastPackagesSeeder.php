<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MastPackagesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //Insert mast_package_types
        if (!DB::table('mast_package_types')->exists()) {
            DB::table('mast_package_types')->insert([
                ['id' => 1, 'name' => 'Base', 'status'=>1, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
                ['id' => 2, 'name' => 'Addon', 'status'=>1, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ]);
        }

        if (!DB::table('mast_packages')->exists()) {
            $source = DB::table('mast_package');

            $now = Carbon::now();

            // Map source package_type values to the actual IDs
            // in the destination mast_package_types table.
            // Verify these IDs before running the seeder.
            $packageTypeMap = [
                'Base'  => 1,
                'Addon' => 2,
            ];

            $source->orderBy('package_id')
                ->chunk(500, function ($packages) use (
                    $now,
                    $packageTypeMap
                ) {
                    $rows = [];

                    foreach ($packages as $package) {
                        $type = trim((string) $package->package_type);
                        if($type=='Additional'){
                            $type = 'Addon';
                        }
                        $package_type_id = $packageTypeMap[$type] ?? 0;

                        $rows[] = [
                            'id' => $package->package_id,
                            'mast_service_id' => $package->p_service_id,
                            'mast_package_type_id' => $package_type_id,
                            'mast_package_group_id'=> 0,
                            'mast_color_id'=> 0,
                            'package_name' => $package->package_name,
                            'package_price' => $package->package_cost,
                            'price_tier_status' => $package->price_tier_status,
                            'status' => $package->package_status,
                            'sort_order' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                            'deleted_at' => null,
                        ];
                    }

                    if (!empty($rows)) {
                        DB::table('mast_packages')->upsert(
                            $rows,
                            ['id'],
                            [
                                'mast_service_id',
                                'mast_package_type_id',
                                'package_name',
                                'package_price',
                                'price_tier_status',
                                'status',
                                'sort_order',
                                'updated_at',
                            ]
                        );
                    }
                });
        }

        //Update invoice package
        DB::table('trans_invoice_package')->where('invoice_package_type','Additional')->update(['invoice_package_type'=>'Addon']);

        $this->command?->info(
            'Package migration completed successfully.'
        );
    }
}
