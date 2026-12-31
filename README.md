# Payment Processing System (BE06)

Object-oriented PHP payment processing app using PSR-4 autoloading, interfaces, abstract classes, traits, polymorphism and custom exceptions.

## Requirements

- PHP 8.2 or higher
- Composer

## Setup

1. Generate autoload files:

```bash
composer dump-autoload
```

2. Create `.env` from `.env.example` and adjust `APP_ENV` / `APP_CURRENCY` if needed:

```bash
copy .env.example .env
```

3. Run with PHP built-in server or XAMPP:

```bash
php -S localhost:8000
```

## Overview

- `PaymentInterface`: defines `processPayment()` and `getMethodName()`.
- `AbstractPayment` + `AmountValidationTrait`: shared amount validation, fee hooks, and receipt formatting.
- Payment methods: `CashPayment`, `CreditCardPayment`, `BankTransferPayment`, and `WalletPayment`.
- `PaymentService`: accepts any `PaymentInterface` and handles `try / catch / finally` flow.
- `PaymentFactory`: resolves methods and supports `PaymentFactory::register()` to add new methods without modifying `PaymentService`.
- Custom exceptions: `InvalidPaymentAmountException`, `UnsupportedPaymentMethodException`, `FailedPaymentException`.