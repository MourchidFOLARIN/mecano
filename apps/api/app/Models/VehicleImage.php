<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\VehicleImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function publicUrl(): string
    {
        $relative = ltrim($this->path, '/');

        if ($this->disk === 'public' && is_file(storage_path('app/public/'.$relative))) {
            return asset('storage/'.$relative);
        }

        if (is_file(public_path($relative))) {
            return asset($relative);
        }

        return asset('images/vehicle-placeholder.jpg');
    }
}
