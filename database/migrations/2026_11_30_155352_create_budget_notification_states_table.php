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
        Schema::create('budget_notification_states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('budget_id');
            $table->string('alert_type', 32);
            $table->boolean('is_active')->default(false);
            $table->timestamp('crossed_at')->nullable();
            $table->timestamps();

            $table->unique(['budget_id', 'alert_type'], 'budget_notification_states_budget_alert_unique');
            $table->index(['user_id', 'budget_id'], 'budget_notification_states_owner_budget_idx');
            $table->foreign('user_id', 'budget_notification_states_user_fk')->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['budget_id', 'user_id'], 'budget_notification_states_budget_owner_fk')
                ->references(['id', 'user_id'])->on('budgets')->cascadeOnDelete()->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE budget_notification_states ADD CONSTRAINT budget_notification_states_alert_type_check CHECK (BINARY alert_type IN (BINARY 'threshold_80', BINARY 'exceeded_100'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budget_notification_states');
    }
};
