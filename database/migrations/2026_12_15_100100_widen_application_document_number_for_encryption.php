<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Encrypted ID numbers are longer than 255 characters, so the column must be text. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_documents', function (Blueprint $table): void {
            $table->text('document_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('application_documents', function (Blueprint $table): void {
            $table->string('document_number')->nullable()->change();
        });
    }
};
