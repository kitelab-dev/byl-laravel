<?php

namespace Byl\Laravel\Data;

use Byl\Laravel\Enums\PaymentMethodType;
use Illuminate\Support\Arr;

/**
 * Нэхэмжлэхийг төлөх боломжтой төлбөрийн хэрэгсэл (`invoice.payment_methods`).
 */
final class PaymentMethod extends Data
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly ?int $id,
        public readonly ?PaymentMethodType $type,
        public readonly ?string $driver,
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
            id: Arr::get($data, 'id') !== null ? (int) Arr::get($data, 'id') : null,
            type: self::enum(PaymentMethodType::class, Arr::get($data, 'type')),
            driver: Arr::get($data, 'driver'),
            raw: $data,
        );
    }
}
