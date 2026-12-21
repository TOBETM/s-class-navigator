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
        Schema::create('clubs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->foreignId('angkatan_id')->constrained('angkatans')->cascadeOnDelete();
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX clubs_angkatan_name_unique ON clubs (angkatan_id, lower(name))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clubs');
    }
};
