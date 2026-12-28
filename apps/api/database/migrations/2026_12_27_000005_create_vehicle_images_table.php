<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('disk', 40)->default('public');
            $table->string('path', 255);
            $table->string('thumb_path', 255)->nullable();
            $table->string('mime', 60);
            $table->unsignedInteger('bytes');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('alt', 200)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_main')->default(false);
            $table->timestamps();

            // Une seule photo principale par véhicule : les NULL ne se heurtent pas
            // dans un index unique, donc les photos de galerie restent libres.
            $table->unsignedTinyInteger('main_slot')
                ->storedAs(
                    Schema::getConnection()->getDriverName() === 'pgsql'
                        ? 'CASE WHEN is_main THEN 1 ELSE NULL END'
                        : 'CASE WHEN is_main = 1 THEN 1 ELSE NULL END'
                )
                ->nullable();
            $table->unique(['vehicle_id', 'main_slot'], 'uq_vehicle_main_image');

            $table->index(['vehicle_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_images');
    }
};
