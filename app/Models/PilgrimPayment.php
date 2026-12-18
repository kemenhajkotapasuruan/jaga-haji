<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PilgrimPayment extends Model
{
    use LogsActivity;

    protected $fillable = [
        'enrollment_id',
        'payment_status',
        'siskohat_pay_code',
        'initial_deposit',
        'bpih_cost',
        'previous_deposit',
        'repayment_amount',
        'visa_fee',
        'benefit_value',
        'paid_at',
        'delayed_paid_year',
        'ex_bank',
        'is_reserve_payment',
        'dam_status',
        'dam_confirm_code',
        'dam_type',
        'dam_bank_name',
        'dam_depositor_name',
        'dam_reference_note',
        'dam_paid_at',
        'dam_handed_to_laz_at',
        'dam_distributed_by_laz_at',
        'dam_receipt_no',
        'dam_source_file',
    ];

    protected $casts = [
        'initial_deposit' => 'decimal:2',
        'bpih_cost' => 'decimal:2',
        'previous_deposit' => 'decimal:2',
        'repayment_amount' => 'decimal:2',
        'visa_fee' => 'decimal:2',
        'benefit_value' => 'decimal:2',
        'paid_at' => 'date',
        'is_reserve_payment' => 'boolean',
        'dam_paid_at' => 'date',
        'dam_handed_to_laz_at' => 'date',
        'dam_distributed_by_laz_at' => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(PilgrimEnrollment::class, 'enrollment_id');
    }
}
