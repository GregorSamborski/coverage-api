<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('postcodes', function (Blueprint $table) {
            $table->id();

            // Postcode
            $table->string('postcode', 8)->unique();
            $table->string('outcode', 4)->index();
            $table->string('incode', 3);

            // Administrative areas
            $table->string('country', 32);
            $table->string('region')->nullable();
            $table->string('admin_district')->nullable();
            $table->string('admin_district_code', 16)->nullable();

            // Statistical areas
            $table->string('lsoa')->nullable();
            $table->string('lsoa_code', 16)->nullable();
            $table->string('msoa')->nullable();
            $table->string('msoa_code', 16)->nullable();

            // Parliamentary constituency
            $table->string('parliamentary_constituency')->nullable();
            $table->string('parliamentary_constituency_code', 16)->nullable();

            // Geographic coordinates
            $table->double('latitude')->nullable();
            $table->double('longitude')->nullable();
            $table->unsignedTinyInteger('quality')->nullable();

            // Cache metadata
            $table->dateTime('fetched_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('postcodes');
    }
};
