<?php

namespace Database\Seeders;

use App\Models\WebhookEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Fill the webhook log for local development, with every kind of event and
 * status spread over the retention period. Run it explicitly:
 * php artisan db:seed --class=WebhookEventSeeder
 *
 * The payloads follow the format of the E8 fixtures (Meta's documentation examples).
 */
class WebhookEventSeeder extends Seeder
{
    /**
     * Messages whose statuses arrive, each with the statuses it goes through.
     */
    private const int MESSAGES = 12;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = CarbonImmutable::now();

        for ($message = 0; $message < self::MESSAGES; $message++) {
            $wamid = 'wamid.'.base64_encode(Str::random(40));
            $sentAt = $now->subDays(random_int(0, WebhookEvent::RETENTION_DAYS - 2))->subMinutes(random_int(0, 600));

            $statuses = match (true) {
                $message % 6 === 5 => ['sent', 'failed'],
                $message % 3 === 2 => ['sent', 'delivered'],
                default => ['sent', 'delivered', 'read'],
            };

            foreach ($statuses as $step => $status) {
                $this->record($this->statusFixture($status, $wamid, $sentAt->addMinutes($step * 7)), $sentAt->addMinutes($step * 7));
            }
        }

        $templateId = (string) random_int(1_000_000_000_000_000, 9_999_999_999_999_999);
        $this->record($this->templateFixture('template_rejected', $templateId), $now->subDays(20));
        $this->record($this->templateFixture('template_approved', $templateId), $now->subDays(18));
        $this->record($this->templateFixture('template_paused', $templateId), $now->subDays(6));
        $this->record($this->templateFixture('template_category_update', $templateId), $now->subDays(3));

        foreach ([9, 4, 1] as $daysAgo) {
            $this->record($this->fixture('inbound_text'), $now->subDays($daysAgo)->subHours(2));
        }

        $this->record($this->statusFixture('delivered', 'wamid.'.base64_encode(Str::random(40)), $now), $now->subMinutes(2), pending: true);
        $this->record($this->statusFixture('read', 'wamid.'.base64_encode(Str::random(40)), $now), $now->subMinute(), pending: true);
        $this->record($this->statusFixture('read', 'wamid.'.base64_encode(Str::random(40)), $now->subDays(2)), $now->subDays(2), error: 'SQLSTATE[08006] [7] could not connect to server: Connection timed out');
        $this->record($this->templateFixture('template_approved', $templateId), $now->subDays(11), error: 'Deadlock found when trying to get lock; try restarting transaction');
    }

    /**
     * Record an event received at the given time, processed unless it is pending or failed.
     *
     * @param  array<string, mixed>  $payload
     */
    private function record(array $payload, CarbonImmutable $receivedAt, bool $pending = false, ?string $error = null): void
    {
        $event = WebhookEvent::record($payload);

        $event->forceFill([
            'created_at' => $receivedAt,
            'updated_at' => $receivedAt,
            'processed_at' => $pending || $error !== null ? null : $receivedAt->addSeconds(random_int(1, 20)),
            'error' => $error,
        ])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function statusFixture(string $status, string $wamid, CarbonImmutable $at): array
    {
        $payload = $this->fixture("status_{$status}");
        data_set($payload, 'entry.0.changes.0.value.statuses.0.id', $wamid);
        data_set($payload, 'entry.0.changes.0.value.statuses.0.timestamp', (string) $at->getTimestamp());

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function templateFixture(string $name, string $templateId): array
    {
        $payload = $this->fixture($name);
        data_set($payload, 'entry.0.changes.0.value.message_template_id', (int) $templateId);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function fixture(string $name): array
    {
        return json_decode((string) file_get_contents(base_path("tests/Fixtures/whatsapp/{$name}.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
