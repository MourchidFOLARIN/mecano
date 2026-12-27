<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CatalogCache;
use Database\Factories\VehicleImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class VehicleImage extends Model
{
    /** @use HasFactory<VehicleImageFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vehicle_id',
        'disk',
        'path',
        'thumb_path',
        'webp_path',
        'mime',
        'bytes',
        'width',
        'height',
        'alt',
        'position',
        'is_main',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vehicle_id' => 'integer',
            'bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'position' => 'integer',
            'is_main' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            CatalogCache::forgetVehicles();
        };
        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function publicUrl(bool $thumb = false): string
    {
        $relative = ltrim((string) (($thumb ? $this->thumb_path : null) ?: $this->webp_path ?: $this->path), '/');

        return $this->resolveUrl($relative) ?? asset('images/vehicle-placeholder.jpg');
    }

    public function thumbUrl(): ?string
    {
        if (! is_string($this->thumb_path) || $this->thumb_path === '') {
            return null;
        }

        return $this->resolveUrl(ltrim($this->thumb_path, '/'));
    }

    public function webpUrl(): ?string
    {
        if (! is_string($this->webp_path) || $this->webp_path === '') {
            return null;
        }

        return $this->resolveUrl(ltrim($this->webp_path, '/'));
    }

    public function srcset(): ?string
    {
        $thumb = $this->thumbUrl();
        $webp = $this->webpUrl();

        if ($thumb !== null && $webp !== null && $thumb !== $webp) {
            return $thumb.' 480w, '.$webp.' 1600w';
        }

        return null;
    }

    private function resolveUrl(string $relative): ?string
    {
        if ($relative === '') {
            return null;
        }

        if ($this->disk === 'public' && is_file(storage_path('app/public/'.$relative))) {
            return asset('storage/'.$relative);
        }

        if (is_file(public_path($relative))) {
            return asset($relative);
        }

        try {
            if (Storage::disk($this->disk)->exists($relative)) {
                return Storage::disk($this->disk)->url($relative);
            }
        } catch (\Throwable) {
            // Le disque configuré peut être indisponible : on retombe sur le visuel de remplacement.
        }

        return null;
    }
}
