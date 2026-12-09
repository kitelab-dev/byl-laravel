<?php

use Byl\Laravel\Facades\Byl;
use Byl\Laravel\Support\CheckoutBuilder;
use Byl\Laravel\Testing\CheckoutFactory;
use Illuminate\Support\Facades\Http;

it('builder нь нээлттэй дүн ба нэмэлт талбарыг payload болгоно', function () {
    $payload = (new CheckoutBuilder)
        ->addPriceData(1000, 'Хандив')
        ->openAmount(1000, 500000, [5000, 10000])
        ->customField('Таны нэр', key: 'donor_name')
        ->customField('Хэмжээ', 'dropdown', optional: true, options: ['S', ['label' => 'Том', 'value' => 'L']])
        ->toArray();

    expect($payload['open_amount'])->toBeTrue()
        ->and($payload['min_amount'])->toBe(1000)
        ->and($payload['max_amount'])->toBe(500000)
        ->and($payload['preset_amounts'])->toBe([5000, 10000])
        ->and($payload['custom_fields'])->toBe([
            ['key' => 'donor_name', 'label' => 'Таны нэр', 'type' => 'text', 'optional' => false],
            [
                'label' => 'Хэмжээ',
                'type' => 'dropdown',
                'optional' => true,
                'dropdown' => ['options' => [['label' => 'S'], ['label' => 'Том', 'value' => 'L']]],
            ],
        ]);
});

it('хязгааргүй нээлттэй дүн дээр хоосон талбаруудыг оруулахгүй', function () {
    $payload = (new CheckoutBuilder)->addPriceData(1000, 'Хандив')->openAmount()->toArray();

    expect($payload['open_amount'])->toBeTrue()
        ->and($payload)->not->toHaveKeys(['min_amount', 'max_amount', 'preset_amounts', 'custom_fields']);
});

it('checkout лавлахад нээлттэй дүн ба нэмэлт талбарын хариултыг уншина', function () {
    Http::fake(['byl.mn/*' => Http::response(bylResponse(CheckoutFactory::make([
        'id' => 13338,
        'open_amount' => true,
        'min_amount' => '1000.00',
        'max_amount' => null,
        'preset_amounts' => [5000, '10000.00'],
        'custom_fields' => [
            ['key' => 'donor_name', 'label' => 'Таны нэр', 'type' => 'text', 'optional' => false, 'value' => 'Болд'],
            ['key' => 'note', 'label' => 'Тэмдэглэл', 'type' => 'text', 'optional' => true, 'value' => null],
        ],
    ])))]);

    $checkout = Byl::checkouts()->find(13338);

    expect($checkout->openAmount)->toBeTrue()
        ->and($checkout->minAmount)->toBe(1000.0)
        ->and($checkout->maxAmount)->toBeNull()
        ->and($checkout->presetAmounts)->toBe([5000.0, 10000.0])
        ->and($checkout->customFields)->toHaveCount(2)
        ->and($checkout->customFieldValue('donor_name'))->toBe('Болд')
        ->and($checkout->customFieldValue('note'))->toBeNull()
        ->and($checkout->customFieldValue('missing'))->toBeNull();
});

it('шинэ талбаргүй хуучин checkout хариу дээр анхдагч утгатай', function () {
    Http::fake(['byl.mn/*' => Http::response(bylResponse(['id' => 1]))]);

    $checkout = Byl::checkouts()->find(1);

    expect($checkout->openAmount)->toBeFalse()
        ->and($checkout->minAmount)->toBeNull()
        ->and($checkout->presetAmounts)->toBe([])
        ->and($checkout->customFields)->toBe([]);
});

it('with() эсвэл options-оор дамжуулсан custom_fields-ийг дарж бичихгүй', function () {
    $fields = [['key' => 'note', 'label' => 'Тэмдэглэл', 'type' => 'text']];

    $payload = (new CheckoutBuilder)->addPriceData(1000, 'Хандив')->with('custom_fields', $fields)->toArray();

    expect($payload['custom_fields'])->toBe($fields);
});

it('renewCheckout-ийн options-оор дамжуулсан custom_fields хүрнэ', function () {
    $user = $this->createUser(['byl_customer_id' => 12]);
    $subscription = $user->bylSubscriptions()->create([
        'byl_id' => 4, 'byl_customer_id' => 12, 'price_id' => 3, 'lookup_key' => 'starter_monthly', 'status' => 'active',
    ]);
    $fields = [['key' => 'note', 'label' => 'Тэмдэглэл', 'type' => 'text']];

    $fake = Byl::fake();

    $subscription->renewCheckout(options: ['custom_fields' => $fields]);

    $fake->assertCheckoutCreated(fn (array $payload) => ($payload['custom_fields'] ?? null) === $fields);
});
