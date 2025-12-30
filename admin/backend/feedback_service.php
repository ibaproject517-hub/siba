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
require_once '../../includes/GmailService.php';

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
            return; // Table doesn't exist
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

function ensureSupervisorFeedbackSchema(PDO $db): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }

    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS supervisor_feedback_requests (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                registration_id INT NOT NULL,
                student_id INT NOT NULL,
                supervisor_email VARCHAR(255) NOT NULL,
                supervisor_name VARCHAR(255) NULL,
                company_name VARCHAR(255) NULL,
                department VARCHAR(100) NULL,
                program VARCHAR(100) NULL,
                form_type ENUM('electrical','computer_systems','general','social') NOT NULL DEFAULT 'general',
                unique_token VARCHAR(255) NOT NULL,
                status ENUM('pending','sent','completed','expired') DEFAULT 'pending',
                sent_at TIMESTAMP NULL,
                completed_at TIMESTAMP NULL,
                expires_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_registration_id (registration_id),
                INDEX idx_student_id (student_id),
                INDEX idx_supervisor_email (supervisor_email),
                INDEX idx_status (status),
                INDEX idx_expires_at (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: create table failed - " . $e->getMessage());
    }

    try {
        $db->exec("ALTER TABLE supervisor_feedback_requests ADD PRIMARY KEY (id)");
    } catch (Exception $e) {
        // Primary key may already exist
    }

    try {
        $db->exec("ALTER TABLE supervisor_feedback_requests MODIFY COLUMN id INT UNSIGNED NOT NULL AUTO_INCREMENT");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: auto increment enforcement failed - " . $e->getMessage());
    }

    try {
        $db->exec("ALTER TABLE supervisor_feedback_requests MODIFY COLUMN form_type ENUM('electrical','computer_systems','general','social') NOT NULL DEFAULT 'general'");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: enum update failed - " . $e->getMessage());
    }

    try {
        $db->exec("UPDATE supervisor_feedback_requests SET form_type = 'social' WHERE form_type IS NULL OR form_type = '' OR form_type NOT IN ('electrical','computer_systems','general','social')");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: normalize form_type failed - " . $e->getMessage());
    }

    try {
        $db->exec("ALTER TABLE supervisor_feedback_requests MODIFY COLUMN unique_token VARCHAR(255) NOT NULL");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: unique_token alter failed - " . $e->getMessage());
    }

    try {
        $db->exec("ALTER TABLE supervisor_feedback_requests MODIFY COLUMN expires_at TIMESTAMP NULL DEFAULT NULL");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: expires_at alter failed - " . $e->getMessage());
    }

    $indexStatements = [
        "ALTER TABLE supervisor_feedback_requests ADD INDEX idx_unique_token (unique_token)",
        "ALTER TABLE supervisor_feedback_requests ADD INDEX idx_company_name (company_name)"
    ];
    foreach ($indexStatements as $sql) {
        try {
            $db->exec($sql);
        } catch (Exception $e) {
            // Index likely exists or exceeds limits; safe to ignore
        }
    }

    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS feedback_email_logs (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                request_id INT NOT NULL,
                email_type ENUM('initial','reminder','follow_up') DEFAULT 'initial',
                recipient_email VARCHAR(255) NOT NULL,
                subject VARCHAR(500) NOT NULL,
                status ENUM('pending','sent','delivered','failed','bounced') DEFAULT 'pending',
                error_message TEXT NULL,
                sent_at TIMESTAMP NULL,
                delivered_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_request_id (request_id),
                INDEX idx_recipient_email (recipient_email),
                INDEX idx_status (status),
                INDEX idx_sent_at (sent_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: ensure feedback_email_logs failed - " . $e->getMessage());
    }

    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS supervisor_feedback_responses (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                request_id INT NOT NULL,
                registration_id INT NOT NULL,
                student_id INT NOT NULL,
                supervisor_email VARCHAR(255) NOT NULL,
                supervisor_name VARCHAR(255) NULL,
                supervisor_designation VARCHAR(255) NULL,
                company_name VARCHAR(255) NULL,
                intern_position VARCHAR(255) NULL,
                form_type ENUM('electrical','computer_systems','general','social') NOT NULL DEFAULT 'general',
                overall_performance VARCHAR(50) NULL,
                recommendations TEXT NULL,
                comments TEXT NULL,
                submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_request_id (request_id),
                INDEX idx_registration_id (registration_id),
                INDEX idx_student_id (student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: create responses table failed - " . $e->getMessage());
    }

    try {
        $db->exec("ALTER TABLE supervisor_feedback_responses MODIFY COLUMN id INT UNSIGNED NOT NULL AUTO_INCREMENT");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: responses auto increment enforcement failed - " . $e->getMessage());
    }

    try {
        $db->exec("ALTER TABLE supervisor_feedback_responses MODIFY COLUMN form_type ENUM('electrical','computer_systems','general','social') NOT NULL DEFAULT 'general'");
    } catch (Exception $e) {
        error_log("ensureSupervisorFeedbackSchema: responses form_type enum update failed - " . $e->getMessage());
    }

    $socialFields = [
        'social_quality_work' => "VARCHAR(50)",
        'social_quality_work_comments' => "TEXT",
        'social_productivity' => "VARCHAR(50)",
        'social_productivity_comments' => "TEXT",
        'social_technical_skills' => "VARCHAR(50)",
        'social_technical_skills_comments' => "TEXT",
        'social_communication' => "VARCHAR(50)",
        'social_communication_comments' => "TEXT",
        'social_teamwork' => "VARCHAR(50)",
        'social_teamwork_comments' => "TEXT",
        'social_problem_solving' => "VARCHAR(50)",
        'social_problem_solving_comments' => "TEXT",
        'social_empathy' => "VARCHAR(50)",
        'social_empathy_comments' => "TEXT",
        'social_self_awareness' => "VARCHAR(50)",
        'social_self_awareness_comments' => "TEXT",
        'social_growth' => "VARCHAR(50)",
        'social_growth_comments' => "TEXT",
        'social_strengths' => "TEXT",
        'social_areas_improvement' => "TEXT",
        'social_overall_assessment' => "TEXT"
    ];

    foreach ($socialFields as $column => $definition) {
        try {
            $db->exec("ALTER TABLE supervisor_feedback_responses ADD COLUMN {$column} {$definition} NULL");
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') === false) {
                error_log("ensureSupervisorFeedbackSchema: failed adding column {$column} - " . $e->getMessage());
            }
        }
    }

    $ensured = true;
}

function authenticateAdmin() {
    // Support multiple server setups for Authorization header
    // Get token from Authorization / X-Auth-Token / ?token=...
    $token = get_auth_token();
    if (!$token) return false;

    try {
        $decoded = base64_decode($token);
        $parts = explode('|', $decoded);
        // Accept tokens with 2 or 3 parts
        if (count($parts) < 2) return false;

        $adminId = $parts[0];
        $email = $parts[1];

        global $conn;
        $stmt = $conn->prepare("SELECT id, name, email FROM admin WHERE id = ? AND email = ?");
        $stmt->execute([$adminId, $email]);
        $admin = $stmt->fetch();
        if (!$admin) return false;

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

function determineFormType($program, $department) {
    // For social internships, always use 'social' form type (same form for all majors)
    // This function is used for social internships, so return 'social'
    // Corporate internships have their own determineFormType function
    return 'social';
}

function generateUniqueToken() {
    return bin2hex(random_bytes(32));
}

function findSocialRequestId(PDO $conn, int $registrationId, string $uniqueToken, string $supervisorEmail = ''): ?int {
    $lastInsertId = (int)$conn->lastInsertId();
    if ($lastInsertId > 0) {
        return $lastInsertId;
    }

    $lookups = [
        ["SELECT id FROM supervisor_feedback_requests WHERE unique_token = ? LIMIT 1", [$uniqueToken]],
        ["SELECT id FROM supervisor_feedback_requests WHERE registration_id = ? AND unique_token = ? ORDER BY id DESC LIMIT 1", [$registrationId, $uniqueToken]],
        ["SELECT id FROM supervisor_feedback_requests WHERE registration_id = ? AND supervisor_email = ? ORDER BY created_at DESC, id DESC LIMIT 1", [$registrationId, $supervisorEmail]],
        ["SELECT id FROM supervisor_feedback_requests WHERE registration_id = ? ORDER BY created_at DESC, id DESC LIMIT 1", [$registrationId]],
    ];

    foreach ($lookups as [$sql, $params]) {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['id'])) {
            return (int)$row['id'];
        }
    }

    $maxStmt = $conn->query("SELECT COALESCE(MAX(id), 0) AS max_id FROM supervisor_feedback_requests");
    $maxRow = $maxStmt ? $maxStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($maxRow && (int)$maxRow['max_id'] > 0) {
        return (int)$maxRow['max_id'];
    }

    return null;
}

function getFormFieldsByType($formType) {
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

function sendFeedbackEmail($requestId, $supervisorEmail, $studentName, $companyName, $formType, $uniqueToken, $studentCmsId = '', $department = '', $registrationId = null) {
    global $conn;
    
    // Use dynamic base URL so it works on any server
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Get the base path - go up from admin/backend to root, then add /feedback
    $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '/admin/backend/feedback_service.php';
    $basePath = dirname(dirname(dirname($scriptPath))); // /admin/backend -> /admin -> / (root)
    $basePath = rtrim($basePath, '/\\');
    if (empty($basePath) || $basePath === '.') {
        $basePath = '';
    }
    $baseUrl = $scheme . $host . $basePath . '/feedback';
    $queryParams = [
        'token' => $uniqueToken,
        'request_id' => $requestId,
        'registration_id' => $registrationId,
        'type' => 'social'
    ];
    $filteredParams = array_filter($queryParams, function($value) {
        return !empty($value) && $value !== 0 && $value !== '0';
    });
    $formUrl = $baseUrl . "/form.php?" . http_build_query($filteredParams);
    
    // Ensure the URL is properly formatted
    $formUrl = str_replace('//', '/', $formUrl);
    $formUrl = str_replace('http:/', 'http://', $formUrl);
    $formUrl = str_replace('https:/', 'https://', $formUrl);
    
    // Log the token and URL for debugging
    error_log("sendFeedbackEmail: FormType={$formType}, Token=" . substr($uniqueToken, 0, 20) . "... (length: " . strlen($uniqueToken) . "), URL=" . $formUrl);
    
    // Email templates based on form type
    $emailTemplates = [
        'electrical' => [
            'subject' => 'Internship Feedback Request - Electrical Engineering Student',
            'body' => "Dear Supervisor,

We are highly thankful to you and your organization for providing hands-on learning opportunities to our graduate(s) at your esteemed organization. Sukkur IBA University is striving hard to impart quality education to the students of underprivileged areas of Pakistan.

You are kindly requested to provide feedback for the following student:

STUDENT DETAILS:
- Name: {$studentName}
- CMS ID: {$studentCmsId}
- Department: Electrical Engineering
- Company: {$companyName}

In order to know their performance during the internship, we require feedback from supervisors. This feedback would not only help us in knowing their performance and would also help us to strengthen our internship program.

We would be thankful to you for sparing a few minutes to fill out the attached form. Please submit your response using the link below ideally by the end of this week.

Feedback Form Link: {$formUrl}

This form is specifically designed for Electrical Engineering students and includes assessments for:
- Electrical engineering fundamentals and technical skills
- Problem solving abilities
- System design capabilities
- Hardware and software tool usage
- Professional ethics and communication skills

Thank you for your time and cooperation.

Best regards,
Sukkur IBA University
Career Development Center"
        ],
        'computer_systems' => [
            'subject' => 'Internship Feedback Request - Computer Systems Engineering Student',
            'body' => "Dear Supervisor,

We are highly thankful to you and your organization for providing hands-on learning opportunities to our graduate(s) at your esteemed organization. Sukkur IBA University is striving hard to impart quality education to the students of underprivileged areas of Pakistan.

You are kindly requested to provide feedback for the following student:

STUDENT DETAILS:
- Name: {$studentName}
- CMS ID: {$studentCmsId}
- Department: Computer Systems Engineering
- Company: {$companyName}

In order to know their performance during the internship, we require feedback from supervisors. This feedback would not only help us in knowing their performance and would also help us to strengthen our internship program.

We would be thankful to you for sparing a few minutes to fill out the attached form. Please submit your response using the link below ideally by the end of this week.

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
        'social' => [
            'subject' => 'Social Internship Feedback Request - Social and Community Engagement',
            'body' => "Dear Supervisor,

We are highly thankful to you and your organization for providing hands-on learning opportunities to our student at your esteemed organization.

You are kindly requested to provide feedback for the following student:

STUDENT DETAILS:
- Name: {$studentName}
- CMS ID: {$studentCmsId}
- Department/Program: {$department}
- Organization: {$companyName}

In order to know their performance during the social internship, we require feedback from supervisors. This feedback will help us strengthen our internship program.

Please submit your response using the link below ideally by the end of this week.

Feedback Form Link: {$formUrl}

This form is specifically designed for Social and Community Engagement internships and includes assessments for:
- Quality of Work
- Productivity and Time Management
- Technical and Professional Skills
- Communication Skills
- Teamwork and Collaboration
- Problem-Solving and Initiative
- Empathy and Understanding
- Self-Awareness and Confidence
- Professional and Personal Growth

Thank you for your time and cooperation.

Best regards,
Sukkur IBA University
Career Development Center"
        ],
        'general' => [
            'subject' => 'Internship Feedback Request - General Assessment',
            'body' => "Dear Supervisor,

We are highly thankful to you and your organization for providing hands-on learning opportunities to our graduate(s) at your esteemed organization. Sukkur IBA University is striving hard to impart quality education to the students of underprivileged areas of Pakistan.

You are kindly requested to provide feedback for the following student:

STUDENT DETAILS:
- Name: {$studentName}
- CMS ID: {$studentCmsId}
- Department: {$department}
- Company: {$companyName}

In order to know their performance during the internship, we require feedback from supervisors. This feedback would not only help us in knowing their performance and would also help us to strengthen our internship program.

We would be thankful to you for sparing a few minutes to fill out the attached form. Please submit your response using the link below ideally by the end of this week.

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
    
    $template = $emailTemplates[$formType];
    
    // Initialize Gmail service
    $gmailService = new GmailService();
    
    // Send email using Gmail service
    $emailSent = $gmailService->sendFeedbackEmail(
        $supervisorEmail,
        'Supervisor',
        $template['subject'],
        $template['body']
    );
    
    // Log the email attempt (only if request_id is valid)
    if ($requestId && (int)$requestId > 0) {
        try {
            ensureAutoIncrement($conn, 'feedback_email_logs');
    $logStmt = $conn->prepare("INSERT INTO feedback_email_logs (request_id, recipient_email, subject, status, sent_at) VALUES (?, ?, ?, ?, NOW())");
    $sentStatus = $emailSent ? 'sent' : 'failed';
    $logStmt->execute([$requestId, $supervisorEmail, $template['subject'], $sentStatus]);
        } catch (Exception $logError) {
            error_log("Failed to log feedback email: " . $logError->getMessage());
        }
    }
    
    if ($emailSent) {
        error_log("Feedback Email sent successfully to: " . $supervisorEmail . " with URL: " . $formUrl);
    } else {
        error_log("Failed to send feedback email to: " . $supervisorEmail);
    }
    
    return $emailSent;
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception("Connection failed: Unable to connect to database");
    }

        ensureSupervisorFeedbackSchema($conn);
    // Ensure AUTO_INCREMENT is working for feedback tables
    ensureAutoIncrement($conn, 'admin_feedback_actions');
    ensureAutoIncrement($conn, 'supervisor_feedback_requests');
    ensureAutoIncrement($conn, 'feedback_email_logs');

    $admin = authenticateAdmin();
    if (!$admin) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'list';
        
        if ($action === 'list') {
            // Get all feedback requests with registration details
            $query = "
                SELECT 
                    sfr.id,
                    sfr.registration_id,
                    sfr.student_id,
                    sfr.supervisor_email,
                    sfr.supervisor_name,
                    sfr.company_name,
                    sfr.department,
                    sfr.program,
                    sfr.form_type,
                    sfr.status,
                    sfr.created_at,
                    sfr.sent_at,
                    sfr.completed_at,
                    sfr.expires_at,
                    irf.organization_name,
                    s.name as student_name,
                    s.cms_id,
                    irf.supervisor_email as reg_supervisor_email,
                    irf.supervisor_name as reg_supervisor_name
                FROM supervisor_feedback_requests sfr
                JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
                JOIN students s ON sfr.student_id = s.id
                ORDER BY sfr.created_at DESC
            ";
            
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $requests = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => ['requests' => $requests]
            ]);
            
        } elseif ($action === 'stats') {
            // Return counts for dashboard cards
            // pending = registrations that are approved but feedback not sent yet (To Send)
            // other statuses come from supervisor_feedback_requests
            $stats = [ 'pending' => 0, 'sent' => 0, 'completed' => 0, 'expired' => 0 ];

            // Pending (To Send) from approved registrations
            $pendingStmt = $conn->prepare("SELECT COUNT(*) FROM internship_registration_forms 
                WHERE status = 'approved' 
                AND (feedback_sent IS NULL OR feedback_sent = 0)
                AND (
                    (supervisor_email IS NOT NULL AND supervisor_email != '')
                    OR (contact_person_email IS NOT NULL AND contact_person_email != '')
                )
            ");
            $pendingStmt->execute();
            $stats['pending'] = (int) $pendingStmt->fetchColumn();

            // Sent/Completed/Expired from requests
            $reqCounts = [ 'sent' => 0, 'completed' => 0, 'expired' => 0 ];
            $stmt = $conn->query("SELECT status, COUNT(*) AS cnt FROM supervisor_feedback_requests GROUP BY status");
            foreach ($stmt->fetchAll() as $row) {
                $key = strtolower($row['status']);
                if (isset($reqCounts[$key])) {
                    $reqCounts[$key] = (int)$row['cnt'];
                }
            }
            $stats = array_merge($stats, $reqCounts);

            echo json_encode([ 'success' => true, 'data' => $stats ]);
            
        } elseif ($action === 'pending') {
            // Get approved registrations that haven't had feedback sent yet
            $query = "
                SELECT 
                    irf.id as registration_id,
                    irf.student_id,
                    irf.organization_name as company_name,
                    COALESCE(irf.supervisor_email, irf.contact_person_email) as supervisor_email,
                    COALESCE(irf.supervisor_name, irf.contact_person_name) as supervisor_name,
                    COALESCE(irf.supervisor_designation, irf.contact_person_designation) as supervisor_designation,
                    irf.majors as department,
                    irf.program,
                    irf.number_of_internship,
                    s.name as student_name,
                    s.cms_id,
                    irf.created_at,
                    irf.updated_at,
                    CASE 
                        WHEN LOWER(irf.majors) LIKE '%computer systems engineering%' THEN 'computer_systems'
                        WHEN LOWER(irf.majors) LIKE '%electrical%' OR LOWER(irf.majors) LIKE '%power%' OR LOWER(irf.majors) LIKE '%electronics%' THEN 'electrical'
                        ELSE 'general'
                    END as form_type
                FROM internship_registration_forms irf
                JOIN students s ON irf.student_id = s.id
                WHERE irf.status = 'approved' 
                AND (irf.feedback_sent IS NULL OR irf.feedback_sent = FALSE)
                AND (
                    (irf.supervisor_email IS NOT NULL AND irf.supervisor_email != '')
                    OR (irf.contact_person_email IS NOT NULL AND irf.contact_person_email != '')
                )
                ORDER BY irf.created_at DESC
            ";
            
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $pending = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => ['pending' => $pending]
            ]);
            
         } elseif ($action === 'responded') {
            // Show requests that have been completed (response received)
            // IMPORTANT: Select sfrr.id FIRST as response_id to avoid field conflicts
            $query = "
                SELECT 
                    sfr.id,
                    sfr.id as request_id,
                    sfr.registration_id,
                    sfr.student_id,
                    sfr.supervisor_name,
                    sfr.supervisor_email,
                    sfr.company_name,
                    sfr.form_type,
                    sfr.status,
                    sfr.sent_at,
                    sfr.completed_at,
                    s.name as student_name,
                    s.cms_id,
                    irf.majors as department,
                    irf.program,
                    irf.start_date,
                    irf.number_of_internship,
                    sfrr.id as response_id,
                    sfrr.id as responseId,
                    sfrr.overall_performance,
                    sfrr.comments,
                    sfrr.submitted_at
                FROM supervisor_feedback_requests sfr
                JOIN students s ON sfr.student_id = s.id
                JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
                INNER JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                WHERE sfr.status = 'completed'
                ORDER BY sfrr.submitted_at DESC
            ";
            
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $requests = $stmt->fetchAll();
            
            // Debug: Log first response to check response_id
            if (!empty($requests)) {
                error_log("First responded request - response_id: " . ($requests[0]['response_id'] ?? 'NOT SET'));
            }
            
            echo json_encode([
                'success' => true,
                'data' => ['requests' => $requests]
            ]);
            
        } elseif ($action === 'sent') {
            // Show requests that have been sent but not yet responded to
            $query = "
                SELECT 
                    sfr.id,
                    sfr.registration_id,
                    sfr.student_id,
                    sfr.supervisor_name,
                    sfr.supervisor_email,
                    sfr.company_name,
                    sfr.form_type,
                    sfr.status,
                    sfr.sent_at,
                    sfr.expires_at,
                    sfr.completed_at,
                    s.name as student_name,
                    s.cms_id,
                    irf.contact_person_designation as supervisor_designation,
                    irf.program,
                    irf.majors as department,
                    irf.number_of_internship,
                    CASE 
                        WHEN sfr.expires_at < NOW() AND sfr.status = 'sent' THEN 'expired'
                        ELSE sfr.status
                    END AS display_status
                FROM supervisor_feedback_requests sfr
                JOIN students s ON sfr.student_id = s.id
                JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
                LEFT JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                WHERE sfr.status = 'sent' AND (sfrr.id IS NULL OR sfrr.id = 0)
                ORDER BY sfr.sent_at DESC
            ";
            
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $sent = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $sent
            ]);
            
        } elseif ($action === 'approved_all') {
            // List ALL approved registrations to seed supervisor feedback (even if already sent)
            $query = "
                SELECT 
                    irf.id as registration_id,
                    irf.student_id,
                    s.name as student_name,
                    s.cms_id,
                    irf.organization_name as company_name,
                    COALESCE(irf.supervisor_email, irf.contact_person_email) as supervisor_email,
                    COALESCE(irf.supervisor_name, irf.contact_person_name) as supervisor_name,
                    COALESCE(irf.supervisor_designation, irf.contact_person_designation) as supervisor_designation,
                    irf.majors as department,
                    irf.program,
                    irf.status,
                    irf.created_at,
                    irf.updated_at,
                    COALESCE(irf.feedback_sent, 0) as feedback_sent
                FROM internship_registration_forms irf
                JOIN students s ON irf.student_id = s.id
                WHERE irf.status = 'approved'
                ORDER BY irf.created_at DESC
            ";
            
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $approved = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => ['approved' => $approved]
            ]);
            
        } elseif ($action === 'email_status' && isset($_GET['request_id'])) {
            $requestId = $_GET['request_id'];
            
            // Get email logs for this request
            $query = "
                SELECT fel.*, sfr.supervisor_email, sfr.supervisor_name, s.name as student_name
                FROM feedback_email_logs fel
                JOIN supervisor_feedback_requests sfr ON fel.request_id = sfr.id
                JOIN students s ON sfr.student_id = s.id
                WHERE fel.request_id = ?
                ORDER BY fel.created_at DESC
            ";
            
            $stmt = $conn->prepare($query);
            $stmt->execute([$requestId]);
            $emailLogs = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => ['email_logs' => $emailLogs]
            ]);
            
        } elseif ($action === 'test_email') {
            // Test email functionality
            $testEmail = 'mnaeem@iba-suk.edu.pk'; // Admin email for testing
            
            $gmailService = new GmailService();
            $emailSent = $gmailService->sendFeedbackEmail(
                $testEmail,
                'Test Supervisor',
                'Test Email - Supervisor Feedback System',
                "Dear Test Supervisor,\n\nThis is a test email to verify the supervisor feedback email system is working correctly.\n\nTest Details:\n- Time: " . date('Y-m-d H:i:s') . "\n- System: Internship Management System\n- Purpose: Supervisor feedback email testing\n\nBest regards,\nSukkur IBA University - Internship Department"
            );
            
            echo json_encode([
                'success' => $emailSent,
                'message' => $emailSent ? 'Test email sent successfully!' : 'Failed to send test email. Check logs for details.',
                'test_email' => $testEmail
            ]);
            
        } elseif ($action === 'view_response' && isset($_GET['id'])) {
             try {
                 ob_start(); // Prevent premature output
                 
                 $requestId = (int)$_GET['id'];
                 
                 if ($requestId <= 0) {
                     ob_end_clean();
                     send_json_response(['success' => false, 'message' => 'Invalid request ID'], 400);
                     exit;
                 }
                 
                 // Get feedback response details with all related information
                 // IMPORTANT: Select sfrr.id as response_id FIRST, then sfrr.* to avoid id field conflicts
                 $query = "
                     SELECT 
                         sfr.id as request_id,
                         sfr.registration_id,
                         sfr.student_id,
                         sfr.supervisor_name,
                         sfr.supervisor_email,
                         sfr.company_name,
                         sfr.form_type,
                         sfr.status,
                         sfr.sent_at,
                         sfr.completed_at,
                         sfr.created_at as request_created_at,
                         sfrr.id as response_id,
                         sfrr.request_id,
                         sfrr.registration_id as response_registration_id,
                         sfrr.student_id as response_student_id,
                         sfrr.supervisor_email as response_supervisor_email,
                         sfrr.supervisor_name as response_supervisor_name,
                         sfrr.supervisor_designation,
                         sfrr.company_name as response_company_name,
                         sfrr.intern_position,
                         sfrr.form_type as response_form_type,
                         sfrr.overall_performance,
                         sfrr.recommendations,
                         sfrr.comments,
                         sfrr.submitted_at,
                         sfrr.ee_knowledge_fundamentals, sfrr.ee_problem_solving, sfrr.ee_design_ability,
                         sfrr.ee_investigation, sfrr.ee_hardware_software, sfrr.ee_social_impact,
                         sfrr.ee_sustainability, sfrr.ee_ethics, sfrr.ee_teamwork, sfrr.ee_communication,
                         sfrr.ee_project_management, sfrr.ee_learning_development,
                         sfrr.cse_knowledge_fundamentals, sfrr.cse_problem_solving, sfrr.cse_design_ability,
                         sfrr.cse_investigation, sfrr.cse_hardware_software, sfrr.cse_social_impact,
                         sfrr.cse_sustainability, sfrr.cse_ethics, sfrr.cse_teamwork, sfrr.cse_communication,
                         sfrr.cse_project_management, sfrr.cse_learning_development,
                         sfrr.general_attendance, sfrr.general_punctuality, sfrr.general_dress, sfrr.general_attitude,
                         sfrr.general_criticism, sfrr.general_questions, sfrr.general_motivation, sfrr.general_ethics,
                         sfrr.general_knowledge, sfrr.general_verbal_communication, sfrr.general_written_communication,
                         sfrr.general_analytical_skills, sfrr.general_technical_skills, sfrr.general_deadlines,
                         sfrr.general_initiative, sfrr.general_priorities,
                         sfrr.social_quality_work, sfrr.social_quality_work_comments,
                         sfrr.social_productivity, sfrr.social_productivity_comments,
                         sfrr.social_technical_skills, sfrr.social_technical_skills_comments,
                         sfrr.social_communication, sfrr.social_communication_comments,
                         sfrr.social_teamwork, sfrr.social_teamwork_comments,
                         sfrr.social_problem_solving, sfrr.social_problem_solving_comments,
                         sfrr.social_empathy, sfrr.social_empathy_comments,
                         sfrr.social_self_awareness, sfrr.social_self_awareness_comments,
                         sfrr.social_growth, sfrr.social_growth_comments,
                         sfrr.social_strengths, sfrr.social_areas_improvement, sfrr.social_overall_assessment,
                         s.name as student_name, 
                         s.cms_id,
                         s.email as student_email,
                         irf.majors as department,
                         irf.program,
                         irf.organization_name,
                         irf.start_date,
                         irf.end_date
                     FROM supervisor_feedback_requests sfr
                     INNER JOIN supervisor_feedback_responses sfrr ON sfr.id = sfrr.request_id
                     JOIN students s ON sfr.student_id = s.id
                     LEFT JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
                     WHERE sfr.id = ? AND sfrr.id > 0
                 ";
                 
                 $stmt = $conn->prepare($query);
                 $stmt->execute([$requestId]);
                 $response = $stmt->fetch();
                 
                 ob_end_clean(); // Clear any output before sending JSON
                 
                 if ($response) {
                     // Ensure response_id is set correctly - it should be sfrr.id
                     if (!isset($response['response_id']) || $response['response_id'] == 0 || $response['response_id'] == '0') {
                         error_log("Warning: response_id is 0 for request_id: " . $requestId);
                         
                         // Try to find response_id directly from supervisor_feedback_responses table
                         $fallbackStmt = $conn->prepare("SELECT id as response_id FROM supervisor_feedback_responses WHERE request_id = ? LIMIT 1");
                         $fallbackStmt->execute([$requestId]);
                         $fallbackResponse = $fallbackStmt->fetch();
                         
                         if ($fallbackResponse && isset($fallbackResponse['response_id']) && $fallbackResponse['response_id'] > 0) {
                             $response['response_id'] = $fallbackResponse['response_id'];
                             error_log("Fixed response_id from fallback query: " . $response['response_id']);
                         } else {
                             // If still no response_id, return error
                             send_json_response(['success' => false, 'message' => 'Feedback response not found for request ID: ' . $requestId . '. The supervisor may not have submitted the feedback yet.'], 404);
                             exit;
                         }
                     }
                     
                     send_json_response([
                         'success' => true,
                         'data' => $response
                     ]);
                 } else {
                     // Try alternative query - maybe the response exists but JOIN failed
                     $altStmt = $conn->prepare("SELECT COUNT(*) as count FROM supervisor_feedback_responses WHERE request_id = ?");
                     $altStmt->execute([$requestId]);
                     $altResult = $altStmt->fetch();
                     
                     if ($altResult && $altResult['count'] > 0) {
                         // Response exists but JOIN failed - retry with simpler query
                         $retryQuery = "
                             SELECT 
                                 sfr.id as request_id,
                                 sfrr.id as response_id,
                                 sfrr.*,
                                 s.name as student_name,
                                 s.cms_id,
                                 irf.majors as department,
                                 irf.program,
                                 irf.organization_name
                             FROM supervisor_feedback_responses sfrr
                             JOIN supervisor_feedback_requests sfr ON sfrr.request_id = sfr.id
                             JOIN students s ON sfr.student_id = s.id
                             LEFT JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
                             WHERE sfr.id = ?
                         ";
                         $retryStmt = $conn->prepare($retryQuery);
                         $retryStmt->execute([$requestId]);
                         $retryResponse = $retryStmt->fetch();
                         
                         if ($retryResponse) {
                             send_json_response([
                                 'success' => true,
                                 'data' => $retryResponse
                             ]);
                         } else {
                             send_json_response(['success' => false, 'message' => 'Feedback response not found for request ID: ' . $requestId], 404);
                         }
                     } else {
                         send_json_response(['success' => false, 'message' => 'Feedback response not found for request ID: ' . $requestId . '. The supervisor may not have submitted the feedback yet.'], 404);
                     }
                 }
             } catch (Exception $e) {
                 ob_end_clean();
                 error_log("view_response error: " . $e->getMessage());
                 send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
             }
             
         } elseif ($action === 'view_form' && isset($_GET['id'])) {
             $requestId = $_GET['id'];
             
             // Get feedback request details and form information
             $query = "
                 SELECT 
                     sfr.*,
                     s.name as student_name,
                     s.cms_id,
                     s.email as student_email,
                     irf.organization_name,
                     COALESCE(irf.supervisor_name, irf.contact_person_name) as contact_person_name,
                     COALESCE(irf.supervisor_email, irf.contact_person_email) as contact_person_email,
                     COALESCE(irf.supervisor_designation, irf.contact_person_designation) as contact_person_designation,
                     irf.office_address,
                     irf.office_telephone,
                     irf.program,
                     irf.semester,
                     irf.majors
                 FROM supervisor_feedback_requests sfr
                 JOIN students s ON sfr.student_id = s.id
                 JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
                 WHERE sfr.id = ?
             ";
             
             $stmt = $conn->prepare($query);
             $stmt->execute([$requestId]);
             $request = $stmt->fetch();
             
             if ($request) {
                 // Get form fields based on form type
                 $formFields = getFormFieldsByType($request['form_type']);
                 
                 // Check if response exists
                 $responseQuery = "
                     SELECT * FROM supervisor_feedback_responses 
                     WHERE request_id = ?
                 ";
                 $responseStmt = $conn->prepare($responseQuery);
                 $responseStmt->execute([$requestId]);
                 $response = $responseStmt->fetch();
                 
                 echo json_encode([
                     'success' => true,
                     'data' => [
                         'request' => $request,
                         'form_fields' => $formFields,
                         'response' => $response,
                         'form_url' => "http://localhost/iba/feedback/form.php?token=" . $request['unique_token']
                     ]
                 ]);
             } else {
                 throw new Exception("Feedback request not found");
             }
         }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_GET['action'] ?? '';
        
        if ($action === 'send_feedback') {
            $input = json_decode(file_get_contents('php://input'), true);
            $registrationId = $input['registration_id'] ?? null;
            
            if (!$registrationId) {
                throw new Exception("Registration ID is required");
            }
            
            // Get registration details
            $stmt = $conn->prepare("
                SELECT irf.*, s.name as student_name, s.cms_id
                FROM internship_registration_forms irf
                JOIN students s ON irf.student_id = s.id
                WHERE irf.id = ? AND irf.status = 'approved'
            ");
            $stmt->execute([$registrationId]);
            $registration = $stmt->fetch();
            
            if (!$registration) {
                throw new Exception("Approved registration not found");
            }
            
            $supervisorEmail = $registration['supervisor_email'] ?? $registration['contact_person_email'] ?? null;
            if (!$supervisorEmail) {
                throw new Exception("Supervisor email is required");
            }
            
            // Check if feedback request already exists for this registration
            // If exists, we'll update it (resend) instead of blocking
            $checkStmt = $conn->prepare("SELECT id, status, expires_at FROM supervisor_feedback_requests WHERE registration_id = ?");
            $checkStmt->execute([$registrationId]);
            $existingRequest = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            // Determine form type
            $formType = determineFormType($registration['program'], $registration['majors'] ?? '');
            $supervisorName = $registration['supervisor_name'] ?? $registration['contact_person_name'] ?? '';
            $companyName = $registration['organization_name'] ?? $registration['company_name'] ?? '';
            
            // Generate unique token
            $uniqueToken = generateUniqueToken();
            
            // Log token generation
            error_log("feedback_service.php: Generated token for registration_id {$registrationId}: " . substr($uniqueToken, 0, 20) . "... (length: " . strlen($uniqueToken) . ")");
            
            $requestId = null;
            
            // If request already exists, update it (resend with new token)
            if ($existingRequest && isset($existingRequest['id'])) {
                $requestId = $existingRequest['id'];
                error_log("feedback_service.php: Updating existing feedback request ID: {$requestId} for registration_id: {$registrationId}");
                
                // Delete any existing responses to allow resubmission
                try {
                    $deleteResponseStmt = $conn->prepare("DELETE FROM supervisor_feedback_responses WHERE request_id = ?");
                    $deleteResponseStmt->execute([$requestId]);
                    $deletedCount = $deleteResponseStmt->rowCount();
                    if ($deletedCount > 0) {
                        error_log("feedback_service.php: Deleted {$deletedCount} existing response(s) for request_id: {$requestId}");
                    }
                } catch (Exception $deleteError) {
                    error_log("feedback_service.php: Failed to delete existing responses (non-critical): " . $deleteError->getMessage());
                    // Continue anyway - the update will still work
                }
                
                // Update existing request with new token and extend expiry
                $updateStmt = $conn->prepare("
                    UPDATE supervisor_feedback_requests 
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
                    $companyName,
                    $registration['majors'],
                    $registration['program'],
                    $formType,
                    $requestId
                ]);
                
                if (!$executeResult) {
                    $errorInfo = $updateStmt->errorInfo();
                    throw new Exception("Failed to update feedback request: " . ($errorInfo[2] ?? 'Unknown error'));
                }
                
                error_log("feedback_service.php: Successfully updated existing feedback request ID: {$requestId}");
            } else {
                // Create new feedback request
                // Ensure AUTO_INCREMENT is working before INSERT (force check)
                ensureAutoIncrement($conn, 'supervisor_feedback_requests', true);
                
                // Create feedback request - use INSERT and immediately SELECT by unique_token
                // This is more reliable than lastInsertId() which can return 0
                $insertStmt = $conn->prepare("
                    INSERT INTO supervisor_feedback_requests (
                        registration_id, student_id, supervisor_email, supervisor_name, 
                        company_name, department, program, form_type, unique_token, 
                        status, expires_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 30 DAY))
                ");
                
                $executeResult = $insertStmt->execute([
                    $registrationId,
                    $registration['student_id'],
                    $supervisorEmail,
                    $supervisorName,
                    $companyName,
                    $registration['majors'],
                    $registration['program'],
                    $formType,
                    $uniqueToken
                ]);
                
                // Verify token was stored correctly
                if ($executeResult) {
                    $verifyTokenStmt = $conn->prepare("SELECT id, unique_token, LENGTH(unique_token) as token_length FROM supervisor_feedback_requests WHERE unique_token = ? LIMIT 1");
                    $verifyTokenStmt->execute([$uniqueToken]);
                    $verifyTokenResult = $verifyTokenStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($verifyTokenResult) {
                        error_log("feedback_service.php: Token verified in database. ID: " . $verifyTokenResult['id'] . ", TokenLength: " . $verifyTokenResult['token_length']);
                        if ($verifyTokenResult['unique_token'] !== $uniqueToken) {
                            error_log("WARNING: Token mismatch! Expected: " . substr($uniqueToken, 0, 20) . "..., Got: " . substr($verifyTokenResult['unique_token'], 0, 20) . "...");
                        }
                    } else {
                        error_log("WARNING: Token not found immediately after INSERT! This might indicate a transaction issue.");
                    }
                }
                
                if (!$executeResult) {
                    $errorInfo = $insertStmt->errorInfo();
                    throw new Exception("Failed to create feedback request: " . ($errorInfo[2] ?? 'Unknown error'));
                }
                
                // Verify INSERT succeeded
                $rowCount = $insertStmt->rowCount();
                if ($rowCount === 0) {
                    throw new Exception("No rows inserted. Check foreign key constraints.");
                }
                
                $requestId = findSocialRequestId($conn, $registrationId, $uniqueToken, $supervisorEmail);
            }
            
            if (!$requestId || $requestId <= 0) {
                throw new Exception("Failed to get feedback request ID. Token: {$uniqueToken}");
            }
            
            // Send email first
            $emailSent = sendFeedbackEmail(
                $requestId,
                $supervisorEmail,
                $registration['student_name'],
                $companyName,
                $formType,
                $uniqueToken,
                $registration['cms_id'] ?? '',
                $registration['majors'] ?? '',
                $registrationId
            );
            
            // Log email result
            error_log("Email send result for request_id {$requestId}: " . ($emailSent ? 'SUCCESS' : 'FAILED'));
            
            // Update status to 'sent' AFTER sending email
            // This ensures the request appears in the "sent" section
            // Use a transaction to ensure atomicity
            try {
                $conn->beginTransaction();
                
                $updateStmt = $conn->prepare("UPDATE supervisor_feedback_requests SET status = 'sent', sent_at = NOW() WHERE id = ?");
                $updateResult = $updateStmt->execute([$requestId]);
                
                if (!$updateResult) {
                    $errorInfo = $updateStmt->errorInfo();
                    error_log("Failed to update feedback request status to 'sent': " . ($errorInfo[2] ?? 'Unknown error') . " | request_id: {$requestId}");
                    $conn->rollBack();
                } else {
                    // Verify the update actually worked before committing
                    $verifyStmt = $conn->prepare("SELECT status FROM supervisor_feedback_requests WHERE id = ?");
                    $verifyStmt->execute([$requestId]);
                    $verifyResult = $verifyStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($verifyResult && $verifyResult['status'] === 'sent') {
                        $conn->commit();
                        error_log("Feedback request status set to 'sent' and committed for request_id: {$requestId}");
                    } else {
                        // Force update and commit
                        $forceUpdate = $conn->prepare("UPDATE supervisor_feedback_requests SET status = 'sent', sent_at = NOW() WHERE id = ?");
                        $forceUpdate->execute([$requestId]);
                        $conn->commit();
                        error_log("Force updated and committed status to 'sent' for request_id: {$requestId}");
                    }
                }
            } catch (Exception $updateError) {
                error_log("Exception updating feedback request status: " . $updateError->getMessage() . " | request_id: {$requestId}");
                try {
                    $conn->rollBack();
                } catch (Exception $rollbackError) {
                    error_log("Rollback failed: " . $rollbackError->getMessage());
                }
                // Try to update status one more time without transaction
                try {
                    $conn->prepare("UPDATE supervisor_feedback_requests SET status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$requestId]);
                    error_log("Retry update succeeded for request_id: {$requestId}");
                } catch (Exception $retryError) {
                    error_log("Retry update also failed: " . $retryError->getMessage());
                }
            }
            
            // Final verification before returning response
            $finalVerifyStmt = $conn->prepare("SELECT status FROM supervisor_feedback_requests WHERE id = ?");
            $finalVerifyStmt->execute([$requestId]);
            $finalStatus = $finalVerifyStmt->fetchColumn();
            
            if ($finalStatus !== 'sent') {
                error_log("CRITICAL: Final status check failed for request_id {$requestId}. Status is '{$finalStatus}', forcing update...");
                $conn->prepare("UPDATE supervisor_feedback_requests SET status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$requestId]);
            }
                
                // Mark registration as feedback sent
            try {
                $markStmt = $conn->prepare("UPDATE internship_registration_forms SET feedback_sent = TRUE WHERE id = ?");
                $markStmt->execute([$registrationId]);
            } catch (Exception $markError) {
                error_log("Failed to mark registration as feedback sent: " . $markError->getMessage());
            }
            
            // Log admin action (only if we have valid IDs) - don't fail if this fails
            $adminId = (int)($admin['id'] ?? 0);
            if ($adminId > 0 && $requestId > 0) {
                try {
                    // Always ensure AUTO_INCREMENT and clean id=0 before INSERT
                    ensureAutoIncrement($conn, 'admin_feedback_actions', true);
                    
                    // Double-check: if still fails, try to get max id and set AUTO_INCREMENT higher
                    $maxStmt = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM admin_feedback_actions");
                    $maxResult = $maxStmt->fetch();
                    $nextId = (int)($maxResult['next_id'] ?? 1);
                    if ($nextId <= 0) $nextId = 1;
                    $conn->exec("ALTER TABLE `admin_feedback_actions` AUTO_INCREMENT = {$nextId}");
                    
                $logStmt = $conn->prepare("INSERT INTO admin_feedback_actions (admin_id, request_id, action_type, action_details) VALUES (?, ?, 'send_feedback', ?)");
                $actionDetails = json_encode([
                    'registration_id' => $registrationId,
                    'student_name' => $registration['student_name'],
                    'supervisor_email' => $supervisorEmail,
                    'supervisor_name' => $supervisorName,
                        'form_type' => $formType,
                        'email_sent' => $emailSent
                    ]);
                    $logStmt->execute([$adminId, $requestId, $actionDetails]);
                } catch (Exception $logError) {
                    // Log the error but don't fail the entire operation
                    error_log("Failed to log admin feedback action: " . $logError->getMessage() . " | admin_id={$adminId}, request_id={$requestId}");
                    // Try one more time with force cleanup
                    try {
                        $conn->exec("DELETE FROM `admin_feedback_actions` WHERE `id` = 0");
                        $conn->exec("ALTER TABLE `admin_feedback_actions` AUTO_INCREMENT = 1");
                    } catch (Exception $cleanupError) {
                        error_log("Cleanup also failed: " . $cleanupError->getMessage());
                    }
                }
            } else {
                error_log("Skipping admin action log: admin_id={$adminId}, request_id={$requestId}");
            }
            
            // Final status check one more time before returning
            $lastStatusCheck = $conn->prepare("SELECT status FROM supervisor_feedback_requests WHERE id = ?");
            $lastStatusCheck->execute([$requestId]);
            $lastStatus = $lastStatusCheck->fetchColumn();
            
            // Always return success if request was created, even if email failed
            // The status update happens above, so the request will be in the system
            echo json_encode([
                'success' => true,
                'message' => $emailSent ? 'Feedback request sent successfully' : 'Feedback request created. Email sending may have failed, but you can resend it.',
                'data' => [
                    'request_id' => $requestId,
                    'form_type' => $formType,
                    'supervisor_email' => $supervisorEmail,
                    'email_sent' => $emailSent,
                    'status' => $lastStatus ?: 'sent' // Include status in response
                ]
            ]);
            
        } elseif ($action === 'resend_feedback') {
            $input = json_decode(file_get_contents('php://input'), true);
            $requestId = $input['request_id'] ?? null;
            
            if (!$requestId) {
                throw new Exception("Request ID is required");
            }
            
            // Get request details
            $stmt = $conn->prepare("
                SELECT sfr.*, s.name as student_name
                FROM supervisor_feedback_requests sfr
                JOIN students s ON sfr.student_id = s.id
                WHERE sfr.id = ?
            ");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();
            
            if (!$request) {
                throw new Exception("Feedback request not found");
            }
            
            // Generate new token
            $newToken = generateUniqueToken();
            
            // Delete any existing responses to allow resubmission
            try {
                $deleteResponseStmt = $conn->prepare("DELETE FROM supervisor_feedback_responses WHERE request_id = ?");
                $deleteResponseStmt->execute([$requestId]);
                $deletedCount = $deleteResponseStmt->rowCount();
                if ($deletedCount > 0) {
                    error_log("feedback_service.php: Deleted {$deletedCount} existing response(s) when resending request_id: {$requestId}");
                }
            } catch (Exception $deleteError) {
                error_log("feedback_service.php: Failed to delete existing responses when resending (non-critical): " . $deleteError->getMessage());
            }
            
            // Update request with new token and extend expiry
            $updateStmt = $conn->prepare("
                UPDATE supervisor_feedback_requests 
                SET unique_token = ?, expires_at = DATE_ADD(NOW(), INTERVAL 30 DAY), status = 'pending', sent_at = NULL, completed_at = NULL
                WHERE id = ?
            ");
            $updateStmt->execute([$newToken, $requestId]);
            
            // Resend email
            $emailSent = sendFeedbackEmail(
                $requestId,
                $request['supervisor_email'],
                $request['student_name'],
                $request['company_name'],
                $request['form_type'],
                $newToken,
                $request['cms_id'] ?? '',
                $request['department'] ?? '',
                $request['registration_id'] ?? null
            );
            
            if ($emailSent) {
                // Update status to sent
                $sentStmt = $conn->prepare("UPDATE supervisor_feedback_requests SET status = 'sent', sent_at = NOW() WHERE id = ?");
                $sentStmt->execute([$requestId]);
                
                // Log admin action (only if we have valid IDs)
                $adminId = (int)($admin['id'] ?? 0);
                $requestIdInt = (int)$requestId;
                if ($adminId > 0 && $requestIdInt > 0) {
                    try {
                        // Always ensure AUTO_INCREMENT and clean id=0 before INSERT
                        ensureAutoIncrement($conn, 'admin_feedback_actions', true);
                        
                        // Double-check: if still fails, try to get max id and set AUTO_INCREMENT higher
                        $maxStmt = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM admin_feedback_actions");
                        $maxResult = $maxStmt->fetch();
                        $nextId = (int)($maxResult['next_id'] ?? 1);
                        if ($nextId <= 0) $nextId = 1;
                        $conn->exec("ALTER TABLE `admin_feedback_actions` AUTO_INCREMENT = {$nextId}");
                        
                $logStmt = $conn->prepare("INSERT INTO admin_feedback_actions (admin_id, request_id, action_type, action_details) VALUES (?, ?, 'resend_feedback', ?)");
                $actionDetails = json_encode([
                    'student_name' => $request['student_name'],
                    'supervisor_email' => $request['supervisor_email'],
                    'form_type' => $request['form_type']
                ]);
                        $logStmt->execute([$adminId, $requestIdInt, $actionDetails]);
                    } catch (Exception $logError) {
                        // Log the error but don't fail the entire operation
                        error_log("Failed to log admin feedback resend action: " . $logError->getMessage());
                        // Try one more time with force cleanup
                        try {
                            $conn->exec("DELETE FROM `admin_feedback_actions` WHERE `id` = 0");
                            $conn->exec("ALTER TABLE `admin_feedback_actions` AUTO_INCREMENT = 1");
                        } catch (Exception $cleanupError) {
                            error_log("Cleanup also failed: " . $cleanupError->getMessage());
                        }
                    }
                } else {
                    error_log("Skipping admin resend action log: admin_id={$adminId}, request_id={$requestIdInt}");
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Feedback request resent successfully'
                ]);
            } else {
                throw new Exception("Failed to resend feedback email");
            }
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
        $conn = null; // PDO doesn't have close() method, use null instead
    }
}
?>
