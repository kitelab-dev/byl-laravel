<?php

use Byl\Laravel\Data\Price;
use Byl\Laravel\Data\Product;
use Byl\Laravel\Data\Subscription;
use Byl\Laravel\Testing\SubscriptionFactory;

it('үнэ ба бүтээгдэхүүний metadata-г уншина', function () {
    $subscription = Subscription::fromArray(SubscriptionFactory::make([
        'price' => [
            'id' => 3,
            'lookup_key' => 'starter_monthly',
            'metadata' => ['seats' => '5', 'tier' => 'starter'],
            'product' => ['id' => 7, 'name' => 'Starter', 'metadata' => ['plan_group' => 'core']],
        ],
    ]));

    expect($subscription->price?->metadata)->toBe(['seats' => '5', 'tier' => 'starter'])
        ->and($subscription->price?->product?->metadata)->toBe(['plan_group' => 'core']);
});

it('metadata байхгүй эсвэл буруу хэлбэртэй бол хоосон массив', function () {
    expect(Price::fromArray(['id' => 1])->metadata)->toBe([])
        ->and(Product::fromArray(['id' => 1, 'metadata' => 'oops'])->metadata)->toBe([])
        ->and(Product::fromArray(['id' => 1, 'metadata' => ['a' => 1, 'b' => ['nested']]])->metadata)->toBe(['a' => '1']);
});

it('товлосон үнэ хоосон объект бол null', function () {
    expect(Subscription::fromArray(['id' => 1, 'scheduled_price' => []])->scheduledPrice)->toBeNull();
});

it('constructor-ийн байрлалт аргументууд хуучин хэвээр ажиллана', function () {
    // v0.1.x дээр шууд `new` хийсэн код эвдрэхгүй — шинэ талбарууд `$raw`-ын дараа, анхдагчтай.
    $product = new Product(1, 'Starter', null, ['id' => 1]);

    expect($product->metadata)->toBe([])
        ->and($product->raw('id'))->toBe(1);
});
