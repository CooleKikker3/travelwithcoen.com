<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Private budget tracker in the Android app: expenses (the daily budget is the setting budget_daily). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_expenses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique(); // made on the phone (offline)
            $table->date('date')->index();
            $table->decimal('amount', 10, 2);
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_expenses');
    }
};
