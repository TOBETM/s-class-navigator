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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nim')->unique()->after('id');
            $table->string('role', 20)->default('student')->after('password');
            $table->foreignId('angkatan_id')->nullable()->after('role')->constrained('angkatans')->nullOnDelete();
            $table->foreignId('club_id')->nullable()->after('angkatan_id')->constrained('clubs')->cascadeOnDelete();
            $table->boolean('must_change_password')->default(false)->after('club_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('club_id');
            $table->dropConstrainedForeignId('angkatan_id');
            $table->dropColumn(['nim', 'role', 'must_change_password']);
        });
    }
};
