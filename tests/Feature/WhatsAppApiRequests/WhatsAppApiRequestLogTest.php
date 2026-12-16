<?php

use App\Http\Controllers\WhatsAppApiRequestController;
use App\Models\User;
use App\Models\WhatsAppApiRequest;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot see the Cloud API request log', function (string $routeName) {
    $apiRequest = WhatsAppApiRequest::factory()->create();

    $this->get(route($routeName, $apiRequest))->assertRedirect(route('login'));
})->with(['whatsapp-requests.index', 'whatsapp-requests.show']);

test('the log lists the requests newest first, without their bodies', function () {
    $this->freezeTime();
    $older = WhatsAppApiRequest::factory()->create(['created_at' => now()->subHour()]);
    $newer = WhatsAppApiRequest::factory()->failed()->create([
        'operation' => WhatsAppApiRequest::OPERATION_SEND_TEMPLATE,
        'method' => 'POST',
        'endpoint' => '1111/messages',
        'duration_ms' => 321,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('whatsapp-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('whatsapp-requests/Index')
            ->where('requests.total', 2)
            ->where('requests.data.0', [
                'id' => $newer->id,
                'operation_label' => 'Envio de cobrança',
                'method' => 'POST',
                'endpoint' => '1111/messages',
                'status_code' => 400,
                'duration_ms' => 321,
                'status' => ['value' => 'erro', 'label' => 'Com erro'],
                'sent_at' => now()->toIso8601String(),
            ])
            ->where('requests.data.1.id', $older->id)
            ->where('requests.data.1.status.value', 'sucesso'));
});

test('the log is paginated', function () {
    $this->freezeTime();
    $requests = WhatsAppApiRequest::factory()
        ->count(WhatsAppApiRequestController::PER_PAGE + 1)
        ->sequence(fn ($sequence) => ['created_at' => now()->subMinutes($sequence->index)])
        ->create();

    $this->actingAs(User::factory()->create())
        ->get(route('whatsapp-requests.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.current_page', 2)
            ->where('requests.total', WhatsAppApiRequestController::PER_PAGE + 1)
            ->has('requests.data', 1)
            ->where('requests.data.0.id', $requests->last()->id));
});

test('the log can be filtered by status', function (string $status, string $expected) {
    $requests = [
        'succeeded' => WhatsAppApiRequest::factory()->create(),
        'failed' => WhatsAppApiRequest::factory()->failed()->create(),
        'server error' => WhatsAppApiRequest::factory()->failed()->create(['status_code' => 500]),
        'unreachable' => WhatsAppApiRequest::factory()->unreachable()->create(),
    ];

    $expectedIds = collect($expected === 'failed' ? ['failed', 'server error'] : [$expected])
        ->map(fn (string $key): int => $requests[$key]->id)
        ->sort()->values()->all();

    $this->actingAs(User::factory()->create())
        ->get(route('whatsapp-requests.index', ['status' => $status]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', $status)
            ->where('requests.data', fn ($data) => collect($data)->pluck('id')->sort()->values()->all() === $expectedIds));
})->with([
    'succeeded' => ['sucesso', 'succeeded'],
    'with error' => ['erro', 'failed'],
    'no response' => ['sem_resposta', 'unreachable'],
]);

test('a request is shown with its bodies and error', function () {
    $apiRequest = WhatsAppApiRequest::factory()->failed()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('whatsapp-requests.show', $apiRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('whatsapp-requests/Show')
            ->where('request.id', $apiRequest->id)
            ->where('request.operation', WhatsAppApiRequest::OPERATION_TEMPLATE_STATUS)
            ->where('request.operation_label', 'Status de template')
            ->where('request.error', 'Invalid parameter')
            ->where('request.request_body', ['fields' => 'id,name,status,category,rejected_reason'])
            ->where('request.response_body.error.code', 100));
});

test('requests older than the retention period are pruned', function () {
    $old = WhatsAppApiRequest::factory()->create(['created_at' => now()->subDays(WhatsAppApiRequest::RETENTION_DAYS + 1)]);
    $recent = WhatsAppApiRequest::factory()->create(['created_at' => now()->subDays(WhatsAppApiRequest::RETENTION_DAYS - 1)]);

    $this->artisan('model:prune', ['--model' => [WhatsAppApiRequest::class]])->assertSuccessful();

    expect(WhatsAppApiRequest::query()->pluck('id')->all())->toBe([$recent->id]);
});
