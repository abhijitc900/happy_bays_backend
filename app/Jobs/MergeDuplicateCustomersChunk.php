<?php

namespace App\Jobs;

use App\Models\TransAppointment;
use App\Models\TransInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MergeDuplicateCustomersChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const BATCH_SIZE = 100;

    public int $timeout = 120;

    public int $tries = 3;

    public function __construct(
        private ?int $lastParentCustomerId = null,
        private ?int $lastMatchingCustomerId = null
    ) {
    }

    public function handle(): void
    {
        /*
         * Important:
         * Include already-mapped rows in the grouping query so that
         * processing a batch does not make the remaining duplicates
         * disappear from subsequent batches.
         *
         * The parent is the smallest customer_id whose
         * exist_same_address_id is NULL.
         */
        $duplicateGroups = DB::table(
            'trans_invoice_customer_details as grouped'
        )
            ->selectRaw('
                MIN(
                    CASE
                        WHEN exist_same_address_id IS NULL
                        THEN customer_id
                    END
                ) AS parent_customer_id,
                customer_phone,
                LOWER(TRIM(customer_name)) AS normalized_name
            ')
            ->whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->whereNotNull('customer_name')
            ->groupBy(
                'customer_phone',
                DB::raw('LOWER(TRIM(customer_name))')
            )
            ->havingRaw('COUNT(*) > 1');

        /*
         * Find duplicate rows that have not yet been mapped.
         * The smallest eligible customer_id is the parent.
         */
        $query = DB::table(
            'trans_invoice_customer_details as matching'
        )
            ->joinSub(
                $duplicateGroups,
                'duplicates',
                function ($join) {
                    $join->on(
                        'matching.customer_phone',
                        '=',
                        'duplicates.customer_phone'
                    )->whereRaw(
                        'LOWER(TRIM(matching.customer_name)) = duplicates.normalized_name'
                    );
                }
            )
            ->whereNull('matching.exist_same_address_id')
            ->whereColumn(
                'matching.customer_id',
                '>',
                'duplicates.parent_customer_id'
            )
            ->select([
                'duplicates.parent_customer_id',
                'matching.customer_id',
            ])
            ->orderBy('duplicates.parent_customer_id')
            ->orderBy('matching.customer_id');

        /*
         * Resume after the last processed parent/customer pair.
         */
        if (
            $this->lastParentCustomerId !== null
            && $this->lastMatchingCustomerId !== null
        ) {
            $query->where(function ($query) {
                $query->where(
                    'duplicates.parent_customer_id',
                    '>',
                    $this->lastParentCustomerId
                )->orWhere(function ($query) {
                    $query->where(
                        'duplicates.parent_customer_id',
                        '=',
                        $this->lastParentCustomerId
                    )->where(
                        'matching.customer_id',
                        '>',
                        $this->lastMatchingCustomerId
                    );
                });
            });
        }

        $matchingCustomers = $query
            ->limit(self::BATCH_SIZE)
            ->get();

        if ($matchingCustomers->isEmpty()) {
            Log::info('Duplicate customer merge completed.', [
                'last_parent_customer_id' => $this->lastParentCustomerId,
                'last_matching_customer_id' => $this->lastMatchingCustomerId,
            ]);

            return;
        }

        $summary = [
            'processed_customers' => $matchingCustomers->count(),
            'updated_customer_mappings' => 0,
            'updated_appointments' => 0,
            'updated_invoices' => 0,
        ];

        /*
         * Update customer mappings, appointments and invoices
         * atomically for this batch.
         */
        DB::transaction(function () use (
            $matchingCustomers,
            &$summary
        ) {
            $customersByParent = $matchingCustomers->groupBy(
                'parent_customer_id'
            );

            foreach ($customersByParent as $parentId => $customers) {
                $parentCustomerId = (int) $parentId;

                $duplicateIds = $customers
                    ->pluck('customer_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                // Update appointments to use the parent customer.
                $summary['updated_appointments'] +=
                    TransAppointment::whereIn(
                        'appt_customer_id',
                        $duplicateIds
                    )->update([
                        'appt_customer_id' => $parentCustomerId,
                    ]);

                // Update invoices to use the parent customer.
                $summary['updated_invoices'] +=
                    TransInvoice::whereIn(
                        'customer_id',
                        $duplicateIds
                    )->update([
                        'customer_id' => $parentCustomerId,
                    ]);

                // Map every duplicate to its parent.
                $summary['updated_customer_mappings'] +=
                    DB::table('trans_invoice_customer_details')
                        ->whereIn('customer_id', $duplicateIds)
                        ->whereNull('exist_same_address_id')
                        ->update([
                            'exist_same_address_id' => $parentCustomerId,
                        ]);

                // Keep the parent marked as a parent.
                DB::table('trans_invoice_customer_details')
                    ->where('customer_id', $parentCustomerId)
                    ->update([
                        'exist_same_address_id' => null,
                    ]);
            }
        });

        $lastCustomer = $matchingCustomers->last();

        Log::info('Duplicate customer merge chunk completed.', [
            'last_parent_customer_id' =>
                (int) $lastCustomer->parent_customer_id,
            'last_matching_customer_id' =>
                (int) $lastCustomer->customer_id,
            ...$summary,
        ]);

        /*
         * Continue processing when this batch is full.
         */
        if ($matchingCustomers->count() === self::BATCH_SIZE) {
            self::dispatch(
                (int) $lastCustomer->parent_customer_id,
                (int) $lastCustomer->customer_id
            )->onConnection('database');

            Log::info('Next duplicate customer batch dispatched.', [
                'parent_customer_id' =>
                    (int) $lastCustomer->parent_customer_id,
                'customer_id' =>
                    (int) $lastCustomer->customer_id,
            ]);
        } else {
            Log::info('Duplicate customer merge finished.', [
                'processed_in_final_batch' =>
                    $matchingCustomers->count(),
            ]);
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Duplicate customer merge job failed.', [
            'last_parent_customer_id' => $this->lastParentCustomerId,
            'last_matching_customer_id' => $this->lastMatchingCustomerId,
            'error' => $exception?->getMessage(),
        ]);
    }
}
