<?php

namespace Database\Factories;

use App\Enums\ChargeDispatchStatus;
use App\Models\Charge;
use App\Models\ChargeDispatch;
use App\Models\MessageTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChargeDispatch>
 */
class ChargeDispatchFactory extends Factory
{
    /**
     * Define the model's default state: an attempt accepted by Meta.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'charge_id' => Charge::factory(),
            'message_template_id' => MessageTemplate::factory()->approved(),
            'status' => ChargeDispatchStatus::Sent,
            'wamid' => 'wamid.'.fake()->unique()->bothify('????????????????'),
            'sent_at' => now(),
        ];
    }

    /**
     * An attempt accepted by Meta (the default state, named for datasets).
     */
    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ChargeDispatchStatus::Sent,
        ]);
    }

    /**
     * An attempt refused by Meta.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ChargeDispatchStatus::Failed,
            'wamid' => null,
            'sent_at' => null,
            'error_code' => '131026',
            'error_message' => 'Message undeliverable.',
            'failed_at' => now(),
        ]);
    }
}
