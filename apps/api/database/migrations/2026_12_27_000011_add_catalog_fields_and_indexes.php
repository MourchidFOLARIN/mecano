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
            $table->string('version', 120)->nullable()->after('model');
            $table->index('model');
            $table->index('version');
            $table->index('mileage_km');
            $table->index('fuel');
            $table->index('transmission');
            $table->index('condition');
            $table->index(['status', 'year']);
            $table->index(['status', 'mileage_km']);
        });

        Schema::table('whatsapp_clicks', function (Blueprint $table) {
            $table->string('referer_path', 255)->nullable()->after('referer_host');
            $table->char('session_hash', 64)->nullable()->after('ip_hash');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_clicks', function (Blueprint $table) {
            $table->dropColumn(['referer_path', 'session_hash']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex(['model']);
            $table->dropIndex(['version']);
            $table->dropIndex(['mileage_km']);
            $table->dropIndex(['fuel']);
            $table->dropIndex(['transmission']);
            $table->dropIndex(['condition']);
            $table->dropIndex(['status', 'year']);
            $table->dropIndex(['status', 'mileage_km']);
            $table->dropColumn('version');
        });
    }
};
