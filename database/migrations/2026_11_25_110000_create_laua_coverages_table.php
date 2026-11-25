<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laua_coverages', function (Blueprint $table) {
            $table->id();
            $table->char('laua', 9);
            $table->string('laua_name');
            $table->date('data_period');
            $table->unsignedInteger('revision');
            $table->unsignedInteger('all_premises');
            $table->unsignedInteger('matched_premises');

            foreach ([
                'sfbb',
                'ufbb_100',
                'ufbb',
                'full_fibre',
                'gigabit',
                'unable_2',
                'unable_5',
                'unable_10',
                'unable_30',
                'unable_decent_fixed_or_fwa',
                'nga',
                'decent_fwa',
                'speed_30_to_300',
                'speed_300_plus',
                'speed_under_2',
                'speed_2_to_5',
                'speed_5_to_10',
                'speed_10_to_30',
            ] as $metric) {
                $table->decimal($metric.'_pct', 5, 2);
                $table->unsignedInteger($metric.'_count');
            }

            $table->unique(['data_period', 'laua']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laua_coverages');
    }
};
