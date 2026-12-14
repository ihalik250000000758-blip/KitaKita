<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_weeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->decimal('starting_cash', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'week_start']);
        });

        Schema::create('budget_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_week_id')->constrained('budget_weeks')->cascadeOnDelete();
            $table->date('entry_date');
            $table->string('type'); // 'income' or 'expense'
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_entries');
        Schema::dropIfExists('budget_weeks');
    }
};
