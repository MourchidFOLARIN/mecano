<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('group', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_feature', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained('features')->cascadeOnDelete();
            $table->primary(['vehicle_id', 'feature_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_feature');
        Schema::dropIfExists('features');
    }
};
