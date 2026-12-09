<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Journey events become private notes, also written in the Android app (matched on client_uuid). */
    public function up(): void
    {
        Schema::table('journey_events', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->unique();
        });
        // Private now: no English needed, so drop waiting translations of events.
        DB::table('translations')->where('translatable_type', 'App\\Models\\JourneyEvent')->delete();
    }

    public function down(): void
    {
        Schema::table('journey_events', function (Blueprint $table) {
            $table->dropUnique(['client_uuid']);
            $table->dropColumn('client_uuid');
        });
    }
};
