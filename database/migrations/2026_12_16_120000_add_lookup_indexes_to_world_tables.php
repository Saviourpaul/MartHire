<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The nnjeim/world tables ship without indexes on their parent keys, so every
 * state or city lookup (location pickers, location validation) scanned the
 * whole table: about 150,000 city rows. These composite indexes cover the
 * "children of X, ordered by name" and "child named Y under X" queries in
 * App\Support\WorldLocations.
 */
return new class extends Migration
{
    /** @var array<string, array<string, list<string>>> */
    private const INDEXES = [
        'states' => ['states_country_name_idx' => ['country_id', 'name']],
        'cities' => ['cities_state_name_idx' => ['state_id', 'name']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $configKey => $indexes) {
            $table = (string) config("world.migrations.{$configKey}.table_name", $configKey);
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $name => $columns) {
                if (! Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $configKey => $indexes) {
            $table = (string) config("world.migrations.{$configKey}.table_name", $configKey);
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach (array_keys($indexes) as $name) {
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
                }
            }
        }
    }
};
