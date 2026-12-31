<?php

namespace App\Payments;

use App\Abstracts\AbstractPayment;
use App\Exceptions\FailedPaymentException;

// Added to show a new payment method works without modifying PaymentService
class WalletPayment extends AbstractPayment
{
    private const MAX_WALLET_LIMIT = 10000.0;

    public function getMethodName(): string
    {
        return 'Digital Wallet';
    }

    protected function calculateFee(float $amount): float
    {
        return $amount * 0.01;
    }

    protected function executePayment(float $amount): array
    {
        if ($amount > self::MAX_WALLET_LIMIT) {
            throw new FailedPaymentException('Digital wallet payment failed: transaction limit is 10,000.');
        }

        $fee = $this->calculateFee($amount);
        $txId = $this->generateTransactionId('WLT');

        return $this->formatReceipt($amount, $fee, $txId, 'Processed through digital wallet.');
    }
}