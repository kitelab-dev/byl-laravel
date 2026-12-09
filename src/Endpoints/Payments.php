<?php

namespace Byl\Laravel\Endpoints;

use Byl\Laravel\Data\CreatedPayment;
use Byl\Laravel\Data\Payment;
use Byl\Laravel\Enums\PaymentMethodType;
use Byl\Laravel\Exceptions\ConflictException;
use Byl\Laravel\Exceptions\ValidationException;

/**
 * Төлбөр. Банкны шилжүүлэг — https://byl.mn/docs/api/bank-transfers
 */
class Payments extends Endpoint
{
    /**
     * Нэхэмжлэхийг өөрийн хуудсан дээрээ төлүүлэх төлбөр үүсгэнэ. QPay
     * дээр хариуны `qrText()` / `qrImage()` / `deeplinks()`-ийг харуулна,
     * Golomt (карт) дээр харилцагчийг `redirectUrl` руу шилжүүлнэ. Pocket-ийн
     * хариу өөрийн бүтэцтэй — `gatewayResponse`-оос уншина.
     */
    public function create(int|string $invoiceId, PaymentMethodType|string $method): CreatedPayment
    {
        return CreatedPayment::fromResponse($this->client->post('payments', [
            'invoice_id' => $invoiceId,
            'method' => $method instanceof PaymentMethodType ? $method->value : $method,
        ]));
    }

    /**
     * Банкны шилжүүлэг дансанд орсныг баталгаажуулна — checkout/нэхэмжлэх
     * төлөгдөж, ердийн webhook-ууд (`checkout.completed`, `invoice.paid`) явна.
     *
     * `$receivedAmount` нь хуулга дээр ирсэн дүн. Хүлээгдэж буй дүнгээс
     * зөрвөл `$acknowledgeMismatch` = true өгөхгүй бол Byl татгалзана.
     *
     * @throws ValidationException дүн зөрсөн эсвэл банкны шилжүүлэг биш бол
     * @throws ConflictException аль хэдийн баталгаажсан, татгалзсан эсвэл хугацаа дууссан бол
     */
    public function confirmBankTransfer(string $paymentId, float|int $receivedAmount, bool $acknowledgeMismatch = false): Payment
    {
        return Payment::fromArray($this->client->data(
            $this->client->post("payments/{$paymentId}/bank-transfer/confirm", [
                'received_amount' => $receivedAmount,
                'acknowledge_mismatch' => $acknowledgeMismatch,
            ])
        ));
    }

    /**
     * Шилжүүлэг ирээгүй тул татгалзана. `$reason` (255 тэмдэгт хүртэл)
     * харилцагчид очно.
     *
     * @throws ValidationException банкны шилжүүлэг биш бол
     * @throws ConflictException аль хэдийн баталгаажсан, татгалзсан эсвэл хугацаа дууссан бол
     */
    public function rejectBankTransfer(string $paymentId, string $reason): Payment
    {
        return Payment::fromArray($this->client->data(
            $this->client->post("payments/{$paymentId}/bank-transfer/reject", [
                'reason' => $reason,
            ])
        ));
    }
}
