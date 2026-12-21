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
        Schema::table('follow_up_assignments', function (Blueprint $table) {
            $table->foreignId('rework_of_assignment_id')
                ->nullable()
                ->constrained('follow_up_assignments', 'assignment_id')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('follow_up_assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rework_of_assignment_id');
        });
    }
};
