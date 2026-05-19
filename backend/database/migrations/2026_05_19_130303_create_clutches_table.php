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
        Schema::create('clutches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pair_id')->constrained('pairs')->cascadeOnDelete();
            $table->date('laid_on');
            $table->unsignedSmallInteger('egg_count')->default(0);
            $table->unsignedSmallInteger('hatched_count')->default(0);
            $table->string('status', 16);
            $table->date('hatched_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pair_id', 'status']);
            $table->index('laid_on');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clutches');
    }
};
