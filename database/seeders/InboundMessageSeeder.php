<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\InboundMessage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Fill the inbox for local development: conversations with active contacts,
 * a deleted contact and unregistered numbers, with text, media, and seen and
 * unseen messages. Run it explicitly:
 * php artisan db:seed --class=InboundMessageSeeder
 */
class InboundMessageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = CarbonImmutable::now();

        $ana = Contact::factory()->create(['name' => 'Ana Ribeiro']);
        $this->conversation($ana, [
            [$this->at(3, 10, 12), 'Bom dia! Recebi a cobrança, vou pagar até sexta.', true],
            [$this->at(3, 10, 13), 'Pode ser por Pix mesmo?', true],
            [$now->subHours(2), ['image', 'Comprovante do Pix'], false],
            [$now->subHours(2)->addMinute(), "Pronto, paguei!\nQualquer coisa me avisa.", false],
        ]);

        $bruno = Contact::factory()->create(['name' => 'Bruno Carvalho']);
        $this->conversation($bruno, [
            [$this->at(6, 15, 40), 'Oi, esse valor é da mensalidade de novembro?', true],
            [$this->at(6, 15, 41), ['audio', null], true],
            [$this->at(1, 9, 5), ['document', 'Nota fiscal'], false],
        ]);

        $carla = Contact::factory()->trashed()->create(['name' => 'Carla Mendes']);
        $this->conversation($carla, [
            [$this->at(20, 11, 0), 'Obrigada pelo lembrete!', true],
            [$this->at(20, 11, 2), ['sticker', null], true],
        ]);

        $this->conversation('+5511987650001', [
            [$now->subMinutes(25), 'Olá, quem fala? Recebi uma mensagem deste número.', false],
        ]);

        $this->conversation('+5521998760002', [
            [$this->at(2, 18, 30), ['location', null], true],
            [$this->at(2, 18, 31), ['unsupported', null], true],
        ]);
    }

    /**
     * A time of day in São Paulo, some days ago, in UTC as dates are stored (D1).
     */
    private function at(int $daysAgo, int $hour, int $minute): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('app.display_timezone'))
            ->subDays($daysAgo)
            ->setTime($hour, $minute)
            ->utc();
    }

    /**
     * Create the messages of a conversation with a contact or an unregistered number.
     * Each message is [received at, text or [media type, caption], seen].
     *
     * @param  list<array{0: CarbonImmutable, 1: string|array{0: string, 1: string|null}, 2: bool}>  $messages
     */
    private function conversation(Contact|string $from, array $messages): void
    {
        foreach ($messages as [$receivedAt, $content, $seen]) {
            $factory = $from instanceof Contact
                ? InboundMessage::factory()->for($from)
                : InboundMessage::factory()->unregistered($from);

            if (is_array($content)) {
                $factory = $factory->media($content[0], $content[1]);
            }

            $factory->create([
                ...(is_string($content) ? ['body' => $content] : []),
                'received_at' => $receivedAt,
                'seen_at' => $seen ? $receivedAt->addMinutes(5) : null,
            ]);
        }
    }
}
