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
        Schema::create('health_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('bird_id')->constrained('birds')->cascadeOnDelete();
            $table->string('type', 32);
            $table->date('occurred_on');
            $table->string('title');
            $table->string('vet_name')->nullable();
            $table->string('medication')->nullable();
            $table->string('dosage')->nullable();
            $table->unsignedInteger('weight_grams')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bird_id', 'occurred_on']);
            $table->index(['bird_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_events');
    }
};
