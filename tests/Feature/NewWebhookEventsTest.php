<?php

use Byl\Laravel\Data\Product;
use Byl\Laravel\Enums\SubscriptionStatus;
use Byl\Laravel\Enums\WebhookEventType;
use Byl\Laravel\Events\ProductStockLow;
use Byl\Laravel\Events\SubscriptionGraceEnding;
use Byl\Laravel\Events\SubscriptionWinbackDue;
use Byl\Laravel\Events\WebhookReceived;
use Byl\Laravel\Testing\FakeWebhook;
use Byl\Laravel\Webhooks\WebhookEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;

it('grace ба winback event-үүдийг хувиргана', function (WebhookEventType $type, string $class) {
    Event::fake();

    $webhook = FakeWebhook::subscription($type, [
        'id' => 4,
        'status' => $type === WebhookEventType::SubscriptionWinbackDue ? 'canceled' : 'past_due',
        'grace_ends_at' => Carbon::now()->addDay()->toJSON(),
    ]);

    $this->postJson(route('byl.webhook'), $webhook->payload(), $webhook->headers())->assertOk();

    Event::assertDispatched($class, fn ($event) => $event->subscription->id === 4
        && $event->event->is($type));
})->with([
    [WebhookEventType::SubscriptionGraceEnding, SubscriptionGraceEnding::class],
    [WebhookEventType::SubscriptionWinbackDue, SubscriptionWinbackDue::class],
]);

it('product.stock_low event-ийг бүтээгдэхүүн ба үлдэгдэлтэй хувиргана', function () {
    Event::fake();

    $webhook = FakeWebhook::productStockLow(['id' => 31, 'name' => 'Футболк', 'client_reference_id' => 'sku-31', 'stock' => -1]);

    $this->postJson(route('byl.webhook'), $webhook->payload(), $webhook->headers())->assertOk();

    Event::assertDispatched(ProductStockLow::class, function (ProductStockLow $event) {
        expect($event->product)->toBeInstanceOf(Product::class)
            ->and($event->product->id)->toBe(31)
            ->and($event->product->name)->toBe('Футболк')
            ->and($event->product->clientReferenceId)->toBe('sku-31')
            ->and($event->remainingStock)->toBe(-1);

        return true;
    });
    Event::assertDispatched(WebhookReceived::class);
});

it('product объектын resource нь Product DTO', function () {
    $event = WebhookEvent::fromArray(FakeWebhook::productStockLow()->payload());

    expect($event->type())->toBe(WebhookEventType::ProductStockLow)
        ->and($event->resource())->toBeInstanceOf(Product::class);
});

it('subscription.ebarimt_requested-ийг таньдаггүй хэвээр', function () {
    expect(WebhookEventType::tryFrom('subscription.ebarimt_requested'))->toBeNull();
});

it('grace_ending webhook нь локал захиалгыг шинэчилнэ', function () {
    $user = $this->createUser();

    $webhook = FakeWebhook::subscription(WebhookEventType::SubscriptionGraceEnding, [
        'id' => 4,
        'status' => 'past_due',
        'customer' => ['id' => 12, 'client_reference_id' => (string) $user->id, 'name' => 'Бат', 'email' => 'a@example.mn'],
    ]);

    $this->postJson(route('byl.webhook'), $webhook->payload(), $webhook->headers())->assertOk();

    expect($user->bylSubscriptions()->where('byl_id', 4)->first()?->status)->toBe(SubscriptionStatus::PastDue);
});
