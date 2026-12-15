<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\WebhookEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * A webhook received from Meta, kept raw for auditing and debugging, and
 * pruned after a while (D6).
 *
 * @property int $id
 * @property string $type The fields of the changes it carries, comma-separated
 * @property array<string, mixed> $payload
 * @property CarbonImmutable|null $processed_at
 * @property string|null $error
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['type', 'payload'])]
class WebhookEvent extends Model
{
    /** @use HasFactory<WebhookEventFactory> */
    use HasFactory, MassPrunable;

    /**
     * Days an event is kept before it is pruned (D6).
     */
    public const int RETENTION_DAYS = 30;

    /**
     * Record a webhook payload as received.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function record(array $payload): self
    {
        return self::query()->create([
            'type' => self::typeOf($payload),
            'payload' => $payload,
        ]);
    }

    /**
     * The changes the payload carries, each with its field and value.
     *
     * @return list<array{field: string, value: array<string, mixed>}>
     */
    public function changes(): array
    {
        return self::changesOf($this->payload);
    }

    /**
     * Get the events old enough to be pruned.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * The distinct fields of the payload's changes, e.g. "messages".
     *
     * @param  array<string, mixed>  $payload
     */
    private static function typeOf(array $payload): string
    {
        $fields = array_values(array_unique(array_column(self::changesOf($payload), 'field')));

        return $fields === [] ? 'unknown' : implode(',', $fields);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array{field: string, value: array<string, mixed>}>
     */
    private static function changesOf(array $payload): array
    {
        $changes = [];

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                if (is_array($change) && is_string($change['field'] ?? null)) {
                    $changes[] = ['field' => $change['field'], 'value' => (array) ($change['value'] ?? [])];
                }
            }
        }

        return $changes;
    }
}
