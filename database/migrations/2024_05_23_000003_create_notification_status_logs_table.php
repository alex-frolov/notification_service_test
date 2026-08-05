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
        // Ensure the ENUM type for status exists only for PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'status') THEN CREATE TYPE status AS ENUM ('IN_QUEUE', 'SEND', 'DELIVERED', 'FAIL'); END IF; END $$;");
        }

        Schema::create('notification_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->enum('status', ['IN_QUEUE', 'SEND', 'DELIVERED', 'FAIL']);
            $table->timestamp('changed_at')->useCurrent();
            $table->text('error_message')->nullable();
            $table->index(['notification_id', 'changed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_status_logs');
        // Note: Do not drop ENUM type here, as it may be used by other tables.
    }
};
