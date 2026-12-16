<?php

namespace Database\Factories;

use App\Models\WhatsAppApiRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppApiRequest>
 */
class WhatsAppApiRequestFactory extends Factory
{
    /**
     * Define the model's default state: a successful template status check.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'operation' => WhatsAppApiRequest::OPERATION_TEMPLATE_STATUS,
            'method' => 'GET',
            'endpoint' => '594425479261596',
            'request_body' => ['fields' => 'id,name,status,category,rejected_reason'],
            'status_code' => 200,
            'response_body' => ['id' => '594425479261596', 'status' => 'APPROVED', 'category' => 'UTILITY'],
            'duration_ms' => fake()->numberBetween(80, 900),
            'error' => null,
        ];
    }

    /**
     * A request Meta answered with an error.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_code' => 400,
            'response_body' => ['error' => ['message' => 'Invalid parameter', 'type' => 'OAuthException', 'code' => 100]],
            'error' => 'Invalid parameter',
        ]);
    }

    /**
     * A request that never reached Meta.
     */
    public function unreachable(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_code' => null,
            'response_body' => null,
            'error' => 'Could not reach the WhatsApp Cloud API.',
        ]);
    }
}
