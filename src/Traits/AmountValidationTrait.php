<?php

namespace App\Traits;

use App\Exceptions\InvalidPaymentAmountException;

trait AmountValidationTrait
{
    protected function validateAmount(float $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidPaymentAmountException('Payment amount must be greater than zero.');
        }

        if ($amount > 100000) {
            throw new InvalidPaymentAmountException('Payment amount cannot exceed 100,000.');
        }
    }
}