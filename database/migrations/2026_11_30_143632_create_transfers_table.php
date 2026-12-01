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
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('source_account_id');
            $table->foreignId('destination_account_id');
            $table->decimal('source_amount', 19, 4);
            $table->decimal('destination_amount', 19, 4);
            $table->decimal('exchange_rate', 20, 10);
            $table->date('transfer_date');
            $table->string('description', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['id', 'user_id']);
            $table->index(['user_id', 'transfer_date'], 'transfers_user_date_idx');
            $table->index(['source_account_id', 'user_id'], 'transfers_source_owner_idx');
            $table->index(['destination_account_id', 'user_id'], 'transfers_destination_owner_idx');
            $table->index(['source_account_id', 'transfer_date'], 'transfers_source_date_idx');
            $table->index(['destination_account_id', 'transfer_date'], 'transfers_destination_date_idx');
            $table->foreign(['source_account_id', 'user_id'], 'transfers_source_owner_fk')
                ->references(['id', 'user_id'])
                ->on('accounts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['destination_account_id', 'user_id'], 'transfers_destination_owner_fk')
                ->references(['id', 'user_id'])
                ->on('accounts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_source_amount_positive_check CHECK (source_amount > 0)');
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_destination_amount_positive_check CHECK (destination_amount > 0)');
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_exchange_rate_positive_check CHECK (exchange_rate > 0)');
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_distinct_accounts_check CHECK (source_account_id <> destination_account_id)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
