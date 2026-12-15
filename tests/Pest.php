<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests run against the Postgres testing database and are wrapped
| in a transaction that is rolled back after each test.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| WhatsApp webhooks
|--------------------------------------------------------------------------
|
| Fixtures and a signed POST to the webhook endpoint, shared by the
| webhook and inbox tests. Set services.whatsapp.app_secret to
| WEBHOOK_APP_SECRET before posting.
|
*/

const WEBHOOK_APP_SECRET = 'test-app-secret';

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
