<?php

namespace App\Payments;

use App\Abstracts\AbstractPayment;
use App\Exceptions\FailedPaymentException;

class BankTransferPayment extends AbstractPayment
{
    private const MIN_TRANSFER_AMOUNT = 10.0;
    private string $accountRef;

    public function __construct(string $accountRef = '12345678', ?string $currency = null)
    {
        parent::__construct($currency);
        $this->accountRef = $accountRef;
    }

    public function getMethodName(): string
    {
        return 'Bank Transfer';
    }

    protected function calculateFee(float $amount): float
    {
        return 2.0;
    }

    protected function executePayment(float $amount): array
    {
        if (!preg_match('/^\d{8,16}$/', $this->accountRef) || preg_match('/^0+$/', $this->accountRef)) {
            throw new FailedPaymentException('Bank transfer failed: account number must be 8 to 16 digits and cannot be all zeros.');
        }

        if ($amount < self::MIN_TRANSFER_AMOUNT) {
            throw new FailedPaymentException('Bank transfer failed: minimum transfer amount is 10.');
        }

        $fee = $this->calculateFee($amount);
        $txId = $this->generateTransactionId('BNK');

        return $this->formatReceipt($amount, $fee, $txId, "Transferred using reference {$this->accountRef}.");
    }
}