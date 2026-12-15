<?php

use App\Enums\MessageTemplateStatus;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Support\WhatsApp\FakeWhatsAppGateway;
use App\Support\WhatsApp\TemplateDefinition;
use App\Support\WhatsApp\WhatsAppException;
use App\Support\WhatsApp\WhatsAppGateway;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

const VALID_TEMPLATE_BODY = 'Olá, {{nome}}! Sua cobrança de {{valor}} ({{descricao}}) vence em {{vencimento}}.';

function templatesGateway(): FakeWhatsAppGateway
{
    return app(WhatsAppGateway::class);
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('guests cannot see or change templates', function (string $method, string $routeName) {
    auth()->logout();
    $template = MessageTemplate::factory()->create();

    $this->{$method}(route($routeName, $template))->assertRedirect(route('login'));

    expect($template->fresh()?->status)->toBe(MessageTemplateStatus::Draft);
})->with([
    'list' => ['get', 'templates.index'],
    'create' => ['post', 'templates.store'],
    'update' => ['put', 'templates.update'],
    'submit' => ['post', 'templates.submit'],
    'refresh status' => ['post', 'templates.refresh-status'],
    'activate' => ['patch', 'templates.activate'],
]);

test('the list shows the versions, the newest first, with the editor options', function () {
    MessageTemplate::factory()->active()->create();
    $rejected = MessageTemplate::factory()->rejected()->create();

    $this->get(route('templates.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('templates/Index')
            ->has('templates', 2)
            ->where('templates.0.id', $rejected->id)
            ->where('templates.0.status.label', 'Rejeitado')
            ->where('templates.0.rejection_reason', 'INVALID_FORMAT')
            ->where('templates.0.can_edit', false)
            ->where('templates.1.is_active', true)
            ->where('variables', ['nome', 'descricao', 'valor', 'vencimento'])
            ->where('buttonText', 'Acessar cobrança'));
});

test('a new template is a draft with the next version', function () {
    $this->post(route('templates.store'), ['body' => "  Olá, {{nome}}!\r\nAté logo.  "])
        ->assertRedirect(route('templates.index'))
        ->assertInertiaFlash('toast.message', 'Rascunho criado.');
    $this->post(route('templates.store'), ['body' => VALID_TEMPLATE_BODY]);

    [$first, $second] = MessageTemplate::query()->orderBy('version')->get()->all();

    expect($first->name)->toBe('cobranca_v1')
        ->and($first->version)->toBe(1)
        ->and($first->body)->toBe("Olá, {{nome}}!\nAté logo.")
        ->and($first->status)->toBe(MessageTemplateStatus::Draft)
        ->and($first->is_active)->toBeFalse()
        ->and($second->name)->toBe('cobranca_v2');
});

test('the body is validated', function (mixed $body) {
    $this->post(route('templates.store'), ['body' => $body])
        ->assertSessionHasErrors('body');

    expect(MessageTemplate::count())->toBe(0);
})->with([
    'empty' => [''],
    'unknown variable' => ['Olá, {{nome}}! CPF: {{cpf}}.'],
    'repeated variable' => ['Olá, {{nome}} e {{nome}}.'],
]);

test('a draft is edited in place', function () {
    $draft = MessageTemplate::factory()->create();

    $this->put(route('templates.update', $draft), ['body' => 'Olá, {{nome}}! Novo texto.'])
        ->assertRedirect(route('templates.index'))
        ->assertInertiaFlash('toast.message', 'Rascunho atualizado.');

    expect($draft->fresh()->body)->toBe('Olá, {{nome}}! Novo texto.')
        ->and(MessageTemplate::count())->toBe(1);
});

test('a submitted template is never edited (RN13)', function (string $state) {
    $template = MessageTemplate::factory()->{$state}()->create();
    $before = $template->fresh()->toArray();

    $this->put(route('templates.update', $template), ['body' => 'Olá, {{nome}}! Novo texto.'])
        ->assertRedirect(route('templates.index'))
        ->assertInertiaFlash('toast.type', 'error');

    expect($template->fresh()->toArray())->toBe($before);
})->with(['underReview', 'approved', 'active', 'rejected', 'paused']);

test('changing the active template creates a new draft version and keeps it active (RN13)', function () {
    $active = MessageTemplate::factory()->active()->create();

    $this->post(route('templates.store'), ['body' => 'Olá, {{nome}}! Texto revisado.']);

    $draft = MessageTemplate::query()->latest('version')->first();

    expect($draft->version)->toBe($active->version + 1)
        ->and($draft->status)->toBe(MessageTemplateStatus::Draft)
        ->and($draft->is_active)->toBeFalse()
        ->and(MessageTemplate::active()?->is($active))->toBeTrue();
});

test('a draft is submitted to Meta as utility, with examples and the public page button', function () {
    $draft = MessageTemplate::factory()->create(['body' => VALID_TEMPLATE_BODY]);

    $this->post(route('templates.submit', $draft))
        ->assertRedirect(route('templates.index'))
        ->assertInertiaFlash('toast.message', 'Template enviado para análise.');

    /** @var TemplateDefinition $submitted */
    [$submitted] = templatesGateway()->submittedTemplates();

    expect($submitted->name)->toBe($draft->name)
        ->and($submitted->body)->toBe('Olá, {{1}}! Sua cobrança de {{2}} ({{3}}) vence em {{4}}.')
        ->and($submitted->bodyExamples)->toBe(['Maria Silva', 'R$ 150,00', 'Mensalidade de janeiro', '10/01/2027'])
        ->and($submitted->buttonText)->toBe('Acessar cobrança')
        ->and($submitted->buttonUrl)->toBe(rtrim((string) config('app.url'), '/').'/c/{{1}}')
        ->and($submitted->buttonUrlExample)->toStartWith(rtrim((string) config('app.url'), '/').'/c/');

    $draft->refresh();

    expect($draft->status)->toBe(MessageTemplateStatus::UnderReview)
        ->and($draft->meta_template_id)->toBe('fake-template-1')
        ->and($draft->meta_category)->toBe('UTILITY')
        ->and($draft->submitted_at)->not->toBeNull();
});

test('a failed submission keeps the draft', function () {
    $draft = MessageTemplate::factory()->create();
    templatesGateway()->failNextWith(WhatsAppException::transient('Timeout'));

    $this->post(route('templates.submit', $draft))
        ->assertInertiaFlash('toast.message', 'Não foi possível submeter o template. Tente de novo mais tarde.');

    expect($draft->fresh()->status)->toBe(MessageTemplateStatus::Draft)
        ->and($draft->fresh()->meta_template_id)->toBeNull();
});

test('a submitted template is not submitted again', function () {
    $template = MessageTemplate::factory()->underReview()->create();

    $this->post(route('templates.submit', $template))
        ->assertInertiaFlash('toast.message', 'Só rascunhos podem ser submetidos.');

    expect(templatesGateway()->submittedTemplates())->toBe([]);
});

test('the status is refreshed from Meta', function (string $metaStatus, ?string $reason, ?string $category, MessageTemplateStatus $expected) {
    $template = MessageTemplate::factory()->underReview()->create();
    templatesGateway()->setTemplateStatus($template->meta_template_id, $metaStatus, $reason, $category);

    $this->post(route('templates.refresh-status', $template))
        ->assertRedirect(route('templates.index'))
        ->assertInertiaFlash('toast.message', "Status atualizado: {$expected->label()}.");

    $template->refresh();

    expect($template->status)->toBe($expected)
        ->and($template->rejection_reason)->toBe($reason)
        ->and($template->meta_category)->toBe($category)
        ->and($template->approved_at !== null)->toBe($expected === MessageTemplateStatus::Approved);
})->with([
    'approved' => ['APPROVED', null, 'UTILITY', MessageTemplateStatus::Approved],
    'rejected' => ['REJECTED', 'INVALID_FORMAT', 'UTILITY', MessageTemplateStatus::Rejected],
    'paused' => ['PAUSED', null, 'UTILITY', MessageTemplateStatus::Paused],
    'reclassified' => ['APPROVED', null, 'MARKETING', MessageTemplateStatus::Approved],
]);

test('a reclassified template is flagged in the list', function () {
    MessageTemplate::factory()->approved()->create(['meta_category' => 'MARKETING']);

    $this->get(route('templates.index'))
        ->assertInertia(fn (Assert $page) => $page->where('templates.0.has_changed_category', true));
});

test('an unknown Meta status keeps the current one', function () {
    $template = MessageTemplate::factory()->underReview()->create();
    templatesGateway()->setTemplateStatus($template->meta_template_id, 'LIMIT_EXCEEDED');

    $this->post(route('templates.refresh-status', $template));

    expect($template->fresh()->status)->toBe(MessageTemplateStatus::UnderReview);
});

test('the status of a draft is not fetched', function () {
    $draft = MessageTemplate::factory()->create();

    $this->post(route('templates.refresh-status', $draft))
        ->assertInertiaFlash('toast.type', 'error');

    expect(templatesGateway()->statusChecks())->toBe([]);
});

test('a failed status check keeps the template unchanged', function () {
    $template = MessageTemplate::factory()->underReview()->create();
    templatesGateway()->failNextWith(WhatsAppException::transient('Timeout'));

    $this->post(route('templates.refresh-status', $template))
        ->assertInertiaFlash('toast.type', 'error');

    expect($template->fresh()->status)->toBe(MessageTemplateStatus::UnderReview);
});

test('only an approved template can be activated (RN12)', function (string $state) {
    $template = MessageTemplate::factory()->{$state}()->create();

    $this->patch(route('templates.activate', $template))
        ->assertInertiaFlash('toast.message', 'Só templates aprovados podem ser ativados.');

    expect($template->fresh()->is_active)->toBeFalse();
})->with(['draft', 'underReview', 'rejected', 'paused']);

test('activating a template deactivates the previous one (RN12)', function () {
    $previous = MessageTemplate::factory()->active()->create();
    $approved = MessageTemplate::factory()->approved()->create();

    $this->patch(route('templates.activate', $approved))
        ->assertInertiaFlash('toast.message', 'Template ativado.');

    expect($approved->fresh()->is_active)->toBeTrue()
        ->and($previous->fresh()->is_active)->toBeFalse()
        ->and(MessageTemplate::where('is_active', true)->count())->toBe(1);
});

test('the database refuses two active templates (RN12)', function () {
    MessageTemplate::factory()->active()->create();

    expect(fn () => MessageTemplate::factory()->active()->create())->toThrow(QueryException::class);
});

test('a template goes from draft to active through Meta approval', function () {
    $this->post(route('templates.store'), ['body' => VALID_TEMPLATE_BODY]);
    $template = MessageTemplate::sole();

    $this->post(route('templates.submit', $template));
    templatesGateway()->setTemplateStatus((string) $template->fresh()->meta_template_id, 'APPROVED');
    $this->post(route('templates.refresh-status', $template));
    $this->patch(route('templates.activate', $template));

    $template->refresh();

    expect($template->status)->toBe(MessageTemplateStatus::Approved)
        ->and($template->is_active)->toBeTrue()
        ->and(MessageTemplate::active()?->is($template))->toBeTrue();
});
