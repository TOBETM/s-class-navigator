<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('event_feedback', function (Blueprint $table) {
            $table->foreignId('event_attendance_id')
                ->nullable()
                ->after('id')
                ->constrained('event_attendances')
                ->nullOnDelete();
            $table->unique('event_attendance_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_feedback', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_attendance_id');
        });
    }
};
