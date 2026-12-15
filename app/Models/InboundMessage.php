<?php

namespace App\Models;

use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Database\Factories\InboundMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message received on the WhatsApp number, shown in the read-only inbox.
 *
 * Media is never downloaded: only its type and caption are kept.
 *
 * @property int $id
 * @property int|null $contact_id Null when no active contact had the number ("não cadastrado")
 * @property string $from_phone Canonical E.164 form, with the ninth digit for Brazilian mobiles
 * @property string $wamid
 * @property string $type text, image, document, audio…
 * @property string|null $body Only for text messages
 * @property string|null $caption Caption of a media message
 * @property CarbonImmutable $received_at
 * @property CarbonImmutable|null $seen_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Contact|null $contact
 */
#[Fillable(['contact_id', 'from_phone', 'wamid', 'type', 'body', 'caption', 'received_at'])]
class InboundMessage extends Model
{
    /** @use HasFactory<InboundMessageFactory> */
    use HasFactory;

    /**
     * Media types whose payload carries a caption.
     */
    private const array CAPTIONED_TYPES = ['image', 'video', 'document'];

    /**
     * Record a message from a Meta webhook, once per wamid, linked to the
     * active contact with its number.
     *
     * @param  array<string, mixed>  $message
     */
    public static function recordFromMeta(array $message): self
    {
        $type = (string) ($message['type'] ?? 'unknown');
        $phones = PhoneNumber::equivalents((string) ($message['from'] ?? ''));
        $caption = in_array($type, self::CAPTIONED_TYPES, true) ? ($message[$type]['caption'] ?? null) : null;

        return self::query()->createOrFirst(['wamid' => (string) ($message['id'] ?? '')], [
            'contact_id' => Contact::query()->whereIn('phone', $phones)->value('id'),
            'from_phone' => $phones[0],
            'type' => $type,
            'body' => $type === 'text' ? (string) ($message['text']['body'] ?? '') : null,
            'caption' => is_string($caption) && $caption !== '' ? $caption : null,
            'received_at' => CarbonImmutable::createFromTimestamp((int) ($message['timestamp'] ?? now()->getTimestamp())),
        ]);
    }

    /**
     * Mark the messages of a query as seen.
     *
     * @param  Builder<self>  $query
     */
    public static function markSeen(Builder $query): void
    {
        $query->clone()->whereNull('seen_at')->update(['seen_at' => now()]);
    }

    /**
     * The contact the message came from, deleted or not.
     *
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class)->withTrashed();
    }

    /**
     * The label of a media message, e.g. "Imagem recebida". Null for text.
     */
    public function typeLabel(): ?string
    {
        if ($this->type === 'text') {
            return null;
        }

        return match ($this->type) {
            'image' => __('Image received'),
            'video' => __('Video received'),
            'audio' => __('Audio received'),
            'document' => __('Document received'),
            'sticker' => __('Sticker received'),
            'location' => __('Location received'),
            'contacts' => __('Contact card received'),
            'reaction' => __('Reaction received'),
            default => __('Unsupported message received'),
        };
    }

    /**
     * The text shown for the message: its body, or its type label and caption.
     */
    public function preview(): string
    {
        if ($this->type === 'text') {
            return (string) $this->body;
        }

        return $this->caption === null ? (string) $this->typeLabel() : "{$this->typeLabel()}: {$this->caption}";
    }

    /**
     * Only the messages not seen yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unseen(Builder $query): void
    {
        $query->whereNull('seen_at');
    }

    /**
     * Only the messages not linked to a contact, from the given number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unlinkedFrom(Builder $query, string $phone): void
    {
        $query->whereNull('contact_id')->whereIn('from_phone', PhoneNumber::equivalents($phone));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'seen_at' => 'datetime',
        ];
    }
}
