<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token');
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../../database/config.php';
require_once __DIR__ . '/../../includes/GmailService.php';

function ensureAutoIncrement(PDO $db, string $table, bool $force = false): void {
    static $checked = [];
    
    // Always check and fix before critical operations (like INSERT)
    if (!$force && !empty($checked[$table])) {
        // Still check for id=0 rows even if we've checked before
        try {
            $db->exec("DELETE FROM `{$table}` WHERE `id` = 0");
        } catch (Exception $e) {
            // Ignore if table doesn't exist or other minor errors
        }
        return;
    }

    try {
        // Check if table exists first
        $tableCheck = $db->prepare("SHOW TABLES LIKE ?");
        $tableCheck->execute([$table]);
        if ($tableCheck->rowCount() === 0) {
            return; // Table doesn't exist, will be created by ensureCorporateFeedbackTables
        }
        
        // Remove any row with id=0 FIRST (critical!)
        try {
            $db->exec("DELETE FROM `{$table}` WHERE `id` = 0");
        } catch (Exception $e) {
            error_log("Warning: Could not delete id=0 from {$table}: " . $e->getMessage());
        }
        
        // Check and fix AUTO_INCREMENT
        $stmt = $db->prepare("
            SELECT LOWER(COALESCE(EXTRA, '')) AS extra_info
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
              AND TABLE_NAME = ? 
              AND COLUMN_NAME = 'id'
            LIMIT 1
        ");
        if ($stmt->execute([$table])) {
            $extra = (string)$stmt->fetchColumn();
            if ($extra === '' || strpos($extra, 'auto_increment') === false) {
                $db->exec("ALTER TABLE `{$table}` MODIFY COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT");
                $db->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
            } else {
                // Even if AUTO_INCREMENT is set, ensure it starts from at least 1
                $db->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
            }
        }
        
        $checked[$table] = true;
    } catch (Exception $e) {
        error_log("ensureAutoIncrement failed for {$table}: " . $e->getMessage());
    }
}

function authenticateCorporateAdmin() {
    // Get token from Authorization / X-Auth-Token / ?token=...
    $token = get_auth_token();
    if (!$token) {
        return false;
    }

    try {
        $decoded = base64_decode($token);
        $parts = explode('|', $decoded);
        if (count($parts) < 2) {
            return false;
        }

        $adminId = $parts[0];
        $email = $parts[1];

        global $conn;
        $stmt = $conn->prepare("SELECT id, name, email FROM admin WHERE id = ? AND email = ?");
        $stmt->execute([$adminId, $email]);
        $admin = $stmt->fetch();
        if (!$admin) {
            return false;
        }

        return [
            'id' => $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'userType' => 'admin'
        ];
    } catch (Exception $e) {
        return false;
    }
}

function normalizeProgramString($value) {
    $value = strtolower($value ?? '');
    $value = str_replace(['/', '_', '-', '(', ')', ',', '&'], ' ', $value);
    $value = preg_replace('/\s+/', ' ', $value);
    return trim($value);
}

function determineFormType($program, $department) {
    $combined = normalizeProgramString(($program ?? '') . ' ' . ($department ?? ''));

    $computerKeywords = [
        'computer system', 'computer systems', 'computer engineering', 'cse',
        'computer science & engineering'
    ];
    foreach ($computerKeywords as $keyword) {
        if (strpos($combined, $keyword) !== false) {
            return 'computer_systems';
        }
    }

    $electricalKeywords = [
        'electrical', 'power', 'electronics', 'power electronics',
        'energy systems', 'energy system', 'renewable', 'eee',
        'energy systems engineering', 'energy systems engineering renewable'
    ];
    foreach ($electricalKeywords as $keyword) {
        if (strpos($combined, $keyword) !== false) {
            return 'electrical';
        }
    }

    return 'general';
}

function generateUniqueToken() {
    return bin2hex(random_bytes(32));
}

function cleanupZeroIdRows(PDO $conn, string $table): void {
    try {
        $conn->exec("DELETE FROM `{$table}` WHERE `id` = 0");
    } catch (Exception $e) {
        error_log("cleanupZeroIdRows delete failed for {$table}: " . $e->getMessage());
    }

    try {
        $result = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM `{$table}`");
        $row = $result ? $result->fetch(PDO::FETCH_ASSOC) : null;
        $nextId = max(1, (int)($row['next_id'] ?? 1));
        $conn->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = {$nextId}");
    } catch (Exception $e) {
        error_log("cleanupZeroIdRows alter failed for {$table}: " . $e->getMessage());
    }
}

function findCorporateRequestId(PDO $conn, int $registrationId, string $uniqueToken, string $supervisorEmail = ''): ?int {
    $primarySql = "SELECT id FROM supervisor_feedback_requests_corporate WHERE unique_token = ? LIMIT 1";

    for ($i = 0; $i < 6; $i++) {
        if ($i > 0) {
            usleep(150000);
        }
        $stmt = $conn->prepare($primarySql);
        $stmt->execute([$uniqueToken]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['id'])) {
            return (int)$row['id'];
        }
    }

    $lastInsertId = (int)$conn->lastInsertId();
    if ($lastInsertId > 0) {
        return $lastInsertId;
    }

    $fallbacks = [
        "SELECT id FROM supervisor_feedback_requests_corporate WHERE registration_id = ? AND unique_token = ? ORDER BY id DESC LIMIT 1" => [$registrationId, $uniqueToken],
        "SELECT id FROM supervisor_feedback_requests_corporate WHERE registration_id = ? AND supervisor_email = ? ORDER BY created_at DESC, id DESC LIMIT 1" => [$registrationId, $supervisorEmail],
        "SELECT id FROM supervisor_feedback_requests_corporate WHERE registration_id = ? ORDER BY created_at DESC, id DESC LIMIT 1" => [$registrationId],
    ];

    foreach ($fallbacks as $sql => $params) {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['id'])) {
            return (int)$row['id'];
        }
    }

    // Diagnostic logging to help identify why ID wasn't found
    $diagStmt = $conn->prepare("
        SELECT id, unique_token, supervisor_email, created_at 
        FROM supervisor_feedback_requests_corporate 
        WHERE registration_id = ?
        ORDER BY created_at DESC, id DESC 
        LIMIT 5
    ");
    $diagStmt->execute([$registrationId]);
    $recentRows = $diagStmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("findCorporateRequestId failure diagnostics (registration_id={$registrationId}): " . json_encode($recentRows));

    return null;
}

function getFormFieldsByType($formType) {
    // Same structure as social internship feedback forms
    $formFields = [
        'electrical' => [
            'title' => 'Electrical Engineering Internship Feedback Form',
            'sections' => [
                'student_info' => [
                    'title' => 'Student Information',
                    'fields' => [
                        'email' => ['type' => 'email', 'required' => true, 'label' => 'Email'],
                        'student_name' => ['type' => 'text', 'required' => true, 'label' => 'Intern\'s Name'],
                        'company_name' => ['type' => 'text', 'required' => true, 'label' => 'Company Name'],
                        'supervisor_name' => ['type' => 'text', 'required' => true, 'label' => 'Name of Supervisor'],
                        'supervisor_designation' => ['type' => 'text', 'required' => true, 'label' => 'Designation of Supervisor'],
                        'intern_position' => ['type' => 'text', 'required' => true, 'label' => 'Intern Position / Assignments']
                    ]
                ],
                'performance' => [
                    'title' => 'Performance Assessment',
                    'fields' => [
                        'ee_knowledge_fundamentals' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Possess required amount of knowledge of electrical engineering fundamentals and have demonstrated appropriated technical skills required',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_problem_solving' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Have Demonstrated problem solving skills',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_design_ability' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Possess the ability to design a system component or process',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_investigation' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Possess the ability to investigate the complex engineering problems to derive valid conclusions',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_hardware_software' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Have demonstrated the appropriate use of electrical engineering hardware and software tools',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_social_impact' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Have an appreciation for the impact of engineering solutions to the society',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_sustainability' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Have an appreciation of sustainable echo friendly solutions',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_ethics' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Practices work ethics and professionalism',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_teamwork' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Works comfortably is a team and as an individual',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_communication' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Possess effective verbal and written communication skills',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_project_management' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Able to manage the project assigned successfully',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'ee_learning_development' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Interest in learning and professional development',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ]
                    ]
                ],
                'overall' => [
                    'title' => 'Overall Assessment',
                    'fields' => [
                        'overall_performance' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Overall Performance Rating',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'performance' => ['type' => 'text', 'required' => false, 'label' => 'Performance'],
                        'comments' => ['type' => 'textarea', 'required' => false, 'label' => 'Comments']
                    ]
                ]
            ]
        ],
        'computer_systems' => [
            'title' => 'Computer Systems Engineering Internship Feedback Form',
            'sections' => [
                'student_info' => [
                    'title' => 'Student Information',
                    'fields' => [
                        'email' => ['type' => 'email', 'required' => true, 'label' => 'Email'],
                        'student_name' => ['type' => 'text', 'required' => true, 'label' => 'Intern\'s Name'],
                        'company_name' => ['type' => 'text', 'required' => true, 'label' => 'Company Name'],
                        'supervisor_name' => ['type' => 'text', 'required' => true, 'label' => 'Name of Supervisor'],
                        'supervisor_designation' => ['type' => 'text', 'required' => true, 'label' => 'Designation of Supervisor'],
                        'intern_position' => ['type' => 'text', 'required' => true, 'label' => 'Intern Position / Assignments']
                    ]
                ],
                'performance' => [
                    'title' => 'Performance Assessment',
                    'fields' => [
                        'cse_knowledge_fundamentals' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '1. Possess required amount of knowledge of engineering fundamentals and have demonstrated appropriate technical skills required.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_problem_solving' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '2. Have demonstrated problem solving skills.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_design_ability' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '3. Possess the ability to design a system/software component or process.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_investigation' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '4. Possess the ability to investigate the complex engineering problems to derive valid conclusions.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_hardware_software' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '5. Have demonstrated the appropriate use of engineering hardware and software tools.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_social_impact' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '6. Have an appreciation for the impact of engineering solutions to the society.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_sustainability' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '7. Have an appreciation of sustainable echo friendly solutions.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_ethics' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '8. Practices work ethics and professionalism.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_teamwork' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '9. Works comfortably in a team and as an individual.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_communication' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '10. Possess effective verbal and written communication skills.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_project_management' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '11. Able to manage the projects assigned successfully.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'cse_learning_development' => [
                            'type' => 'radio', 'required' => true,
                            'label' => '12. Interest in learning and professional development.',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ]
                    ]
                ],
                'overall' => [
                    'title' => 'Overall Assessment',
                    'fields' => [
                        'overall_performance' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Overall Performance Rating',
                            'options' => ['Excellent', 'Very Good', 'Good', 'Average', 'Poor']
                        ],
                        'performance' => ['type' => 'text', 'required' => false, 'label' => 'Performance'],
                        'comments' => ['type' => 'textarea', 'required' => true, 'label' => 'Your Comments:']
                    ]
                ]
            ]
        ],
        'general' => [
            'title' => 'General Internship Feedback Form',
            'sections' => [
                'student_info' => [
                    'title' => 'Student Information',
                    'fields' => [
                        'email' => ['type' => 'email', 'required' => true, 'label' => 'Email'],
                        'student_name' => ['type' => 'text', 'required' => true, 'label' => 'Intern\'s Name'],
                        'company_name' => ['type' => 'text', 'required' => true, 'label' => 'Name of Company:'],
                        'supervisor_name' => ['type' => 'text', 'required' => true, 'label' => 'Name of Supervisor:'],
                        'supervisor_designation' => ['type' => 'text', 'required' => true, 'label' => 'Designation of Supervisor'],
                        'intern_position' => ['type' => 'text', 'required' => true, 'label' => 'Intern\'s position or Assignment']
                    ]
                ],
                'workplace_performance' => [
                    'title' => 'General Workplace Performance',
                    'fields' => [
                        'attendance' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Attendance',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'punctuality' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Punctuality',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'appropriate_dress' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Appropriate dress',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'attitude' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Attitude',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'acceptance_criticism' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Acceptance of criticism',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'asks_questions' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Asks appropriate questions',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'self_motivated' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Self-motivated',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'ethical_behavior' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Practices ethical behavior',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ]
                    ]
                ],
                'job_assignment_performance' => [
                    'title' => 'Specific Job Assignment Performance',
                    'fields' => [
                        'sufficient_knowledge' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Sufficient knowledge to perform tasks',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'verbal_communication' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Verbal communication skills',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'written_communication' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Written communication skills',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'analytical_skills' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Analytical skills – analyses problems and takes appropriate action',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'technical_skills' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Uses technical skills required for the position',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'meets_deadlines' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Meets deadlines',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'takes_initiative' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Takes initiative to get a job done, including overcoming obstacles',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ],
                        'sets_priorities' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'Sets priorities',
                            'options' => ['Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior']
                        ]
                    ]
                ],
                'overall' => [
                    'title' => 'Overall Assessment',
                    'fields' => [
                        'overall_performance' => [
                            'type' => 'radio', 'required' => true,
                            'label' => 'How would you assess the intern\'s overall performance?',
                            'options' => ['Unsatisfactory', 'Below Average', 'Satisfactory', 'Above Average', 'Outstanding']
                        ],
                        'recommendations' => ['type' => 'textarea', 'required' => false, 'label' => 'What would you recommend to make this student better prepared for the workplace?'],
                        'performance' => ['type' => 'text', 'required' => false, 'label' => 'Performance'],
                        'comments' => ['type' => 'textarea', 'required' => true, 'label' => 'Your Comments:']
                    ]
                ]
            ]
        ]
    ];

    return $formFields[$formType] ?? $formFields['general'];
}

function ensureCorporateFeedbackTables(PDO $conn) {
    // Requests table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS supervisor_feedback_requests_corporate (
            id INT AUTO_INCREMENT PRIMARY KEY,
            registration_id INT NOT NULL,
            student_id INT NOT NULL,
            supervisor_email VARCHAR(255) NOT NULL,
            supervisor_name VARCHAR(255),
            company_name VARCHAR(255),
            department VARCHAR(100),
            program VARCHAR(100),
            form_type ENUM('electrical', 'computer_systems', 'general') NOT NULL,
            unique_token VARCHAR(255) UNIQUE NOT NULL,
            status ENUM('pending', 'sent', 'completed', 'expired') DEFAULT 'pending',
            sent_at TIMESTAMP NULL,
            completed_at TIMESTAMP NULL,
            expires_at TIMESTAMP NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            INDEX idx_registration_id (registration_id),
            INDEX idx_student_id (student_id),
            INDEX idx_supervisor_email (supervisor_email),
            INDEX idx_unique_token (unique_token),
            INDEX idx_status (status),
            INDEX idx_expires_at (expires_at)
        )
    ");

    // Responses table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS supervisor_feedback_responses_corporate (
            id INT AUTO_INCREMENT PRIMARY KEY,
            request_id INT NOT NULL,
            registration_id INT NOT NULL,
            student_id INT NOT NULL,
            supervisor_email VARCHAR(255) NOT NULL,
            supervisor_name VARCHAR(255),
            supervisor_designation VARCHAR(255),
            company_name VARCHAR(255),
            intern_position VARCHAR(255),
            form_type ENUM('electrical', 'computer_systems', 'general') NOT NULL,
            ee_knowledge_fundamentals ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_problem_solving ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_design_ability ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_investigation ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_hardware_software ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_social_impact ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_sustainability ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_ethics ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_teamwork ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_communication ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_project_management ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            ee_learning_development ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_knowledge_fundamentals ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_problem_solving ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_design_ability ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_investigation ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_hardware_software ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_social_impact ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_sustainability ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_ethics ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_teamwork ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_communication ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_project_management ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            cse_learning_development ENUM('Excellent', 'Very Good', 'Good', 'Average', 'Poor'),
            general_attendance ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_punctuality ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_dress ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_attitude ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_criticism ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_questions ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_motivation ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_ethics ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_knowledge ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_verbal_communication ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_written_communication ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_analytical_skills ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_technical_skills ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_deadlines ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_initiative ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            general_priorities ENUM('Not Observed', 'Needs More Attention', 'Below Expectations', 'Acceptable', 'Above Average', 'Superior'),
            overall_performance ENUM('Unsatisfactory', 'Below Average', 'Satisfactory', 'Above Average', 'Outstanding'),
            recommendations TEXT,
            comments TEXT NOT NULL,
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (request_id) REFERENCES supervisor_feedback_requests_corporate(id) ON DELETE CASCADE,
            FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            INDEX idx_request_id (request_id),
            INDEX idx_registration_id (registration_id),
            INDEX idx_student_id (student_id),
            INDEX idx_form_type (form_type),
            INDEX idx_submitted_at (submitted_at)
        )
    ");

    // Email logs
    $conn->exec("
        CREATE TABLE IF NOT EXISTS feedback_email_logs_corporate (
            id INT AUTO_INCREMENT PRIMARY KEY,
            request_id INT NOT NULL,
            email_type ENUM('initial', 'reminder', 'follow_up') DEFAULT 'initial',
            recipient_email VARCHAR(255) NOT NULL,
            subject VARCHAR(500) NOT NULL,
            status ENUM('pending', 'sent', 'delivered', 'failed', 'bounced') DEFAULT 'pending',
            error_message TEXT NULL,
            sent_at TIMESTAMP NULL,
            delivered_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (request_id) REFERENCES supervisor_feedback_requests_corporate(id) ON DELETE CASCADE,
            INDEX idx_request_id (request_id),
            INDEX idx_recipient_email (recipient_email),
            INDEX idx_status (status),
            INDEX idx_sent_at (sent_at)
        )
    ");

    // Admin actions
    $conn->exec("
        CREATE TABLE IF NOT EXISTS admin_feedback_actions_corporate (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT NOT NULL,
            request_id INT,
            action_type ENUM('send_feedback', 'resend_feedback', 'mark_completed', 'view_feedback') NOT NULL,
            action_details JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE,
            FOREIGN KEY (request_id) REFERENCES supervisor_feedback_requests_corporate(id) ON DELETE SET NULL,
            INDEX idx_admin_id (admin_id),
            INDEX idx_request_id (request_id),
            INDEX idx_action_type (action_type),
            INDEX idx_created_at (created_at)
        )
    ");

    // Ensure feedback_sent column exists on corporate registrations
    try {
        $conn->exec("ALTER TABLE internship_registration_forms_corporate ADD COLUMN feedback_sent BOOLEAN DEFAULT FALSE");
    } catch (Exception $e) {
        // Column may already exist
    }
}

function sendCorporateFeedbackEmail($requestId, $supervisorEmail, $studentName, $companyName, $formType, $uniqueToken, $studentCmsId = '', $department = '') {
    global $conn;

    // Use dynamic base URL so it works on any server
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Get the base path - go up from admin/backend to root, then add /feedback
    $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '/admin/backend/feedback_service_corporate.php';
    $basePath = dirname(dirname(dirname($scriptPath))); // /admin/backend -> /admin -> / (root)
    $basePath = rtrim($basePath, '/\\');
    if (empty($basePath) || $basePath === '.') {
        $basePath = '';
    }
    $baseUrl = $scheme . $host . $basePath . '/feedback';
    $queryParams = http_build_query([
        'request_id' => $requestId,
        'token' => $uniqueToken,
        'type' => 'corporate'
    ]);
    $formUrl = $baseUrl . "/form.php?" . $queryParams;
    
    // Ensure the URL is properly formatted
    $formUrl = str_replace('//', '/', $formUrl);
    $formUrl = str_replace('http:/', 'http://', $formUrl);
    $formUrl = str_replace('https:/', 'https://', $formUrl);

    $emailTemplates = [
        'electrical' => [
            'subject' => 'Corporate Internship Feedback Request - Electrical Engineering Student',
            'body' => "Dear Supervisor,

We are highly thankful to you and your organization for providing hands-on learning opportunities to our student at your esteemed organization.

You are kindly requested to provide feedback for the following student:

STUDENT DETAILS:
- Name: {$studentName}
- CMS ID: {$studentCmsId}
- Department: Electrical Engineering
- Company: {$companyName}

In order to know their performance during the internship, we require feedback from supervisors. This feedback will help us strengthen our internship program.

Please submit your response using the link below ideally by the end of this week.

Feedback Form Link: {$formUrl}

This form is specifically designed for Electrical Engineering students and includes assessments for:
- Electrical engineering fundamentals and technical skills
- Problem solving abilities
- System design capabilities
- Hardware and software tool usage

Thank you for your time and cooperation.

Best regards,
Sukkur IBA University
Career Development Center"
        ],
        'computer_systems' => [
            'subject' => 'Corporate Internship Feedback Request - Computer Systems Engineering Student',
            'body' => "Dear Supervisor,

We are highly thankful to you and your organization for providing hands-on learning opportunities to our student at your esteemed organization.

You are kindly requested to provide feedback for the following student:

STUDENT DETAILS:
- Name: {$studentName}
- CMS ID: {$studentCmsId}
- Department: Computer Systems Engineering
- Company: {$companyName}

In order to know their performance during the internship, we require feedback from supervisors. This feedback will help us strengthen our internship program.

Please submit your response using the link below ideally by the end of this week.

Feedback Form Link: {$formUrl}

This form is specifically designed for Computer Systems Engineering students and includes assessments for:
- Engineering fundamentals and technical skills
- Problem solving and system design abilities
- Software/hardware tool proficiency
- Professional development and communication skills

Thank you for your time and cooperation.

Best regards,
Sukkur IBA University
Career Development Center"
        ],
        'general' => [
            'subject' => 'Corporate Internship Feedback Request - General Assessment',
            'body' => "Dear Supervisor,

We are highly thankful to you and your organization for providing hands-on learning opportunities to our student at your esteemed organization.

You are kindly requested to provide feedback for the following student:

STUDENT DETAILS:
- Name: {$studentName}
- CMS ID: {$studentCmsId}
- Department: {$department}
- Company: {$companyName}

In order to know their performance during the internship, we require feedback from supervisors. This feedback will help us strengthen our internship program.

Please submit your response using the link below ideally by the end of this week.

Feedback Form Link: {$formUrl}

This general feedback form includes assessments for:
- General workplace performance (attendance, punctuality, attitude)
- Job-specific skills and communication abilities
- Overall performance evaluation and recommendations

Thank you for your time and cooperation.

Best regards,
Sukkur IBA University
Career Development Center"
        ]
    ];

    $template = $emailTemplates[$formType] ?? $emailTemplates['general'];

    $gmailService = new GmailService();
    $emailSent = $gmailService->sendFeedbackEmail(
        $supervisorEmail,
        'Supervisor',
        $template['subject'],
        $template['body']
    );

    // Only log if email is valid and request_id is valid
    if ($supervisorEmail && !empty(trim($supervisorEmail)) && $requestId && (int)$requestId > 0) {
        try {
            ensureAutoIncrement($conn, 'feedback_email_logs_corporate');
            $logStmt = $conn->prepare("INSERT INTO feedback_email_logs_corporate (request_id, recipient_email, subject, status, sent_at) VALUES (?, ?, ?, ?, NOW())");
            $status = $emailSent ? 'sent' : 'failed';
            $logStmt->execute([$requestId, $supervisorEmail, $template['subject'], $status]);
        } catch (Exception $logError) {
            error_log("Failed to log email: " . $logError->getMessage());
        }
    } else {
        error_log("Cannot log email: supervisor email is null or empty for request ID: " . $requestId);
    }

    return $emailSent;
}

try {
    $database = new Database();
    $conn = $database->getConnection();

    if (!$conn) {
        throw new Exception("Connection failed: Unable to connect to database");
    }

    ensureCorporateFeedbackTables($conn);

    // Ensure AUTO_INCREMENT is working for feedback tables
    ensureAutoIncrement($conn, 'admin_feedback_actions_corporate');
    ensureAutoIncrement($conn, 'supervisor_feedback_requests_corporate');
    ensureAutoIncrement($conn, 'feedback_email_logs_corporate');

    $admin = authenticateCorporateAdmin();
    if (!$admin) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'pending') {
            $stmt = $conn->prepare("
                SELECT 
                    irf.id AS registration_id,
                    irf.student_id,
                    s.name AS student_name,
                    s.cms_id,
                    irf.program,
                    irf.majors AS department,
                    irf.organization_name AS company_name,
                    COALESCE(irf.supervisor_email, irf.contact_person_email) AS supervisor_email,
                    COALESCE(irf.supervisor_name, irf.contact_person_name) AS supervisor_name,
                    irf.created_at,
                    CASE 
                        WHEN LOWER(irf.majors) LIKE '%computer systems engineering%' THEN 'computer_systems'
                        WHEN LOWER(irf.majors) LIKE '%electrical%' OR LOWER(irf.majors) LIKE '%power%' OR LOWER(irf.majors) LIKE '%electronics%' THEN 'electrical'
                        ELSE 'general'
                    END AS form_type
                FROM internship_registration_forms_corporate irf
                JOIN students s ON irf.student_id = s.id
                WHERE irf.status = 'approved'
                  AND (irf.feedback_sent IS NULL OR irf.feedback_sent = FALSE)
                  AND (irf.supervisor_email IS NOT NULL AND irf.supervisor_email != '' 
                       OR irf.contact_person_email IS NOT NULL AND irf.contact_person_email != '')
                ORDER BY irf.created_at DESC
            ");
            $stmt->execute();
            $pending = $stmt->fetchAll();

            echo json_encode([
                'success' => true,
                'data' => ['pending' => $pending]
            ]);
        } elseif ($action === 'responded') {
            // Show requests that have been completed (response received)
            $query = "
                SELECT 
                    sfrc.id,
                    sfrc.registration_id,
                    sfrc.student_id,
                    sfrc.supervisor_name,
                    sfrc.supervisor_email,
                    sfrc.company_name,
                    sfrc.form_type,
                    sfrc.status,
                    sfrc.sent_at,
                    sfrc.completed_at,
                    s.name AS student_name,
                    s.cms_id,
                    irf.majors AS department,
                    irf.program,
                    irf.start_date,
                    irf.number_of_internship,
                    sfrrc.id AS response_id,
                    sfrrc.overall_performance,
                    sfrrc.comments,
                    sfrrc.submitted_at
                FROM supervisor_feedback_requests_corporate sfrc
                JOIN students s ON sfrc.student_id = s.id
                JOIN internship_registration_forms_corporate irf ON sfrc.registration_id = irf.id
                INNER JOIN supervisor_feedback_responses_corporate sfrrc ON sfrc.id = sfrrc.request_id
                WHERE sfrc.status = 'completed'
                ORDER BY sfrrc.submitted_at DESC
            ";

            $stmt = $conn->prepare($query);
            $stmt->execute();
            $requests = $stmt->fetchAll();

            echo json_encode([
                'success' => true,
                'data' => ['requests' => $requests]
            ]);

        } elseif ($action === 'sent') {
            // Show requests that have been sent but not yet responded to
            $stmt = $conn->prepare("
                SELECT 
                    sfrc.*,
                    s.name AS student_name,
                    s.cms_id,
                    irf.majors AS department,
                    irf.program,
                    irf.contact_person_designation AS supervisor_designation,
                    CASE 
                        WHEN sfrc.expires_at < NOW() AND sfrc.status = 'sent' THEN 'expired'
                        ELSE sfrc.status
                    END AS display_status
                FROM supervisor_feedback_requests_corporate sfrc
                JOIN students s ON sfrc.student_id = s.id
                JOIN internship_registration_forms_corporate irf ON sfrc.registration_id = irf.id
                LEFT JOIN supervisor_feedback_responses_corporate sfrrc ON sfrc.id = sfrrc.request_id
                WHERE sfrc.status = 'sent' AND sfrrc.id IS NULL
                ORDER BY sfrc.sent_at DESC
            ");
            $stmt->execute();
            $requests = $stmt->fetchAll();

            echo json_encode([
                'success' => true,
                'data' => $requests
            ]);
        } elseif ($action === 'stats') {
            $stats = ['pending' => 0, 'sent' => 0, 'completed' => 0, 'expired' => 0];

            $stmt = $conn->prepare("
                SELECT COUNT(*) 
                FROM internship_registration_forms_corporate 
                WHERE status = 'approved'
                  AND (feedback_sent IS NULL OR feedback_sent = FALSE)
                  AND (supervisor_email IS NOT NULL AND supervisor_email != '' 
                       OR contact_person_email IS NOT NULL AND contact_person_email != '')
            ");
            $stmt->execute();
            $stats['pending'] = (int)$stmt->fetchColumn();

            $stmt = $conn->query("
                SELECT status, COUNT(*) AS cnt 
                FROM supervisor_feedback_requests_corporate 
                GROUP BY status
            ");
            foreach ($stmt->fetchAll() as $row) {
                $key = strtolower($row['status']);
                if (isset($stats[$key])) {
                    $stats[$key] = (int)$row['cnt'];
                }
            }

            echo json_encode([
                'success' => true,
                'data' => $stats
            ]);
        } elseif ($action === 'view_form' && isset($_GET['id'])) {
            $requestId = (int)$_GET['id'];
            $stmt = $conn->prepare("
                SELECT 
                    sfrc.*,
                    s.name AS student_name,
                    s.cms_id,
                    s.email AS student_email,
                    irf.organization_name,
                    irf.contact_person_name,
                    irf.contact_person_email,
                    irf.contact_person_designation,
                    irf.office_address,
                    irf.office_telephone,
                    irf.program,
                    irf.semester,
                    irf.majors
                FROM supervisor_feedback_requests_corporate sfrc
                JOIN students s ON sfrc.student_id = s.id
                JOIN internship_registration_forms_corporate irf ON sfrc.registration_id = irf.id
                WHERE sfrc.id = ?
            ");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request) {
                throw new Exception("Feedback request not found");
            }

            $formFields = getFormFieldsByType($request['form_type']);

            $responseStmt = $conn->prepare("
                SELECT * FROM supervisor_feedback_responses_corporate WHERE request_id = ?
            ");
            $responseStmt->execute([$requestId]);
            $response = $responseStmt->fetch();

            echo json_encode([
                'success' => true,
                'data' => [
                    'request' => $request,
                    'form_fields' => $formFields,
                    'response' => $response,
                    'form_url' => "http://localhost/iba/feedback/form.php?token=" . $request['unique_token'] . "&type=corporate"
                ]
            ]);
        } elseif ($action === 'view_response' && isset($_GET['id'])) {
            $requestId = (int)$_GET['id'];
            $stmt = $conn->prepare("
                SELECT sfrc.*, sfrrc.*, s.name AS student_name, s.cms_id
                FROM supervisor_feedback_requests_corporate sfrc
                JOIN supervisor_feedback_responses_corporate sfrrc ON sfrc.id = sfrrc.request_id
                JOIN students s ON sfrc.student_id = s.id
                WHERE sfrc.id = ?
            ");
            $stmt->execute([$requestId]);
            $response = $stmt->fetch();

            if (!$response) {
                throw new Exception("Feedback response not found");
            }

            echo json_encode([
                'success' => true,
                'data' => $response
            ]);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_GET['action'] ?? '';

        if ($action === 'send_feedback') {
            $input = json_decode(file_get_contents('php://input'), true);
            $registrationId = $input['registration_id'] ?? null;

            if (!$registrationId) {
                throw new Exception("Registration ID is required");
            }

            $stmt = $conn->prepare("
                SELECT irf.*, s.name AS student_name, s.cms_id, s.degree_program AS student_program, s.semester AS student_semester
                FROM internship_registration_forms_corporate irf
                JOIN students s ON irf.student_id = s.id
                WHERE irf.id = ? AND irf.status = 'approved'
            ");
            $stmt->execute([$registrationId]);
            $registration = $stmt->fetch();

            if (!$registration) {
                throw new Exception("Approved corporate registration not found");
            }

            $supervisorEmail = $registration['supervisor_email'] ?? $registration['contact_person_email'] ?? null;
            if (!$supervisorEmail || empty(trim($supervisorEmail))) {
                throw new Exception("Supervisor email is required");
            }

            // Check if feedback request already exists for this registration
            // If exists, we'll update it (resend) instead of blocking
            $checkStmt = $conn->prepare("
                SELECT id, status, expires_at FROM supervisor_feedback_requests_corporate WHERE registration_id = ? ORDER BY id DESC LIMIT 1
            ");
            $checkStmt->execute([$registrationId]);
            $existingRequest = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            error_log("feedback_service_corporate.php: Checking for existing request for registration_id: {$registrationId}. Found: " . ($existingRequest ? "ID={$existingRequest['id']}" : "none"));

            // Get required fields with fallbacks
            $cmsId = $registration['cms_id'] ?? '';
            $program = $registration['program'] ?? $registration['student_program'] ?? '';
            $semester = $registration['semester'] ?? $registration['student_semester'] ?? '';
            
            if (empty($cmsId) || empty($program) || empty($semester)) {
                throw new Exception("Missing required fields: cms_id=" . ($cmsId ? 'ok' : 'missing') . ", program=" . ($program ? 'ok' : 'missing') . ", semester=" . ($semester ? 'ok' : 'missing'));
            }

            $formType = determineFormType($program, $registration['majors'] ?? '');
            $uniqueToken = generateUniqueToken();
            $supervisorName = $registration['supervisor_name'] ?? $registration['contact_person_name'] ?? null;
            
            $requestId = null;
            
            // If request already exists, update it (resend with new token)
            if ($existingRequest && isset($existingRequest['id']) && !empty($existingRequest['id'])) {
                $requestId = (int)$existingRequest['id'];
                error_log("feedback_service_corporate.php: Updating existing feedback request ID: {$requestId} for registration_id: {$registrationId}");
                
                // Delete any existing responses to allow resubmission
                try {
                    $deleteResponseStmt = $conn->prepare("DELETE FROM supervisor_feedback_responses_corporate WHERE request_id = ?");
                    $deleteResponseStmt->execute([$requestId]);
                    $deletedCount = $deleteResponseStmt->rowCount();
                    if ($deletedCount > 0) {
                        error_log("feedback_service_corporate.php: Deleted {$deletedCount} existing response(s) for request_id: {$requestId}");
                    }
                } catch (Exception $deleteError) {
                    error_log("feedback_service_corporate.php: Failed to delete existing responses (non-critical): " . $deleteError->getMessage());
                    // Continue anyway - the update will still work
                }
                
                // Update existing request with new token and extend expiry
                $updateStmt = $conn->prepare("
                    UPDATE supervisor_feedback_requests_corporate 
                    SET unique_token = ?, 
                        expires_at = DATE_ADD(NOW(), INTERVAL 30 DAY),
                        status = 'pending',
                        supervisor_email = ?,
                        supervisor_name = ?,
                        company_name = ?,
                        department = ?,
                        program = ?,
                        form_type = ?,
                        sent_at = NULL,
                        completed_at = NULL
                    WHERE id = ?
                ");
                
                $executeResult = $updateStmt->execute([
                    $uniqueToken,
                    $supervisorEmail,
                    $supervisorName,
                    $registration['organization_name'],
                    $registration['majors'] ?? '',
                    $program,
                    $formType,
                    $requestId
                ]);
                
                if (!$executeResult) {
                    $errorInfo = $updateStmt->errorInfo();
                    throw new Exception("Failed to update corporate feedback request: " . ($errorInfo[2] ?? 'Unknown error'));
                }
                
                // Verify the request ID still exists after update
                $verifyStmt = $conn->prepare("SELECT id FROM supervisor_feedback_requests_corporate WHERE id = ? LIMIT 1");
                $verifyStmt->execute([$requestId]);
                $verifyResult = $verifyStmt->fetch(PDO::FETCH_ASSOC);
                if (!$verifyResult || empty($verifyResult['id'])) {
                    error_log("WARNING: Request ID {$requestId} not found after update. Trying to find by token...");
                    // Try to find by token as fallback
                    $tokenStmt = $conn->prepare("SELECT id FROM supervisor_feedback_requests_corporate WHERE unique_token = ? LIMIT 1");
                    $tokenStmt->execute([$uniqueToken]);
                    $tokenResult = $tokenStmt->fetch(PDO::FETCH_ASSOC);
                    if ($tokenResult && isset($tokenResult['id'])) {
                        $requestId = (int)$tokenResult['id'];
                        error_log("Found request ID by token: {$requestId}");
                    } else {
                        throw new Exception("Request ID {$requestId} not found after update and token lookup failed");
                    }
                }
                
                error_log("feedback_service_corporate.php: Successfully updated existing feedback request ID: {$requestId}");
            } else {
                // Create new feedback request
                // CRITICAL: Ensure AUTO_INCREMENT is working before INSERT (force check)
                // Delete any rows with id=0 first (they break AUTO_INCREMENT)
                try {
                    $conn->exec("DELETE FROM supervisor_feedback_requests_corporate WHERE id = 0");
                } catch (Exception $e) {
                    error_log("Warning: Could not delete id=0 rows: " . $e->getMessage());
                }
                
                // Ensure AUTO_INCREMENT is set
                ensureAutoIncrement($conn, 'supervisor_feedback_requests_corporate', true);
                cleanupZeroIdRows($conn, 'supervisor_feedback_requests_corporate');
                
                // Verify AUTO_INCREMENT is working
                $aiCheckStmt = $conn->query("SHOW TABLE STATUS LIKE 'supervisor_feedback_requests_corporate'");
                $aiStatus = $aiCheckStmt->fetch(PDO::FETCH_ASSOC);
                if (empty($aiStatus['Auto_increment']) || $aiStatus['Auto_increment'] == '0' || $aiStatus['Auto_increment'] == 'NULL') {
                    error_log("WARNING: AUTO_INCREMENT is not set! Attempting to fix...");
                    // Get max ID and set AUTO_INCREMENT
                    $maxIdStmt = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM supervisor_feedback_requests_corporate");
                    $maxId = $maxIdStmt->fetch(PDO::FETCH_ASSOC);
                    $nextId = max(1, (int)($maxId['next_id'] ?? 1));
                    $conn->exec("ALTER TABLE supervisor_feedback_requests_corporate AUTO_INCREMENT = {$nextId}");
                    error_log("Set AUTO_INCREMENT to {$nextId}");
                }

                // Use transaction to ensure atomicity
                $conn->beginTransaction();
                
                try {
            $insertStmt = $conn->prepare("
                INSERT INTO supervisor_feedback_requests_corporate (
                    registration_id, student_id, supervisor_email, supervisor_name,
                    company_name, department, program, form_type, unique_token,
                    status, expires_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 30 DAY))
            ");

                    try {
                        // Validate student_id before insert
                        if (empty($registration['student_id']) || $registration['student_id'] <= 0) {
                            throw new Exception("Invalid student_id: " . ($registration['student_id'] ?? 'NULL') . ". Cannot create feedback request.");
                        }
            
            $executeResult = $insertStmt->execute([
                $registrationId,
                $registration['student_id'],
                $supervisorEmail,
                $supervisorName,
                $registration['organization_name'],
                $registration['majors'] ?? '',
                $program,
                $formType,
                $uniqueToken
            ]);

                        // Check if execute actually succeeded
                        if ($executeResult === false) {
                $errorInfo = $insertStmt->errorInfo();
                            throw new Exception("INSERT execute returned false. Error: " . ($errorInfo[2] ?? 'Unknown error') . ". Code: " . ($errorInfo[0] ?? 'N/A'));
                        }
                    } catch (PDOException $insertException) {
                        $conn->rollBack();
                        $errorCode = $insertException->getCode();
                        $errorMessage = $insertException->getMessage();
                        
                        // Check for duplicate token error (shouldn't happen but handle it)
                        if ($errorCode == 23000 || strpos($errorMessage, 'Duplicate entry') !== false || strpos($errorMessage, 'unique_token') !== false) {
                            error_log("WARNING: Duplicate token detected during insert. Token: " . substr($uniqueToken, 0, 30) . "...");
                            // Find the existing request with this token
                            $duplicateStmt = $conn->prepare("SELECT id FROM supervisor_feedback_requests_corporate WHERE unique_token = ? LIMIT 1");
                            $duplicateStmt->execute([$uniqueToken]);
                            $duplicateResult = $duplicateStmt->fetch(PDO::FETCH_ASSOC);
                            if ($duplicateResult && isset($duplicateResult['id'])) {
                                $requestId = (int)$duplicateResult['id'];
                                error_log("Found existing request with duplicate token. Using ID: {$requestId}");
                                // Update the existing request instead
                                $updateStmt = $conn->prepare("
                                    UPDATE supervisor_feedback_requests_corporate 
                                    SET registration_id = ?, student_id = ?, supervisor_email = ?, supervisor_name = ?,
                                        company_name = ?, department = ?, program = ?, form_type = ?,
                                        expires_at = DATE_ADD(NOW(), INTERVAL 30 DAY), status = 'pending',
                                        sent_at = NULL, completed_at = NULL
                                    WHERE id = ?
                                ");
                                $updateStmt->execute([
                                    $registrationId,
                                    $registration['student_id'],
                                    $supervisorEmail,
                                    $supervisorName,
                                    $registration['organization_name'],
                                    $registration['majors'] ?? '',
                                    $program,
                                    $formType,
                                    $requestId
                                ]);
                                $conn->commit();
                                error_log("feedback_service_corporate.php: Updated existing request ID: {$requestId} due to duplicate token");
                                // Skip the rest of the insert block
                                goto skip_insert_id_retrieval;
                            } else {
                                throw new Exception("Duplicate token error but couldn't find existing request. Token: " . substr($uniqueToken, 0, 30) . "...");
                            }
                        } else {
                            throw new Exception("Failed to create corporate feedback request: " . $errorMessage);
                        }
                    }
                    
                    // Verify executeResult is true (should already be checked above, but double-check)
                    if (!isset($executeResult) || $executeResult === false) {
                        $conn->rollBack();
                        $errorInfo = $insertStmt->errorInfo();
                        throw new Exception("INSERT execute failed. Error: " . ($errorInfo[2] ?? 'Unknown error') . ". Code: " . ($errorInfo[0] ?? 'N/A'));
            }
            
            // Verify INSERT succeeded
            $rowCount = $insertStmt->rowCount();
            if ($rowCount === 0) {
                        $conn->rollBack();
                        $errorInfo = $insertStmt->errorInfo();
                        error_log("ERROR: No rows inserted. ErrorInfo: " . json_encode($errorInfo));
                        error_log("ERROR: Registration data - student_id: " . ($registration['student_id'] ?? 'NULL') . ", registration_id: {$registrationId}");
                        
                        // Check if student exists
                        $studentCheckStmt = $conn->prepare("SELECT id FROM students WHERE id = ? LIMIT 1");
                        $studentCheckStmt->execute([$registration['student_id']]);
                        $studentExists = $studentCheckStmt->fetch(PDO::FETCH_ASSOC);
                        if (!$studentExists) {
                            throw new Exception("No rows inserted. Student ID " . ($registration['student_id'] ?? 'NULL') . " does not exist in students table. Check foreign key constraints.");
                        }
                        
                        throw new Exception("No rows inserted. RowCount: {$rowCount}. Error: " . ($errorInfo[2] ?? 'Unknown error') . ". Check foreign key constraints and table structure.");
                    }
            
                    error_log("feedback_service_corporate.php: INSERT succeeded. RowCount: {$rowCount}, Token: " . substr($uniqueToken, 0, 20) . "...");
                    
                    // Get the request ID - Use multiple methods for maximum reliability
                    $requestId = null;
                    
                    // Method 1: Query by unique token FIRST (most reliable, works even if AUTO_INCREMENT is broken)
                    // This is PRIMARY since token is UNIQUE and we just inserted it
                    $tokenStmt = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE unique_token = ? LIMIT 1");
                    $tokenStmt->execute([$uniqueToken]);
                    $tokenResult = $tokenStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($tokenResult && isset($tokenResult['id'])) {
                        $foundId = (int)$tokenResult['id'];
                        // Verify token matches
                        if (isset($tokenResult['unique_token']) && $tokenResult['unique_token'] === $uniqueToken) {
                            if ($foundId > 0) {
                                $requestId = $foundId;
                                error_log("feedback_service_corporate.php: Got request ID from token query: {$requestId} (token verified)");
                            } else {
                                // CRITICAL: Found row with id=0 - AUTO_INCREMENT is broken!
                                error_log("ERROR: Found row with id=0! AUTO_INCREMENT is broken. Attempting to fix...");
                                
                                // Get next available ID (max + 1, but skip 0)
                                $maxIdStmt = $conn->query("SELECT COALESCE(MAX(id), 0) AS max_id FROM supervisor_feedback_requests_corporate WHERE id > 0");
                                $maxId = $maxIdStmt->fetch(PDO::FETCH_ASSOC);
                                $newId = max(1, (int)($maxId['max_id'] ?? 0) + 1);
                                
                                // Update the row with id=0 to have a proper ID
                                $updateIdStmt = $conn->prepare("UPDATE supervisor_feedback_requests_corporate SET id = ? WHERE unique_token = ? AND id = 0");
                                $updateIdStmt->execute([$newId, $uniqueToken]);
                                
                                // Update AUTO_INCREMENT to be higher than new ID
                                $conn->exec("ALTER TABLE supervisor_feedback_requests_corporate AUTO_INCREMENT = " . ($newId + 1));
                                
                                $requestId = $newId;
                                error_log("feedback_service_corporate.php: Fixed id=0 row, assigned new ID: {$requestId}");
                            }
                        } else {
                            error_log("WARNING: Token mismatch in query result. Expected: " . substr($uniqueToken, 0, 20) . "..., Got: " . substr($tokenResult['unique_token'] ?? '', 0, 20) . "...");
                        }
                    }
                    
                    // Method 2: Use lastInsertId() as fallback (only if token query failed or returned 0)
                    if (!$requestId || $requestId <= 0) {
                        $lastId = (int)$conn->lastInsertId();
                        error_log("feedback_service_corporate.php: lastInsertId() returned: {$lastId}");
                        
                        if ($lastId > 0) {
                            // Verify this ID has the correct token
                            $verifyIdStmt = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE id = ? LIMIT 1");
                            $verifyIdStmt->execute([$lastId]);
                            $verifyIdResult = $verifyIdStmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($verifyIdResult && isset($verifyIdResult['id']) && !empty($verifyIdResult['id'])) {
                                if (isset($verifyIdResult['unique_token']) && $verifyIdResult['unique_token'] === $uniqueToken) {
                                    $requestId = (int)$verifyIdResult['id'];
                                    error_log("feedback_service_corporate.php: Verified request ID {$requestId} from lastInsertId() has correct token");
                                } else {
                                    error_log("WARNING: Request ID {$lastId} from lastInsertId() has wrong token. Expected: " . substr($uniqueToken, 0, 20) . "..., Got: " . substr($verifyIdResult['unique_token'] ?? '', 0, 20) . "...");
                                }
                            } else {
                                error_log("WARNING: Request ID {$lastId} from lastInsertId() not found in database!");
                            }
                        }
                    }
                    
                    // Method 3: Query by registration_id + token (if both previous methods failed)
                    if (!$requestId || $requestId <= 0) {
                        $regTokenStmt = $conn->prepare("SELECT id FROM supervisor_feedback_requests_corporate WHERE registration_id = ? AND unique_token = ? ORDER BY id DESC LIMIT 1");
                        $regTokenStmt->execute([$registrationId, $uniqueToken]);
                        $regTokenResult = $regTokenStmt->fetch(PDO::FETCH_ASSOC);
                        if ($regTokenResult && isset($regTokenResult['id']) && !empty($regTokenResult['id'])) {
                            $requestId = (int)$regTokenResult['id'];
                            error_log("feedback_service_corporate.php: Got request ID from registration_id+token query: {$requestId}");
                        }
                    }
                    
                    // Method 4: Get most recent request for this registration (verify token matches)
                    if (!$requestId || $requestId <= 0) {
                        $recentStmt = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE registration_id = ? ORDER BY created_at DESC, id DESC LIMIT 1");
                        $recentStmt->execute([$registrationId]);
                        $recentResult = $recentStmt->fetch(PDO::FETCH_ASSOC);
                        if ($recentResult && isset($recentResult['id']) && !empty($recentResult['id'])) {
                            // Verify token matches
                            if (isset($recentResult['unique_token']) && $recentResult['unique_token'] === $uniqueToken) {
                                $requestId = (int)$recentResult['id'];
                                error_log("feedback_service_corporate.php: Got request ID from most recent query with token match: {$requestId}");
                            } else {
                                error_log("WARNING: Most recent request has different token. Expected: " . substr($uniqueToken, 0, 20) . "..., Got: " . substr($recentResult['unique_token'] ?? '', 0, 20) . "...");
                                // Last resort: Use this ID anyway if it was just created (within last 5 seconds)
                                // This handles edge cases where token might not match due to timing
                                $recentStmt2 = $conn->prepare("SELECT id, unique_token, created_at FROM supervisor_feedback_requests_corporate WHERE registration_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 5 SECOND) ORDER BY id DESC LIMIT 1");
                                $recentStmt2->execute([$registrationId]);
                                $recentResult2 = $recentStmt2->fetch(PDO::FETCH_ASSOC);
                                if ($recentResult2 && isset($recentResult2['id']) && !empty($recentResult2['id'])) {
                                    $requestId = (int)$recentResult2['id'];
                                    error_log("feedback_service_corporate.php: Using most recent request ID {$requestId} as last resort (created within 5 seconds)");
                                }
                            }
                        }
                    }
                    
                    // If still no ID, run diagnostics BEFORE rollback
                    if (!$requestId || $requestId <= 0) {
                        error_log("ERROR: Failed to retrieve request ID after insert. Registration ID: {$registrationId}, Token: " . substr($uniqueToken, 0, 30) . "...");
                        
                        // Diagnostic: Check if the row was actually inserted (BEFORE rollback so we can see it)
                        try {
                            $diagStmt = $conn->prepare("SELECT id, unique_token, registration_id, created_at FROM supervisor_feedback_requests_corporate WHERE unique_token = ? OR registration_id = ? ORDER BY id DESC LIMIT 5");
                            $diagStmt->execute([$uniqueToken, $registrationId]);
                            $diagResults = $diagStmt->fetchAll(PDO::FETCH_ASSOC);
                            error_log("Diagnostic BEFORE rollback - Found rows: " . json_encode($diagResults));
                            
                            // Also check what lastInsertId returned
                            $diagLastId = (int)$conn->lastInsertId();
                            error_log("Diagnostic - lastInsertId() at error time: {$diagLastId}");
                            
                            // Check if there's a row with matching registration_id but different token
                            $regDiagStmt = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE registration_id = ? ORDER BY id DESC LIMIT 3");
                            $regDiagStmt->execute([$registrationId]);
                            $regDiagResults = $regDiagStmt->fetchAll(PDO::FETCH_ASSOC);
                            error_log("Diagnostic - All requests for registration_id {$registrationId}: " . json_encode($regDiagResults));
                            
                        } catch (Exception $diagError) {
                            error_log("Diagnostic query failed: " . $diagError->getMessage());
                        }
                        
                        $conn->rollBack();
                        throw new Exception("Failed to retrieve request ID after insert. Registration ID: {$registrationId}, Token: " . substr($uniqueToken, 0, 30) . "...");
                    }
                    
                    // Verify the ID one more time before committing
                    if (!$requestId || $requestId <= 0) {
                        $conn->rollBack();
                        throw new Exception("Request ID is invalid before commit. Registration ID: {$registrationId}, Token: " . substr($uniqueToken, 0, 30) . "...");
                    }
                    
                    // Final verification within transaction - ensure request exists with correct token
                    $verifyStmt = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE id = ? AND unique_token = ? LIMIT 1");
                    $verifyStmt->execute([$requestId, $uniqueToken]);
                    $verify = $verifyStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$verify || empty($verify['id'])) {
                        $conn->rollBack();
                        error_log("ERROR: Request ID {$requestId} with token not found before commit!");
                        throw new Exception("Request ID {$requestId} with token not found before commit. Registration ID: {$registrationId}");
                    }
                    
                    // Commit transaction
                    $conn->commit();
                    error_log("feedback_service_corporate.php: Successfully created and committed feedback request ID: {$requestId} for registration_id: {$registrationId}");
                    
                    skip_insert_id_retrieval:
                    // Label to skip ID retrieval if we handled duplicate token case
                    
                } catch (Exception $insertError) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    throw $insertError;
                }
            }
            
            // Final validation - ensure we have a valid request ID (for both update and insert paths)
            if (!$requestId || $requestId <= 0) {
                error_log("ERROR: Request ID is null or invalid after all operations. Registration ID: {$registrationId}");
                throw new Exception("Request ID is invalid. Registration ID: {$registrationId}, Token: " . substr($uniqueToken, 0, 30) . "...");
            }
            
            // Final verification - ensure request exists in database
            $finalVerifyStmt = $conn->prepare("SELECT id, unique_token FROM supervisor_feedback_requests_corporate WHERE id = ? LIMIT 1");
            $finalVerifyStmt->execute([$requestId]);
            $finalVerify = $finalVerifyStmt->fetch(PDO::FETCH_ASSOC);
            if (!$finalVerify || empty($finalVerify['id'])) {
                error_log("ERROR: Request ID {$requestId} does not exist in database!");
                throw new Exception("Request ID {$requestId} does not exist in database. Registration ID: {$registrationId}");
            }
            
            error_log("feedback_service_corporate.php: Final verified request ID: {$requestId} with token: " . substr($finalVerify['unique_token'], 0, 20) . "...");

            $emailSent = sendCorporateFeedbackEmail(
                $requestId,
                $supervisorEmail,
                $registration['student_name'],
                $registration['organization_name'],
                $formType,
                $uniqueToken,
                $cmsId,
                $registration['majors'] ?? ''
            );

            // Log email result
            error_log("Corporate email send result for request_id {$requestId}: " . ($emailSent ? 'SUCCESS' : 'FAILED'));

            // Update request status to 'sent' and mark registration regardless of email result
            // This ensures the request appears in the "sent" section
            try {
                $updateStmt = $conn->prepare("
                    UPDATE supervisor_feedback_requests_corporate 
                    SET status = 'sent', sent_at = NOW() 
                    WHERE id = ?
                ");
                $updateResult = $updateStmt->execute([$requestId]);
                
                if ($updateResult) {
                    $rowCount = $updateStmt->rowCount();
                    error_log("Corporate feedback request status set to 'sent' for request_id: {$requestId} (rows affected: {$rowCount})");
                    
                    // Verify the update actually worked
                    $verifyStmt = $conn->prepare("SELECT status FROM supervisor_feedback_requests_corporate WHERE id = ?");
                    $verifyStmt->execute([$requestId]);
                    $verifyResult = $verifyStmt->fetch(PDO::FETCH_ASSOC);
                    if ($verifyResult && $verifyResult['status'] !== 'sent') {
                        error_log("WARNING: Corporate status update verification failed. Expected 'sent', got '{$verifyResult['status']}' for request_id: {$requestId}");
                        // Force update again
                        $conn->prepare("UPDATE supervisor_feedback_requests_corporate SET status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$requestId]);
                    }
                } else {
                    $errorInfo = $updateStmt->errorInfo();
                    error_log("Failed to update corporate feedback request status to 'sent': " . ($errorInfo[2] ?? 'Unknown error'));
                }

                $conn->prepare("
                    UPDATE internship_registration_forms_corporate 
                    SET feedback_sent = TRUE 
                    WHERE id = ?
                ")->execute([$registrationId]);
            } catch (Exception $updateError) {
                error_log("Failed to update corporate feedback request status: " . $updateError->getMessage());
                // Try to update status one more time
                try {
                    $conn->prepare("UPDATE supervisor_feedback_requests_corporate SET status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$requestId]);
                } catch (Exception $retryError) {
                    error_log("Retry corporate update also failed: " . $retryError->getMessage());
                }
            }

            // Log admin action (only if we have valid IDs) - don't fail if this fails
            $adminId = (int)($admin['id'] ?? 0);
            if ($adminId > 0 && $requestId > 0) {
                try {
                    // Always ensure AUTO_INCREMENT and clean id=0 before INSERT
                    ensureAutoIncrement($conn, 'admin_feedback_actions_corporate', true);
                    
                    // Double-check: if still fails, try to get max id and set AUTO_INCREMENT higher
                    $maxStmt = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM admin_feedback_actions_corporate");
                    $maxResult = $maxStmt->fetch();
                    $nextId = (int)($maxResult['next_id'] ?? 1);
                    if ($nextId <= 0) $nextId = 1;
                    $conn->exec("ALTER TABLE `admin_feedback_actions_corporate` AUTO_INCREMENT = {$nextId}");

                $logStmt = $conn->prepare("
                    INSERT INTO admin_feedback_actions_corporate (admin_id, request_id, action_type, action_details)
                    VALUES (?, ?, 'send_feedback', ?)
                ");
                $logStmt->execute([
                        $adminId,
                    $requestId,
                    json_encode([
                        'registration_id' => $registrationId,
                        'student_name' => $registration['student_name'],
                        'supervisor_email' => $registration['contact_person_email'],
                            'form_type' => $formType,
                            'email_sent' => $emailSent
                    ])
                ]);
                } catch (Exception $logError) {
                    // Log the error but don't fail the entire operation
                    error_log("Failed to log admin corporate feedback action: " . $logError->getMessage() . " | admin_id={$adminId}, request_id={$requestId}");
                    // Try one more time with force cleanup
                    try {
                        $conn->exec("DELETE FROM `admin_feedback_actions_corporate` WHERE `id` = 0");
                        $conn->exec("ALTER TABLE `admin_feedback_actions_corporate` AUTO_INCREMENT = 1");
                    } catch (Exception $cleanupError) {
                        error_log("Cleanup also failed: " . $cleanupError->getMessage());
                    }
                }
            } else {
                error_log("Skipping admin corporate action log: admin_id={$adminId}, request_id={$requestId}");
            }

            if ($emailSent) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Corporate feedback request sent successfully'
                ]);
            } else {
                // Email failed but request was created - return partial success
                echo json_encode([
                    'success' => false,
                    'message' => 'Corporate feedback request created but email sending failed. Please try resending.',
                    'data' => [
                        'request_id' => $requestId
                    ]
                ]);
            }
        } elseif ($action === 'resend_feedback') {
            $input = json_decode(file_get_contents('php://input'), true);
            $requestId = $input['request_id'] ?? null;

            if (!$requestId) {
                throw new Exception("Request ID is required");
            }

            $stmt = $conn->prepare("
                SELECT sfrc.*, s.name AS student_name, s.cms_id
                FROM supervisor_feedback_requests_corporate sfrc
                JOIN students s ON sfrc.student_id = s.id
                WHERE sfrc.id = ?
            ");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request) {
                throw new Exception("Corporate feedback request not found");
            }

            $newToken = generateUniqueToken();

            // Delete any existing responses to allow resubmission
            try {
                $deleteResponseStmt = $conn->prepare("DELETE FROM supervisor_feedback_responses_corporate WHERE request_id = ?");
                $deleteResponseStmt->execute([$requestId]);
                $deletedCount = $deleteResponseStmt->rowCount();
                if ($deletedCount > 0) {
                    error_log("feedback_service_corporate.php: Deleted {$deletedCount} existing response(s) when resending request_id: {$requestId}");
                }
            } catch (Exception $deleteError) {
                error_log("feedback_service_corporate.php: Failed to delete existing responses when resending (non-critical): " . $deleteError->getMessage());
            }

            $conn->prepare("
                UPDATE supervisor_feedback_requests_corporate
                SET unique_token = ?, expires_at = DATE_ADD(NOW(), INTERVAL 30 DAY), status = 'pending', sent_at = NULL, completed_at = NULL
                WHERE id = ?
            ")->execute([$newToken, $requestId]);

            $emailSent = sendCorporateFeedbackEmail(
                $requestId,
                $request['supervisor_email'],
                $request['student_name'],
                $request['company_name'],
                $request['form_type'],
                $newToken,
                $request['cms_id'] ?? '',
                $request['department'] ?? ''
            );

            if ($emailSent) {
                $conn->prepare("
                    UPDATE supervisor_feedback_requests_corporate 
                    SET status = 'sent', sent_at = NOW() 
                    WHERE id = ?
                ")->execute([$requestId]);

                // Log admin action (only if we have valid IDs)
                $adminId = (int)($admin['id'] ?? 0);
                $requestIdInt = (int)$requestId;
                if ($adminId > 0 && $requestIdInt > 0) {
                    try {
                        // Always ensure AUTO_INCREMENT and clean id=0 before INSERT
                        ensureAutoIncrement($conn, 'admin_feedback_actions_corporate', true);
                        
                        // Double-check: if still fails, try to get max id and set AUTO_INCREMENT higher
                        $maxStmt = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM admin_feedback_actions_corporate");
                        $maxResult = $maxStmt->fetch();
                        $nextId = (int)($maxResult['next_id'] ?? 1);
                        if ($nextId <= 0) $nextId = 1;
                        $conn->exec("ALTER TABLE `admin_feedback_actions_corporate` AUTO_INCREMENT = {$nextId}");

                $logStmt = $conn->prepare("
                    INSERT INTO admin_feedback_actions_corporate (admin_id, request_id, action_type, action_details)
                    VALUES (?, ?, 'resend_feedback', ?)
                ");
                $logStmt->execute([
                            $adminId,
                            $requestIdInt,
                    json_encode([
                        'student_name' => $request['student_name'],
                        'supervisor_email' => $request['supervisor_email'],
                        'form_type' => $request['form_type']
                    ])
                ]);
                    } catch (Exception $logError) {
                        // Log the error but don't fail the entire operation
                        error_log("Failed to log admin corporate feedback resend action: " . $logError->getMessage());
                        // Try one more time with force cleanup
                        try {
                            $conn->exec("DELETE FROM `admin_feedback_actions_corporate` WHERE `id` = 0");
                            $conn->exec("ALTER TABLE `admin_feedback_actions_corporate` AUTO_INCREMENT = 1");
                        } catch (Exception $cleanupError) {
                            error_log("Cleanup also failed: " . $cleanupError->getMessage());
                        }
                    }
                } else {
                    error_log("Skipping admin corporate resend action log: admin_id={$adminId}, request_id={$requestIdInt}");
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'Corporate feedback request resent successfully'
                ]);
            } else {
                throw new Exception("Failed to resend feedback email");
            }
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn = null;
    }
}
?>

