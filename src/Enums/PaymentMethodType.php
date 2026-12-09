<?php

namespace Byl\Laravel\Enums;

/**
 * Төлбөр үүсгэхэд сонгох төлбөрийн хэрэгсэл.
 */
enum PaymentMethodType: string
{
    case Qpay = 'qpay';
    case Golomt = 'golomt';
    case Pocket = 'pocket';
    case BankTransfer = 'bank_transfer';
}
