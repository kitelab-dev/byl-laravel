<?php

use Byl\Laravel\Data\Payment;
use Byl\Laravel\Enums\PaymentMethodType;
use Byl\Laravel\Enums\PaymentStatus;
use Byl\Laravel\Exceptions\ConflictException;
use Byl\Laravel\Exceptions\NotFoundException;
use Byl\Laravel\Exceptions\ValidationException;
use Byl\Laravel\Facades\Byl;
use Byl\Laravel\Testing\PaymentFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const PAYMENT_ID = '01a25409-5371-7204-8195-f72e983ae2f7';

it('QPay төлбөр үүсгэж QR-ийг уншина', function () {
    // Byl төлбөрийг model хэлбэрээр нь `data`-д, QR-ийг дээд түвшинд буцаадаг.
    Http::fake([
        'byl.mn/api/v1/projects/1/payments' => Http::response([
            'data' => [
                'id' => PAYMENT_ID,
                'project_id' => 1,
                'driver' => 'qpay',
                'status' => 'pending',
                'amount' => 15000,
                'transaction_id' => 'qpay-inv-1',
                'driver_data' => null,
                'payable_type' => 'invoice',
                'payable_id' => '71',
                'expires_at' => '2026-12-10T05:00:00.000000Z',
                'created_at' => '2026-12-09T05:00:00.000000Z',
            ],
            'redirect_url' => null,
            'gateway_response' => [
                'invoice_id' => 'qpay-inv-1',
                'qr_text' => '0002010102121531...',
                'qr_image' => 'iVBORw0KGgo=',
                'qPay_shortUrl' => null,
                'urls' => [
                    ['name' => 'Khan bank', 'description' => 'Хаан банк', 'logo' => 'https://qpay.mn/q/logo/khanbank.png', 'link' => 'khanbank://q?qPay_QRcode=0002'],
                ],
            ],
        ]),
    ]);

    $created = Byl::payments()->create(71, PaymentMethodType::Qpay);

    expect($created->payment)->toBeInstanceOf(Payment::class)
        ->and($created->payment->id)->toBe(PAYMENT_ID)
        ->and($created->payment->status)->toBe(PaymentStatus::Pending)
        ->and($created->payment->amount)->toBe(15000.0)
        ->and($created->payment->reference)->toBe('qpay-inv-1')
        ->and($created->payment->payableType())->toBe('invoice')
        ->and($created->payment->payableId())->toBe('71')
        ->and($created->payment->isForInvoice())->toBeTrue()
        ->and($created->redirectUrl)->toBeNull()
        ->and($created->qrText())->toBe('0002010102121531...')
        ->and($created->qrImage())->toBe('iVBORw0KGgo=')
        ->and($created->deeplinks())->toHaveCount(1)
        ->and($created->deeplinks()[0]['link'])->toBe('khanbank://q?qPay_QRcode=0002');

    Http::assertSent(fn (Request $request) => $request->data() === ['invoice_id' => 71, 'method' => 'qpay']);
});

it('банкны шилжүүлгийн төлбөр дээр дансны мэдээллийг driver_data-аас уншина', function () {
    Http::fake([
        'byl.mn/*' => Http::response([
            'data' => [
                'id' => PAYMENT_ID,
                'driver' => 'bank_transfer',
                'status' => 'pending',
                'driver_data' => [
                    'reference' => '482913',
                    'bank_name' => 'Хаан банк',
                    'account_number' => '5001234567',
                ],
            ],
            'redirect_url' => null,
            'gateway_response' => null,
        ]),
    ]);

    $created = Byl::payments()->create(71, 'bank_transfer');

    expect($created->payment->reference)->toBe('482913')
        ->and($created->payment->bankName)->toBe('Хаан банк')
        ->and($created->payment->accountNumber)->toBe('5001234567')
        ->and($created->gatewayResponse)->toBe([])
        ->and($created->qrText())->toBeNull()
        ->and($created->deeplinks())->toBe([]);
});

it('банкны шилжүүлгийг баталгаажуулна', function () {
    Http::fake([
        'byl.mn/api/v1/projects/1/payments/'.PAYMENT_ID.'/bank-transfer/confirm' => Http::response(bylResponse(
            PaymentFactory::paid(['id' => PAYMENT_ID])
        )),
    ]);

    $payment = Byl::payments()->confirmBankTransfer(PAYMENT_ID, 150000);

    expect($payment->id)->toBe(PAYMENT_ID)
        ->and($payment->isPaid())->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->data() === [
        'received_amount' => 150000,
        'acknowledge_mismatch' => false,
    ]);
});

it('банкны шилжүүлгээс татгалзана', function () {
    Http::fake([
        'byl.mn/api/v1/projects/1/payments/'.PAYMENT_ID.'/bank-transfer/reject' => Http::response(bylResponse(
            PaymentFactory::awaitingVerification(['id' => PAYMENT_ID, 'status' => 'failed'])
        )),
    ]);

    $payment = Byl::payments()->rejectBankTransfer(PAYMENT_ID, 'Шилжүүлэг ирээгүй');

    expect($payment->status)->toBe(PaymentStatus::Failed);

    Http::assertSent(fn (Request $request) => $request->data() === ['reason' => 'Шилжүүлэг ирээгүй']);
});

it('аль хэдийн шийдэгдсэн шилжүүлэг дээр ConflictException ба алдааны кодыг өгнө', function () {
    Http::fake([
        'byl.mn/*' => Http::response([
            'error' => 'already_settled',
            'message' => 'The bank transfer has already been confirmed, rejected or expired.',
        ], 409),
    ]);

    try {
        Byl::payments()->confirmBankTransfer(PAYMENT_ID, 150000);
        $this->fail('ConflictException шидээгүй.');
    } catch (ConflictException $exception) {
        expect($exception->errorCode())->toBe('already_settled')
            ->and($exception->status())->toBe(409);
    }
});

it('банкны шилжүүлэг биш төлбөр дээр ValidationException шиднэ', function () {
    Http::fake([
        'byl.mn/*' => Http::response(['error' => 'not_bank_transfer', 'message' => 'The payment is not a bank transfer.'], 422),
    ]);

    try {
        Byl::payments()->rejectBankTransfer(PAYMENT_ID, 'x');
        $this->fail('ValidationException шидээгүй.');
    } catch (ValidationException $exception) {
        expect($exception->errorCode())->toBe('not_bank_transfer');
    }
});

it('алдааны код байхгүй хариу дээр errorCode null', function () {
    Http::fake(['byl.mn/*' => Http::response(['message' => 'Not found'], 404)]);

    try {
        Byl::payments()->confirmBankTransfer(PAYMENT_ID, 1);
        $this->fail('NotFoundException шидээгүй.');
    } catch (NotFoundException $exception) {
        expect($exception->errorCode())->toBeNull();
    }
});
