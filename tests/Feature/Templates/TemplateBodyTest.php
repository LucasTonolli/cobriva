<?php

use App\Support\TemplateBody;

test('variables are listed in the order they appear', function () {
    $body = new TemplateBody('Olá, {{nome}}! {{valor}} vence em {{vencimento}} ({{descricao}}).');

    expect($body->variables())->toBe(['nome', 'valor', 'vencimento', 'descricao']);
});

test('the body is converted to Meta positional placeholders, with examples in the same order', function () {
    $body = new TemplateBody('Olá, {{nome}}! Valor de {{valor}} vence em {{vencimento}}.');

    expect($body->toMetaBody())->toBe('Olá, {{1}}! Valor de {{2}} vence em {{3}}.')
        ->and($body->examples())->toBe(['Maria Silva', 'R$ 150,00', '10/01/2027']);
});

test('the values are given in the order of the Meta positions, only for the variables in the body', function () {
    $body = new TemplateBody('Vence em {{vencimento}}, {{nome}}.');

    expect($body->parameters([
        'nome' => 'Maria',
        'descricao' => 'Aluguel',
        'valor' => 'R$ 10,00',
        'vencimento' => '20/03/2027',
    ]))->toBe(['20/03/2027', 'Maria']);
});

test('a body without variables is valid and needs no examples', function () {
    $body = new TemplateBody('Você tem uma cobrança nova.');

    expect($body->errors())->toBe([])
        ->and($body->toMetaBody())->toBe('Você tem uma cobrança nova.')
        ->and($body->examples())->toBe([]);
});

test('a body with the closed list of variables is valid', function () {
    expect((new TemplateBody('Olá, {{nome}}: {{descricao}}, {{valor}}, {{vencimento}}.'))->errors())->toBe([]);
});

test('invalid bodies are refused', function (string $text, string $error) {
    expect((new TemplateBody($text))->errors())->toBe([$error]);
})->with([
    'unknown variable' => [
        'Olá, {{nome}}! Seu CPF é {{cpf}}.',
        'Variáveis desconhecidas: {{cpf}}. Use apenas {{nome}}, {{descricao}}, {{valor}}, {{vencimento}}.',
    ],
    'positional variable' => [
        'Olá, {{1}}!',
        'Variáveis desconhecidas: {{1}}. Use apenas {{nome}}, {{descricao}}, {{valor}}, {{vencimento}}.',
    ],
    'unclosed braces' => [
        'Olá, {{nome}! Até logo.',
        'Escreva cada variável entre chaves duplas, como {{nome}}.',
    ],
    'repeated variable' => [
        'Olá, {{nome}}! Tchau, {{nome}}.',
        'Cada variável só pode ser usada uma vez: {{nome}}.',
    ],
    'starts with a variable' => [
        '{{nome}}, sua cobrança chegou.',
        'A mensagem não pode começar nem terminar com uma variável.',
    ],
    'ends with a variable' => [
        'Sua cobrança vence em {{vencimento}}',
        'A mensagem não pode começar nem terminar com uma variável.',
    ],
    'too long' => [
        str_repeat('a', 1025),
        'A mensagem pode ter no máximo 1024 caracteres.',
    ],
]);
