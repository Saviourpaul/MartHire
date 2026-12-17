<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Native applications record which privacy notice the applicant agreed to and
 * when, matching the consent record already kept for Workable applications.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_forms', function (Blueprint $table): void {
            $table->string('consent_version', 64)->nullable()->after('submitted_at');
            $table->timestamp('consented_at')->nullable()->after('consent_version');
        });
    }

    public function down(): void
    {
        Schema::table('application_forms', function (Blueprint $table): void {
            $table->dropColumn(['consent_version', 'consented_at']);
        });
    }
};
