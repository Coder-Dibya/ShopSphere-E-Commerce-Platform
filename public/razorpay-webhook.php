
<?php
require_once __DIR__ . '/../app/bootstrap.php';

// Webhooks are server-to-server requests.
// Do not use require_login() or CSRF verification here.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// Read the exact raw request body.
$payload = file_get_contents('php://input');

$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
$webhookSecret = envv('RAZORPAY_WEBHOOK_SECRET');

if (!$webhookSecret || !$signature || $payload === false) {
    http_response_code(400);
    exit('Missing webhook configuration');
}

// Verify Razorpay webhook signature.
$expectedSignature = hash_hmac(
    'sha256',
    $payload,
    $webhookSecret
);

if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(400);
    exit('Invalid webhook signature');
}

$data = json_decode($payload, true);

if (!is_array($data)) {
    http_response_code(400);
    exit('Invalid JSON');
}

$event = $data['event'] ?? '';
$payment = $data['payload']['payment']['entity'] ?? null;

if (!is_array($payment)) {
    // Validly signed but irrelevant event.
    http_response_code(200);
    exit('Ignored');
}

$providerOrderId = $payment['order_id'] ?? '';
$paymentId = $payment['id'] ?? '';
$paymentAmount = $payment['amount'] ?? null;
$paymentCurrency = $payment['currency'] ?? '';

if (!$providerOrderId || !$paymentId) {
    http_response_code(400);
    exit('Missing payment details');
}

try {
    $pdo = db();
    $pdo->beginTransaction();

    // Lock the corresponding payment and order records.
    $stmt = $pdo->prepare("
        SELECT p.*, o.status AS order_status,
               o.payment_status AS order_payment_status,
               o.total
        FROM payments p
        JOIN orders o ON o.id = p.order_id
        WHERE p.provider_order_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$providerOrderId]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        $pdo->rollBack();
        http_response_code(200);
        exit('Unknown order ignored');
    }

    // Check the amount and currency before changing payment status.
    $expectedAmount = (int) round((float)$record['amount'] * 100);

    if (
        $paymentAmount === null ||
        (int)$paymentAmount !== $expectedAmount ||
        $paymentCurrency !== $record['currency']
    ) {
        $pdo->rollBack();
        http_response_code(400);
        exit('Amount or currency mismatch');
    }

    if ($event === 'payment.captured' || $event === 'order.paid') {

        // Only payment.captured has a payment entity with a captured state.
        // order.paid should be handled using its order entity instead.
        if ($event === 'order.paid') {
            $pdo->rollBack();
            http_response_code(200);
            exit('Order event ignored; awaiting payment event');
        }

        if (($payment['status'] ?? '') !== 'captured') {
            $pdo->rollBack();
            http_response_code(400);
            exit('Payment is not captured');
        }

        if (
            $record['status'] === 'paid' &&
            $record['provider_payment_id'] !== $paymentId
        ) {
            $pdo->rollBack();
            http_response_code(409);
            exit('Conflicting payment');
        }

        $stmt = $pdo->prepare("
            UPDATE payments
            SET provider_payment_id = ?, status = 'paid'
            WHERE id = ?
        ");
        $stmt->execute([$paymentId, $record['id']]);

        $stmt = $pdo->prepare("
            UPDATE orders
            SET status = 'paid', payment_status = 'paid'
            WHERE id = ?
        ");
        $stmt->execute([$record['order_id']]);

    } elseif ($event === 'payment.failed') {

        // Do not downgrade an already-paid order.
        if ($record['status'] !== 'paid') {
            $stmt = $pdo->prepare("
                UPDATE payments
                SET provider_payment_id = ?, status = 'failed'
                WHERE id = ?
            ");
            $stmt->execute([$paymentId, $record['id']]);

            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = 'failed', payment_status = 'failed'
                WHERE id = ? AND status = 'pending'
            ");
            $stmt->execute([$record['order_id']]);
        }

    } else {
        $pdo->rollBack();
        http_response_code(200);
        exit('Event ignored');
    }

    $pdo->commit();

    http_response_code(200);
    echo 'Webhook processed successfully';

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Razorpay webhook error: ' . $e->getMessage());

    http_response_code(500);
    echo 'Webhook processing failed';
}
