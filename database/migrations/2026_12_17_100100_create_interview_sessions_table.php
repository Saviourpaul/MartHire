<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One video room per interview version. A reschedule makes a new version,
     * so the old room is closed and the next join opens a new one.
     */
    public function up(): void
    {
        Schema::create('interview_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('organization_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('interview_version');
            $table->string('livekit_room', 64)->unique();
            $table->string('status', 20)->default('open');
            $table->dateTime('opened_at');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('end_reason', 40)->nullable();
            $table->timestamps();
            $table->unique(['interview_id', 'interview_version']);
        });

        Schema::create('interview_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('session_id')->constrained('interview_sessions')->cascadeOnDelete();
            $table->foreignId('organization_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('identity', 64);
            $table->string('kind', 20);
            $table->dateTime('first_joined_at')->nullable();
            $table->dateTime('last_left_at')->nullable();
            $table->unsignedInteger('connected_seconds')->default(0);
            $table->unsignedInteger('join_count')->default(0);
            $table->dateTime('removed_at')->nullable();
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['session_id', 'identity']);
            $table->unique(['session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_participants');
        Schema::dropIfExists('interview_sessions');
    }
};
