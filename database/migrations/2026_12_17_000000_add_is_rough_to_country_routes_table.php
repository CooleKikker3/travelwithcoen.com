<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('country_routes', function (Blueprint $table) {
            $table->boolean('is_rough')->default(false)->after('is_draft');
        });
    }

    public function down(): void
    {
        Schema::table('country_routes', function (Blueprint $table) {
            $table->dropColumn('is_rough');
        });
    }
};
