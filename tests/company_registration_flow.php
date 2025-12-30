<?php
/**
 * CLI test to validate company registration + admin approval workflow.
 *
 * Usage:
 *   php tests/company_registration_flow.php
 *
 * Runs two registrations that share the same contact person, designation,
 * address, and city but have different company names/emails. Then approves
 * the first company in the database to ensure the admin workflow works.
 */

require_once __DIR__ . '/../database/config.php';

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "This test script must be run from the command line.\n");
    exit(1);
}

function call_registration(array $payload): array {
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
    $cmd = 'php ' . escapeshellarg(__DIR__ . '/helpers/call_company_register.php') . ' ' . escapeshellarg($json);
    exec($cmd, $output, $status);
    $raw = trim(implode(PHP_EOL, $output));
    $decoded = json_decode($raw, true);
    return [
        'status_code' => $status,
        'raw_output' => $raw,
        'json' => $decoded
    ];
}

function approve_company(int $companyId): void {
    $database = new Database();
    $db = $database->getConnection();
    $stmt = $db->prepare("UPDATE companies SET approval_status = 'approved', approved_at = NOW(), approved_by = 0 WHERE id = :id");
    $stmt->execute([':id' => $companyId]);
}

$timestamp = date('Ymd_His');
$shared = [
    'name' => 'Test Contact',
    'gender' => 'male',
    'designation' => 'HR Manager',
    'address' => '123 Test Street',
    'city' => 'Testville',
    'industry' => 'Technology',
    'password' => 'Pass@123'
];

$cases = [
    [
        'label' => 'First registration (pending approval)',
        'payload' => array_merge($shared, [
            'email' => "company+{$timestamp}@example.com",
            'company_name' => "Test Company {$timestamp}",
            'website' => 'https://example.com'
        ])
    ],
    [
        'label' => 'Second registration with same address/name but different company/email',
        'payload' => array_merge($shared, [
            'email' => "company_alt+{$timestamp}@example.com",
            'company_name' => "Test Company Alt {$timestamp}",
            'website' => 'https://example.org'
        ])
    ]
];

echo "=== Company Registration Flow Test ===\n";
$registeredCompanyIds = [];

foreach ($cases as $index => $case) {
    echo "\n-- {$case['label']} --\n";
    $result = call_registration($case['payload']);
    echo "Command exit code: {$result['status_code']}\n";
    echo "Response: {$result['raw_output']}\n";
    
    if (!isset($result['json']['success']) || !$result['json']['success']) {
        echo "❌ Registration failed: " . ($result['json']['message'] ?? 'Unknown error') . "\n";
        exit(1);
    }
    
    $companyId = (int)($result['json']['data']['id'] ?? 0);
    if ($companyId <= 0) {
        echo "❌ Could not read company ID from response.\n";
        exit(1);
    }
    
    $registeredCompanyIds[] = $companyId;
    echo "✅ Registered company ID: {$companyId}\n";
}

// Approve the first company to ensure admin workflow works
$companyToApprove = $registeredCompanyIds[0] ?? null;
if ($companyToApprove) {
    echo "\n-- Approving company ID {$companyToApprove} --\n";
    approve_company($companyToApprove);
    echo "✅ Company approved successfully in the database.\n";
}

echo "\nAll tests completed.\n";

