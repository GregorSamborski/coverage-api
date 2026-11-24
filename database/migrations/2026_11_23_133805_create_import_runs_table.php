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
        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();

            // Import identification
            $table->string('type', 50);
            $table->string('directory');
            $table->string('status', 20)->default('pending');

            // Progress
            $table->unsignedInteger('total_files')->default(0);
            $table->unsignedInteger('processed_files')->default(0);
            $table->unsignedBigInteger('processed_records')->default(0);

            $table->string('current_file')->nullable();

            // Error details
            $table->text('error_message')->nullable();

            // Execution timestamps
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            $table->timestamps();

            $table->index(['type', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
    }

};
