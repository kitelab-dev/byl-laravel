<?php

namespace Byl\Laravel\Data;

use Illuminate\Support\Arr;

/**
 * `POST payments`-ийн хариу: үүссэн төлбөр, Golomt (карт)-ийн төлбөрийн
 * хуудасны `redirect_url`, QPay-ийн QR зэрэг `gateway_response`.
 */
final class CreatedPayment extends Data
{
    /**
     * @param  array<string, mixed>  $gatewayResponse
     * @param  array<string, mixed>  $raw  Хариуны бүтэн бие (`data`, `redirect_url`, `gateway_response`).
     */
    public function __construct(
        public readonly Payment $payment,
        public readonly ?string $redirectUrl,
        public readonly array $gatewayResponse,
        array $raw = [],
    ) {
        parent::__construct($raw);
    }

    /**
     * @param  array<string, mixed>  $response
     */
    public static function fromResponse(array $response): self
    {
        $payment = Arr::get($response, 'data');
        $gatewayResponse = Arr::get($response, 'gateway_response');

        return new self(
            payment: Payment::fromArray(is_array($payment) ? $payment : []),
            redirectUrl: Arr::get($response, 'redirect_url'),
            gatewayResponse: is_array($gatewayResponse) ? $gatewayResponse : [],
            raw: $response,
        );
    }

    /**
     * QPay-ийн QR кодын текст.
     */
    public function qrText(): ?string
    {
        return Arr::get($this->gatewayResponse, 'qr_text');
    }

    /**
     * QPay-ийн QR зураг (base64 PNG).
     */
    public function qrImage(): ?string
    {
        return Arr::get($this->gatewayResponse, 'qr_image');
    }

    /**
     * Банкны апп-уудын deeplink-үүд (`name`, `description`, `logo`, `link`).
     *
     * @return array<int, array<string, mixed>>
     */
    public function deeplinks(): array
    {
        $urls = Arr::get($this->gatewayResponse, 'urls', []);

        return is_array($urls) ? array_values(array_filter($urls, 'is_array')) : [];
    }
}
