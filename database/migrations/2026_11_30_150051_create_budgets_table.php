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
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedBigInteger('category_id');
            $table->char('currency', 3);
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('amount_limit', 19, 4);
            $table->timestamps();

            $table->unique(['id', 'user_id'], 'budgets_id_user_unique');
            $table->unique(['user_id', 'category_id', 'period_start', 'currency'], 'budgets_owner_category_period_currency_unique');
            $table->index(['user_id', 'period_start', 'period_end'], 'budgets_owner_period_idx');
            $table->index(['category_id', 'user_id'], 'budgets_category_owner_idx');
            $table->foreign(['category_id', 'user_id'], 'budgets_category_owner_fk')
                ->references(['id', 'user_id'])
                ->on('categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_amount_limit_positive_check CHECK (amount_limit > 0)');
            DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_period_valid_check CHECK (period_end >= period_start)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
