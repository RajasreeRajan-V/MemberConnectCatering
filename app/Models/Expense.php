<?php

// app/Models/Expense.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'title', 'description', 'category', 'expense_category_id', 'amount',
        'expense_date', 'expense_time', 'paid_to', 'payment_method',
        'bank_account_id', 'attachment_path', 'status', 'created_by',
        'unit_id', 'zone_id', 'campaign_id', 'verified_by', 'verified_at',
        'approved_by', 'approved_at', 'rejected_by', 'rejected_at',
        'rejection_reason', 'journal_entry_id',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'expense_date' => 'date',
        'verified_at'  => 'datetime',
        'approved_at'  => 'datetime',
        'rejected_at'  => 'datetime',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function expenseCategory()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function campaign()
    {
        return $this->belongsTo(FundraisingCampaign::class, 'campaign_id');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function approvals()
    {
        return $this->hasMany(ExpenseApproval::class)->orderBy('acted_at');
    }
}