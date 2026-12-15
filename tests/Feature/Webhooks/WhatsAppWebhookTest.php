<?php

use App\Enums\ChargeDispatchStatus;
use App\Enums\MessageTemplateStatus;
use App\Jobs\ProcessWebhookEvent;
use App\Jobs\SendCharge;
use App\Models\Charge;
use App\Models\ChargeDispatch;
use App\Models\MessageTemplate;
use App\Models\WebhookEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

/**
 * The wamid of the message in the status fixtures.
 */
const FIXTURE_WAMID = 'wamid.HBgNNTUxMTkxMjM0NTY3OBUCABEYEjcxMTkyNUE5MTcwOTlBRUUzRgA=';

/**
 * The id on Meta of the template in the template fixtures.
 */
const FIXTURE_TEMPLATE_ID = '1689556908129832';

const WEBHOOK_APP_SECRET = 'test-app-secret';

beforeEach(function () {
    config([
        'services.whatsapp.app_secret' => WEBHOOK_APP_SECRET,
        'services.whatsapp.verify_token' => 'test-verify-token',
    ]);
});

/**
 * The raw body of a webhook fixture, modeled on Meta's documentation examples.
 */
function webhookFixture(string $name): string
{
    return (string) file_get_contents(base_path("tests/Fixtures/whatsapp/{$name}.json"));
}

/**
 * Post a body to the webhook endpoint, signed with the given secret as Meta does.
 */
function postWebhook(string $body, ?string $secret = WEBHOOK_APP_SECRET): TestResponse
{
    $headers = ['CONTENT_TYPE' => 'application/json'];

    if ($secret !== null) {
        $headers['HTTP_X_HUB_SIGNATURE_256'] = 'sha256='.hash_hmac('sha256', $body, $secret);
    }

    return test()->call('POST', route('webhooks.whatsapp.receive'), server: $headers, content: $body);
}

/**
 * The WhatsApp attempt whose message the status fixtures are about.
 */
function fixtureDispatch(): ChargeDispatch
{
    return ChargeDispatch::factory()->create(['wamid' => FIXTURE_WAMID, 'sent_at' => '2026-03-15 12:00:00']);
}

describe('subscription check', function () {
    test('the challenge is returned when the verify token matches', function () {
        $this->get(route('webhooks.whatsapp.verify', [
            'hub.mode' => 'subscribe',
            'hub.verify_token' => 'test-verify-token',
            'hub.challenge' => '1158201444',
        ]))
            ->assertOk()
            ->assertContent('1158201444');
    });

    test('the check is refused with a wrong or unconfigured verify token', function (?string $configured, string $sent) {
        config(['services.whatsapp.verify_token' => $configured]);

        $this->get(route('webhooks.whatsapp.verify', [
            'hub.mode' => 'subscribe',
            'hub.verify_token' => $sent,
            'hub.challenge' => '1158201444',
        ]))->assertForbidden();
    })->with([
        'wrong token' => ['test-verify-token', 'other-token'],
        'no token configured' => [null, ''],
    ]);
});

describe('signature', function () {
    test('a signed notification is recorded and queued for processing', function () {
        Queue::fake([ProcessWebhookEvent::class]);

        postWebhook(webhookFixture('status_delivered'))->assertOk();

        $event = WebhookEvent::query()->sole();
        expect($event->type)->toBe('messages')
            ->and($event->payload)->toEqual(json_decode(webhookFixture('status_delivered'), true))
            ->and($event->processed_at)->toBeNull();
        Queue::assertPushed(ProcessWebhookEvent::class, fn (ProcessWebhookEvent $job) => $job->event->is($event));
    });

    test('a notification is refused and not recorded without a valid signature', function (?string $secret, ?string $configured) {
        Queue::fake([ProcessWebhookEvent::class]);
        config(['services.whatsapp.app_secret' => $configured]);

        postWebhook(webhookFixture('status_delivered'), $secret)->assertForbidden();

        expect(WebhookEvent::query()->count())->toBe(0);
        Queue::assertNothingPushed();
    })->with([
        'signed with another secret' => ['another-secret', WEBHOOK_APP_SECRET],
        'unsigned' => [null, WEBHOOK_APP_SECRET],
        'no secret configured' => ['', null],
    ]);

    test('a body changed after signing is refused', function () {
        $signature = 'sha256='.hash_hmac('sha256', webhookFixture('status_delivered'), WEBHOOK_APP_SECRET);

        $this->call('POST', route('webhooks.whatsapp.receive'), server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature,
        ], content: webhookFixture('status_read'))->assertForbidden();
    });
});

describe('message statuses', function () {
    test('the attempt follows the statuses of its message, each with its time', function () {
        $dispatch = fixtureDispatch();

        postWebhook(webhookFixture('status_delivered'))->assertOk();
        expect($dispatch->fresh()->status)->toBe(ChargeDispatchStatus::Delivered);

        postWebhook(webhookFixture('status_read'))->assertOk();
        $dispatch->refresh();
        expect($dispatch->status)->toBe(ChargeDispatchStatus::Read)
            ->and($dispatch->delivered_at->getTimestamp())->toBe(1773576005)
            ->and($dispatch->read_at->getTimestamp())->toBe(1773576060)
            ->and(WebhookEvent::query()->whereNull('processed_at')->count())->toBe(0);
    });

    test('a late status never takes the attempt back, but its time is kept', function () {
        $dispatch = fixtureDispatch();

        postWebhook(webhookFixture('status_read'));
        postWebhook(webhookFixture('status_delivered'));
        postWebhook(webhookFixture('status_sent'));

        $dispatch->refresh();
        expect($dispatch->status)->toBe(ChargeDispatchStatus::Read)
            ->and($dispatch->delivered_at->getTimestamp())->toBe(1773576005)
            ->and($dispatch->sent_at->toDateTimeString())->toBe('2026-03-15 12:00:00');
    });

    test('a repeated status changes nothing', function () {
        $dispatch = fixtureDispatch();
        postWebhook(webhookFixture('status_delivered'));
        $afterFirst = $dispatch->fresh()->only(['status', 'delivered_at', 'read_at', 'failed_at']);

        postWebhook(webhookFixture('status_delivered'))->assertOk();

        expect($dispatch->fresh()->only(['status', 'delivered_at', 'read_at', 'failed_at']))->toEqual($afterFirst)
            ->and(WebhookEvent::query()->count())->toBe(2);
    });

    test('a failure is recorded with its error, even after the message was read', function (array $before) {
        $dispatch = fixtureDispatch();
        foreach ($before as $fixture) {
            postWebhook(webhookFixture($fixture));
        }

        postWebhook(webhookFixture('status_failed'))->assertOk();

        $dispatch->refresh();
        expect($dispatch->status)->toBe(ChargeDispatchStatus::Failed)
            ->and($dispatch->error_code)->toBe('131049')
            ->and($dispatch->error_message)->toBe('This message was not delivered to maintain healthy ecosystem engagement.')
            ->and($dispatch->failed_at->getTimestamp())->toBe(1773576007);
    })->with([
        'right after sending' => [[]],
        'after it was read' => [['status_delivered', 'status_read']],
    ]);

    test('a failed attempt stays failed, so it can be sent again', function () {
        $dispatch = fixtureDispatch();
        postWebhook(webhookFixture('status_failed'));

        postWebhook(webhookFixture('status_delivered'));
        postWebhook(webhookFixture('status_read'));

        expect($dispatch->fresh()->status)->toBe(ChargeDispatchStatus::Failed)
            ->and($dispatch->charge->fresh()->canBeResent())->toBeTrue();
    });

    test('a status of an unknown message is processed without effect', function () {
        $dispatch = ChargeDispatch::factory()->create();

        postWebhook(webhookFixture('status_read'))->assertOk();

        expect($dispatch->fresh()->status)->toBe(ChargeDispatchStatus::Sent)
            ->and(WebhookEvent::query()->sole())
            ->processed_at->not->toBeNull()
            ->error->toBeNull();
    });
});

describe('templates', function () {
    test('an approved template can be activated', function () {
        $this->freezeTime();
        $template = MessageTemplate::factory()->underReview()->create(['meta_template_id' => FIXTURE_TEMPLATE_ID]);

        postWebhook(webhookFixture('template_approved'))->assertOk();

        $template->refresh();
        expect($template->status)->toBe(MessageTemplateStatus::Approved)
            ->and($template->approved_at->toDateTimeString())->toBe(now()->toDateTimeString())
            ->and($template->rejection_reason)->toBeNull()
            ->and($template->canBeActivated())->toBeTrue();
    });

    test('a rejected template keeps the reason given by Meta', function () {
        $template = MessageTemplate::factory()->underReview()->create(['meta_template_id' => FIXTURE_TEMPLATE_ID]);

        postWebhook(webhookFixture('template_rejected'))->assertOk();

        $template->refresh();
        expect($template->status)->toBe(MessageTemplateStatus::Rejected)
            ->and($template->rejection_reason)->toBe('INCORRECT_CATEGORY');
    });

    test('charges are not sent while the active template is paused (RN14)', function () {
        $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
        $template = MessageTemplate::factory()->active()->create(['meta_template_id' => FIXTURE_TEMPLATE_ID]);
        $charge = Charge::factory()->create(['send_date' => '2027-03-15', 'send_slot' => '09:00']);

        postWebhook(webhookFixture('template_paused'))->assertOk();
        $this->artisan('charges:send-due');

        expect($template->fresh()->status)->toBe(MessageTemplateStatus::Paused)
            ->and($charge->latestDispatch()->sole())
            ->status->toBe(ChargeDispatchStatus::Failed)
            ->error_code->toBe(SendCharge::NO_ACTIVE_TEMPLATE);
    });

    test('a template moved to another category is flagged (RN14)', function () {
        $template = MessageTemplate::factory()->active()->create(['meta_template_id' => FIXTURE_TEMPLATE_ID]);

        postWebhook(webhookFixture('template_category_update'))->assertOk();

        $template->refresh();
        expect($template->meta_category)->toBe('MARKETING')
            ->and($template->hasChangedCategory())->toBeTrue()
            ->and($template->status)->toBe(MessageTemplateStatus::Approved);
    });

    test('a notification about an unknown template is processed without effect', function () {
        $template = MessageTemplate::factory()->underReview()->create();

        postWebhook(webhookFixture('template_approved'))->assertOk();

        expect($template->fresh()->status)->toBe(MessageTemplateStatus::UnderReview)
            ->and(WebhookEvent::query()->sole()->processed_at)->not->toBeNull();
    });
});

test('a received message is recorded and left for the inbox', function () {
    postWebhook(webhookFixture('inbound_text'))->assertOk();

    expect(WebhookEvent::query()->sole())
        ->type->toBe('messages')
        ->processed_at->not->toBeNull();
});

test('an error while processing is recorded on the event', function () {
    fixtureDispatch();
    ChargeDispatch::saving(fn () => throw new RuntimeException('Database unavailable.'));
    $event = WebhookEvent::record(json_decode(webhookFixture('status_read'), true));

    expect(fn () => (new ProcessWebhookEvent($event))->handle())->toThrow(RuntimeException::class);

    expect($event->fresh())
        ->error->toBe('Database unavailable.')
        ->processed_at->toBeNull();
});

describe('cleanup', function () {
    test('events older than the retention are pruned', function () {
        $this->freezeTime();
        $old = WebhookEvent::factory()->processed()->create(['created_at' => now()->subDays(WebhookEvent::RETENTION_DAYS)->subMinute()]);
        $recent = WebhookEvent::factory()->create(['created_at' => now()->subDays(WebhookEvent::RETENTION_DAYS)->addMinute()]);

        $this->artisan('model:prune', ['--model' => [WebhookEvent::class]])->assertSuccessful();

        expect(WebhookEvent::query()->pluck('id')->all())->toBe([$recent->id])
            ->and($old->fresh())->toBeNull();
    });

    test('the cleanup runs daily at 09:00 in São Paulo', function () {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event) => str_contains((string) $event->command, 'model:prune'));

        expect($events)->toHaveCount(1)
            ->and($events->first()->expression)->toBe('0 9 * * *')
            ->and($events->first()->timezone)->toBe('America/Sao_Paulo')
            ->and($events->first()->command)->toContain('WebhookEvent');
    });
});
