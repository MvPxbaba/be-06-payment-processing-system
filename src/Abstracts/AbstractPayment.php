<?php

namespace App\Abstracts;

use App\Config\EnvLoader;
use App\Contracts\PaymentInterface;
use App\Traits\AmountValidationTrait;

abstract class AbstractPayment implements PaymentInterface
{
    use AmountValidationTrait;

    protected string $currency;

    public function __construct(?string $currency = null)
    {
        $this->currency = $currency ?? (EnvLoader::get('APP_CURRENCY', 'USD') ?? 'USD');
    }

    public function processPayment(float $amount): array
    {
        // Validate amount across all payment methods before executing
        $this->validateAmount($amount);

        return $this->executePayment($amount);
    }

    // Subclasses can override this when a method charges a fee
    protected function calculateFee(float $amount): float
    {
        return 0.0;
    }

    protected function generateTransactionId(string $prefix): string
    {
        return strtoupper($prefix) . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    }

    protected function formatReceipt(float $amount, float $fee, string $transactionId, string $note = ''): array
    {
        return [
            'status' => 'success',
            'method' => $this->getMethodName(),
            'transaction_id' => $transactionId,
            'amount' => round($amount, 2),
            'fee' => round($fee, 2),
            'total' => round($amount + $fee, 2),
            'currency' => $this->currency,
            'note' => $note,
        ];
    }

    abstract protected function executePayment(float $amount): array;
}