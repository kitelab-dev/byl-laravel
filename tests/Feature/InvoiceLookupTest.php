<?php

use Byl\Laravel\Data\Payment;
use Byl\Laravel\Data\PaymentMethod;
use Byl\Laravel\Enums\PaymentMethodType;
use Byl\Laravel\Enums\PaymentStatus;
use Byl\Laravel\Exceptions\NotFoundException;
use Byl\Laravel\Facades\Byl;
use Byl\Laravel\Testing\InvoiceFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('захиалгын дугаараар нэхэмжлэх лавлана', function () {
    Http::fake([
        'byl.mn/api/v1/projects/1/invoices/by-client-reference-id/*' => Http::response(bylResponse(
            InvoiceFactory::make(['id' => 71, 'client_reference_id' => 'order/1024'])
        )),
    ]);

    $invoice = Byl::invoices()->findByClientReferenceId('order/1024');

    expect($invoice->id)->toBe(71)
        ->and($invoice->clientReferenceId)->toBe('order/1024')
        ->and($invoice->payments)->toBeEmpty()
        ->and($invoice->paymentMethods)->toBeEmpty();

    Http::assertSent(fn (Request $request) => str_ends_with(
        $request->url(), '/invoices/by-client-reference-id/order%2F1024'
    ));
});

it('олдоогүй бол NotFoundException шиднэ', function () {
    Http::fake(['byl.mn/*' => Http::response(['message' => 'Not found.'], 404)]);

    Byl::invoices()->findByClientReferenceId('missing');
})->throws(NotFoundException::class);

it('OrNull хувилбар олдоогүй бол null буцаана', function () {
    Http::fake(['byl.mn/*' => Http::response(['message' => 'Not found.'], 404)]);

    expect(Byl::invoices()->findByClientReferenceIdOrNull('missing'))->toBeNull();
});

it('нэхэмжлэх үүсгэхэд client_reference_id дамжина', function () {
    $fake = Byl::fake();

    $invoice = Byl::invoices()->create(['amount' => 500, 'client_reference_id' => 'order-1024']);

    expect($invoice->clientReferenceId)->toBe('order-1024');

    $fake->assertInvoiceCreated(fn (array $payload) => $payload['client_reference_id'] === 'order-1024');
});

it('нэхэмжлэхийн төлбөр ба төлбөрийн хэрэгслийг уншина', function () {
    Http::fake(['byl.mn/*' => Http::response(bylResponse(InvoiceFactory::make([
        'id' => 71,
        'status' => 'paid',
        'payments' => [
            ['id' => '01a25409-5371-7204-8195-f72e983ae2f7', 'status' => 'paid', 'driver' => 'qpay', 'amount' => 500, 'created_at' => '2026-12-09T05:00:00.000000Z'],
            'not-an-array',
        ],
        'payment_methods' => [
            ['id' => 1, 'type' => 'qpay', 'driver' => 'quickqr'],
            ['id' => 2, 'type' => 'brand_new_method', 'driver' => 'x'],
        ],
    ])))]);

    $invoice = Byl::invoices()->find(71);

    expect($invoice->payments)->toHaveCount(1)
        ->and($invoice->payments->first())->toBeInstanceOf(Payment::class)
        ->and($invoice->payments->first()->status)->toBe(PaymentStatus::Paid)
        ->and($invoice->payments->first()->amount)->toBe(500.0)
        ->and($invoice->paymentMethods)->toHaveCount(2)
        ->and($invoice->paymentMethods->first())->toBeInstanceOf(PaymentMethod::class)
        ->and($invoice->paymentMethods->first()->type)->toBe(PaymentMethodType::Qpay)
        ->and($invoice->paymentMethods->last()->type)->toBeNull();
});
