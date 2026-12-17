<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransQuote extends Model
{
    protected $table = 'trans_quotes';

    protected $fillable = [
        'quote_number',
        'quote_date',
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'service_id',
        'service_name',
        'mast_invoice_brand_id',
        'vehicle_year',
        'make_id',
        'model_id',
        'license_plate',
        'pricing_tier_id',
        'discount_type',
        'discount_value',
        'discount_amount',
        'subtotal',
        'gst_percent',
        'gst_amount',
        'total',
        'notes',
        'created_by',
        'modified_by',
    ];

    protected function casts(): array
    {
        return [
            'quote_date' => 'date:Y-m-d',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'gst_percent' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(MastService::class, 'service_id', 'service_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(MastInvoiceBrand::class, 'mast_invoice_brand_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransQuoteItem::class, 'quote_id');
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(MastVehicle::class, 'make_id', 'make_id');
    }

    public function make_model(): BelongsTo
    {
        return $this->belongsTo(MastVehicleModel::class, 'model_id', 'model_id');
    }

    public function employee()
    {
        return $this->belongsTo(AdminUser::class, 'created_by', 'emp_id');
    }
}
