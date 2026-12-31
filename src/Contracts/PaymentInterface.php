<?php

namespace App\Contracts;

interface PaymentInterface
{
    public function processPayment(float $amount): array;

    public function getMethodName(): string;
}