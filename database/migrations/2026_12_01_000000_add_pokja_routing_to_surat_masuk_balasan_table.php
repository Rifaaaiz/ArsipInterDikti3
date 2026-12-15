<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuk_balasan', function (Blueprint $table) {
            $table->foreignId('sender_pokja_id')
                ->nullable()
                ->after('user_id')
                ->constrained('pokjas')
                ->nullOnDelete();
            $table->foreignId('recipient_pokja_id')
                ->nullable()
                ->after('sender_pokja_id')
                ->constrained('pokjas')
                ->nullOnDelete();
            $table->index(['sender_pokja_id', 'created_at']);
            $table->index(['recipient_pokja_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('surat_masuk_balasan', function (Blueprint $table) {
            $table->dropForeign(['sender_pokja_id']);
            $table->dropForeign(['recipient_pokja_id']);
            $table->dropIndex(['sender_pokja_id', 'created_at']);
            $table->dropIndex(['recipient_pokja_id', 'created_at']);
            $table->dropColumn(['sender_pokja_id', 'recipient_pokja_id']);
        });
    }
};
