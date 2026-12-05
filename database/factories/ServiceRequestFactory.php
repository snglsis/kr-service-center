<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Status;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ServiceRequestFactory extends Factory
{
    protected $model = ServiceRequest::class;

    public function definition(): array
    {
        return [
            'request_number' => 'RQ-'.Str::upper(Str::random(10)),
            'client_id' => fn () => User::factory()->create()->id,
            'equipment_id' => fn (array $attrs) => Equipment::factory()->create(['client_id' => $attrs['client_id']])->id,
            'fault_description' => fake()->sentence(8),
            'status' => Status::NEW,
            'priority' => 'normal',
            'version' => 1,
        ];
    }
}
