<?php
/**
 * Helper wrapper to run the company registration endpoint from CLI tests.
 * Usage: php tests/helpers/call_company_register.php '{"json":"payload"}'
 */
if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "This helper must be executed via CLI.\n");
    exit(1);
}

if ($argc < 2) {
    fwrite(STDERR, "Usage: php tests/helpers/call_company_register.php '{\"json\":\"payload\"}'\n");
    exit(1);
}

$jsonPayload = $argv[1];
$GLOBALS['__COMPANY_REG_TEST_RAW_INPUT'] = $jsonPayload;
$_SERVER['REQUEST_METHOD'] = 'POST';

require __DIR__ . '/../../company/backend/register.php';

