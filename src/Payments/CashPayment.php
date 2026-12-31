<?php

namespace App\Payments;

use App\Abstracts\AbstractPayment;
use App\Exceptions\FailedPaymentException;

class CashPayment extends AbstractPayment
{
    private const MAX_CASH_LIMIT = 5000.0;

    public function getMethodName(): string
    {
        return 'Cash Payment';
    }

    protected function executePayment(float $amount): array
    {
        if ($amount > self::MAX_CASH_LIMIT) {
            throw new FailedPaymentException('Cash payment failed: counter limit is 5,000.');
        }

        $fee = $this->calculateFee($amount);
        $txId = $this->generateTransactionId('CSH');

        return $this->formatReceipt($amount, $fee, $txId, 'Paid in cash at counter.');
    }
}