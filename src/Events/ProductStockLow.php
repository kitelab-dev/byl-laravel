<?php

namespace Byl\Laravel\Events;

use Byl\Laravel\Data\Product;
use Byl\Laravel\Webhooks\WebhookEvent;

/**
 * `product.stock_low` — борлуулалтын дараа барааны үлдэгдэл цөөрсөн
 * (5 ба түүнээс бага), дууссан эсвэл илүү борлогдсон. `$remainingStock`
 * нь тэр үеийн үлдэгдэл; илүү борлуулалт гарвал сөрөг байж болно.
 */
class ProductStockLow
{
    public function __construct(
        public readonly Product $product,
        public readonly ?int $remainingStock,
        public readonly WebhookEvent $event,
    ) {}
}
