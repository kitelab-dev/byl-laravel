<?php

namespace Byl\Laravel\Data;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Мөчлөгийн төгсгөлд шилжихээр товлосон үнэ (`subscription.scheduled_price`).
 * Одоогийн мөчлөг дуустал харилцагч хуучин багцаараа үргэлжилж, дараагийн
 * сунгалт (portal, имэйл, сунгах холбоос) шинэ үнээр нэхэмжлэгдэнэ.
 */
final class ScheduledPrice extends Data
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly Price $price,
        public readonly ?Carbon $startsAt,
        public readonly bool $paid,
        array $raw = [],
    ) {
        parent::__construct($raw);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            price: Price::fromArray($data),
            startsAt: self::date(Arr::get($data, 'starts_at')),
            paid: (bool) Arr::get($data, 'paid', false),
            raw: $data,
        );
    }
}
