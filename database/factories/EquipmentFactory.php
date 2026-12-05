<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        return [
            'client_id' => User::factory(),
            'type' => fake()->randomElement(['Ноутбук', 'Настільний ПК', 'Монітор', 'Принтер']),
            'brand' => fake()->randomElement(['Lenovo', 'ASUS', 'HP', 'Dell', 'Acer']),
            'model' => strtoupper(fake()->bothify('??-####')),
            'serial_number' => strtoupper(fake()->bothify('SN#########')),
        ];
    }
}
