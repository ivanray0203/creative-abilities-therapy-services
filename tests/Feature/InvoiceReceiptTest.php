<?php

use App\Mail\InvoiceReceiptMail;
use App\Models\Invoice;
use Illuminate\Support\Facades\Mail;

test('marking a client invoice paid records the payment and emails a receipt', function () {
    Mail::fake();

    $client = clientWithUser();
    $invoice = Invoice::factory()->create([
        'client_id' => $client->id,
        'billed_by' => 'admin',
        'status' => 'sent',
    ]);

    $this->actingAs(adminUser())->post("/admin/invoices/{$invoice->id}/mark-paid", [
        'payment_method' => 'E-Transfer',
        'payment_reference' => 'CA1234XYZ',
        'paid_date' => now()->subDay()->toDateString(),
    ])->assertSessionHasNoErrors();

    $invoice->refresh();
    expect($invoice->status)->toBe('paid')
        ->and($invoice->payment_method)->toBe('E-Transfer')
        ->and($invoice->payment_reference)->toBe('CA1234XYZ')
        ->and($invoice->paid_date->toDateString())->toBe(now()->subDay()->toDateString())
        ->and($invoice->receiptNumber())->toBe(sprintf('RCT-%s-%05d', now()->subDay()->format('Y'), $invoice->id));

    Mail::assertQueued(
        InvoiceReceiptMail::class,
        fn (InvoiceReceiptMail $mail): bool => $mail->hasTo($client->user->email) && $mail->invoice->is($invoice),
    );
});

test('the receipt email carries the receipt PDF', function () {
    $invoice = Invoice::factory()->create([
        'billed_by' => 'admin',
        'status' => 'paid',
        'paid_date' => now()->toDateString(),
        'payment_method' => 'Cheque',
    ]);

    $mail = new InvoiceReceiptMail($invoice);

    $attachments = $mail->attachments();
    expect($attachments)->toHaveCount(1)
        ->and($attachments[0]->as)->toBe("Receipt_{$invoice->receiptNumber()}.pdf")
        ->and($attachments[0]->mime)->toBe('application/pdf')
        ->and($attachments[0]->attachWith(fn () => null, fn (Closure $data) => $data()))->toStartWith('%PDF');
    $mail->assertSeeInText($invoice->receiptNumber());
    $mail->assertSeeInText('Cheque');
});

test('a payment method is required and must be one of the listed methods', function () {
    Mail::fake();

    $invoice = Invoice::factory()->create(['billed_by' => 'admin', 'status' => 'sent']);

    $this->actingAs(adminUser())->post("/admin/invoices/{$invoice->id}/mark-paid", [])
        ->assertSessionHasErrors('payment_method');

    $this->actingAs(adminUser())->post("/admin/invoices/{$invoice->id}/mark-paid", ['payment_method' => 'Bitcoin'])
        ->assertSessionHasErrors('payment_method');

    $this->actingAs(adminUser())->post("/admin/invoices/{$invoice->id}/mark-paid", [
        'payment_method' => 'Cash',
        'paid_date' => now()->addDay()->toDateString(),
    ])->assertSessionHasErrors('paid_date');

    expect($invoice->refresh()->status)->toBe('sent');
    Mail::assertNothingQueued();
});

test('an invoice cannot be marked paid twice', function () {
    Mail::fake();

    $invoice = Invoice::factory()->create(['billed_by' => 'admin', 'status' => 'paid', 'paid_date' => now()]);

    $this->actingAs(adminUser())->post("/admin/invoices/{$invoice->id}/mark-paid", ['payment_method' => 'Cash'])
        ->assertSessionHasErrors('invoice');

    Mail::assertNothingQueued();
});

test('paying a therapist bill sends no client receipt', function () {
    Mail::fake();

    $invoice = Invoice::factory()->create([
        'billed_by' => 'therapist',
        'is_monthly' => true,
        'therapist_id' => therapistUser()->id,
        'status' => 'sent',
    ]);

    $this->actingAs(adminUser())->post("/admin/invoices/{$invoice->id}/mark-paid", ['payment_method' => 'Direct Deposit'])
        ->assertSessionHasNoErrors();

    Mail::assertNotQueued(InvoiceReceiptMail::class);
    $this->actingAs(adminUser())->get("/admin/invoices/{$invoice->id}/receipt")->assertNotFound();
});

test('the family and the admin can open the receipt for a paid invoice', function () {
    $client = clientWithUser();
    $invoice = Invoice::factory()->create([
        'client_id' => $client->id,
        'billed_by' => 'admin',
        'status' => 'paid',
        'paid_date' => now()->toDateString(),
        'payment_method' => 'Credit Card',
    ]);

    $this->actingAs($client->user)->get("/client/invoices/{$invoice->id}/receipt")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs(adminUser())->get("/admin/invoices/{$invoice->id}/receipt")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('there is no receipt until the invoice is paid', function () {
    $client = clientWithUser();
    $invoice = Invoice::factory()->create(['client_id' => $client->id, 'billed_by' => 'admin', 'status' => 'sent']);

    $this->actingAs($client->user)->get("/client/invoices/{$invoice->id}/receipt")->assertNotFound();
});

test('a family cannot open another family\'s receipt', function () {
    $mine = clientWithUser();
    $theirs = clientWithUser();
    $theirInvoice = Invoice::factory()->create([
        'client_id' => $theirs->id,
        'billed_by' => 'admin',
        'status' => 'paid',
        'paid_date' => now()->toDateString(),
    ]);

    $this->actingAs($mine->user)->get("/client/invoices/{$theirInvoice->id}/receipt")->assertNotFound();
});

test('the invoice page lists the payment methods for the mark-paid form', function () {
    $invoice = Invoice::factory()->create(['billed_by' => 'admin', 'status' => 'sent']);

    $this->actingAs(adminUser())->get("/admin/invoices/{$invoice->id}")
        ->assertInertia(fn ($page) => $page
            ->component('invoices/show')
            ->where('paymentMethods', Invoice::PAYMENT_METHODS)
        );
});
