<?php

use App\Mail\ChargeMail;
use App\Models\Charge;
use App\Models\Contact;

test('the e-mail summarizes the charge and links to its public page, without the Pix code nor contact data', function () {
    config(['mail.charge_reply_to' => ['address' => 'eu@example.com', 'name' => 'Fulano de Tal']]);
    $contact = Contact::factory()->create(['name' => 'Maria Silva', 'phone' => '+5511912345678', 'email' => 'maria@example.com']);
    $charge = Charge::factory()->email()->for($contact)->create([
        'description' => 'Aluguel de março',
        'amount_cents' => 123456,
        'due_date' => '2027-03-20',
    ]);
    $url = route('public-charges.show', $charge->public_token);

    $mail = new ChargeMail($charge);

    $mail->assertHasSubject('Cobrança: Aluguel de março');
    $mail->assertHasReplyTo('eu@example.com', 'Fulano de Tal');
    $mail->assertSeeInOrderInHtml(['Maria Silva', 'Aluguel de março', 'R$ 1.234,56', '20/03/2027', 'Acessar cobrança']);
    $mail->assertSeeInHtml($url, escape: false);
    $mail->assertSeeInOrderInText(['Maria Silva', 'Aluguel de março', 'R$ 1.234,56', '20/03/2027', $url]);
    $mail->assertDontSeeInHtml($charge->pix_payload);
    $mail->assertDontSeeInText($charge->pix_payload);
    $mail->assertDontSeeInHtml('+5511912345678');
    $mail->assertDontSeeInHtml('maria@example.com');
});

test('the e-mail has no Reply-To when none is configured', function () {
    config(['mail.charge_reply_to' => ['address' => null, 'name' => null]]);

    $mail = new ChargeMail(Charge::factory()->email()->create());

    expect($mail->envelope()->replyTo)->toBe([]);
});
