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
        Schema::create('postcode_coverages', function (Blueprint $table) {
            $table->id();

            $table->string('postcode', 8);
            $table->char('data_period', 6);
            $table->string('source_revision', 10)->default('r1');

            // Broadband availability
            $table->decimal('sfbb_pct', 5, 2)->nullable();
            $table->decimal('ufbb_100_pct', 5, 2)->nullable();
            $table->decimal('ufbb_300_pct', 5, 2)->nullable();
            $table->decimal('gigabit_pct', 5, 2)->nullable();
            $table->decimal('nga_pct', 5, 2)->nullable();

            // Download speed ranges
            $table->decimal('speed_0_2_pct', 5, 2)->nullable();
            $table->decimal('speed_2_5_pct', 5, 2)->nullable();
            $table->decimal('speed_5_10_pct', 5, 2)->nullable();
            $table->decimal('speed_10_30_pct', 5, 2)->nullable();
            $table->decimal('speed_30_300_pct', 5, 2)->nullable();
            $table->decimal('speed_300_plus_pct', 5, 2)->nullable();

            // Premises unable to receive minimum speeds
            $table->decimal('unable_2_pct', 5, 2)->nullable();
            $table->decimal('unable_5_pct', 5, 2)->nullable();
            $table->decimal('unable_10_pct', 5, 2)->nullable();
            $table->decimal('unable_30_pct', 5, 2)->nullable();

            // Fixed wireless access
            $table->decimal('unable_decent_fixed_fwa_pct', 5, 2)->nullable();
            $table->decimal('decent_fwa_pct', 5, 2)->nullable();

            $table->timestamps();

            $table->unique(['postcode', 'data_period']);
            $table->index('data_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('postcode_coverages');
    }
};
