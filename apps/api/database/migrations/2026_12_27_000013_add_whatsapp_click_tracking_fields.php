<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_clicks', function (Blueprint $table) {
            $table->char('user_agent_hash', 64)->nullable()->after('session_hash');
            $table->string('source', 40)->nullable()->after('referer_path');
            $table->index(['vehicle_id', 'session_hash', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_clicks', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id', 'session_hash', 'created_at']);
            $table->dropColumn(['user_agent_hash', 'source']);
        });
    }
};
