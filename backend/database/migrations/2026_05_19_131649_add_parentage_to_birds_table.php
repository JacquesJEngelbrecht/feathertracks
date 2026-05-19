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
        Schema::table('birds', function (Blueprint $table) {
            $table->foreignUuid('father_id')->nullable()->after('mutation_id')
                ->constrained('birds')->nullOnDelete();
            $table->foreignUuid('mother_id')->nullable()->after('father_id')
                ->constrained('birds')->nullOnDelete();
            $table->foreignUuid('clutch_id')->nullable()->after('mother_id')
                ->constrained('clutches')->nullOnDelete();

            $table->index(['user_id', 'father_id']);
            $table->index(['user_id', 'mother_id']);
            $table->index('clutch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('birds', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'father_id']);
            $table->dropIndex(['user_id', 'mother_id']);
            $table->dropIndex(['clutch_id']);
            $table->dropConstrainedForeignId('father_id');
            $table->dropConstrainedForeignId('mother_id');
            $table->dropConstrainedForeignId('clutch_id');
        });
    }
};
