<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\InboundMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InboundMessage>
 */
class InboundMessageFactory extends Factory
{
    /**
     * Define the model's default state: an unseen text message from a contact.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'from_phone' => fn (array $attributes) => $attributes['contact_id'] === null
                ? '+55119'.fake()->numerify('########')
                : Contact::withTrashed()->whereKey($attributes['contact_id'])->value('phone'),
            'wamid' => 'wamid.'.base64_encode(fake()->unique()->sha1()),
            'type' => 'text',
            'body' => fake()->sentence(),
            'caption' => null,
            'received_at' => now(),
        ];
    }

    /**
     * A message from a number no contact has.
     */
    public function unregistered(?string $phone = null): static
    {
        return $this->state(fn (array $attributes) => [
            'contact_id' => null,
            'from_phone' => $phone ?? '+55119'.fake()->numerify('########'),
        ]);
    }

    /**
     * A media message, recorded only as its type and caption.
     */
    public function media(string $type = 'image', ?string $caption = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => $type,
            'body' => null,
            'caption' => $caption,
        ]);
    }

    /**
     * A message already seen in the inbox.
     */
    public function seen(): static
    {
        return $this->state(fn (array $attributes) => [
            'seen_at' => now(),
        ]);
    }
}
