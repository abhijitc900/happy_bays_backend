<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MergeDuplicateCustomersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function handle(): void
    {
        $duplicateMappingSql = <<<'SQL'
            SELECT
                d.customer_id AS duplicate_customer_id,
                groups_found.parent_customer_id
            FROM trans_invoice_customer_details AS d
            INNER JOIN (
                SELECT
                    MIN(customer_id) AS parent_customer_id,
                    customer_phone,
                    LOWER(TRIM(customer_name)) AS normalized_name
                FROM trans_invoice_customer_details
                WHERE customer_phone IS NOT NULL
                  AND customer_phone != ''
                  AND customer_name IS NOT NULL
                GROUP BY
                    customer_phone,
                    LOWER(TRIM(customer_name))
                HAVING COUNT(*) > 1
            ) AS groups_found
                ON d.customer_phone = groups_found.customer_phone
               AND LOWER(TRIM(d.customer_name)) =
                   groups_found.normalized_name
            WHERE d.customer_id > groups_found.parent_customer_id
        SQL;

        try {
            $results = DB::transaction(function () use (
                $duplicateMappingSql
            ) {
                // 1. Update appointment customer references
                $appointmentsUpdated = DB::affectingStatement(
                    <<<SQL
                    UPDATE trans_appointment AS a
                    INNER JOIN (
                        {$duplicateMappingSql}
                    ) AS mapping
                        ON a.appt_customer_id =
                           mapping.duplicate_customer_id
                    SET a.appt_customer_id =
                        mapping.parent_customer_id
                    SQL
                );

                // 2. Update invoice customer references
                $invoicesUpdated = DB::affectingStatement(
                    <<<SQL
                    UPDATE trans_invoice AS i
                    INNER JOIN (
                        {$duplicateMappingSql}
                    ) AS mapping
                        ON i.customer_id =
                           mapping.duplicate_customer_id
                    SET i.customer_id =
                        mapping.parent_customer_id
                    SQL
                );

                // 3. Update duplicate customer parent references
                $customersUpdated = DB::affectingStatement(
                    <<<'SQL'
                    UPDATE trans_invoice_customer_details AS d
                    INNER JOIN (
                        SELECT
                            MIN(customer_id) AS parent_customer_id,
                            customer_phone,
                            LOWER(TRIM(customer_name))
                                AS normalized_name
                        FROM trans_invoice_customer_details
                        WHERE customer_phone IS NOT NULL
                          AND customer_phone != ''
                          AND customer_name IS NOT NULL
                        GROUP BY
                            customer_phone,
                            LOWER(TRIM(customer_name))
                        HAVING COUNT(*) > 1
                    ) AS groups_found
                        ON d.customer_phone =
                           groups_found.customer_phone
                       AND LOWER(TRIM(d.customer_name)) =
                           groups_found.normalized_name
                    SET d.exist_same_address_id =
                        CASE
                            WHEN d.customer_id =
                                 groups_found.parent_customer_id
                                THEN NULL
                            ELSE groups_found.parent_customer_id
                        END
                    SQL
                );

                return [
                    'appointments_updated' => $appointmentsUpdated,
                    'invoices_updated' => $invoicesUpdated,
                    'customers_updated' => $customersUpdated,
                ];
            }, 3);

            Log::info('Duplicate customer merge completed.', $results);
        } catch (Throwable $e) {
            Log::error('Duplicate customer merge failed.', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
