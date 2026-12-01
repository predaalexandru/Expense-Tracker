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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('parent_id')->nullable();
            $table->string('name', 120);
            $table->string('category_type', 16);
            $table->string('color', 7)->nullable();
            $table->string('icon', 64)->nullable();
            $table->boolean('is_default')->default(false);
            $table->string('default_key', 80)->nullable();
            $table->timestamps();

            $table->unique(['id', 'user_id']);
            $table->unique(['id', 'user_id', 'category_type']);
            $table->unique(['user_id', 'default_key']);
            $table->index(['user_id', 'category_type', 'parent_id']);
            $table->foreign(['parent_id', 'user_id', 'category_type'])
                ->references(['id', 'user_id', 'category_type'])
                ->on('categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_category_type_check CHECK (BINARY category_type IN (BINARY 'income', BINARY 'expense'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
