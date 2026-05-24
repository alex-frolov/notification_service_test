<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create PostgreSQL ENUM types only for PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'channel') THEN CREATE TYPE channel AS ENUM ('SMS', 'EMAIL'); END IF; END $$;");
            DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'status') THEN CREATE TYPE status AS ENUM ('IN_QUEUE', 'SEND', 'DELIVERED', 'FAIL'); END IF; END $$;");
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->enum('channel', ['SMS', 'EMAIL']);
            $table->text('message');
            $table->foreignId('recipient_id')->constrained('recipients')->cascadeOnDelete();
            $table->enum('status', ['IN_QUEUE', 'SEND', 'DELIVERED', 'FAIL']);
            $table->unsignedTinyInteger('priority')->default(0); // 0-100
            $table->timestamps();
            $table->index(['recipient_id', 'status']); // composite index
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        DB::statement('DROP TYPE IF EXISTS status');
        DB::statement('DROP TYPE IF EXISTS channel');
    }
};
