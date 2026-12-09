<?php

use Byl\Laravel\Enums\InvoiceStatus;
use Byl\Laravel\Enums\SubscriptionStatus;
use Byl\Laravel\Exceptions\ValidationException;
use Byl\Laravel\Facades\Byl;
use Illuminate\Support\Facades\Http;

it('fake нь нэхэмжлэхийн бодит бүтэцтэй хариу буцаана', function () {
    Byl::fake();

    $invoice = Byl::invoices()->create(['amount' => 500, 'description' => 'Гутал']);

    expect($invoice->id)->toBeInt()
        ->and($invoice->amount)->toBe(500.0)
        ->and($invoice->description)->toBe('Гутал')
        ->and($invoice->status)->toBe(InvoiceStatus::Open)
        ->and($invoice->url)->toContain('/h/invoice/');

    Byl::fake()->assertInvoiceCreated(fn (array $payload) => $payload['amount'] === 500);
});

it('fake нь checkout, customer, portal session-ийг боловсруулна', function () {
    $fake = Byl::fake();

    $customer = Byl::customers()->create(['email' => 'a@b.mn', 'client_reference_id' => 'user_1']);
    $checkout = Byl::checkouts()->builder()->addPrice('starter_monthly')->customer($customer->id)->create();
    $session = Byl::billingPortal()->createSession($customer->id);

    expect($customer->clientReferenceId)->toBe('user_1')
        ->and($checkout->url)->toContain('/h/checkout/')
        ->and($session->url)->toContain('/h/billing-portal/')
        ->and($session->isExpired())->toBeFalse();

    $fake->assertCustomerCreated()
        ->assertCheckoutCreated(fn (array $payload) => $payload['customer_id'] === $customer->id)
        ->assertPortalSessionCreated()
        ->assertSentCount(3);
});

it('fake нь захиалгын үйлдлүүдийг боловсруулна', function () {
    $fake = Byl::fake();

    $trial = Byl::subscriptions()->startTrial(12, 3, 14);
    $canceled = Byl::subscriptions()->cancel(4);
    $resumed = Byl::subscriptions()->resume(4);
    $list = Byl::subscriptions()->list();

    expect($trial->status)->toBe(SubscriptionStatus::Trialing)
        ->and($trial->trialEndsAt?->isFuture())->toBeTrue()
        ->and($canceled->id)->toBe(4)
        ->and($canceled->cancelRequested())->toBeTrue()
        ->and($resumed->cancelRequested())->toBeFalse()
        ->and($list->isEmpty())->toBeTrue();

    $fake->assertTrialStarted(fn (array $payload) => $payload['trial_days'] === 14)
        ->assertSubscriptionCanceled(4)
        ->assertSubscriptionResumed(4);
});

it('fake хариуг өөрөө тодорхойлж болно', function () {
    $fake = Byl::fake()->respond('GET', 'invoices/*', [
        'id' => 99,
        'status' => 'paid',
        'amount' => 12345,
    ]);

    $invoice = Byl::invoices()->find(99);

    expect($invoice->amount)->toBe(12345.0)
        ->and($invoice->isPaid())->toBeTrue();

    $fake->assertSent('GET', 'invoices/99');
});

it('fake алдаатай хариу симуляц хийж болно', function () {
    Byl::fake()->respondWithError('POST', 'invoices', 422, [
        'message' => 'The amount field is required.',
        'errors' => ['amount' => ['The amount field is required.']],
    ]);

    expect(fn () => Byl::invoices()->create([]))
        ->toThrow(ValidationException::class, 'The amount field is required.');
});

it('fake нь хүсэлт илгээгээгүйг шалгана', function () {
    Byl::fake()->assertNothingSent()->assertNotSent('POST', 'invoices');
});

it('fake токен тохируулаагүй орчинд ч ажиллана', function () {
    config()->set('byl.token', null);
    config()->set('byl.project_id', null);

    Byl::fake();

    expect(Byl::invoices()->createFor(1000)->id)->toBeInt();
});

it('fake нь өөр төслийн хүсэлтийг ч боловсруулна', function () {
    $fake = Byl::fake();

    $invoice = Byl::project(7)->invoices()->createFor(1000);

    expect($invoice->id)->toBeInt();

    $fake->assertSentForProject(7, 'POST', 'invoices')
        ->assertSent('POST', 'invoices');
});

it('fake нь Http::fake-тэй нэг Factory дээр ажиллана', function () {
    Byl::fake();

    Byl::invoices()->createFor(1000);

    Http::assertSentCount(1);
});

it('fake нь товлох, нэхэмжлэх лавлах, төлбөрийн endpoint-уудыг боловсруулна', function () {
    $fake = Byl::fake();

    $scheduled = Byl::subscriptions()->schedule(4, 'basic_monthly');
    $unscheduled = Byl::subscriptions()->cancelSchedule(4);
    $invoice = Byl::invoices()->findByClientReferenceId('order-1024');
    $created = Byl::payments()->create($invoice->id, 'qpay');
    $confirmed = Byl::payments()->confirmBankTransfer('01a25409-5371-7204-8195-f72e983ae2f7', 150000);
    $rejected = Byl::payments()->rejectBankTransfer('01a24ccd-caf1-7666-9a6b-a48fd5825a38', 'Ирээгүй');

    expect($scheduled->id)->toBe(4)
        ->and($scheduled->scheduledPrice?->price->lookupKey)->toBe('basic_monthly')
        ->and($unscheduled->scheduledPrice)->toBeNull()
        ->and($invoice->clientReferenceId)->toBe('order-1024')
        ->and($created->payment->id)->not->toBeNull()
        ->and($created->payment->payableId())->toBe($invoice->id)
        ->and($created->qrText())->not->toBeNull()
        ->and($confirmed->id)->toBe('01a25409-5371-7204-8195-f72e983ae2f7')
        ->and($confirmed->isPaid())->toBeTrue()
        ->and($rejected->id)->toBe('01a24ccd-caf1-7666-9a6b-a48fd5825a38')
        ->and($rejected->status?->value)->toBe('failed');

    $fake->assertPriceScheduled(4)
        ->assertPriceScheduled(4, 'basic_monthly')
        ->assertScheduleCanceled(4)
        ->assertPaymentCreated(fn (array $payload) => $payload['method'] === 'qpay')
        ->assertBankTransferConfirmed('01a25409-5371-7204-8195-f72e983ae2f7')
        ->assertBankTransferRejected('01a24ccd-caf1-7666-9a6b-a48fd5825a38');
});

it('fake товлолтыг үнийн ID-гээр шалгана', function () {
    $fake = Byl::fake();

    $subscription = Byl::subscriptions()->schedule(4, 9);

    expect($subscription->scheduledPrice?->price->id)->toBe(9);

    $fake->assertPriceScheduled(4, 9);
});

it('fake банкны шилжүүлгийн төлбөр дээр QR буцаахгүй', function () {
    Byl::fake();

    $created = Byl::payments()->create(71, 'bank_transfer');

    expect($created->qrText())->toBeNull()
        ->and($created->payment->isBankTransfer())->toBeTrue()
        ->and($created->payment->reference)->not->toBeNull();
});

it('fake Golomt төлбөр дээр redirect хаяг буцаана', function () {
    Byl::fake();

    $created = Byl::payments()->create(71, 'golomt');

    expect($created->redirectUrl)->toStartWith('https://')
        ->and($created->qrText())->toBeNull()
        ->and($created->payment->driver)->toBe('golomt');
});
