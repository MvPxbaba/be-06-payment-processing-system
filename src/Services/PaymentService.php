<?php

namespace App\Services;

use App\Contracts\PaymentInterface;
use App\Exceptions\FailedPaymentException;
use App\Exceptions\InvalidPaymentAmountException;

class PaymentService
{
    private PaymentInterface $paymentMethod;
    private string $lastAuditStatus = '';

    public function __construct(PaymentInterface $paymentMethod)
    {
        $this->paymentMethod = $paymentMethod;
    }

    public function setPaymentMethod(PaymentInterface $paymentMethod): void
    {
        $this->paymentMethod = $paymentMethod;
    }

    public function handlePayment(float $amount): array
    {
        $this->lastAuditStatus = 'started';

        try {
            $result = $this->paymentMethod->processPayment($amount);
            $this->lastAuditStatus = 'completed';

            return $result;
        } catch (InvalidPaymentAmountException | FailedPaymentException $e) {
            $this->lastAuditStatus = 'failed';
            throw $e;
        } finally {
            // Runs whether the payment succeeds or throws an exception
            $this->lastAuditStatus .= ' (checked)';
        }
    }

    public function getLastAuditStatus(): string
    {
        return $this->lastAuditStatus;
    }
}