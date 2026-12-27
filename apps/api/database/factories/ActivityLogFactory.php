<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    protected $model = ActivityLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => 'vehicle.updated',
            'subject_type' => null,
            'subject_id' => null,
            'properties' => ['source' => 'factory'],
            'ip_hash' => hash('sha256', '127.0.0.1|test-salt'),
            'created_at' => now(),
        ];
    }
}
