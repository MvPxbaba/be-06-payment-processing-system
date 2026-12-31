<?php

session_start();

require_once __DIR__ . '/vendor/autoload.php';

use App\Config\EnvLoader;
use App\Exceptions\FailedPaymentException;
use App\Exceptions\InvalidPaymentAmountException;
use App\Exceptions\UnsupportedPaymentMethodException;
use App\Payments\BankTransferPayment;
use App\Payments\CashPayment;
use App\Payments\CreditCardPayment;
use App\Payments\WalletPayment;
use App\Services\PaymentFactory;
use App\Services\PaymentService;

EnvLoader::load(__DIR__ . '/.env');

$appEnv = EnvLoader::get('APP_ENV', 'production');
$methods = PaymentFactory::availableMethods();

$selectedMethod = 'cash';
$amountInput = '150';
$detailInput = '';
$result = null;
$errorMessage = null;
$exceptionType = null;
$auditStatus = null;
$demoResults = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedMethod = $_POST['payment-method'] ?? 'cash';
    $amountInput = $_POST['payment-amount'] ?? '150';
    $detailInput = trim($_POST['payment-detail'] ?? '');
    $action = $_POST['action'] ?? '';

    if ($action === 'process') {
        $amount = is_numeric($amountInput) ? (float) $amountInput : 0.0;

        try {
            $payment = PaymentFactory::create($selectedMethod, $detailInput);
            $service = new PaymentService($payment);
            $result = $service->handlePayment($amount);
            $auditStatus = $service->getLastAuditStatus();
        } catch (InvalidPaymentAmountException | UnsupportedPaymentMethodException | FailedPaymentException $e) {
            $errorMessage = $e->getMessage();
            $exceptionType = (new ReflectionClass($e))->getShortName();
            if (isset($service)) {
                $auditStatus = $service->getLastAuditStatus();
            }
        }
    }

    if ($action === 'demo') {
        $demoAmount = 250.0;
        $implementations = [
            new CashPayment(),
            new CreditCardPayment('4242'),
            new BankTransferPayment('12345678'),
            new WalletPayment(),
        ];

        // One service processes all implementations through PaymentInterface
        $service = new PaymentService($implementations[0]);

        foreach ($implementations as $method) {
            $service->setPaymentMethod($method);
            $demoResults[] = $service->handlePayment($demoAmount);
        }
    }

    // Redirect after POST (PRG) so page refresh does not resubmit the payment
    $_SESSION['payment_flash'] = [
        'selectedMethod' => $selectedMethod,
        'amountInput' => $amountInput,
        'detailInput' => $detailInput,
        'result' => $result,
        'errorMessage' => $errorMessage,
        'exceptionType' => $exceptionType,
        'auditStatus' => $auditStatus,
        'demoResults' => $demoResults,
    ];

    $redirectUrl = strtok($_SERVER['REQUEST_URI'], '?') ?: 'index.php';
    header('Location: ' . $redirectUrl, true, 303);
    exit;
}

if (isset($_SESSION['payment_flash'])) {
    $flash = $_SESSION['payment_flash'];
    unset($_SESSION['payment_flash']);

    $selectedMethod = $flash['selectedMethod'] ?? 'cash';
    $amountInput = $flash['amountInput'] ?? '150';
    $detailInput = $flash['detailInput'] ?? '';
    $result = $flash['result'] ?? null;
    $errorMessage = $flash['errorMessage'] ?? null;
    $exceptionType = $flash['exceptionType'] ?? null;
    $auditStatus = $flash['auditStatus'] ?? null;
    $demoResults = $flash['demoResults'] ?? [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Processing System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <main class="page-container">
        <section class="card-box">
            <header class="page-header">
                <h1 class="page-title">Payment Processing System</h1>
                <span class="env-badge">Env: <?= htmlspecialchars($appEnv ?? 'unknown') ?></span>
            </header>

            <form method="post" class="payment-form" id="payment-form">
                <div class="form-group">
                    <label for="payment-method" class="form-label">Payment Method</label>
                    <select name="payment-method" id="payment-method" class="form-control">
                        <?php foreach ($methods as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key) ?>" <?= $selectedMethod === $key ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="crypto" <?= $selectedMethod === 'crypto' ? 'selected' : '' ?>>
                            Crypto (Test Unsupported)
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="payment-amount" class="form-label">Amount</label>
                    <input
                        type="number"
                        step="0.01"
                        name="payment-amount"
                        id="payment-amount"
                        class="form-control"
                        value="<?= htmlspecialchars((string) $amountInput) ?>"
                        required
                    >
                    <span class="form-hint">Enter 0 or negative to test InvalidPaymentAmountException.</span>
                </div>

                <div class="form-group">
                    <label for="payment-detail" class="form-label">Card Last 4 / Account No (Optional)</label>
                    <input
                        type="text"
                        name="payment-detail"
                        id="payment-detail"
                        class="form-control"
                        value="<?= htmlspecialchars($detailInput) ?>"
                        placeholder="Card: 4 digits | Bank: 8-16 digits"
                    >
                </div>

                <div class="button-row">
                    <button type="submit" name="action" value="process" class="btn-primary">
                        Process Payment
                    </button>
                    <button type="submit" name="action" value="demo" class="btn-secondary">
                        Run Polymorphism Demo
                    </button>
                </div>
            </form>
        </section>

        <?php if ($result !== null): ?>
            <section class="result-box result-success" id="result-box">
                <h2 class="result-title">Payment Successful</h2>
                <ul class="result-list">
                    <li><strong>Method:</strong> <?= htmlspecialchars($result['method']) ?></li>
                    <li><strong>Transaction ID:</strong> <?= htmlspecialchars($result['transaction_id']) ?></li>
                    <li><strong>Amount:</strong> <?= htmlspecialchars($result['currency'] . ' ' . number_format($result['amount'], 2)) ?></li>
                    <li><strong>Fee:</strong> <?= htmlspecialchars($result['currency'] . ' ' . number_format($result['fee'], 2)) ?></li>
                    <li><strong>Total:</strong> <?= htmlspecialchars($result['currency'] . ' ' . number_format($result['total'], 2)) ?></li>
                    <li><strong>Note:</strong> <?= htmlspecialchars($result['note']) ?></li>
                    <?php if ($auditStatus !== null): ?>
                        <li><strong>Service Status:</strong> <?= htmlspecialchars($auditStatus) ?></li>
                    <?php endif; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php if ($errorMessage !== null): ?>
            <section class="result-box result-error" id="error-box">
                <h2 class="result-title"><?= htmlspecialchars($exceptionType ?? 'Payment Error') ?></h2>
                <ul class="result-list">
                    <li><?= htmlspecialchars($errorMessage) ?></li>
                    <?php if ($auditStatus !== null): ?>
                        <li><strong>Service Status:</strong> <?= htmlspecialchars($auditStatus) ?></li>
                    <?php endif; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php if (!empty($demoResults)): ?>
            <section class="card-box" id="polymorphism-demo">
                <h2 class="result-title">Polymorphism Demo (Same Service, Multiple Methods)</h2>
                <table class="demo-table">
                    <thead>
                        <tr>
                            <th>Method</th>
                            <th>Transaction ID</th>
                            <th>Amount</th>
                            <th>Fee</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demoResults as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['method']) ?></td>
                                <td><?= htmlspecialchars($row['transaction_id']) ?></td>
                                <td><?= htmlspecialchars($row['currency'] . ' ' . number_format($row['amount'], 2)) ?></td>
                                <td><?= htmlspecialchars($row['currency'] . ' ' . number_format($row['fee'], 2)) ?></td>
                                <td><?= htmlspecialchars($row['currency'] . ' ' . number_format($row['total'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>