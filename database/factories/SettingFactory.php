<?php

namespace Database\Factories;

use App\Enums\PixKeyType;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pix_key_type' => PixKeyType::Email,
            'pix_key' => fake()->safeEmail(),
            'pix_receiver_name' => 'Fulano de Tal',
            'pix_receiver_city' => 'Sao Paulo',
            'send_slots' => Setting::DEFAULT_SEND_SLOTS,
        ];
    }
}
