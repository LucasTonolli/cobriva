<?php

namespace App\Models;

use App\Enums\PixKeyType;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Single-row application settings: Pix receiver data and send slots.
 *
 * @property int $id
 * @property PixKeyType|null $pix_key_type
 * @property string|null $pix_key
 * @property string|null $pix_receiver_name
 * @property string|null $pix_receiver_city
 * @property list<string> $send_slots
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['pix_key_type', 'pix_key', 'pix_receiver_name', 'pix_receiver_city', 'send_slots'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    /**
     * Send slots used until the user configures their own.
     */
    public const array DEFAULT_SEND_SLOTS = ['09:00', '12:00', '15:00', '18:00'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pix_key_type' => PixKeyType::class,
            'send_slots' => 'array',
        ];
    }

    /**
     * Get the settings record, creating it with the initial values if missing.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'send_slots' => self::DEFAULT_SEND_SLOTS,
        ]);
    }
}
