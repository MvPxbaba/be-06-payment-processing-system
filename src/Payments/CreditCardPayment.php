<?php

namespace App\Payments;

use App\Abstracts\AbstractPayment;
use App\Exceptions\FailedPaymentException;

class CreditCardPayment extends AbstractPayment
{
    private const MAX_CARD_LIMIT = 25000.0;
    private string $cardLastFour;

    public function __construct(string $cardLastFour = '4242', ?string $currency = null)
    {
        parent::__construct($currency);
        $this->cardLastFour = $cardLastFour;
    }

    public function getMethodName(): string
    {
        return 'Credit Card';
    }

    protected function calculateFee(float $amount): float
    {
        return $amount * 0.025;
    }

    protected function executePayment(float $amount): array
    {
        if (!preg_match('/^\d{4}$/', $this->cardLastFour)) {
            throw new FailedPaymentException('Credit card payment failed: card last 4 must be exactly 4 digits.');
        }

        // Simulate a declined card when last four digits are 0000 or amount is too high
        if ($this->cardLastFour === '0000' || $amount > self::MAX_CARD_LIMIT) {
            throw new FailedPaymentException('Credit card payment failed: card declined or limit exceeded.');
        }

        $fee = $this->calculateFee($amount);
        $txId = $this->generateTransactionId('CRD');

        return $this->formatReceipt($amount, $fee, $txId, "Charged card ending in {$this->cardLastFour}.");
    }
}