<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('balance_sheet_transactions')) {
            Schema::create('balance_sheet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->date('transaction_date');
                $table->string('type', 20); // INCOME, EXPENSE, TRANSFER
                $table->string('category', 100);
                $table->text('description')->nullable();
                $table->decimal('amount', 12, 2);
                $table->string('book_type', 10)->default('BANK'); // CASH, BANK
                $table->string('transfer_direction', 20)->nullable(); // CASH_TO_BANK, BANK_TO_CASH
                $table->string('payment_method', 50)->nullable();
                $table->string('reference_number', 120)->nullable();
                $table->string('party_name', 150)->nullable();
                $table->string('source_type', 60)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->boolean('is_app_payment')->default(false);
                $table->boolean('is_manual')->default(false);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['source_type', 'source_id'], 'bs_source_unique');
                $table->index(['unit_id', 'transaction_date', 'type'], 'bs_unit_date_type_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_sheet_transactions');
    }
};
