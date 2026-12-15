<?php

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A person who receives charges, identified by a Brazilian mobile number in E.164.
 *
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'phone', 'email'])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The charges of this contact (RN01).
     *
     * @return HasMany<Charge, $this>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    /**
     * The messages received from this contact.
     *
     * @return HasMany<InboundMessage, $this>
     */
    public function inboundMessages(): HasMany
    {
        return $this->hasMany(InboundMessage::class);
    }

    /**
     * Link to this contact the messages from its number that no contact has,
     * received before it was created, restored or had its phone changed.
     */
    public function claimInboundMessages(): int
    {
        return InboundMessage::query()
            ->unlinkedFrom($this->phone)
            ->update(['contact_id' => $this->id]);
    }

    /**
     * Determine whether another active contact uses this contact's phone.
     */
    public function hasActivePhoneConflict(): bool
    {
        return static::query()
            ->where('phone', $this->phone)
            ->whereKeyNot($this->getKey())
            ->exists();
    }
}
