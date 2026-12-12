<?php
declare(strict_types=1);

$targetPath = $argv[1] ?? '';
if ($targetPath === '') {
    fwrite(STDERR, "A store file path is required.\n");
    exit(1);
}

require_once dirname(__DIR__) . '/includes/demo-accounts.php';

$isDemo = strtolower(trim((string) getenv('APP_ENV'))) === 'demo';
$users = [];
if ($isDemo) {
    foreach (demo_login_accounts() as $index => $account) {
        $users[] = [
            'id' => sprintf('USR-%03d', $index + 1),
            'name' => $account['name'],
            'username' => $account['username'],
            'email' => $account['username'] . '@demo.invalid',
            'role' => $account['role'],
            'password_hash' => password_hash('password', PASSWORD_DEFAULT),
        ];
    }
} else {
    $name = trim((string) getenv('ADMIN_NAME'));
    $username = trim((string) getenv('ADMIN_USERNAME'));
    $email = trim((string) getenv('ADMIN_EMAIL'));
    $password = (string) getenv('ADMIN_PASSWORD');

    if ($name === '' || $username === '' || $email === '' || strlen($password) < 12) {
        fwrite(STDERR, "Set ADMIN_NAME, ADMIN_USERNAME, ADMIN_EMAIL, and an ADMIN_PASSWORD of at least 12 characters before first startup.\n");
        exit(1);
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        fwrite(STDERR, "ADMIN_EMAIL must be a valid email address.\n");
        exit(1);
    }

    $users[] = [
        'id' => 'USR-001',
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'role' => 'admin',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ];
}

$data = [
    'users' => $users,
    'chickens' => [],
    'breeding' => [],
    'hatches' => [],
    'health_records' => [],
    'vaccinations' => [],
    'care_records' => [],
    'banding_records' => [],
    'inventory' => [],
    'sales' => [],
    'customers' => [],
    'settings' => [],
    'audit' => [],
    'backups' => [],
];

if ($isDemo) {
    $today = new DateTimeImmutable('today');
    $demoDate = static fn(int $offset): string => $today->modify(sprintf('%+d days', $offset))->format('Y-m-d');
    $data['chickens'] = [
        [
            'id' => 'CHK-DEMO-001',
            'name' => 'Demo Rooster',
            'breed' => 'Plymouth Rock',
            'bloodline' => 'Demo Line A',
            'sex' => 'Rooster',
            'wingband' => 'DEMO-W001',
            'legband' => 'DEMO-L001',
            'status' => 'Available',
            'sire' => '',
            'dam' => '',
            'birth_date' => $demoDate(-400),
            'notes' => 'Fictional demonstration record.',
        ],
        [
            'id' => 'CHK-DEMO-002',
            'name' => 'Demo Hen',
            'breed' => 'Plymouth Rock',
            'bloodline' => 'Demo Line A',
            'sex' => 'Hen',
            'wingband' => 'DEMO-W002',
            'legband' => 'DEMO-L002',
            'status' => 'Available',
            'sire' => '',
            'dam' => '',
            'birth_date' => $demoDate(-380),
            'notes' => 'Fictional demonstration record.',
        ],
        [
            'id' => 'CHK-DEMO-003',
            'name' => 'Demo Chick',
            'breed' => 'Plymouth Rock',
            'bloodline' => 'Demo Line A',
            'sex' => 'Chick',
            'wingband' => 'DEMO-W003',
            'legband' => 'DEMO-L003',
            'status' => 'Available',
            'sire' => 'CHK-DEMO-001',
            'dam' => 'CHK-DEMO-002',
            'birth_date' => $demoDate(-7),
            'notes' => 'Fictional chick linked to the demo breeding pair.',
        ],
        [
            'id' => 'CHK-DEMO-004',
            'name' => 'Demo Pullet',
            'breed' => 'Plymouth Rock',
            'bloodline' => 'Demo Line A',
            'sex' => 'Hen',
            'wingband' => 'DEMO-W004',
            'legband' => 'DEMO-L004',
            'status' => 'Sold',
            'sire' => 'CHK-DEMO-001',
            'dam' => 'CHK-DEMO-002',
            'birth_date' => $demoDate(-200),
            'notes' => 'Fictional demonstration sale record.',
        ],
    ];
    $data['breeding'] = [[
        'id' => 'BRD-DEMO-001',
        'rooster_id' => 'CHK-DEMO-001',
        'hen_id' => 'CHK-DEMO-002',
        'breeding_date' => $demoDate(-30),
        'expected_hatch' => $demoDate(-7),
        'result' => 'Successful',
        'notes' => 'Fictional demonstration breeding record.',
    ]];
    $data['hatches'] = [[
        'id' => 'HAT-DEMO-001',
        'breeding_id' => 'BRD-DEMO-001',
        'hatch_date' => $demoDate(-7),
        'chick_count' => 4,
        'survived_count' => 3,
        'status' => 'Monitoring',
        'notes' => 'Fictional demonstration hatch record.',
    ]];
    $data['health_records'] = [[
        'id' => 'HLT-DEMO-001',
        'chicken_id' => 'CHK-DEMO-002',
        'record_type' => 'Checkup',
        'observed_date' => $demoDate(-2),
        'diagnosis' => 'Routine demo health check',
        'treatment' => '',
        'medication' => '',
        'follow_up_date' => $demoDate(5),
        'status' => 'Monitoring',
        'notes' => 'Fictional demonstration health record.',
        'recorded_by' => 'USR-001',
    ]];
    $data['vaccinations'] = [[
        'id' => 'VAC-DEMO-001',
        'chicken_id' => 'CHK-DEMO-001',
        'vaccine_name' => 'Demo Newcastle vaccine',
        'administered_date' => $demoDate(-21),
        'next_due_date' => $demoDate(159),
        'batch_number' => 'DEMO-BATCH-001',
        'notes' => 'Fictional demonstration vaccination record.',
        'recorded_by' => 'USR-001',
    ]];
    $data['care_records'] = [[
        'id' => 'CAR-DEMO-001',
        'chicken_id' => 'CHK-DEMO-001',
        'care_date' => $demoDate(0),
        'task' => 'Feeding and water check',
        'notes' => 'Fictional demonstration care record.',
        'issue_reported' => false,
        'recorded_by' => 'USR-001',
    ]];
    $data['banding_records'] = [[
        'id' => 'BND-DEMO-001',
        'chicken_id' => 'CHK-DEMO-001',
        'band_type' => 'Wingband',
        'band_action' => 'Installed',
        'band_number' => 'DEMO-W001',
        'action_date' => $demoDate(-60),
        'notes' => 'Fictional demonstration banding record.',
        'recorded_by' => 'USR-001',
    ]];
    $data['inventory'] = [
        [
            'id' => 'INV-DEMO-001',
            'name' => 'Demo starter feed',
            'category' => 'Feed',
            'quantity' => 14,
            'unit' => 'kg',
            'reorder_level' => 5,
        ],
        [
            'id' => 'INV-DEMO-002',
            'name' => 'Demo vitamin supplement',
            'category' => 'Health',
            'quantity' => 2,
            'unit' => 'bottles',
            'reorder_level' => 5,
        ],
    ];
    $data['customers'] = [[
        'id' => 'CUS-DEMO-001',
        'name' => 'Demo Customer',
        'phone' => '000-000-0000',
        'email' => 'customer@example.invalid',
        'address' => 'Demo-only address',
    ]];
    $data['sales'] = [[
        'id' => 'SAL-DEMO-001',
        'customer_id' => 'CUS-DEMO-001',
        'chicken_id' => 'CHK-DEMO-004',
        'sale_date' => $demoDate(-14),
        'price' => 2500,
        'payment_method' => 'Cash',
        'notes' => 'Fictional demonstration sale.',
    ]];
    $data['settings'] = [
        'farm_name' => 'Demo Farm',
        'currency' => 'PHP',
    ];
}

$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
if (file_put_contents($targetPath, $json . PHP_EOL, LOCK_EX) === false) {
    fwrite(STDERR, "Unable to initialize the application data store.\n");
    exit(1);
}
