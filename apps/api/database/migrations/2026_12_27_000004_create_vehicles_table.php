<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->string('slug', 180)->unique();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('model', 120);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('mileage_km');
            $table->unsignedBigInteger('price_fcfa');
            $table->unsignedBigInteger('promo_price_fcfa')->nullable();
            $table->string('fuel', 32);
            $table->string('transmission', 32);
            $table->string('condition', 32);
            $table->string('color', 40)->nullable();
            $table->unsignedSmallInteger('engine_cc')->nullable();
            $table->unsignedSmallInteger('power_hp')->nullable();
            $table->unsignedTinyInteger('doors')->nullable();
            $table->unsignedTinyInteger('seats')->nullable();
            $table->text('description')->nullable();
            $table->string('location', 120)->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('whatsapp_clicks_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['brand_id', 'status']);
            $table->index(['category_id', 'status']);
            $table->index('price_fcfa');
            $table->index('year');
            $table->index(['status', 'is_featured', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
