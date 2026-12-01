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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('account_id');
            $table->foreignId('category_id')->nullable();
            $table->foreignId('recurring_transaction_id')->nullable();
            $table->date('scheduled_for')->nullable();
            $table->string('transaction_type', 16);
            $table->decimal('amount', 19, 4);
            $table->date('transaction_date');
            $table->string('description', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['id', 'user_id']);
            $table->unique(['id', 'user_id', 'transaction_type']);
            $table->unique(['recurring_transaction_id', 'scheduled_for'], 'transactions_recurring_schedule_unique');
            $table->index(['user_id', 'transaction_date'], 'transactions_user_date_idx');
            $table->index(['account_id', 'transaction_date'], 'transactions_account_date_idx');
            $table->index(['category_id', 'transaction_date'], 'transactions_category_date_idx');
            $table->foreign(['account_id', 'user_id'], 'transactions_account_owner_fk')
                ->references(['id', 'user_id'])
                ->on('accounts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['category_id', 'user_id', 'transaction_type'], 'transactions_category_owner_type_fk')
                ->references(['id', 'user_id', 'category_type'])
                ->on('categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['recurring_transaction_id', 'user_id', 'transaction_type'], 'transactions_recurring_owner_type_fk')
                ->references(['id', 'user_id', 'transaction_type'])
                ->on('recurring_transactions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (BINARY transaction_type IN (BINARY 'income', BINARY 'expense'))");
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_positive_check CHECK (amount > 0)');
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_origin_pair_check CHECK ((recurring_transaction_id IS NULL AND scheduled_for IS NULL) OR (recurring_transaction_id IS NOT NULL AND scheduled_for IS NOT NULL))');
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_scheduled_date_check CHECK (recurring_transaction_id IS NULL OR transaction_date = scheduled_for)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
