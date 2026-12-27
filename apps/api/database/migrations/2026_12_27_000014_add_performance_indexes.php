<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->index(['deleted_at', 'status', 'published_at'], 'idx_vehicles_public_listing');
            $table->index(['brand_id', 'status', 'published_at'], 'idx_vehicles_brand_public');
            $table->index('sold_at', 'idx_vehicles_sold_at');
        });

        Schema::table('vehicle_images', function (Blueprint $table): void {
            $table->index(['vehicle_id', 'is_main', 'position'], 'idx_vehicle_images_main_pos');
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->index(['vehicle_id', 'created_at'], 'idx_leads_vehicle_created');
            $table->index('created_at', 'idx_leads_created_at');
        });

        Schema::table('whatsapp_clicks', function (Blueprint $table): void {
            $table->index(['vehicle_id', 'ip_hash', 'created_at'], 'idx_wa_clicks_vehicle_ip_created');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_clicks', function (Blueprint $table): void {
            $table->dropIndex('idx_wa_clicks_vehicle_ip_created');
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex('idx_leads_vehicle_created');
            $table->dropIndex('idx_leads_created_at');
        });

        Schema::table('vehicle_images', function (Blueprint $table): void {
            $table->dropIndex('idx_vehicle_images_main_pos');
        });

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropIndex('idx_vehicles_public_listing');
            $table->dropIndex('idx_vehicles_brand_public');
            $table->dropIndex('idx_vehicles_sold_at');
        });
    }
};
