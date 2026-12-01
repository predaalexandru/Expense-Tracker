<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recurring_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('account_id');
            $table->foreignId('category_id')->nullable();
            $table->string('transaction_type', 16);
            $table->decimal('amount', 19, 4);
            $table->string('frequency', 16);
            $table->unsignedSmallInteger('interval')->default(1);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('next_execution_date');
            $table->string('description', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['id', 'user_id']);
            $table->unique(['id', 'user_id', 'transaction_type']);
            $table->index(['user_id', 'is_active', 'next_execution_date'], 'recurring_user_active_next_idx');
            $table->foreign(['account_id', 'user_id'], 'recurring_account_owner_fk')
                ->references(['id', 'user_id'])
                ->on('accounts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['category_id', 'user_id', 'transaction_type'], 'recurring_category_owner_type_fk')
                ->references(['id', 'user_id', 'category_type'])
                ->on('categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE recurring_transactions ADD CONSTRAINT recurring_type_check CHECK (BINARY transaction_type IN (BINARY 'income', BINARY 'expense'))");
            DB::statement("ALTER TABLE recurring_transactions ADD CONSTRAINT recurring_frequency_check CHECK (BINARY frequency IN (BINARY 'daily', BINARY 'weekly', BINARY 'monthly', BINARY 'yearly'))");
            DB::statement('ALTER TABLE recurring_transactions ADD CONSTRAINT recurring_amount_positive_check CHECK (amount > 0)');
            DB::statement('ALTER TABLE recurring_transactions ADD CONSTRAINT recurring_interval_positive_check CHECK (`interval` > 0)');
            DB::statement('ALTER TABLE recurring_transactions ADD CONSTRAINT recurring_start_end_dates_check CHECK (end_date IS NULL OR end_date >= start_date)');
            DB::statement('ALTER TABLE recurring_transactions ADD CONSTRAINT recurring_next_date_bounds_check CHECK (next_execution_date >= start_date AND (end_date IS NULL OR next_execution_date <= end_date))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recurring_transactions');
    }
};
