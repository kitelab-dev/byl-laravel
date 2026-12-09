<?php

namespace Byl\Laravel\Endpoints;

use Byl\Laravel\Data\DeletedInvoice;
use Byl\Laravel\Data\Invoice;
use Byl\Laravel\Exceptions\NotFoundException;

/**
 * Нэхэмжлэх — https://byl.mn/docs/api/invoices
 */
class Invoices extends Endpoint
{
    /**
     * Шинэ нэхэмжлэх үүсгэнэ.
     *
     * Дэмждэг талбарууд: `amount` (заавал), `description`, `auto_advance`,
     * `due_date`, `customer_id`, `client_reference_id` (өөрийн системийн
     * захиалгын дугаар, 48 тэмдэгт хүртэл).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Invoice
    {
        return Invoice::fromArray(
            $this->client->data($this->client->post('invoices', $attributes))
        );
    }

    /**
     * Дүн, тайлбараар шууд нэхэмжлэх үүсгэх хураангуй хэлбэр.
     */
    public function createFor(float|int $amount, ?string $description = null, bool $autoAdvance = true): Invoice
    {
        return $this->create(array_filter([
            'amount' => $amount,
            'description' => $description,
            'auto_advance' => $autoAdvance,
        ], fn ($value) => $value !== null));
    }

    public function find(int|string $id): Invoice
    {
        return Invoice::fromArray(
            $this->client->data($this->client->get("invoices/{$id}"))
        );
    }

    /**
     * Өөрийн системийн захиалгын дугаараар (`client_reference_id`) лавлана.
     * Нэг дугаараар хэд хэдэн нэхэмжлэх үүссэн бол хамгийн сүүлийнх нь ирнэ.
     *
     * @throws NotFoundException олдоогүй бол
     */
    public function findByClientReferenceId(string $clientReferenceId): Invoice
    {
        return Invoice::fromArray($this->client->data(
            $this->client->get('invoices/by-client-reference-id/'.rawurlencode($clientReferenceId))
        ));
    }

    /**
     * Захиалгын дугаараар лавлаж, олдоогүй бол `null` буцаана.
     */
    public function findByClientReferenceIdOrNull(string $clientReferenceId): ?Invoice
    {
        try {
            return $this->findByClientReferenceId($clientReferenceId);
        } catch (NotFoundException) {
            return null;
        }
    }

    /**
     * Төлөгдөөгүй нэхэмжлэхийг хүчингүй болгоно — дараа нь төлбөр хүлээж авахгүй.
     */
    public function void(int|string $id): Invoice
    {
        return Invoice::fromArray(
            $this->client->data($this->client->post("invoices/{$id}/void"))
        );
    }

    public function delete(int|string $id): DeletedInvoice
    {
        return DeletedInvoice::fromArray(
            $this->client->data($this->client->delete("invoices/{$id}"))
        );
    }
}
