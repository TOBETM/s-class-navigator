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
        Schema::create('event_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('training_events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->string('mode', 10); // onsite | online

            // Scale 1–6
            $table->unsignedTinyInteger('scale_objectives');
            $table->unsignedTinyInteger('scale_applicable');
            $table->unsignedTinyInteger('scale_structured');
            $table->unsignedTinyInteger('scale_engaged');
            $table->unsignedTinyInteger('scale_materials');

            // Free text
            $table->text('comment_content')->nullable();
            $table->text('comment_facility')->nullable();
            $table->text('topic_recommendation')->nullable();

            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_feedback');
    }
};
