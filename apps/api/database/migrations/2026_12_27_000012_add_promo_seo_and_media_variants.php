<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->timestamp('promo_starts_at')->nullable()->after('promo_price_fcfa');
            $table->timestamp('promo_ends_at')->nullable()->after('promo_starts_at');
            $table->string('meta_title', 180)->nullable()->after('description');
            $table->string('meta_description', 255)->nullable()->after('meta_title');
        });

        Schema::table('vehicle_images', function (Blueprint $table) {
            $table->string('webp_path', 255)->nullable()->after('thumb_path');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_images', function (Blueprint $table) {
            $table->dropColumn('webp_path');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['promo_starts_at', 'promo_ends_at', 'meta_title', 'meta_description']);
        });
    }
};
