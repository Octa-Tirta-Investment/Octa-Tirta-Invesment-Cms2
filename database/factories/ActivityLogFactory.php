<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'action' => 'update',
            'subject_type' => 'post',
            'subject_id' => 1,
            'changes' => null,
        ];
    }
}
