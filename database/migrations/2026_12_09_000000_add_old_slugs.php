<?php

use App\Models\Article;
use App\Models\Country;
use App\Models\EquipmentItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Previous slugs per language, so old links redirect (301). Translated stories, countries and gear that still had the
 * slug of the original language get their own slug now (e.g. /preparation/de-website-is-live → /preparation/the-website-is-live).
 */
return new class extends Migration
{
    private array $tables = ['articles', 'countries', 'equipment_items'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('old_slugs')->nullable()->after('slug'));
        }

        // Quietly: no translation jobs, no other save listeners; the saving hook is not run by saveQuietly either,
        // so the slugs are refreshed explicitly.
        foreach ([Article::class, Country::class, EquipmentItem::class] as $model) {
            $model::withoutGlobalScopes()->get()->each(function ($item) {
                $before = $item->slug;
                $item->refreshSlugs();
                if ($item->slug !== $before) {
                    $item->saveQuietly();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('old_slugs'));
        }
    }
};
