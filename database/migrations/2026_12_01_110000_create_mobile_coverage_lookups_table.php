<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_coverage_cache', function (Blueprint $table) {
            $table->string('postcode', 7)->primary();
            $table->json('payload');
            $table->timestamp('fetched_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_coverage_cache');
    }
};