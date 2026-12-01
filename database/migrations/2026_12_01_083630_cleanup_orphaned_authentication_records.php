<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('sessions')
                ->whereNotNull('user_id')
                ->whereNotExists(function (Builder $query): void {
                    $query->selectRaw('1')
                        ->from('users')
                        ->whereColumn('users.id', 'sessions.user_id');
                })
                ->delete();

            DB::table('password_reset_tokens')
                ->whereNotExists(function (Builder $query): void {
                    $query->selectRaw('1')
                        ->from('users')
                        ->whereColumn('users.email', 'password_reset_tokens.email');
                })
                ->delete();
        });
    }

    /**
     * The removed orphan records cannot be reconstructed, so this migration is intentionally irreversible.
     */
    public function down(): void {}
};
