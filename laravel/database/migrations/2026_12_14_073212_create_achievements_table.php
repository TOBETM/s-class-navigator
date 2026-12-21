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
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20); // competition | paper | product
            $table->string('name', 120);
            $table->string('sub', 120)->nullable();
            $table->string('web_url')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_original_name')->nullable();
            $table->unsignedInteger('proof_size')->nullable();
            $table->string('scale', 20)->nullable(); // internal | nasional | internasional
            $table->string('status', 30); // type-specific
            $table->string('state', 20)->default('pending'); // pending | accepted | rejected
            $table->unsignedSmallInteger('points')->default(0);
            $table->text('note')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['state', 'user_id']);
            $table->index(['user_id', 'state']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
