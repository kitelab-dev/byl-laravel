<?php

namespace Byl\Laravel\Events;

use Byl\Laravel\Data\Subscription;
use Byl\Laravel\Webhooks\WebhookEvent;

/**
 * `subscription.winback_due` — цуцлагдсан захиалгын эрх дууссанаас хойш
 * бүтээгдэхүүнд тохируулсан хоног өнгөрсөн: харилцагчийг буцаан урих үе.
 * Byl имэйл илгээсэн эсэхээс үл хамааран ирнэ.
 */
class SubscriptionWinbackDue
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly WebhookEvent $event,
    ) {}
}
