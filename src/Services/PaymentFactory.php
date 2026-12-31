<?php

namespace App\Services;

use App\Contracts\PaymentInterface;
use App\Exceptions\UnsupportedPaymentMethodException;
use App\Payments\BankTransferPayment;
use App\Payments\CashPayment;
use App\Payments\CreditCardPayment;
use App\Payments\WalletPayment;

class PaymentFactory
{
    // Stores registered payment methods with their label and factory callback
    private static array $registry = [];
    private static bool $defaultsLoaded = false;

    public static function register(string $method, string $label, callable $resolver): void
    {
        self::bootDefaults();
        $key = strtolower(trim($method));
        self::$registry[$key] = [
            'label' => $label,
            'resolver' => $resolver,
        ];
    }

    public static function create(string $method, string $detail = ''): PaymentInterface
    {
        self::bootDefaults();
        $key = strtolower(trim($method));

        if (!isset(self::$registry[$key])) {
            throw new UnsupportedPaymentMethodException("Unsupported payment method: {$method}");
        }

        return (self::$registry[$key]['resolver'])($detail);
    }

    public static function availableMethods(): array
    {
        self::bootDefaults();

        $methods = [];
        foreach (self::$registry as $key => $entry) {
            $methods[$key] = $entry['label'];
        }

        return $methods;
    }

    private static function bootDefaults(): void
    {
        if (self::$defaultsLoaded) {
            return;
        }

        self::$defaultsLoaded = true;

        self::$registry = [
            'cash' => [
                'label' => 'Cash Payment',
                'resolver' => fn (string $detail): PaymentInterface => new CashPayment(),
            ],
            'credit_card' => [
                'label' => 'Credit Card',
                'resolver' => fn (string $detail): PaymentInterface => new CreditCardPayment($detail !== '' ? $detail : '4242'),
            ],
            'bank_transfer' => [
                'label' => 'Bank Transfer',
                'resolver' => fn (string $detail): PaymentInterface => new BankTransferPayment($detail !== '' ? $detail : '12345678'),
            ],
            'wallet' => [
                'label' => 'Digital Wallet',
                'resolver' => fn (string $detail): PaymentInterface => new WalletPayment(),
            ],
        ];
    }
}