<?php

namespace Byl\Laravel\Events;

use Byl\Laravel\Data\Subscription;
use Byl\Laravel\Webhooks\WebhookEvent;

/**
 * `subscription.grace_ending` — төлөгдөөгүй сунгалтын grace хоног удахгүй
 * (эрх хаагдахаас өмнөх өдөр) дуусна. Byl харилцагчид имэйл илгээсэн
 * эсэхээс үл хамааран ирнэ — өөрийн сувгаар сануулахад ашиглана.
 */
class SubscriptionGraceEnding
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly WebhookEvent $event,
    ) {}
}
