<?php
require_once __DIR__ . '/../../database/config.php';
require_once __DIR__ . '/../../includes/GmailService.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Decode token to get admin ID
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);

    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }

    $adminId = $tokenParts[0];
    $adminEmail = $tokenParts[1];

    // Verify admin
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$adminId, $adminEmail]);
    $admin = $stmt->fetch();

    if (!$admin) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    // Ensure reference_letters table exists - Auto-create on Infinity server
    try {
        // First check if table exists
        $checkTable = $db->query("SHOW TABLES LIKE 'reference_letters'");
        $tableExists = $checkTable && $checkTable->rowCount() > 0;
        
        if ($tableExists) {
            // Table exists, check and add missing columns
            $columnsToAdd = [
                'letter_type' => "ALTER TABLE reference_letters ADD COLUMN letter_type ENUM('accounting_finance', 'corporate', 'social') DEFAULT 'corporate' AFTER student_id",
                'department' => "ALTER TABLE reference_letters ADD COLUMN department VARCHAR(255) NULL AFTER letter_type",
                'internship_type' => "ALTER TABLE reference_letters ADD COLUMN internship_type VARCHAR(100) NULL AFTER department",
                'reference_number' => "ALTER TABLE reference_letters ADD COLUMN reference_number VARCHAR(100) NULL AFTER internship_type",
                'letter_date' => "ALTER TABLE reference_letters ADD COLUMN letter_date DATE NULL AFTER reference_number"
            ];
            
            foreach ($columnsToAdd as $columnName => $alterSql) {
                try {
                    $checkColumn = $db->query("SHOW COLUMNS FROM reference_letters LIKE '$columnName'");
                    if ($checkColumn && $checkColumn->rowCount() == 0) {
                        $db->exec($alterSql);
                        error_log("Added column '$columnName' to reference_letters table");
                    }
                } catch (Exception $e) {
                    error_log("Error adding column '$columnName': " . $e->getMessage());
                }
            }
        } else {
            // Create table if it doesn't exist
            $createTableSql = "CREATE TABLE reference_letters (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                letter_type ENUM('accounting_finance', 'corporate', 'social') DEFAULT 'corporate',
                department VARCHAR(255) NULL,
                internship_type VARCHAR(100) NULL,
                reference_number VARCHAR(100) NULL,
                letter_date DATE NULL,
                supervisor_name VARCHAR(255) NOT NULL,
                supervisor_title VARCHAR(255) NOT NULL,
                organization_name VARCHAR(255) NOT NULL,
                supervisor_email VARCHAR(255) NULL,
                supervisor_phone VARCHAR(50) NULL,
                internship_duration VARCHAR(100) NULL,
                internship_start_date DATE NULL,
                internship_end_date DATE NULL,
                status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                generated_at TIMESTAMP NULL,
                reviewed_by INT NULL,
                reviewed_at TIMESTAMP NULL,
                admin_notes TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_student_id (student_id),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            // Try with foreign keys first
            try {
                $db->exec($createTableSql . ", FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE, FOREIGN KEY (reviewed_by) REFERENCES admin(id) ON DELETE SET NULL");
            } catch (Exception $fkError) {
                // If foreign keys fail (e.g., tables don't exist yet), create without them
                error_log("Creating reference_letters table without foreign keys: " . $fkError->getMessage());
                $db->exec($createTableSql);
            }
            error_log("Reference letters table created successfully");
        }
    } catch (Exception $e) {
        // Try CREATE TABLE IF NOT EXISTS as fallback
        try {
            $db->exec("CREATE TABLE IF NOT EXISTS reference_letters (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                letter_type ENUM('accounting_finance', 'corporate', 'social') DEFAULT 'corporate',
                department VARCHAR(255) NULL,
                internship_type VARCHAR(100) NULL,
                reference_number VARCHAR(100) NULL,
                letter_date DATE NULL,
                supervisor_name VARCHAR(255) NOT NULL,
                supervisor_title VARCHAR(255) NOT NULL,
                organization_name VARCHAR(255) NOT NULL,
                supervisor_email VARCHAR(255) NULL,
                supervisor_phone VARCHAR(50) NULL,
                internship_duration VARCHAR(100) NULL,
                internship_start_date DATE NULL,
                internship_end_date DATE NULL,
                status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                generated_at TIMESTAMP NULL,
                reviewed_by INT NULL,
                reviewed_at TIMESTAMP NULL,
                admin_notes TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_student_id (student_id),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Exception $e2) {
            error_log("Reference letters table creation error: " . $e2->getMessage());
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'list') {
            // Get all reference letters with student info
            $status = $_GET['status'] ?? '';
            $search = $_GET['search'] ?? '';

            $whereSql = "WHERE 1=1";
            $params = [];

            if ($status) {
                $whereSql .= " AND rl.status = ?";
                $params[] = $status;
            }

            if ($search) {
                $whereSql .= " AND (s.name LIKE ? OR s.cms_id LIKE ? OR rl.organization_name LIKE ? OR rl.supervisor_name LIKE ?)";
                $searchParam = "%{$search}%";
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            $query = "
                SELECT 
                    rl.*,
                    s.name as student_name,
                    s.cms_id,
                    s.email as student_email,
                    s.contact_number as student_phone,
                    s.degree_program,
                    s.major,
                    s.semester,
                    a.name as reviewed_by_name
                FROM reference_letters rl
                JOIN students s ON rl.student_id = s.id
                LEFT JOIN admin a ON rl.reviewed_by = a.id
                $whereSql
                ORDER BY rl.created_at DESC
            ";

            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $letters = $stmt->fetchAll();

            send_json_response([
                'success' => true,
                'data' => ['letters' => $letters]
            ]);

        } elseif ($action === 'view') {
            $letterId = $_GET['id'] ?? null;

            if (!$letterId) {
                send_json_response(['success' => false, 'message' => 'Letter ID is required'], 400);
            }

            $stmt = $db->prepare("
                SELECT 
                    rl.*,
                    s.name as student_name,
                    s.cms_id,
                    s.email as student_email,
                    s.contact_number as student_phone,
                    s.degree_program,
                    s.major,
                    s.semester,
                    a.name as reviewed_by_name
                FROM reference_letters rl
                JOIN students s ON rl.student_id = s.id
                LEFT JOIN admin a ON rl.reviewed_by = a.id
                WHERE rl.id = ?
            ");
            $stmt->execute([$letterId]);
            $letter = $stmt->fetch();

            if (!$letter) {
                send_json_response(['success' => false, 'message' => 'Reference letter not found'], 404);
            }

            // Ensure letter has default values for new columns if they don't exist
            if (!isset($letter['letter_type'])) {
                $letter['letter_type'] = 'corporate';
            }
            if (!isset($letter['department'])) {
                $letter['department'] = $letter['major'] ?? 'General';
            }
            if (!isset($letter['internship_type'])) {
                $letter['internship_type'] = 'Corporate Internship';
            }
            if (!isset($letter['reference_number'])) {
                $letter['reference_number'] = '';
            }
            if (!isset($letter['letter_date'])) {
                $letter['letter_date'] = '';
            }

            send_json_response([
                'success' => true,
                'data' => ['letter' => $letter]
            ]);

        } elseif ($action === 'generate') {
            // Generate reference letter HTML/PDF
            $letterId = $_GET['id'] ?? null;

            if (!$letterId) {
                send_json_response(['success' => false, 'message' => 'Letter ID is required'], 400);
            }

            $stmt = $db->prepare("
                SELECT 
                    rl.*,
                    s.name as student_name,
                    s.cms_id,
                    s.email as student_email,
                    s.contact_number as student_phone,
                    s.degree_program,
                    s.major,
                    s.semester
                FROM reference_letters rl
                JOIN students s ON rl.student_id = s.id
                WHERE rl.id = ?
            ");
            $stmt->execute([$letterId]);
            $letter = $stmt->fetch();

            if (!$letter) {
                send_json_response(['success' => false, 'message' => 'Reference letter not found'], 404);
            }

            // Check if this is for print
            $forPrint = isset($_GET['print']) && $_GET['print'] === '1';
            
            // Ensure letter has default values for new columns if they don't exist
            if (!isset($letter['letter_type'])) {
                $letter['letter_type'] = 'corporate';
            }
            if (!isset($letter['department'])) {
                $letter['department'] = $letter['major'] ?? 'General';
            }
            if (!isset($letter['internship_type'])) {
                $letter['internship_type'] = 'Corporate Internship';
            }
            if (!isset($letter['reference_number'])) {
                $letter['reference_number'] = '';
            }
            if (!isset($letter['letter_date'])) {
                $letter['letter_date'] = '';
            }
            
            // Generate reference number if not exists and column exists
            try {
                if (empty($letter['reference_number'])) {
                    $letterType = $letter['letter_type'] ?? 'corporate';
                    $refNumber = generateReferenceNumber($db, $letterId, $letterType);
                    try {
                        $updateRefStmt = $db->prepare("UPDATE reference_letters SET reference_number = ? WHERE id = ?");
                        $updateRefStmt->execute([$refNumber, $letterId]);
                        $letter['reference_number'] = $refNumber;
                    } catch (Exception $e) {
                        // Column might not exist yet, use generated number anyway
                        $letter['reference_number'] = $refNumber;
                    }
                }
            } catch (Exception $e) {
                // If reference_number column doesn't exist, use empty string
                $letter['reference_number'] = '';
            }
            
            // Set letter date if printing and date is not set
            if ($forPrint && empty($letter['letter_date'])) {
                $currentDate = date('Y-m-d');
                try {
                    $updateDateStmt = $db->prepare("UPDATE reference_letters SET letter_date = ? WHERE id = ?");
                    $updateDateStmt->execute([$currentDate, $letterId]);
                    $letter['letter_date'] = $currentDate;
                } catch (Exception $e) {
                    // Column might not exist yet, use current date anyway
                    $letter['letter_date'] = $currentDate;
                }
            }
            
            // Generate letter HTML based on letter type
            $letterType = $letter['letter_type'] ?? 'corporate';
            $letterHtml = generateReferenceLetterHtml($letter, $forPrint, $letterType);

            // Update generated_at timestamp
            $updateStmt = $db->prepare("UPDATE reference_letters SET generated_at = NOW() WHERE id = ?");
            $updateStmt->execute([$letterId]);

            send_json_response([
                'success' => true,
                'data' => [
                    'letter' => $letter,
                    'html' => $letterHtml
                ]
            ]);
        }

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_GET['action'] ?? '';
        $input = json_decode(file_get_contents('php://input'), true);

        if ($action === 'approve') {
            $letterId = $input['id'] ?? null;

            if (!$letterId) {
                send_json_response(['success' => false, 'message' => 'Letter ID is required'], 400);
            }

            $stmt = $db->prepare("
                UPDATE reference_letters 
                SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$admin['id'], $letterId]);

            send_json_response([
                'success' => true,
                'message' => 'Reference letter approved successfully'
            ]);

        } elseif ($action === 'reject') {
            $letterId = $input['id'] ?? null;
            $reason = $input['reason'] ?? '';

            if (!$letterId) {
                send_json_response(['success' => false, 'message' => 'Letter ID is required'], 400);
            }

            $stmt = $db->prepare("
                UPDATE reference_letters 
                SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), admin_notes = ? 
                WHERE id = ?
            ");
            $stmt->execute([$admin['id'], $reason, $letterId]);

            send_json_response([
                'success' => true,
                'message' => 'Reference letter rejected successfully'
            ]);

        } elseif ($action === 'email') {
            $letterId = $input['id'] ?? null;

            if (!$letterId) {
                send_json_response(['success' => false, 'message' => 'Letter ID is required'], 400);
            }

            // Get letter with student info
            $stmt = $db->prepare("
                SELECT 
                    rl.*,
                    s.name as student_name,
                    s.cms_id,
                    s.email as student_email,
                    s.contact_number as student_phone,
                    s.degree_program,
                    s.major,
                    s.semester
                FROM reference_letters rl
                JOIN students s ON rl.student_id = s.id
                WHERE rl.id = ?
            ");
            $stmt->execute([$letterId]);
            $letter = $stmt->fetch();

            if (!$letter) {
                send_json_response(['success' => false, 'message' => 'Reference letter not found'], 404);
            }

            // Generate reference number if not exists
            if (empty($letter['reference_number'])) {
                $letterType = $letter['letter_type'] ?? 'corporate';
                $refNumber = generateReferenceNumber($db, $letterId, $letterType);
                $updateRefStmt = $db->prepare("UPDATE reference_letters SET reference_number = ? WHERE id = ?");
                $updateRefStmt->execute([$refNumber, $letterId]);
                $letter['reference_number'] = $refNumber;
            }
            
            // Generate letter HTML (use print version for email - cleaner format)
            $letterType = $letter['letter_type'] ?? 'corporate';
            $letterHtml = generateReferenceLetterHtml($letter, true, $letterType);

            // Send email to student
            $gmailService = new GmailService();
            $subject = "Reference Letter - " . $letter['organization_name'];
            $emailBody = "Dear " . $letter['student_name'] . ",\n\n";
            $emailBody .= "Please find your reference letter for the internship at " . $letter['organization_name'] . ".\n\n";
            $emailBody .= "Best regards,\nSukkur IBA University - Career Development Center";

            // For HTML email, include the letter
            $htmlEmailBody = "<div style='font-family: Arial, sans-serif; padding: 20px;'>";
            $htmlEmailBody .= "<p>Dear " . htmlspecialchars($letter['student_name']) . ",</p>";
            $htmlEmailBody .= "<p>Please find your reference letter for the internship at <strong>" . htmlspecialchars($letter['organization_name']) . "</strong>.</p>";
            $htmlEmailBody .= "<hr style='margin: 20px 0;'>";
            $htmlEmailBody .= $letterHtml;
            $htmlEmailBody .= "<hr style='margin: 20px 0;'>";
            $htmlEmailBody .= "<p>Best regards,<br>Sukkur IBA University - Career Development Center</p>";
            $htmlEmailBody .= "</div>";

            $emailSent = $gmailService->sendFeedbackEmail(
                $letter['student_email'],
                $letter['student_name'],
                $subject,
                $htmlEmailBody
            );

            if ($emailSent) {
                send_json_response([
                    'success' => true,
                    'message' => 'Reference letter emailed to student successfully'
                ]);
            } else {
                send_json_response([
                    'success' => false,
                    'message' => 'Failed to send email. Please check email configuration.'
                ], 500);
            }
        }

    } else {
        send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }

} catch (Exception $e) {
    error_log("Reference letters admin error: " . $e->getMessage());
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}

/**
 * Generate reference number based on letter type
 * Accounting & Finance: SUK-IBA/COL/MT/[number]/[year]
 * Corporate/Social: SUK-IBA/KDC/INT [number]/[year]
 */
function generateReferenceNumber($db, $letterId, $letterType = 'corporate') {
    $currentYear = date('Y');
    $lastTwoDigits = substr($currentYear, -2);
    
    $sequenceNumber = 1;
    
    if ($letterType === 'accounting_finance') {
        $prefix = "SUK-IBA/COL/MT";
        $pattern = "SUK-IBA/COL/MT/%/$lastTwoDigits";
        $regexPattern = '/MT\/(\d+)\/\d+/';
    } else {
        $prefix = "SUK-IBA/KDC/INT";
        $pattern = "SUK-IBA/KDC/INT %/$lastTwoDigits";
        $regexPattern = '/INT\s+(\d+)\/\d+/';
    }
    
    try {
        // Get the last reference number for this year and type
        // Use a more flexible LIKE pattern
        if ($letterType === 'accounting_finance') {
            $likePattern = "SUK-IBA/COL/MT/%/{$lastTwoDigits}";
        } else {
            $likePattern = "SUK-IBA/KDC/INT %/{$lastTwoDigits}";
        }
        
        $stmt = $db->prepare("
            SELECT reference_number 
            FROM reference_letters 
            WHERE reference_number IS NOT NULL 
            AND reference_number != '' 
            AND reference_number LIKE ? 
            AND (letter_type = ? OR letter_type IS NULL)
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmt->execute([$likePattern, $letterType]);
        $lastRef = $stmt->fetch();
        
        if ($lastRef && !empty($lastRef['reference_number'])) {
            // Extract number from format
            if (preg_match($regexPattern, $lastRef['reference_number'], $matches)) {
                $sequenceNumber = intval($matches[1]) + 1;
            }
        } else {
            // If no reference numbers exist, use the letter ID as starting point
            $sequenceNumber = max(1, $letterId);
        }
    } catch (Exception $e) {
        // If column doesn't exist, use letter ID
        error_log("Error generating reference number: " . $e->getMessage());
        $sequenceNumber = max(1, $letterId);
    }
    
    // Format based on type - match the exact format from images
    if ($letterType === 'accounting_finance') {
        // Format: SUK-IBA/COL/MT/0468/25 (4 digits)
        return sprintf("SUK-IBA/COL/MT/%04d/%s", $sequenceNumber, $lastTwoDigits);
    } else {
        // Format: SUK-IBA/KDC/INT 00003/25 (5 digits with space)
        return sprintf("SUK-IBA/KDC/INT %05d/%s", $sequenceNumber, $lastTwoDigits);
    }
}

/**
 * Get logo URL for reference letters
 */
function getLogoUrl() {
    // Get the base URL
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || 
                 (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) 
                 ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Get script directory and go up to project root
    $scriptDir = __DIR__; // admin/backend
    $projectRoot = dirname(dirname($scriptDir)); // Go up two levels to project root
    
    // Build relative path from project root - check for jfif first, then jpeg
    $logoFile = 'sukkur-iba-logo.jfif';
    if (!file_exists(dirname(dirname(__DIR__)) . '/assets/images/' . $logoFile)) {
        $logoFile = 'sukkur-iba-logo.jpeg';
    }
    $relativePath = '/assets/images/' . $logoFile;
    
    // For absolute URLs, construct full URL
    if (isset($_SERVER['HTTP_HOST'])) {
        // Extract base path from SCRIPT_NAME
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        // Remove admin/backend/filename.php to get base path
        $basePath = preg_replace('#/admin/backend/[^/]+\.php$#', '', $scriptName);
        return $protocol . $host . $basePath . $relativePath;
    }
    
    // Fallback to relative path
    return $relativePath;
}

/**
 * Generate reference letter HTML based on the format from screenshot
 * Supports three types: accounting_finance, corporate, social
 */
function generateReferenceLetterHtml($letter, $forPrint = false, $letterType = 'corporate') {
    // Format program and major
    $program = $letter['degree_program'] ? strtoupper($letter['degree_program']) : 'BS';
    $major = $letter['major'] ?: '';
    $department = $letter['department'] ?: $major;
    
    // Format major display - handle special cases
    $majorsDisplay = '';
    if (stripos($major, 'Accounting') !== false || stripos($major, 'Finance') !== false) {
        $majorsDisplay = 'A&F';
    } elseif (stripos($major, 'Computer Science') !== false) {
        // For computer science, show full major with specialization if available
        if (stripos($major, 'Artificial Intelligence') !== false || stripos($major, 'AI') !== false) {
            $majorsDisplay = "Computer Science Specialization in Artificial Intelligence";
        } else {
            $majorsDisplay = $major;
        }
    } else {
        $majorsDisplay = $major;
    }
    
    // Format date - blank when printing so it can be handwritten
    $letterDate = '';
    // Don't populate date when printing - leave blank for handwritten entry
    if (!$forPrint && !empty($letter['letter_date'])) {
        $dateObj = new DateTime($letter['letter_date']);
        $letterDate = $dateObj->format('d/m/Y');
    }
    
    // Reference number - blank when printing so it can be handwritten
    $refNumber = '';
    // When printing, always leave blank for handwritten entry
    // When viewing on screen, show the reference number if it exists
    if (!$forPrint) {
        $refNumber = $letter['reference_number'] ?? '';
    }
    
    // Get logo URL
    $logoUrl = getLogoUrl();
    
    // Adjust styles for print (one page)
    if ($forPrint) {
        $containerStyle = 'font-family: "Times New Roman", serif; max-width: 800px; margin: 0 auto; padding: 10px 20px; line-height: 1.5; font-size: 11pt; color: #000;';
        $marginBottom = 'margin-bottom: 8px;';
        $tablePadding = 'padding: 6px 8px;';
        $tableMargin = 'margin: 12px 0;';
        $signatureMargin = 'margin-top: 20px;';
    } else {
        $containerStyle = 'font-family: "Times New Roman", serif; max-width: 800px; margin: 0 auto; padding: 40px; line-height: 1.6; font-size: 12pt; color: #000;';
        $marginBottom = 'margin-bottom: 15px;';
        $tablePadding = 'padding: 10px;';
        $tableMargin = 'margin: 20px 0;';
        $signatureMargin = 'margin-top: 40px;';
    }
    
    // Generate HTML based on letter type
    switch ($letterType) {
        case 'accounting_finance':
            return generateAccountingFinanceLetter($letter, $forPrint, $program, $majorsDisplay, $department, $refNumber, $letterDate, $letterType, $logoUrl, $containerStyle, $marginBottom, $tablePadding, $tableMargin, $signatureMargin);
        case 'social':
            return generateSocialInternshipLetter($letter, $forPrint, $program, $majorsDisplay, $department, $refNumber, $letterDate, $letterType, $logoUrl, $containerStyle, $marginBottom, $tablePadding, $tableMargin, $signatureMargin);
        case 'corporate':
        default:
            return generateCorporateInternshipLetter($letter, $forPrint, $program, $majorsDisplay, $department, $refNumber, $letterDate, $letterType, $logoUrl, $containerStyle, $marginBottom, $tablePadding, $tableMargin, $signatureMargin);
    }
}

/**
 * Generate Accounting & Finance reference letter (6 months practicum)
 */
function generateAccountingFinanceLetter($letter, $forPrint, $program, $majorsDisplay, $department, $refNumber, $letterDate, $letterType, $logoUrl, $containerStyle, $marginBottom, $tablePadding, $tableMargin, $signatureMargin) {
    $html = '<div style="' . $containerStyle . '">';
    
    // Top header with date/time and Reference Letter title
    if ($forPrint) {
        $currentDateTime = date('d/m/Y, H:i');
        $html .= '<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; font-size: 9pt; color: #000; font-family: \'Times New Roman\', serif;">';
        $html .= '<span style="margin: 0;">' . $currentDateTime . '</span>';
        $html .= '<span style="margin: 0; font-weight: bold;">Reference Letter</span>';
        $html .= '</div>';
    }
    
    // Letterhead with logo on left and university name on right
    $html .= '<div style="display: flex; align-items: flex-start; margin-bottom: 15px; padding-bottom: 10px;">';
    $html .= '<div style="flex-shrink: 0; margin-right: 15px;">';
    $html .= '<img src="' . htmlspecialchars($logoUrl) . '" alt="Sukkur IBA University Logo" style="width: 80px; height: 80px; object-fit: contain;">';
    $html .= '</div>';
    $html .= '<div style="flex: 1; text-align: left; padding-left: 10px;">';
    $html .= '<h2 style="margin: 0; font-size: 22px; font-weight: bold; letter-spacing: 1px; color: #003366; font-family: \'Times New Roman\', serif; text-decoration: underline; text-decoration-color: #ccc; text-underline-offset: 2px; text-decoration-thickness: 1px;">SUKKUR IBA UNIVERSITY</h2>';
    $html .= '<p style="margin: 5px 0 0 0; font-size: 11px; font-weight: normal; color: #000; font-family: \'Times New Roman\', serif;">MERIT - QUALITY - EXCELLENCE</p>';
    $html .= '</div>';
    $html .= '</div>';
    
    // Reference number and date - leave blank for handwritten entry when printing
    $html .= '<div style="display: flex; justify-content: space-between; align-items: flex-start; ' . $marginBottom . ' margin-bottom: 15px;">';
    if ($forPrint) {
        // When printing, show blank lines for handwritten entry
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>No:</strong> <span style="display: inline-block; min-width: 220px; border-bottom: 1px solid #333; padding-bottom: 2px;">&nbsp;</span></p>';
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>Date:</strong> <span style="display: inline-block; min-width: 120px; border-bottom: 1px solid #333; padding-bottom: 2px;">&nbsp;</span></p>';
    } else {
        // When viewing on screen, show placeholder
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>No:</strong> ' . htmlspecialchars($refNumber ?: 'SUK-IBA/COL/MT/_____/__') . '</p>';
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>Date:</strong> ' . ($letterDate ?: '_____') . '</p>';
    }
    $html .= '</div>';
    
    // TO WHOM IT MAY CONCERN
    $html .= '<div style="text-align: center; ' . $marginBottom . ' margin: 15px 0;">';
    $html .= '<p style="margin: 0; font-weight: bold; font-size: 13pt; text-transform: uppercase;">TO WHOM IT MAY CONCERN</p>';
    $html .= '</div>';
    
    // Subject
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 10px;">';
    $html .= '<p style="margin: 5px 0;"><strong>Subject:</strong> <u>Request for Six Months Practicum</u></p>';
    $html .= '<p style="margin: 5px 0;">Dear Concerned,</p>';
    $html .= '</div>';
    
    // Body paragraphs
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">Sukkur IBA University is a leading higher education institution in Pakistan, recognized for quality, innovation, and academic excellence. We are the only public-sector university in Pakistan to hold AACSB accreditation, placing us among the top 6% of business schools worldwide. Our university has been ranked in the 601-800 band in the Times Higher Education (THE) World University Rankings 2026 (2nd in Pakistan, and the only public-sector university from Sindh to achieve this distinction), 504th in Asia and 131st in Southern Asia in the QS Asia Rankings 2026, and we are the recipient of the FPCCI Best University Excellence Award 2024.</p>';
    $html .= '</div>';
    
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">Practical field work and training in ICAP- and ACCA-affiliated firms, including a minimum six-month practicum, are mandatory for the BS Accounting & Finance degree. This practicum carries 200 marks (equivalent to six credit hours) and involves both internal assessment by a University supervisor and external assessment by an industry supervisor. This hands-on experience benefits students with exposure to corporate practices and enables host organizations to benefit from students\' skills through relevant projects and research-based tasks.</p>';
    $html .= '</div>';
    
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">In this regard, you are requested to provide the educational facility of Practicum for six months or more to our student of BS Accounting and Finance.</p>';
    $html .= '</div>';
    
    // Student table
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 15px;">';
    $html .= '<table style="width: 100%; border-collapse: collapse; ' . $tableMargin . ' font-size: 10pt; border: 1px solid #000;">';
    $html .= '<thead>';
    $html .= '<tr style="background-color: #e8e8e8;">';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: center; font-weight: bold; font-family: Arial, sans-serif;">S#</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Name</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Program</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Majors</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: \'Times New Roman\', serif;">CMS ID</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Contact #</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Email Address</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';
    $html .= '<tr>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' text-align: center; font-family: \'Times New Roman\', serif; background-color: #fff;">1</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_name']) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($program) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($majorsDisplay) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['cms_id']) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_phone'] ?: 'N/A') . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_email']) . '</td>';
    $html .= '</tr>';
    $html .= '</tbody>';
    $html .= '</table>';
    $html .= '</div>';
    
    // Closing paragraph
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 15px;">';
    $html .= '<p style="margin: 10px 0; line-height: 1.6;">Your cooperation in providing Practicum facility to our students will be highly appreciated.</p>';
    $html .= '</div>';
    
    // Signature
    $html .= '<div style="' . $signatureMargin . ' margin-top: 25px;">';
    $html .= '<p style="margin: 5px 0;">Sincerely,</p>';
    $html .= '<p style="margin: 25px 0 5px 0;"><strong>Aqeela Soomro</strong></p>';
    $html .= '<p style="margin: 2px 0;">Assistant Manager Student Affairs</p>';
    $html .= '<p style="margin: 2px 0;">Career Development Center (CDC) - Sukkur IBA University</p>';
    $html .= '<p style="margin: 2px 0;">Email: aqeela@iba-suk.edu.pk</p>';
    $html .= '<p style="margin: 2px 0;">Tel: 071-5644259</p>';
    $html .= '</div>';
    
    // Footer - match screenshot exactly
    $html .= '<div style="margin-top: 25px; padding-top: 10px; border-top: 1px solid #ccc; font-size: 9pt; text-align: center; color: #000; font-family: \'Times New Roman\', serif;">';
    $html .= '<p style="margin: 3px 0; line-height: 1.4;">Sukkur IBA University, Nisar Ahmed Siddiqui Road Sukkur-65200, Sindh, Pakistan Tel: +92-71-5644000 UAN: +92-71 (111-785-422) FAX: 92-71-5804419</p>';
    $html .= '<p style="margin: 3px 0; line-height: 1.4;">Email: info@iba-suk.edu.pk Website: http://www.iba-suk.edu.pk</p>';
    $html .= '</div>';
    
    $html .= '</div>';
    
    return $html;
}

/**
 * Generate Corporate Internship reference letter (all departments)
 */
function generateCorporateInternshipLetter($letter, $forPrint, $program, $majorsDisplay, $department, $refNumber, $letterDate, $letterType, $logoUrl, $containerStyle, $marginBottom, $tablePadding, $tableMargin, $signatureMargin) {
    $duration = $letter['internship_duration'] ?: 'Six Weeks Internship';
    $durationForSubject = str_replace(' Internship', '', $duration);
    $internshipType = $letter['internship_type'] ?: 'Corporate Internship';
    
    $html = '<div style="' . $containerStyle . '">';
    
    // Top header with date/time and Reference Letter title
    if ($forPrint) {
        $currentDateTime = date('d/m/Y, H:i');
        $html .= '<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; font-size: 9pt; color: #000; font-family: \'Times New Roman\', serif;">';
        $html .= '<span style="margin: 0;">' . $currentDateTime . '</span>';
        $html .= '<span style="margin: 0; font-weight: bold;">Reference Letter</span>';
        $html .= '</div>';
    }
    
    // Letterhead with logo on left and university name on right
    $html .= '<div style="display: flex; align-items: flex-start; margin-bottom: 15px; padding-bottom: 10px;">';
    $html .= '<div style="flex-shrink: 0; margin-right: 15px;">';
    $html .= '<img src="' . htmlspecialchars($logoUrl) . '" alt="Sukkur IBA University Logo" style="width: 80px; height: 80px; object-fit: contain;">';
    $html .= '</div>';
    $html .= '<div style="flex: 1; text-align: left; padding-left: 10px;">';
    $html .= '<h2 style="margin: 0; font-size: 22px; font-weight: bold; letter-spacing: 1px; color: #003366; font-family: \'Times New Roman\', serif; text-decoration: underline; text-decoration-color: #ccc; text-underline-offset: 2px; text-decoration-thickness: 1px;">SUKKUR IBA UNIVERSITY</h2>';
    $html .= '<p style="margin: 5px 0 0 0; font-size: 11px; font-weight: normal; color: #000; font-family: \'Times New Roman\', serif;">MERIT - QUALITY - EXCELLENCE</p>';
    $html .= '</div>';
    $html .= '</div>';
    
    // Reference number and date - leave blank for handwritten entry when printing
    $html .= '<div style="display: flex; justify-content: space-between; align-items: flex-start; ' . $marginBottom . ' margin-bottom: 15px;">';
    if ($forPrint) {
        // When printing, show blank lines for handwritten entry
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>No:</strong> <span style="display: inline-block; min-width: 220px; border-bottom: 1px solid #333; padding-bottom: 2px;">&nbsp;</span></p>';
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>Date:</strong> <span style="display: inline-block; min-width: 120px; border-bottom: 1px solid #333; padding-bottom: 2px;">&nbsp;</span></p>';
    } else {
        // When viewing on screen, show placeholder for Corporate format
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>No:</strong> ' . htmlspecialchars($refNumber ?: 'SUK-IBA/KDC/INT _____/__') . '</p>';
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>Date:</strong> ' . ($letterDate ?: '_____') . '</p>';
    }
    $html .= '</div>';
    
    // TO WHOM IT MAY CONCERN
    $html .= '<div style="text-align: center; ' . $marginBottom . ' margin: 15px 0;">';
    $html .= '<p style="margin: 0; font-weight: bold; font-size: 13pt; text-transform: uppercase;">TO WHOM IT MAY CONCERN</p>';
    $html .= '</div>';
    
    // Subject
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 10px;">';
    $html .= '<p style="margin: 5px 0;"><strong>Subject:</strong> Request for ' . htmlspecialchars($duration) . '</p>';
    $html .= '<p style="margin: 5px 0;">Dear Concerned,</p>';
    $html .= '</div>';
    
    // Body paragraphs
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">Sukkur IBA University is a leading higher education institution in Pakistan, recognized for quality, innovation, and academic excellence. We are the only public-sector university in Pakistan to hold AACSB accreditation, placing us among the top 6% of business schools worldwide. Our university has been ranked in the 601-800 band in the Times Higher Education (THE) World University Rankings 2026 (2nd in Pakistan, and the only public-sector university from Sindh to achieve this distinction), 504th in Asia and 131st in Southern Asia in the QS Asia Rankings 2026, and we are the recipient of the FPCCI Best University Excellence Award 2024.</p>';
    $html .= '</div>';
    
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">Practical field work and training in industrial and financial institutions are a prerequisite for master\'s and bachelor\'s degrees as per our curriculum. This practical exposure provides our students with insight into industrial practices and allows the host organization to utilize the students\' talent for projects and research.</p>';
    $html .= '</div>';
    
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">We would like to request you to provide educational facility of ' . htmlspecialchars($internshipType) . ' for ' . strtolower($durationForSubject) . ' or more to our student of <span style="white-space: nowrap;">' . htmlspecialchars($department) . ' Department</span>.</p>';
    $html .= '</div>';
    
    // Student table
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 15px;">';
    $html .= '<table style="width: 100%; border-collapse: collapse; ' . $tableMargin . ' font-size: 10pt; border: 1px solid #000;">';
    $html .= '<thead>';
    $html .= '<tr style="background-color: #e8e8e8;">';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: center; font-weight: bold; font-family: Arial, sans-serif;">S#</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Name</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Program</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Majors</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: \'Times New Roman\', serif;">CMS ID</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Contact #</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Email Address</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';
    $html .= '<tr>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' text-align: center; font-family: \'Times New Roman\', serif; background-color: #fff;">1</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_name']) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($program) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($majorsDisplay) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['cms_id']) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_phone'] ?: 'N/A') . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_email']) . '</td>';
    $html .= '</tr>';
    $html .= '</tbody>';
    $html .= '</table>';
    $html .= '</div>';
    
    // Signature
    $html .= '<div style="' . $signatureMargin . ' margin-top: 25px;">';
    $html .= '<p style="margin: 5px 0;">Sincerely,</p>';
    $html .= '<p style="margin: 25px 0 5px 0;"><strong>Aqeela Soomro</strong></p>';
    $html .= '<p style="margin: 2px 0;">Assistant Manager Student Affairs</p>';
    $html .= '<p style="margin: 2px 0;">Career Development Center (CDC) - Sukkur IBA University</p>';
    $html .= '<p style="margin: 2px 0;">Email: aqeela@iba-suk.edu.pk</p>';
    $html .= '<p style="margin: 2px 0;">Tel: 071-5644259</p>';
    $html .= '</div>';
    
    // Footer - match screenshot exactly
    $html .= '<div style="margin-top: 25px; padding-top: 10px; border-top: 1px solid #ccc; font-size: 9pt; text-align: center; color: #000; font-family: \'Times New Roman\', serif;">';
    $html .= '<p style="margin: 3px 0; line-height: 1.4;">Sukkur IBA University, Nisar Ahmed Siddiqui Road Sukkur-65200, Sindh, Pakistan Tel: +92-71-5644000 UAN: +92-71 (111-785-422) FAX: 92-71-5804419</p>';
    $html .= '<p style="margin: 3px 0; line-height: 1.4;">Email: info@iba-suk.edu.pk Website: http://www.iba-suk.edu.pk</p>';
    $html .= '</div>';
    
    $html .= '</div>';
    
    return $html;
}

/**
 * Generate Social Internship reference letter (all departments, no duration)
 */
function generateSocialInternshipLetter($letter, $forPrint, $program, $majorsDisplay, $department, $refNumber, $letterDate, $letterType, $logoUrl, $containerStyle, $marginBottom, $tablePadding, $tableMargin, $signatureMargin) {
    $html = '<div style="' . $containerStyle . '">';
    
    // Top header with date/time and Reference Letter title
    if ($forPrint) {
        $currentDateTime = date('d/m/Y, H:i');
        $html .= '<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; font-size: 9pt; color: #000; font-family: \'Times New Roman\', serif;">';
        $html .= '<span style="margin: 0;">' . $currentDateTime . '</span>';
        $html .= '<span style="margin: 0; font-weight: bold;">Reference Letter</span>';
        $html .= '</div>';
    }
    
    // Letterhead with logo on left and university name on right
    $html .= '<div style="display: flex; align-items: flex-start; margin-bottom: 15px; padding-bottom: 10px;">';
    $html .= '<div style="flex-shrink: 0; margin-right: 15px;">';
    $html .= '<img src="' . htmlspecialchars($logoUrl) . '" alt="Sukkur IBA University Logo" style="width: 80px; height: 80px; object-fit: contain;">';
    $html .= '</div>';
    $html .= '<div style="flex: 1; text-align: left; padding-left: 10px;">';
    $html .= '<h2 style="margin: 0; font-size: 22px; font-weight: bold; letter-spacing: 1px; color: #003366; font-family: \'Times New Roman\', serif; text-decoration: underline; text-decoration-color: #ccc; text-underline-offset: 2px; text-decoration-thickness: 1px;">SUKKUR IBA UNIVERSITY</h2>';
    $html .= '<p style="margin: 5px 0 0 0; font-size: 11px; font-weight: normal; color: #000; font-family: \'Times New Roman\', serif;">MERIT - QUALITY - EXCELLENCE</p>';
    $html .= '</div>';
    $html .= '</div>';
    
    // Reference number and date - leave blank for handwritten entry when printing
    $html .= '<div style="display: flex; justify-content: space-between; align-items: flex-start; ' . $marginBottom . ' margin-bottom: 15px;">';
    if ($forPrint) {
        // When printing, show blank lines for handwritten entry
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>No:</strong> <span style="display: inline-block; min-width: 220px; border-bottom: 1px solid #333; padding-bottom: 2px;">&nbsp;</span></p>';
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>Date:</strong> <span style="display: inline-block; min-width: 120px; border-bottom: 1px solid #333; padding-bottom: 2px;">&nbsp;</span></p>';
    } else {
        // When viewing on screen, show placeholder for Social format (same as Corporate)
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>No:</strong> ' . htmlspecialchars($refNumber ?: 'SUK-IBA/KDC/INT _____/__') . '</p>';
        $html .= '<p style="margin: 0; font-size: 11pt;"><strong>Date:</strong> ' . ($letterDate ?: '_____') . '</p>';
    }
    $html .= '</div>';
    
    // TO WHOM IT MAY CONCERN
    $html .= '<div style="text-align: center; ' . $marginBottom . ' margin: 15px 0;">';
    $html .= '<p style="margin: 0; font-weight: bold; font-size: 13pt; text-transform: uppercase;">TO WHOM IT MAY CONCERN</p>';
    $html .= '</div>';
    
    // Subject
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 10px;">';
    $html .= '<p style="margin: 5px 0;"><strong>Subject:</strong> Request for Social Internship</p>';
    $html .= '<p style="margin: 5px 0;">Dear Concerned,</p>';
    $html .= '</div>';
    
    // Body paragraphs
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">Sukkur IBA University is a leading public-sector university in Pakistan, recognized for academic excellence and innovation. We are the only public-sector university in Pakistan to hold AACSB accreditation, placing us among the top 6% of business schools worldwide. Our university has been ranked in the 601-800 band of the Times Higher Education World University Rankings 2026 (ranked 2nd in Pakistan, and the only public-sector university from Sindh to achieve this distinction), 504th in Asia and 131st in Southern Asia in the QS Asia Rankings 2026, and we are the recipient of the FPCCI Best University Excellence Award 2024.</p>';
    $html .= '</div>';
    
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">Through its Social and Community Engagement Program, Sukkur IBA University aims to develop socially responsible graduates by providing structured exposure to community service. A mandatory degree requirement is for students to complete 40 hours of supervised social engagement with recognized organizations in areas like education, health, community development, environment, and social welfare.</p>';
    $html .= '</div>';
    
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0;"><strong>Support Required:</strong></p>';
    $html .= '<ul style="margin: 5px 0; padding-left: 30px; line-height: 1.6;">';
    $html .= '<li>Duration: Minimum 40 hours</li>';
    $html .= '<li>Documentation: Completion certificate and student evaluation form.</li>';
    $html .= '</ul>';
    $html .= '</div>';
    
    $html .= '<div style="' . $marginBottom . ' text-align: justify; margin-bottom: 10px;">';
    $html .= '<p style="margin: 8px 0; text-indent: 30px; line-height: 1.6;">We would like to request your support in accommodating students for Social Internship placements, emphasizing that it helps students contribute to initiatives while gaining practical exposure to real-world social challenges.</p>';
    $html .= '</div>';
    
    // Student table
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 15px;">';
    $html .= '<table style="width: 100%; border-collapse: collapse; ' . $tableMargin . ' font-size: 10pt; border: 1px solid #000;">';
    $html .= '<thead>';
    $html .= '<tr style="background-color: #e8e8e8;">';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: center; font-weight: bold; font-family: Arial, sans-serif;">S#</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Name</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Program</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Majors</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: \'Times New Roman\', serif;">CMS ID</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Contact #</th>';
    $html .= '<th style="border: 1px solid #000; ' . $tablePadding . ' text-align: left; font-weight: bold; font-family: Arial, sans-serif;">Email Address</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';
    $html .= '<tr>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' text-align: center; font-family: \'Times New Roman\', serif; background-color: #fff;">1</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_name']) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($program) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($majorsDisplay) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['cms_id']) . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_phone'] ?: 'N/A') . '</td>';
    $html .= '<td style="border: 1px solid #000; ' . $tablePadding . ' font-family: \'Times New Roman\', serif; background-color: #fff;">' . htmlspecialchars($letter['student_email']) . '</td>';
    $html .= '</tr>';
    $html .= '</tbody>';
    $html .= '</table>';
    $html .= '</div>';
    
    // Closing paragraph
    $html .= '<div style="' . $marginBottom . ' margin-bottom: 15px;">';
    $html .= '<p style="margin: 10px 0; line-height: 1.6;">Your cooperation in providing social internship to our student will be highly appreciated.</p>';
    $html .= '</div>';
    
    // Signature
    $html .= '<div style="' . $signatureMargin . ' margin-top: 25px;">';
    $html .= '<p style="margin: 5px 0;">Sincerely,</p>';
    $html .= '<p style="margin: 25px 0 5px 0;"><strong>Aqeela Soomro</strong></p>';
    $html .= '<p style="margin: 2px 0;">Assistant Manager Student Affairs</p>';
    $html .= '<p style="margin: 2px 0;">Career Development Center (CDC) - Sukkur IBA University</p>';
    $html .= '<p style="margin: 2px 0;">Email: sao@iba-suk.edu.pk</p>';
    $html .= '<p style="margin: 2px 0;">Tel: 071-5644259</p>';
    $html .= '</div>';
    
    // Footer - match screenshot exactly
    $html .= '<div style="margin-top: 25px; padding-top: 10px; border-top: 1px solid #ccc; font-size: 9pt; text-align: center; color: #000; font-family: \'Times New Roman\', serif;">';
    $html .= '<p style="margin: 3px 0; line-height: 1.4;">Sukkur IBA University, Nisar Ahmed Siddiqui Road Sukkur-65200, Sindh, Pakistan Tel: +92-71-5644000 UAN: +92-71 (111-785-422) FAX: 92-71-5804419</p>';
    $html .= '<p style="margin: 3px 0; line-height: 1.4;">Email: info@iba-suk.edu.pk Website: http://www.iba-suk.edu.pk</p>';
    $html .= '</div>';
    
    $html .= '</div>';
    
    return $html;
}

function calculateDuration($startDate, $endDate) {
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $diff = $start->diff($end);
    $weeks = floor($diff->days / 7);
    return $weeks . ' Week' . ($weeks > 1 ? 's' : '');
}
?>

