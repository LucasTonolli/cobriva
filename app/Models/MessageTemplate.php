<?php

namespace App\Models;

use App\Enums\MessageTemplateStatus;
use App\Support\TemplateBody;
use App\Support\WhatsApp\TemplateDefinition;
use App\Support\WhatsApp\TemplateStatus;
use App\Support\WhatsApp\WhatsAppException;
use App\Support\WhatsApp\WhatsAppGateway;
use Carbon\CarbonImmutable;
use Database\Factories\MessageTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * A version of the WhatsApp message template. Each version is a template of
 * its own on Meta (D5), and at most one approved version is active (RN12).
 *
 * @property int $id
 * @property string $name
 * @property int $version
 * @property string $body
 * @property MessageTemplateStatus $status
 * @property string|null $meta_category
 * @property string|null $meta_template_id
 * @property string|null $rejection_reason
 * @property bool $is_active
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['body'])]
class MessageTemplate extends Model
{
    /** @use HasFactory<MessageTemplateFactory> */
    use HasFactory;

    /**
     * Prefix of the template name on Meta, followed by the version.
     */
    public const string NAME_PREFIX = 'cobranca_v';

    /**
     * Text of the URL button, fixed in every submission.
     */
    public const string BUTTON_TEXT = 'Acessar cobrança';

    /**
     * The category every template is submitted with.
     */
    public const string CATEGORY = 'UTILITY';

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'rascunho',
        'is_active' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => MessageTemplateStatus::class,
            'is_active' => 'boolean',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Make a new draft with the next version and its name on Meta.
     */
    public static function newDraft(string $body): self
    {
        $template = new self(['body' => $body]);
        $template->version = (int) self::query()->max('version') + 1;
        $template->name = self::NAME_PREFIX.$template->version;

        return $template;
    }

    /**
     * Get the active template, if there is one.
     */
    public static function active(): ?self
    {
        return self::query()->where('is_active', true)->first();
    }

    /**
     * Determine whether the body can still be changed: only drafts are, a
     * submitted template gets a new version instead (RN13).
     */
    public function isEditable(): bool
    {
        return $this->status === MessageTemplateStatus::Draft;
    }

    /**
     * Determine whether the template can be submitted to Meta.
     */
    public function canBeSubmitted(): bool
    {
        return $this->status === MessageTemplateStatus::Draft;
    }

    /**
     * Determine whether the template has been submitted, so its status can be fetched from Meta.
     */
    public function isSubmitted(): bool
    {
        return $this->meta_template_id !== null;
    }

    /**
     * Determine whether the template can be activated: only approved ones are (RN12).
     */
    public function canBeActivated(): bool
    {
        return $this->status === MessageTemplateStatus::Approved && ! $this->is_active;
    }

    /**
     * Determine whether Meta classified the template in a category other than utility.
     */
    public function hasChangedCategory(): bool
    {
        return $this->meta_category !== null && strtoupper($this->meta_category) !== self::CATEGORY;
    }

    /**
     * Submit the template to Meta for review, with example values and the URL button.
     *
     * @throws WhatsAppException
     */
    public function submit(WhatsAppGateway $gateway): void
    {
        $status = $gateway->submitTemplate($this->toDefinition());

        $this->meta_template_id = $status->id;
        $this->submitted_at = now();
        $this->applyMetaStatus($status);
    }

    /**
     * Fetch the current status from Meta.
     *
     * @throws WhatsAppException
     */
    public function refreshStatus(WhatsAppGateway $gateway): void
    {
        $this->applyMetaStatus($gateway->templateStatus((string) $this->meta_template_id));
    }

    /**
     * Store the status, category and rejection reason reported by Meta. An
     * unknown status keeps the current one.
     */
    public function applyMetaStatus(TemplateStatus $meta): void
    {
        $status = MessageTemplateStatus::fromMeta($meta->status);

        if ($status === null) {
            Log::warning('Unknown WhatsApp template status', ['template' => $this->name, 'status' => $meta->status]);
        } else {
            $this->status = $status;
        }

        if ($this->status === MessageTemplateStatus::Approved && $this->approved_at === null) {
            $this->approved_at = now();
        }

        $this->meta_category = $meta->category ?? $this->meta_category;
        $this->rejection_reason = $this->status === MessageTemplateStatus::Rejected ? $meta->rejectionReason : null;

        $this->save();
    }

    /**
     * Store the category Meta moved the template to, shown as an alert when it
     * is no longer utility (RN14).
     */
    public function applyMetaCategory(string $category): void
    {
        $this->meta_category = $category;
        $this->save();
    }

    /**
     * Make this template the active one, deactivating the previous one in the same transaction (RN12).
     */
    public function activate(): void
    {
        DB::transaction(function (): void {
            self::query()->where('is_active', true)->whereKeyNot($this->getKey())->update(['is_active' => false]);

            $this->is_active = true;
            $this->save();
        });
    }

    /**
     * Build what is submitted to Meta: the positional body, its examples and
     * the "Acessar cobrança" button pointing to the public page of the charge.
     */
    public function toDefinition(): TemplateDefinition
    {
        $body = new TemplateBody($this->body);
        $placeholder = '__token__';

        return new TemplateDefinition(
            name: $this->name,
            body: $body->toMetaBody(),
            bodyExamples: $body->examples(),
            buttonText: self::BUTTON_TEXT,
            buttonUrl: str_replace($placeholder, '{{1}}', route('public-charges.show', $placeholder)),
            buttonUrlExample: route('public-charges.show', Str::random(Charge::PUBLIC_TOKEN_LENGTH)),
        );
    }
}
