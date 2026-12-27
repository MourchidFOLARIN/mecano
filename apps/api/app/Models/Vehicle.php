<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Support\CatalogCache;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property FuelType $fuel
 * @property TransmissionType $transmission
 * @property VehicleCondition $condition
 * @property VehicleStatus $status
 * @property Carbon|null $promo_starts_at
 * @property Carbon|null $promo_ends_at
 * @property Carbon|null $published_at
 * @property Carbon|null $sold_at
 */
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference',
        'slug',
        'brand_id',
        'category_id',
        'model',
        'version',
        'year',
        'mileage_km',
        'price_fcfa',
        'promo_price_fcfa',
        'promo_starts_at',
        'promo_ends_at',
        'fuel',
        'transmission',
        'condition',
        'color',
        'engine_cc',
        'power_hp',
        'doors',
        'seats',
        'description',
        'meta_title',
        'meta_description',
        'location',
        'status',
        'is_featured',
        'published_at',
        'sold_at',
        'views_count',
        'whatsapp_clicks_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'brand_id' => 'integer',
            'category_id' => 'integer',
            'year' => 'integer',
            'mileage_km' => 'integer',
            'price_fcfa' => 'integer',
            'promo_price_fcfa' => 'integer',
            'promo_starts_at' => 'datetime',
            'promo_ends_at' => 'datetime',
            'fuel' => FuelType::class,
            'transmission' => TransmissionType::class,
            'condition' => VehicleCondition::class,
            'engine_cc' => 'integer',
            'power_hp' => 'integer',
            'doors' => 'integer',
            'seats' => 'integer',
            'status' => VehicleStatus::class,
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'sold_at' => 'datetime',
            'views_count' => 'integer',
            'whatsapp_clicks_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            CatalogCache::forgetVehicles();
        };
        static::saved($invalidate);
        static::deleted($invalidate);
        static::restored($invalidate);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<VehicleImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(VehicleImage::class)->orderBy('position');
    }

    /**
     * @return HasOne<VehicleImage, $this>
     */
    public function mainImage(): HasOne
    {
        return $this->hasOne(VehicleImage::class)->where('is_main', true);
    }

    /**
     * @return BelongsToMany<Feature, $this>
     */
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'vehicle_feature');
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * @return HasMany<WhatsappClick, $this>
     */
    public function whatsappClicks(): HasMany
    {
        return $this->hasMany(WhatsappClick::class);
    }

    public function isPublishable(): bool
    {
        return $this->mainImage()->exists();
    }

    public function hasActivePromo(): bool
    {
        if ($this->promo_price_fcfa === null || $this->promo_price_fcfa >= $this->price_fcfa) {
            return false;
        }

        if ($this->promo_starts_at !== null && $this->promo_starts_at->isFuture()) {
            return false;
        }

        if ($this->promo_ends_at !== null && $this->promo_ends_at->isPast()) {
            return false;
        }

        return true;
    }

    public function displayPriceFcfa(): int
    {
        return $this->hasActivePromo() ? (int) $this->promo_price_fcfa : $this->price_fcfa;
    }

    public static function effectivePriceSql(): string
    {
        return 'CASE WHEN promo_price_fcfa IS NOT NULL AND promo_price_fcfa < price_fcfa'
            .' AND (promo_starts_at IS NULL OR promo_starts_at <= CURRENT_TIMESTAMP)'
            .' AND (promo_ends_at IS NULL OR promo_ends_at >= CURRENT_TIMESTAMP)'
            .' THEN promo_price_fcfa ELSE price_fcfa END';
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', '!=', VehicleStatus::Draft)
            ->whereNotNull('published_at');
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
