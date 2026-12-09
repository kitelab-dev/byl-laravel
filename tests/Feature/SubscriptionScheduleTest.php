<?php

use Byl\Laravel\Enums\SubscriptionStatus;
use Byl\Laravel\Exceptions\ValidationException;
use Byl\Laravel\Facades\Byl;
use Byl\Laravel\Testing\SubscriptionFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

it('lookup key-ээр мөчлөгийн төгсгөлд шилжихээр товлоно', function () {
    Http::fake([
        'byl.mn/api/v1/projects/1/subscriptions/4/schedule' => Http::response(bylResponse(
            SubscriptionFactory::withScheduledPrice(['id' => 9, 'lookup_key' => 'basic_monthly', 'unit_amount' => '20000.00'])
        )),
    ]);

    $subscription = Byl::subscriptions()->schedule(4, 'basic_monthly');

    expect($subscription->hasScheduledPrice())->toBeTrue()
        ->and($subscription->scheduledPrice->price->id)->toBe(9)
        ->and($subscription->scheduledPrice->price->lookupKey)->toBe('basic_monthly')
        ->and($subscription->scheduledPrice->price->unitAmount)->toBe(20000.0)
        ->and($subscription->scheduledPrice->price->product?->name)->toBe('Starter багц')
        ->and($subscription->scheduledPrice->startsAt?->equalTo($subscription->currentPeriodEnd))->toBeTrue()
        ->and($subscription->scheduledPrice->paid)->toBeFalse();

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->data() === ['price' => 'basic_monthly']);
});

it('үнийн ID-гээр товлоно', function () {
    Http::fake(['byl.mn/*' => Http::response(bylResponse(SubscriptionFactory::withScheduledPrice()))]);

    Byl::subscriptions()->schedule(4, '9');

    Http::assertSent(fn (Request $request) => $request->data() === ['price_id' => 9]);
});

it('товлолтыг цуцална', function () {
    Http::fake([
        'byl.mn/api/v1/projects/1/subscriptions/4/schedule' => Http::response(bylResponse(SubscriptionFactory::make())),
    ]);

    $subscription = Byl::subscriptions()->cancelSchedule(4);

    expect($subscription->scheduledPrice)->toBeNull()
        ->and($subscription->hasScheduledPrice())->toBeFalse();

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE');
});

it('товлох боломжгүй үед ValidationException шиднэ', function () {
    Http::fake([
        'byl.mn/*' => Http::response([
            'message' => 'Туршилтын хугацаанд багцыг дараагийн мөчлөгөөр товлох боломжгүй.',
            'errors' => ['price_id' => ['Туршилтын хугацаанд багцыг дараагийн мөчлөгөөр товлох боломжгүй.']],
        ], 422),
    ]);

    Byl::subscriptions()->schedule(4, 'basic_monthly');
})->throws(ValidationException::class);

it('Byl-ийн entitled утгыг төлөвөөс илүүд үзнэ', function () {
    // Grace хоног дууссан ч scheduler төлөвийг шилжүүлээгүй — Byl эрхгүй гэж тооцно.
    Http::fake(['byl.mn/*' => Http::response(bylResponse(SubscriptionFactory::make([
        'status' => 'past_due',
        'entitled' => false,
        'current_period_end' => Carbon::now()->subDays(4)->toJSON(),
        'grace_ends_at' => Carbon::now()->subDay()->toJSON(),
    ])))]);

    $subscription = Byl::subscriptions()->find(4);

    expect($subscription->status)->toBe(SubscriptionStatus::PastDue)
        ->and($subscription->entitled)->toBeFalse()
        ->and($subscription->isEntitled())->toBeFalse()
        ->and($subscription->inGracePeriod())->toBeFalse();
});

it('grace хугацаанд байгааг тодорхойлно', function () {
    Http::fake(['byl.mn/*' => Http::response(bylResponse(SubscriptionFactory::make([
        'status' => 'past_due',
        'current_period_end' => Carbon::now()->subDay()->toJSON(),
        'grace_ends_at' => Carbon::now()->addDays(2)->toJSON(),
    ])))]);

    $subscription = Byl::subscriptions()->find(4);

    expect($subscription->inGracePeriod())->toBeTrue()
        ->and($subscription->isEntitled())->toBeTrue()
        ->and($subscription->graceEndsAt?->isFuture())->toBeTrue();
});

it('entitled ирээгүй хуучин хариу дээр төлөвөөр тооцно', function () {
    $payload = SubscriptionFactory::make(['status' => 'past_due']);
    unset($payload['entitled'], $payload['scheduled_price'], $payload['grace_ends_at']);

    Http::fake(['byl.mn/*' => Http::response(bylResponse($payload))]);

    $subscription = Byl::subscriptions()->find(4);

    expect($subscription->entitled)->toBeNull()
        ->and($subscription->isEntitled())->toBeTrue()
        ->and($subscription->scheduledPrice)->toBeNull()
        ->and($subscription->graceEndsAt)->toBeNull();
});

it('billable захиалгын мөчлөгийн төгсгөлд солихыг товлож, цуцална', function () {
    $user = $this->createUser(['byl_customer_id' => 12]);

    $subscription = $user->bylSubscriptions()->create([
        'byl_id' => 4,
        'byl_customer_id' => 12,
        'product_id' => 7,
        'price_id' => 3,
        'lookup_key' => 'starter_monthly',
        'status' => SubscriptionStatus::Active->value,
        'current_period_start' => Carbon::now()->subDay(),
        'current_period_end' => Carbon::now()->addMonth(),
    ]);

    $fake = Byl::fake();

    expect($subscription->swapAtPeriodEnd('basic_monthly')->lookup_key)->toBe('starter_monthly');

    $fake->assertPriceScheduled(4, 'basic_monthly');

    $subscription->cancelScheduledSwap();

    $fake->assertScheduleCanceled(4);
});
