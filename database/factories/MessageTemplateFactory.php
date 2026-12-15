<?php

namespace Database\Factories;

use App\Enums\MessageTemplateStatus;
use App\Models\MessageTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageTemplate>
 */
class MessageTemplateFactory extends Factory
{
    /**
     * Define the model's default state: a draft with the next version.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'body' => 'Olá, {{nome}}! Sua cobrança de {{valor}} referente a {{descricao}} vence em {{vencimento}}. Obrigado.',
            'status' => MessageTemplateStatus::Draft,
        ];
    }

    /**
     * The last version given, so models made together before saving get distinct versions.
     */
    private static int $lastVersion = 0;

    /**
     * Give every template the next version and its name on Meta.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (MessageTemplate $template): void {
            if ($template->getAttribute('version') === null) {
                $template->version = self::$lastVersion = max((int) MessageTemplate::query()->max('version'), self::$lastVersion) + 1;
            }

            $template->name ??= MessageTemplate::NAME_PREFIX.$template->version;
        });
    }

    /**
     * A draft, not yet submitted (the default state, named for datasets).
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MessageTemplateStatus::Draft,
        ]);
    }

    /**
     * A template submitted to Meta and waiting for review.
     */
    public function underReview(): static
    {
        return $this->submitted(MessageTemplateStatus::UnderReview);
    }

    /**
     * A template approved by Meta.
     */
    public function approved(): static
    {
        return $this->submitted(MessageTemplateStatus::Approved)->state(fn (array $attributes) => [
            'approved_at' => now(),
        ]);
    }

    /**
     * A template rejected by Meta.
     */
    public function rejected(): static
    {
        return $this->submitted(MessageTemplateStatus::Rejected)->state(fn (array $attributes) => [
            'rejection_reason' => 'INVALID_FORMAT',
        ]);
    }

    /**
     * An approved template later paused by Meta.
     */
    public function paused(): static
    {
        return $this->approved()->submitted(MessageTemplateStatus::Paused);
    }

    /**
     * The approved template in use (RN12).
     */
    public function active(): static
    {
        return $this->approved()->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    private function submitted(MessageTemplateStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'meta_category' => MessageTemplate::CATEGORY,
            'meta_template_id' => (string) fake()->unique()->numerify('################'),
            'submitted_at' => now(),
        ]);
    }
}
