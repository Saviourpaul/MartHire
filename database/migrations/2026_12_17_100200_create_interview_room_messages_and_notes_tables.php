<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Room chat (seen by everyone in the room, candidate included) and each
     * panelist's private notes. Bodies are encrypted by the models, so the
     * columns are text. Both go when the interview goes.
     */
    public function up(): void
    {
        Schema::create('interview_room_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('organization_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('session_id')->constrained('interview_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender_kind', 20);
            $table->string('sender_name', 160);
            $table->text('body');
            $table->timestamps();
            $table->index(['session_id', 'created_at']);
        });

        Schema::create('interview_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Up to 20,000 characters; encryption makes it longer than TEXT allows.
            $table->mediumText('body');
            $table->timestamps();
            $table->unique(['interview_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_notes');
        Schema::dropIfExists('interview_room_messages');
    }
};
