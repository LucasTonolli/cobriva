<?php

use App\Http\Controllers\Settings\WebhookEventController;
use App\Models\User;
use App\Models\WebhookEvent;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot see the webhook log', function (string $routeName) {
    $event = WebhookEvent::factory()->create();

    $this->get(route($routeName, $event))->assertRedirect(route('login'));
})->with(['webhook-events.index', 'webhook-events.show']);

test('the log lists the events newest first, with their type and status', function () {
    $this->freezeTime();
    $older = WebhookEvent::factory()->processed()->create([
        'type' => 'message_template_status_update',
        'created_at' => now()->subHour(),
    ]);
    $newer = WebhookEvent::factory()->failed()->create(['type' => 'messages,template_category_update']);

    $this->actingAs(User::factory()->create())
        ->get(route('webhook-events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/webhooks/Index')
            ->where('events.total', 2)
            ->where('events.data.0', [
                'id' => $newer->id,
                'type_label' => 'Mensagens, Categoria de template',
                'status' => ['value' => 'erro', 'label' => 'Com erro'],
                'received_at' => now()->toIso8601String(),
            ])
            ->where('events.data.1.id', $older->id)
            ->where('events.data.1.type_label', 'Status de template')
            ->where('events.data.1.status.value', 'processado')
            ->missing('events.data.0.payload'));
});

test('the log is paginated', function () {
    $this->freezeTime();
    $events = WebhookEvent::factory()
        ->count(WebhookEventController::PER_PAGE + 1)
        ->sequence(fn ($sequence) => ['created_at' => now()->subMinutes($sequence->index)])
        ->create();

    $this->actingAs(User::factory()->create())
        ->get(route('webhook-events.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.current_page', 2)
            ->where('events.per_page', WebhookEventController::PER_PAGE)
            ->where('events.total', WebhookEventController::PER_PAGE + 1)
            ->has('events.data', 1)
            ->where('events.data.0.id', $events->last()->id));
});

test('the log can be filtered by status', function (string $status, string $expected) {
    $events = [
        'processed' => WebhookEvent::factory()->processed()->create(),
        'pending' => WebhookEvent::factory()->create(),
        'failed' => WebhookEvent::factory()->failed()->create(),
    ];

    $this->actingAs(User::factory()->create())
        ->get(route('webhook-events.index', ['status' => $status]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', $status)
            ->has('events.data', 1)
            ->where('events.data.0.id', $events[$expected]->id));
})->with([
    'processed' => ['processado', 'processed'],
    'pending' => ['pendente', 'pending'],
    'with error' => ['erro', 'failed'],
]);

test('an unknown status filter lists every event', function () {
    WebhookEvent::factory()->processed()->create();
    WebhookEvent::factory()->failed()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('webhook-events.index', ['status' => 'other']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', null)
            ->where('events.total', 2));
});

test('an event is shown with its raw payload and error', function () {
    $payload = ['object' => 'whatsapp_business_account', 'entry' => [['id' => '102290129340398', 'changes' => []]]];
    $event = WebhookEvent::factory()->failed()->create(['type' => 'messages', 'payload' => $payload]);

    $this->actingAs(User::factory()->create())
        ->get(route('webhook-events.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/webhooks/Show')
            ->where('event.id', $event->id)
            ->where('event.type', 'messages')
            ->where('event.type_label', 'Mensagens')
            ->where('event.status.value', 'erro')
            ->where('event.error', 'Database unavailable.')
            ->where('event.processed_at', null)
            ->where('event.payload', $payload));
});
