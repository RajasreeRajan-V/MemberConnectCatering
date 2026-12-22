<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalanceSheetTransaction extends Model
{
    protected $fillable = [
        'unit_id',
        'transaction_date',
        'type',
        'category',
        'description',
        'amount',
        'book_type',
        'transfer_direction',
        'payment_method',
        'reference_number',
        'party_name',
        'source_type',
        'source_id',
        'is_app_payment',
        'is_manual',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount'           => 'decimal:2',
            'is_app_payment'   => 'boolean',
            'is_manual'        => 'boolean',
        ];
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
