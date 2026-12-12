<?php
/**
 * Pure-CLI contract tests for the platform Owner recovery WhatsApp Bridge.
 */

if (!defined('BASEPATH')) define('BASEPATH', __DIR__ . '/../system/');
require_once __DIR__ . '/../application/libraries/WhatsappGateway.php';

$failures = 0;
$assertions = 0;
function checkOwnerRecoveryBridge(string $name, bool $condition): void
{
    global $failures, $assertions;
    $assertions++;
    echo ($condition ? '  [PASS] ' : '  [FAIL] ') . $name . "\n";
    if (!$condition) $failures++;
}

class TestOwnerRecoveryGateway extends WhatsappGateway
{
    public array $requests = [];
    private array $responses;

    public function __construct(array $responses)
    {
        $this->responses = $responses;
    }

    protected function ownerRecoveryBridgeRequest(string $method, string $endpoint, array $payload = []): array
    {
        $this->requests[] = ['method' => $method, 'endpoint' => $endpoint, 'payload' => $payload];
        return array_shift($this->responses) ?? ['http_status' => 503, 'data' => []];
    }

    public static function parseEnvSecret(string $contents): string
    {
        return parent::extractBridgeSecretFromEnv($contents);
    }
}

echo "=== test_owner_recovery_bridge.php ===\n";
$gateway = new TestOwnerRecoveryGateway([[
    'http_status' => 200,
    'data' => ['ok' => true, 'state' => 'qr_ready', 'qr' => 'pairing-payload', 'user' => ['id' => 'private']],
]]);
$status = $gateway->ownerRecoveryBridgeStatus();
checkOwnerRecoveryBridge('status exposes only state and QR payload', $status === ['state' => 'qr_ready', 'qr' => 'pairing-payload']);
checkOwnerRecoveryBridge('status targets the dedicated Owner session', str_contains($gateway->requests[0]['endpoint'], 'tenant=nos_owner_recovery'));

$gateway = new TestOwnerRecoveryGateway([['http_status' => 200, 'data' => ['ok' => true]]]);
$gateway->startOwnerRecoveryBridge();
checkOwnerRecoveryBridge('connect uses the fixed Owner recovery session', ($gateway->requests[0]['payload']['tenant'] ?? '') === 'nos_owner_recovery');

$gateway = new TestOwnerRecoveryGateway([['http_status' => 200, 'data' => ['ok' => true]]]);
$gateway->sendOwnerRecoveryOtp('6281234567890', 'OTP message');
checkOwnerRecoveryBridge('OTP delivery uses the validated registered destination', ($gateway->requests[0]['payload']['to'] ?? '') === '6281234567890');
checkOwnerRecoveryBridge('OTP delivery uses the fixed Owner recovery session', ($gateway->requests[0]['payload']['tenant'] ?? '') === 'nos_owner_recovery');

$gateway = new TestOwnerRecoveryGateway([]);
$invalidPhoneRejected = false;
try {
    $gateway->sendOwnerRecoveryOtp('081234567890', 'OTP message');
} catch (RuntimeException $error) {
    $invalidPhoneRejected = true;
}
checkOwnerRecoveryBridge('invalid destination is rejected before Bridge request', $invalidPhoneRejected && count($gateway->requests) === 0);

$secret = TestOwnerRecoveryGateway::parseEnvSecret("OTHER=value\nNOS_WA_BRIDGE_SECRET='secret-value-long-enough'\n");
checkOwnerRecoveryBridge('dotenv secret parser handles quoted values', $secret === 'secret-value-long-enough');

$invalidStatusRejected = false;
try {
    (new TestOwnerRecoveryGateway([['http_status' => 200, 'data' => ['ok' => true, 'state' => 'unknown']]]))->ownerRecoveryBridgeStatus();
} catch (RuntimeException $error) {
    $invalidStatusRejected = true;
}
checkOwnerRecoveryBridge('unknown Bridge status is rejected', $invalidStatusRejected);

$invalidQrRejected = false;
try {
    (new TestOwnerRecoveryGateway([['http_status' => 200, 'data' => ['ok' => true, 'state' => 'qr_ready', 'qr' => '']]]))->ownerRecoveryBridgeStatus();
} catch (RuntimeException $error) {
    $invalidQrRejected = true;
}
checkOwnerRecoveryBridge('empty QR payload is rejected', $invalidQrRejected);

echo $failures === 0 ? "PASS: {$assertions} assertions\n" : "FAIL: {$failures} of {$assertions} assertions\n";
exit($failures === 0 ? 0 : 1);
