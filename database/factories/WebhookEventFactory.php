<?php

namespace Database\Factories;

use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookEvent>
 */
class WebhookEventFactory extends Factory
{
    /**
     * Define the model's default state: an unprocessed webhook without changes.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'messages',
            'payload' => ['object' => 'whatsapp_business_account', 'entry' => []],
        ];
    }

    /**
     * An event already processed.
     */
    public function processed(): static
    {
        return $this->state(fn (array $attributes) => [
            'processed_at' => now(),
        ]);
    }

    /**
     * An event whose processing failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'processed_at' => null,
            'error' => 'Database unavailable.',
        ]);
    }
}
