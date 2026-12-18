<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

const LEGACY_LOCATION_MIGRATION = 'database/migrations/2026_06_18_130100_refactor_applicant_location_columns.php';

test('a fresh install keeps the World package countries and cities tables', function () {
    // The World migrations (dated 2020–2022) run before the legacy cleanup on a fresh database.
    expect(Schema::hasTable('countries'))->toBeTrue()
        ->and(Schema::hasColumn('countries', 'iso2'))->toBeTrue()
        ->and(Schema::hasTable('cities'))->toBeTrue()
        ->and(Schema::hasColumn('cities', 'state_id'))->toBeTrue();
});

test('the legacy cleanup still drops location tables the World package did not create', function () {
    DB::table('migrations')->whereIn('migration', [
        '2020_07_07_055656_create_countries_table',
        '2020_07_07_055725_create_cities_table',
    ])->delete();

    Schema::withoutForeignKeyConstraints(function () {
        foreach (['cities', 'countries'] as $table) {
            Schema::drop($table);
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->string('name');
            });
        }

        foreach (['city', 'country'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
            });
        }
    });

    (require base_path(LEGACY_LOCATION_MIGRATION))->up();

    foreach (['cities', 'countries', 'city', 'country'] as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }
});
