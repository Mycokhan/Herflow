<?php
require_once __DIR__ . '/../functions.php';

$secret = 'php-test-bridge-secret-with-more-than-32-characters';
putenv('HERFLOW_AI_BRIDGE_SECRET=' . $secret);

$token = createHerflowAiToken();
$parts = is_string($token) ? explode('.', $token) : [];
if (count($parts) !== 2) {
    fwrite(STDERR, "HERFLOW AI bridge token was not created." . PHP_EOL);
    exit(1);
}

$payloadJson = base64_decode(strtr($parts[0], '-_', '+/'));
$payload = is_string($payloadJson) ? json_decode($payloadJson, true) : null;
$expectedSignature = hash_hmac('sha256', $parts[0], $secret);
if (
    !is_array($payload)
    || ($payload['aud'] ?? '') !== 'herflow-ai'
    || ($payload['scope'] ?? '') !== 'embedded-chat'
    || ($payload['exp'] ?? 0) <= time()
    || !hash_equals($expectedSignature, $parts[1])
) {
    fwrite(STDERR, "HERFLOW AI bridge token claims or signature are invalid." . PHP_EOL);
    exit(1);
}

putenv('HERFLOW_AI_BRIDGE_SECRET');
if (createHerflowAiToken() !== null) {
    fwrite(STDERR, "HERFLOW AI token creation succeeded without a configured secret." . PHP_EOL);
    exit(1);
}

echo "PHP HERFLOW AI bridge token tests passed." . PHP_EOL;
