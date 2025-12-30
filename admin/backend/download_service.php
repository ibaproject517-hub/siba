<?php
require_once __DIR__ . '/../../database/config.php';

// Don't set Content-Type here - we'll set it based on the action
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Get token from Authorization / X-Auth-Token / ?token=... (get_auth_token handles all cases including GET params)
$token = get_auth_token();

function authenticateAdmin($token) {
    if (!$token) {
        return false;
    }
    
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        // Try to decode token (if it's encoded)
        $tokenData = base64_decode($token);
        $tokenParts = explode('|', $tokenData);
        
        // Check if token has the format we expect
        if (count($tokenParts) >= 2) {
            $adminId = $tokenParts[0];
            $adminEmail = $tokenParts[1];
            
            $stmt = $conn->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
            $stmt->execute([$adminId, $adminEmail]);
            $admin = $stmt->fetch();
            
            return $admin ? $admin : false;
        }
        
        // Fallback: check token directly
        $stmt = $conn->prepare("SELECT * FROM admin WHERE token = ? AND (token_expires_at IS NULL OR token_expires_at > NOW())");
        $stmt->execute([$token]);
        $admin = $stmt->fetch();
        
        return $admin ? $admin : false;
    } catch (Exception $e) {
        // Fallback: basic admin verification without token check
        return ['id' => 1]; // Return basic admin info for download operations
    }
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception("Connection failed: Unable to connect to database");
    }

    // For get_filters action, we don't need authentication
    if (isset($_GET['action']) && $_GET['action'] === 'get_filters') {
        // Set JSON headers for API response
        header('Content-Type: application/json');
        
        // Get available majors and years for filters
        $majorsQuery = "SELECT DISTINCT irf.majors FROM internship_registration_forms irf WHERE irf.majors IS NOT NULL AND irf.majors != '' ORDER BY irf.majors";
        $majorsStmt = $conn->prepare($majorsQuery);
        $majorsStmt->execute();
        $majors = $majorsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        $yearsQuery = "SELECT DISTINCT YEAR(irf.start_date) as year FROM internship_registration_forms irf WHERE irf.start_date IS NOT NULL ORDER BY year DESC";
        $yearsStmt = $conn->prepare($yearsQuery);
        $yearsStmt->execute();
        $years = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'majors' => $majors ? $majors : [],
                'years' => $years ? $years : []
            ]
        ]);
        exit;
    }

            // For other actions, require authentication
            $admin = authenticateAdmin($token);
            if (!$admin) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'list';
        
        if ($action === 'download_feedback') {
            // SET CSV HEADERS FIRST - before any database operations
            // Backward/forward-compatible filters
            // Majors can be single value or multi-select (comma-separated or array)
            $major = $_GET['major'] ?? ($_GET['department'] ?? '');
            $majorsParam = $_GET['majors'] ?? null; // supports multi-select
            $program = $_GET['program'] ?? '';
            $semester = $_GET['semester'] ?? '';
            $year = $_GET['year'] ?? ($_GET['start_year'] ?? '');
            $month = $_GET['month'] ?? '';
            $startDateFrom = $_GET['start_date_from'] ?? ($_GET['date_from'] ?? '');
            $startDateTo = $_GET['start_date_to'] ?? ($_GET['date_to'] ?? '');
            $numberOfInternship = $_GET['number_of_internship'] ?? '';
            $search = $_GET['search'] ?? '';
            // Choose which date column to filter on (default to feedback submitted date)
            $dateFieldParam = strtolower($_GET['date_field'] ?? 'submitted_at');
            // Map to actual columns, allow also 'start_date'
            $feedbackDateField = 'sfrr.submitted_at';
            if (in_array($dateFieldParam, ['submitted_at','response_date'])) {
                $feedbackDateField = 'sfrr.submitted_at';
            } elseif ($dateFieldParam === 'start_date') {
                $feedbackDateField = 'irf.start_date';
            }
            $individual = isset($_GET['individual']) && $_GET['individual'] === 'true';
            $responseId = $_GET['response_id'] ?? null;
            
            // Generate filename
            $filename = $individual ? 
                "feedback_response_" . $responseId . "_" . date('Y-m-d') . ".csv" :
                "feedback_responses_" . ($major ? $major . "_" : "") . ($year ? $year . "_" : "") . date('Y-m-d') . ".csv";
            
            // Set headers for CSV download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            
            if ($individual) {
                // Individual download - select all fields from responses table with related information
                $whereClause = "";
                $params = [];
                
                if ($responseId && $responseId !== '0' && $responseId !== 0) {
                    // Direct lookup by response ID
                    $whereClause = "WHERE sfrr.id = ?";
                    $params = [$responseId];
                } elseif (isset($_GET['request_id']) && $_GET['request_id']) {
                    // Fallback: find by request_id (most reliable when response_id is 0 or missing)
                    // First try to get response_id from request_id
                    try {
                        $requestId = $_GET['request_id'];
                        $findResponseStmt = $conn->prepare("SELECT id FROM supervisor_feedback_responses WHERE request_id = ? ORDER BY submitted_at DESC LIMIT 1");
                        $findResponseStmt->execute([$requestId]);
                        $responseRow = $findResponseStmt->fetch();
                        if ($responseRow && isset($responseRow['id']) && $responseRow['id'] > 0) {
                            // Use the found response_id
                            $whereClause = "WHERE sfrr.id = ?";
                            $params = [$responseRow['id']];
                        } else {
                            // Fallback to request_id lookup
                            $whereClause = "WHERE sfrr.request_id = ? ORDER BY sfrr.submitted_at DESC LIMIT 1";
                            $params = [$requestId];
                        }
                    } catch (PDOException $e) {
                        // If query fails, use request_id directly
                        $whereClause = "WHERE sfrr.request_id = ? ORDER BY sfrr.submitted_at DESC LIMIT 1";
                        $params = [$_GET['request_id']];
                    }
                } elseif (isset($_GET['registration_id']) && $_GET['registration_id']) {
                    // Fallback: find by registration_id
                    $whereClause = "WHERE sfrr.registration_id = ? ORDER BY sfrr.submitted_at DESC LIMIT 1";
                    $params = [$_GET['registration_id']];
                } elseif (isset($_GET['cms_id']) && $_GET['cms_id']) {
                    // Fallback: find by CMS ID
                    $whereClause = "WHERE s.cms_id = ? ORDER BY sfrr.submitted_at DESC LIMIT 1";
                    $params = [$_GET['cms_id']];
                } else {
                    throw new Exception("Response ID, request ID, registration ID, or CMS ID is required for individual download");
                }
                
                $query = "
                    SELECT 
                        sfrr.*,
                        s.name as student_name,
                        s.cms_id,
                        s.email as student_email,
                        irf.majors as department,
                        irf.program,
                        irf.organization_name,
                        irf.start_date,
                        irf.end_date,
                        COALESCE(sfrr.supervisor_name, sfr.supervisor_name) as supervisor_name,
                        COALESCE(sfrr.supervisor_email, sfr.supervisor_email) as supervisor_email,
                        COALESCE(sfrr.company_name, sfr.company_name, irf.organization_name) as company_name
                    FROM supervisor_feedback_responses sfrr
                    JOIN students s ON sfrr.student_id = s.id
                    JOIN internship_registration_forms irf ON sfrr.registration_id = irf.id
                    LEFT JOIN supervisor_feedback_requests sfr ON sfrr.request_id = sfr.id
                    $whereClause
                ";
                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute($params);
                    $responses = $stmt->fetchAll();
                    
                    if (empty($responses)) {
                        error_log("Download Service: No responses found. Criteria: " . print_r([
                            'response_id' => $responseId,
                            'request_id' => $_GET['request_id'] ?? null,
                            'registration_id' => $_GET['registration_id'] ?? null,
                            'cms_id' => $_GET['cms_id'] ?? null
                        ], true));
                        throw new Exception("No feedback response found with the provided criteria. Check server logs for details.");
                    }
                    
                    // Log successful find for debugging
                    error_log("Download Service: Found " . count($responses) . " response(s). Form type: " . ($responses[0]['form_type'] ?? 'unknown'));
                } catch (PDOException $e) {
                    error_log("Individual Feedback Download PDO Error: " . $e->getMessage());
                    throw new Exception("Database query failed: " . $e->getMessage());
                }
            } else {
                // Bulk download with filters
                $whereConditions = [];
                $params = [];
                
                // Majors filter - support single or multiple
                if ($majorsParam) {
                    $majorsList = is_array($majorsParam) ? $majorsParam : array_filter(array_map('trim', explode(',', (string)$majorsParam)));
                    $majorsList = array_values(array_filter($majorsList, function ($v) { return $v !== ''; }));
                    if (!empty($majorsList)) {
                        $placeholders = implode(',', array_fill(0, count($majorsList), '?'));
                        $whereConditions[] = "irf.majors IN (" . $placeholders . ")";
                        $params = array_merge($params, $majorsList);
                    }
                } elseif ($major) {
                    $whereConditions[] = "irf.majors = ?";
                    $params[] = $major;
                }
                
                if ($program) {
                    $whereConditions[] = "irf.program = ?";
                    $params[] = $program;
                }

                if ($semester) {
                    $whereConditions[] = "irf.semester = ?";
                    $params[] = $semester;
                }

                if ($year) {
                    $whereConditions[] = "(" . $feedbackDateField . " IS NOT NULL AND YEAR(" . $feedbackDateField . ") = ?)";
                    $params[] = $year;
                }

                if ($month) {
                    // Accept numeric (1-12) or month names
                    $monthMap = [
                        'january' => 1,'february' => 2,'march' => 3,'april' => 4,'may' => 5,'june' => 6,
                        'july' => 7,'august' => 8,'september' => 9,'october' => 10,'november' => 11,'december' => 12
                    ];
                    $monthVal = ctype_digit((string)$month) ? (int)$month : ($monthMap[strtolower($month)] ?? null);
                    if ($monthVal && $monthVal >= 1 && $monthVal <= 12) {
                        $whereConditions[] = "(" . $feedbackDateField . " IS NOT NULL AND MONTH(" . $feedbackDateField . ") = ?)";
                        $params[] = $monthVal;
                    }
                }

                if ($startDateFrom) {
                    $whereConditions[] = "(" . $feedbackDateField . " IS NOT NULL AND " . $feedbackDateField . " >= ?)";
                    $params[] = $startDateFrom;
                }

                if ($startDateTo) {
                    $whereConditions[] = "(" . $feedbackDateField . " IS NOT NULL AND " . $feedbackDateField . " <= ?)";
                    $params[] = $startDateTo;
                }
                
                // Number of internship filter
                if ($numberOfInternship && $numberOfInternship !== '') {
                    $whereConditions[] = "irf.number_of_internship = ?";
                    $params[] = $numberOfInternship;
                }
                
                // Search filter (by name or CMS ID)
                if ($search && $search !== '') {
                    $whereConditions[] = "(s.name LIKE ? OR s.cms_id LIKE ?)";
                    $searchTerm = '%' . $search . '%';
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                }
                
                $whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";
                
                // Get all columns from supervisor_feedback_responses table with all related information
                $query = "
                    SELECT 
                        sfrr.*,
                        s.name as student_name,
                        s.cms_id,
                        s.email as student_email,
                        irf.majors as department,
                        irf.program,
                        irf.organization_name,
                        irf.start_date,
                        irf.end_date,
                        irf.number_of_internship,
                        COALESCE(sfrr.supervisor_name, sfr.supervisor_name) as supervisor_name,
                        COALESCE(sfrr.supervisor_email, sfr.supervisor_email) as supervisor_email,
                        COALESCE(sfrr.company_name, sfr.company_name, irf.organization_name) as company_name,
                        sfr.sent_at as feedback_sent_at,
                        sfr.completed_at as feedback_completed_at
                    FROM supervisor_feedback_responses sfrr
                    JOIN students s ON sfrr.student_id = s.id
                    JOIN internship_registration_forms irf ON sfrr.registration_id = irf.id
                    LEFT JOIN supervisor_feedback_requests sfr ON sfrr.request_id = sfr.id
                    $whereClause
                    ORDER BY sfrr.submitted_at DESC
                ";
                
                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute($params);
                    $responses = $stmt->fetchAll();
                } catch (PDOException $e) {
                    // Log the actual SQL error
                    error_log("Download Service PDO Error: " . $e->getMessage());
                    error_log("Query: " . $query);
                    error_log("Params: " . print_r($params, true));
                    throw new Exception("Database query failed: " . $e->getMessage());
                }
            }
            
            // Check if responses exist
            if (empty($responses)) {
                // Output CSV with error message
                echo "Error,No feedback responses found matching the criteria\n";
                exit;
            }
            
            // Generate user-friendly CSV based on form type
            if (!empty($responses)) {
                // Define common columns (always shown)
                $commonColumns = [
                    'student_name', 'cms_id', 'student_email', 'department', 'program',
                    'supervisor_name', 'supervisor_email', 'supervisor_designation',
                    'company_name', 'organization_name', 'intern_position', 'form_type',
                    'start_date', 'end_date', 'feedback_sent_at', 'feedback_completed_at'
                ];
                
                // Define all form-specific columns
                $formSpecificColumns = [
                    'electrical' => [
                        'ee_knowledge_fundamentals', 'ee_problem_solving', 'ee_design_ability',
                        'ee_investigation', 'ee_hardware_software', 'ee_social_impact',
                        'ee_sustainability', 'ee_ethics', 'ee_teamwork', 'ee_communication',
                        'ee_project_management', 'ee_learning_development'
                    ],
                    'computer_systems' => [
                        'cse_knowledge_fundamentals', 'cse_problem_solving', 'cse_design_ability',
                        'cse_investigation', 'cse_hardware_software', 'cse_social_impact',
                        'cse_sustainability', 'cse_ethics', 'cse_teamwork', 'cse_communication',
                        'cse_project_management', 'cse_learning_development'
                    ],
                    'general' => [
                        'general_attendance', 'general_punctuality', 'general_dress', 'general_attitude',
                        'general_criticism', 'general_questions', 'general_motivation', 'general_ethics',
                        'general_knowledge', 'general_verbal_communication', 'general_written_communication',
                        'general_analytical_skills', 'general_technical_skills', 'general_deadlines',
                        'general_initiative', 'general_priorities'
                    ],
                    'social' => [
                        'social_quality_work', 'social_quality_work_comments',
                        'social_productivity', 'social_productivity_comments',
                        'social_technical_skills', 'social_technical_skills_comments',
                        'social_communication', 'social_communication_comments',
                        'social_teamwork', 'social_teamwork_comments',
                        'social_problem_solving', 'social_problem_solving_comments',
                        'social_empathy', 'social_empathy_comments',
                        'social_self_awareness', 'social_self_awareness_comments',
                        'social_growth', 'social_growth_comments',
                        'social_strengths', 'social_areas_improvement', 'social_overall_assessment'
                    ]
                ];
                
                // Get all unique form types in the responses
                $formTypes = [];
                foreach ($responses as $response) {
                    $ft = $response['form_type'] ?? 'general';
                    if (!in_array($ft, $formTypes, true)) {
                        $formTypes[] = $ft;
                    }
                }
                
                // Build column list - include columns from all form types present
                $columnNames = $commonColumns;
                foreach ($formTypes as $ft) {
                    if (isset($formSpecificColumns[$ft])) {
                        $columnNames = array_merge($columnNames, $formSpecificColumns[$ft]);
                    }
                }
                
                // Add summary columns and additional info
                $columnNames[] = 'overall_performance';
                $columnNames[] = 'recommendations';
                $columnNames[] = 'comments';
                $columnNames[] = 'submitted_at';
                $columnNames[] = 'registration_id';
                $columnNames[] = 'request_id';
                
                // Remove duplicates
                $columnNames = array_unique($columnNames);
                
                // Filter column names to only include ones that exist in data
                $validColumns = [];
                foreach ($columnNames as $col) {
                    // Check if this column exists in any response
                    foreach ($responses as $response) {
                        if (isset($response[$col])) {
                            $validColumns[] = $col;
                            break;
                        }
                    }
                }
                
                // Output CSV header with readable names
                $header = [];
                foreach ($validColumns as $col) {
                    // Strip known prefixes from supervisor feedback fields in headings
                    $normalized = preg_replace('/^(ee|cse|se|general)_/i', '', $col);
                    $readableName = ($normalized === 'cms_id') ? 'CMS ID' : ucwords(str_replace('_', ' ', $normalized));
                    $header[] = '"' . str_replace('"', '""', $readableName) . '"';
                }
                echo implode(',', $header) . "\n";
                
                // Output CSV data rows
                foreach ($responses as $response) {
                    $row = [];
                    foreach ($validColumns as $col) {
                        $value = $response[$col] ?? '';
                        // Handle NULL values
                        if ($value === null) {
                            $value = '';
                        }
                        // Format dates properly
                        if (in_array($col, ['submitted_at', 'start_date', 'end_date', 'feedback_sent_at', 'feedback_completed_at']) && $value) {
                            try {
                                $date = new DateTime($value);
                                $value = $date->format('Y-m-d H:i:s');
                            } catch (Exception $e) {
                                // Keep original value if date parsing fails
                            }
                        }
                        // Convert to string and escape quotes
                        $value = (string)$value;
                        $row[] = '"' . str_replace('"', '""', $value) . '"';
                    }
                    echo implode(',', $row) . "\n";
                }
            }
            exit;
        } elseif ($action === 'download_feedback_corporate') {
            $major = $_GET['major'] ?? ($_GET['department'] ?? '');
            $majorsParam = $_GET['majors'] ?? null;
            $program = $_GET['program'] ?? '';
            $semester = $_GET['semester'] ?? '';
            $year = $_GET['year'] ?? ($_GET['start_year'] ?? '');
            $month = $_GET['month'] ?? '';
            $startDateFrom = $_GET['start_date_from'] ?? ($_GET['date_from'] ?? '');
            $startDateTo = $_GET['start_date_to'] ?? ($_GET['date_to'] ?? '');
            $numberOfInternship = $_GET['number_of_internship'] ?? '';
            $dateFieldParam = strtolower($_GET['date_field'] ?? 'submitted_at');
            $feedbackDateField = 'sfrrc.submitted_at';
            if (in_array($dateFieldParam, ['submitted_at', 'response_date'])) {
                $feedbackDateField = 'sfrrc.submitted_at';
            } elseif ($dateFieldParam === 'start_date') {
                $feedbackDateField = 'irfc.start_date';
            }
            $individual = isset($_GET['individual']) && $_GET['individual'] === 'true';
            $responseId = $_GET['response_id'] ?? null;

            $filename = $individual ?
                "corporate_feedback_response_" . $responseId . "_" . date('Y-m-d') . ".csv" :
                "corporate_feedback_responses_" . ($major ? $major . "_" : "") . ($year ? $year . "_" : "") . date('Y-m-d') . ".csv";

            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');

            if ($individual && $responseId) {
                $query = "
                    SELECT 
                        sfrrc.*,
                        s.name as student_name,
                        s.cms_id,
                        s.email as student_email,
                        irfc.majors as department,
                        irfc.program
                    FROM supervisor_feedback_responses_corporate sfrrc
                    JOIN students s ON sfrrc.student_id = s.id
                    JOIN internship_registration_forms_corporate irfc ON sfrrc.registration_id = irfc.id
                    WHERE sfrrc.id = ?
                ";
                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$responseId]);
                    $responses = $stmt->fetchAll();
                } catch (PDOException $e) {
                    error_log("Corporate Individual Feedback Download PDO Error: " . $e->getMessage());
                    throw new Exception("Database query failed: " . $e->getMessage());
                }
            } else {
                $whereConditions = [];
                $params = [];

                if ($majorsParam) {
                    $majorsList = is_array($majorsParam) ? $majorsParam : array_filter(array_map('trim', explode(',', (string)$majorsParam)));
                    $majorsList = array_values(array_filter($majorsList, function ($v) { return $v !== ''; }));
                    if (!empty($majorsList)) {
                        $placeholders = implode(',', array_fill(0, count($majorsList), '?'));
                        $whereConditions[] = "irfc.majors IN (" . $placeholders . ")";
                        $params = array_merge($params, $majorsList);
                    }
                } elseif ($major) {
                    $whereConditions[] = "irfc.majors = ?";
                    $params[] = $major;
                }

                if ($program) {
                    $whereConditions[] = "irfc.program = ?";
                    $params[] = $program;
                }

                if ($semester) {
                    $whereConditions[] = "irfc.semester = ?";
                    $params[] = $semester;
                }

                if ($year) {
                    $whereConditions[] = "(" . $feedbackDateField . " IS NOT NULL AND YEAR(" . $feedbackDateField . ") = ?)";
                    $params[] = $year;
                }

                if ($month) {
                    $monthMap = [
                        'january' => 1,'february' => 2,'march' => 3,'april' => 4,'may' => 5,'june' => 6,
                        'july' => 7,'august' => 8,'september' => 9,'october' => 10,'november' => 11,'december' => 12
                    ];
                    $monthVal = ctype_digit((string)$month) ? (int)$month : ($monthMap[strtolower($month)] ?? null);
                    if ($monthVal && $monthVal >= 1 && $monthVal <= 12) {
                        $whereConditions[] = "(" . $feedbackDateField . " IS NOT NULL AND MONTH(" . $feedbackDateField . ") = ?)";
                        $params[] = $monthVal;
                    }
                }

                if ($startDateFrom) {
                    $whereConditions[] = "(" . $feedbackDateField . " IS NOT NULL AND " . $feedbackDateField . " >= ?)";
                    $params[] = $startDateFrom;
                }

                if ($startDateTo) {
                    $whereConditions[] = "(" . $feedbackDateField . " IS NOT NULL AND " . $feedbackDateField . " <= ?)";
                    $params[] = $startDateTo;
                }

                if ($numberOfInternship && $numberOfInternship !== '') {
                    $whereConditions[] = "irfc.number_of_internship = ?";
                    $params[] = $numberOfInternship;
                }

                $whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

                $query = "
                    SELECT 
                        sfrrc.*,
                        s.name as student_name,
                        s.cms_id,
                        s.email as student_email,
                        irfc.majors as department,
                        irfc.program,
                        irfc.start_date
                    FROM supervisor_feedback_responses_corporate sfrrc
                    JOIN students s ON sfrrc.student_id = s.id
                    JOIN internship_registration_forms_corporate irfc ON sfrrc.registration_id = irfc.id
                    $whereClause
                    ORDER BY sfrrc.submitted_at DESC
                ";

                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute($params);
                    $responses = $stmt->fetchAll();
                } catch (PDOException $e) {
                    error_log("Corporate Feedback Download PDO Error: " . $e->getMessage());
                    error_log("Query: " . $query);
                    error_log("Params: " . print_r($params, true));
                    throw new Exception("Database query failed: " . $e->getMessage());
                }
            }

            if (empty($responses)) {
                echo "Error,No corporate feedback responses found matching the criteria\n";
                exit;
            }

            $commonColumns = [
                'student_name', 'cms_id', 'student_email', 'department', 'program',
                'supervisor_name', 'supervisor_email', 'supervisor_designation',
                'company_name', 'intern_position', 'form_type'
            ];

            $formSpecificColumns = [
                'electrical' => [
                    'ee_knowledge_fundamentals', 'ee_problem_solving', 'ee_design_ability',
                    'ee_investigation', 'ee_hardware_software', 'ee_social_impact',
                    'ee_sustainability', 'ee_ethics', 'ee_teamwork', 'ee_communication',
                    'ee_project_management', 'ee_learning_development'
                ],
                'computer_systems' => [
                    'cse_knowledge_fundamentals', 'cse_problem_solving', 'cse_design_ability',
                    'cse_investigation', 'cse_hardware_software', 'cse_social_impact',
                    'cse_sustainability', 'cse_ethics', 'cse_teamwork', 'cse_communication',
                    'cse_project_management', 'cse_learning_development'
                ],
                'general' => [
                    'general_attendance', 'general_punctuality', 'general_dress', 'general_attitude',
                    'general_criticism', 'general_questions', 'general_motivation', 'general_ethics',
                    'general_knowledge', 'general_verbal_communication', 'general_written_communication',
                    'general_analytical_skills', 'general_technical_skills', 'general_deadlines',
                    'general_initiative', 'general_priorities'
                ]
            ];

            $formTypes = [];
            foreach ($responses as $response) {
                $ft = $response['form_type'] ?? 'general';
                if (!in_array($ft, $formTypes, true)) {
                    $formTypes[] = $ft;
                }
            }

            $columnNames = $commonColumns;
            foreach ($formTypes as $ft) {
                if (isset($formSpecificColumns[$ft])) {
                    $columnNames = array_merge($columnNames, $formSpecificColumns[$ft]);
                }
            }

            $columnNames[] = 'overall_performance';
            $columnNames[] = 'recommendations';
            $columnNames[] = 'comments';
            $columnNames[] = 'submitted_at';

            $columnNames = array_unique($columnNames);

            $validColumns = [];
            foreach ($columnNames as $col) {
                foreach ($responses as $response) {
                    if (isset($response[$col])) {
                        $validColumns[] = $col;
                        break;
                    }
                }
            }

            $header = [];
            foreach ($validColumns as $col) {
                $normalized = preg_replace('/^(ee|cse|general)_/i', '', $col);
                $readableName = ($normalized === 'cms_id') ? 'CMS ID' : ucwords(str_replace('_', ' ', $normalized));
                $header[] = '"' . str_replace('"', '""', $readableName) . '"';
            }
            echo implode(',', $header) . "\n";

            foreach ($responses as $response) {
                $row = [];
                foreach ($validColumns as $col) {
                    $value = $response[$col] ?? '';
                    if ($value === null) {
                        $value = '';
                    }
                    $row[] = '"' . str_replace('"', '""', $value) . '"';
                }
                echo implode(',', $row) . "\n";
            }
            exit;
        } elseif ($action === 'download_certificates') {
            // SET DOWNLOAD HEADERS FIRST - before any database operations
            // Backward/forward-compatible filters
            // Majors can be single value or multi-select (comma-separated or array)
            $major = $_GET['major'] ?? ($_GET['department'] ?? '');
            $majorsParam = $_GET['majors'] ?? null; // supports multi-select
            $program = $_GET['program'] ?? '';
            $semester = $_GET['semester'] ?? '';
            $year = $_GET['year'] ?? ($_GET['start_year'] ?? '');
            $month = $_GET['month'] ?? '';
            $startDateFrom = $_GET['start_date_from'] ?? ($_GET['date_from'] ?? '');
            $startDateTo = $_GET['start_date_to'] ?? ($_GET['date_to'] ?? '');
            $numberOfInternship = $_GET['number_of_internship'] ?? '';
            $search = $_GET['search'] ?? '';
            // Choose which date column to filter on (default to certificate upload date)
            $dateFieldParam = strtolower($_GET['date_field'] ?? 'upload_date');
            $certDateField = 'sc.upload_date';
            if (in_array($dateFieldParam, ['upload_date','uploaded_at'])) {
                $certDateField = 'sc.upload_date';
            } elseif ($dateFieldParam === 'start_date') {
                $certDateField = 'irf.start_date';
            } elseif ($dateFieldParam === 'end_date') {
                $certDateField = 'irf.end_date';
            }
            $individual = isset($_GET['individual']) && $_GET['individual'] === 'true';
            $certificateId = $_GET['certificate_id'] ?? null;
            
            // Generate filename based on individual or bulk
            if ($individual && $certificateId) {
                // Individual download - will be set after getting certificate data
            } else {
                // Bulk download
                $zipFilename = "certificates_" . ($major ? $major . "_" : "") . ($year ? $year . "_" : "") . date('Y-m-d') . ".zip";
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
            }
            
            if ($individual && $certificateId) {
                // Individual certificate download
                $query = "
                    SELECT 
                        sc.*,
                        s.name as student_name,
                        s.cms_id,
                        irf.majors as department,
                        irf.program,
                        irf.organization_name
                    FROM student_certificates sc
                    JOIN students s ON sc.student_id = s.id
                    JOIN internship_registration_forms irf ON sc.registration_id = irf.id
                    WHERE sc.id = ? AND sc.status = 'approved'
                ";
                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$certificateId]);
                    $certificate = $stmt->fetch();
                } catch (PDOException $e) {
                    error_log("Individual Certificate Download PDO Error: " . $e->getMessage());
                    throw new Exception("Database query failed: " . $e->getMessage());
                }
                
                if ($certificate) {
                    // Build absolute file path
                    $baseDir = realpath(__DIR__ . '/../../');
                    $filePath = $baseDir . DIRECTORY_SEPARATOR . $certificate['file_path'];
                    
                    if (file_exists($filePath)) {
                        $filename = $certificate['student_name'] . "_" . $certificate['cms_id'] . "_certificate." . pathinfo($certificate['file_path'], PATHINFO_EXTENSION);
                        header('Content-Type: application/octet-stream');
                        header('Content-Disposition: attachment; filename="' . $filename . '"');
                        readfile($filePath);
                        exit;
                    } else {
                        throw new Exception("Certificate file not found at: " . $filePath);
                    }
                } else {
                    throw new Exception("Certificate record not found");
                }
            } else {
                // Bulk download as ZIP
                $whereConditions = ["sc.status = 'approved'"];
                $params = [];
                
                // Majors filter - support single or multiple
                if ($majorsParam) {
                    $majorsList = is_array($majorsParam) ? $majorsParam : array_filter(array_map('trim', explode(',', (string)$majorsParam)));
                    $majorsList = array_values(array_filter($majorsList, function ($v) { return $v !== ''; }));
                    if (!empty($majorsList)) {
                        $placeholders = implode(',', array_fill(0, count($majorsList), '?'));
                        $whereConditions[] = "irf.majors IN (" . $placeholders . ")";
                        $params = array_merge($params, $majorsList);
                    }
                } elseif ($major) {
                    $whereConditions[] = "irf.majors = ?";
                    $params[] = $major;
                }
                
                if ($program) {
                    $whereConditions[] = "irf.program = ?";
                    $params[] = $program;
                }

                if ($semester) {
                    $whereConditions[] = "irf.semester = ?";
                    $params[] = $semester;
                }

                if ($year) {
                    $whereConditions[] = "(" . $certDateField . " IS NOT NULL AND YEAR(" . $certDateField . ") = ?)";
                    $params[] = $year;
                }

                if ($month) {
                    // Accept numeric (1-12) or month names
                    $monthMap = [
                        'january' => 1,'february' => 2,'march' => 3,'april' => 4,'may' => 5,'june' => 6,
                        'july' => 7,'august' => 8,'september' => 9,'october' => 10,'november' => 11,'december' => 12
                    ];
                    $monthVal = ctype_digit((string)$month) ? (int)$month : ($monthMap[strtolower($month)] ?? null);
                    if ($monthVal && $monthVal >= 1 && $monthVal <= 12) {
                        $whereConditions[] = "(" . $certDateField . " IS NOT NULL AND MONTH(" . $certDateField . ") = ?)";
                        $params[] = $monthVal;
                    }
                }

                if ($startDateFrom) {
                    $whereConditions[] = "(" . $certDateField . " IS NOT NULL AND " . $certDateField . " >= ?)";
                    $params[] = $startDateFrom;
                }

                if ($startDateTo) {
                    $whereConditions[] = "(" . $certDateField . " IS NOT NULL AND " . $certDateField . " <= ?)";
                    $params[] = $startDateTo;
                }
                
                // Number of internship filter
                if ($numberOfInternship && $numberOfInternship !== '') {
                    $whereConditions[] = "irf.number_of_internship = ?";
                    $params[] = $numberOfInternship;
                }
                
                // Search filter (by name or CMS ID)
                if ($search && $search !== '') {
                    $whereConditions[] = "(s.name LIKE ? OR s.cms_id LIKE ?)";
                    $searchTerm = '%' . $search . '%';
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                }
                
                $whereClause = "WHERE " . implode(" AND ", $whereConditions);
                
                $query = "
                    SELECT 
                        sc.*,
                        s.name as student_name,
                        s.cms_id,
                        irf.majors as department,
                        irf.program,
                        irf.organization_name,
                        irf.start_date
                    FROM student_certificates sc
                    JOIN students s ON sc.student_id = s.id
                    JOIN internship_registration_forms irf ON sc.registration_id = irf.id
                    $whereClause
                    ORDER BY sc.upload_date DESC
                ";
                
                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute($params);
                    $certificates = $stmt->fetchAll();
                } catch (PDOException $e) {
                    // Log the actual SQL error
                    error_log("Certificate Download PDO Error: " . $e->getMessage());
                    error_log("Query: " . $query);
                    error_log("Params: " . print_r($params, true));
                    throw new Exception("Database query failed: " . $e->getMessage());
                }
                
                if (empty($certificates)) {
                    // Create empty ZIP with error message as text file
                    $zip = new ZipArchive();
                    $tempFile = tempnam(sys_get_temp_dir(), 'certificates_');
                    if ($zip->open($tempFile, ZipArchive::CREATE) === TRUE) {
                        $zip->addFromString('error.txt', 'No certificates found matching the criteria');
                        $zip->close();
                        readfile($tempFile);
                        unlink($tempFile);
                    } else {
                        echo 'No certificates found';
                    }
                    exit;
                }
                
                $zip = new ZipArchive();
                $tempFile = tempnam(sys_get_temp_dir(), 'certificates_');
                
                if ($zip->open($tempFile, ZipArchive::CREATE) === TRUE) {
                    $addedFiles = 0;
                    $baseDir = realpath(__DIR__ . '/../../');
                    foreach ($certificates as $cert) {
                        // Build absolute file path
                        $filePath = $baseDir . DIRECTORY_SEPARATOR . $cert['file_path'];
                        if (file_exists($filePath)) {
                            $filename = $cert['student_name'] . "_" . $cert['cms_id'] . "_certificate." . pathinfo($cert['file_path'], PATHINFO_EXTENSION);
                            $zip->addFile($filePath, $filename);
                            $addedFiles++;
                        }
                    }
                    
                    if ($addedFiles === 0) {
                        $zip->close();
                        unlink($tempFile);
                        http_response_code(404);
                        echo json_encode(['success' => false, 'message' => 'No certificate files found']);
                        exit;
                    }
                    
                    $zip->close();
                    
                    readfile($tempFile);
                    unlink($tempFile);
                    exit;
                } else {
                    throw new Exception("Failed to create ZIP file");
                }
            }
            
        } elseif ($action === 'download_certificates_corporate') {
            $major = $_GET['major'] ?? ($_GET['department'] ?? '');
            $majorsParam = $_GET['majors'] ?? null;
            $program = $_GET['program'] ?? '';
            $semester = $_GET['semester'] ?? '';
            $year = $_GET['year'] ?? ($_GET['start_year'] ?? '');
            $month = $_GET['month'] ?? '';
            $startDateFrom = $_GET['start_date_from'] ?? ($_GET['date_from'] ?? '');
            $startDateTo = $_GET['start_date_to'] ?? ($_GET['date_to'] ?? '');
            $dateFieldParam = strtolower($_GET['date_field'] ?? 'upload_date');
            $certDateField = 'scc.upload_date';
            if ($dateFieldParam === 'start_date') {
                $certDateField = 'irfc.start_date';
            } elseif ($dateFieldParam === 'end_date') {
                $certDateField = 'irfc.end_date';
            }
            $individual = isset($_GET['individual']) && $_GET['individual'] === 'true';
            $certificateId = $_GET['certificate_id'] ?? null;

            if ($individual && $certificateId) {
                // Individual certificate download
            } else {
                $zipFilename = "corporate_certificates_" . ($major ? $major . "_" : "") . ($year ? $year . "_" : "") . date('Y-m-d') . ".zip";
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
            }

            if ($individual && $certificateId) {
                $query = "
                    SELECT 
                        scc.*,
                        s.name as student_name,
                        s.cms_id,
                        irfc.majors as department,
                        irfc.program,
                        irfc.organization_name
                    FROM student_certificates_corporate scc
                    JOIN students s ON scc.student_id = s.id
                    JOIN internship_registration_forms_corporate irfc ON scc.registration_id = irfc.id
                    WHERE scc.id = ? AND scc.status = 'approved'
                ";
                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$certificateId]);
                    $certificate = $stmt->fetch();
                } catch (PDOException $e) {
                    error_log("Corporate Individual Certificate Download PDO Error: " . $e->getMessage());
                    throw new Exception("Database query failed: " . $e->getMessage());
                }

                if ($certificate) {
                    $baseDir = realpath(__DIR__ . '/../../');
                    $filePath = $baseDir . DIRECTORY_SEPARATOR . $certificate['file_path'];

                    if (file_exists($filePath)) {
                        $filename = $certificate['student_name'] . "_" . $certificate['cms_id'] . "_corporate_certificate." . pathinfo($certificate['file_path'], PATHINFO_EXTENSION);
                        header('Content-Type: application/octet-stream');
                        header('Content-Disposition: attachment; filename="' . $filename . '"');
                        readfile($filePath);
                        exit;
                    } else {
                        throw new Exception("Certificate file not found at: " . $filePath);
                    }
                } else {
                    throw new Exception("Certificate record not found");
                }
            } else {
                $whereConditions = ["scc.status = 'approved'"];
                $params = [];

                if ($majorsParam) {
                    $majorsList = is_array($majorsParam) ? $majorsParam : array_filter(array_map('trim', explode(',', (string)$majorsParam)));
                    $majorsList = array_values(array_filter($majorsList, function ($v) { return $v !== ''; }));
                    if (!empty($majorsList)) {
                        $placeholders = implode(',', array_fill(0, count($majorsList), '?'));
                        $whereConditions[] = "irfc.majors IN (" . $placeholders . ")";
                        $params = array_merge($params, $majorsList);
                    }
                } elseif ($major) {
                    $whereConditions[] = "irfc.majors = ?";
                    $params[] = $major;
                }

                if ($program) {
                    $whereConditions[] = "irfc.program = ?";
                    $params[] = $program;
                }

                if ($semester) {
                    $whereConditions[] = "irfc.semester = ?";
                    $params[] = $semester;
                }

                if ($year) {
                    $whereConditions[] = "(" . $certDateField . " IS NOT NULL AND YEAR(" . $certDateField . ") = ?)";
                    $params[] = $year;
                }

                if ($month) {
                    $monthMap = [
                        'january' => 1,'february' => 2,'march' => 3,'april' => 4,'may' => 5,'june' => 6,
                        'july' => 7,'august' => 8,'september' => 9,'october' => 10,'november' => 11,'december' => 12
                    ];
                    $monthVal = ctype_digit((string)$month) ? (int)$month : ($monthMap[strtolower($month)] ?? null);
                    if ($monthVal && $monthVal >= 1 && $monthVal <= 12) {
                        $whereConditions[] = "(" . $certDateField . " IS NOT NULL AND MONTH(" . $certDateField . ") = ?)";
                        $params[] = $monthVal;
                    }
                }

                if ($startDateFrom) {
                    $whereConditions[] = "(" . $certDateField . " IS NOT NULL AND " . $certDateField . " >= ?)";
                    $params[] = $startDateFrom;
                }

                if ($startDateTo) {
                    $whereConditions[] = "(" . $certDateField . " IS NOT NULL AND " . $certDateField . " <= ?)";
                    $params[] = $startDateTo;
                }

                $whereClause = "WHERE " . implode(" AND ", $whereConditions);

                $query = "
                    SELECT 
                        scc.*,
                        s.name as student_name,
                        s.cms_id,
                        irfc.majors as department,
                        irfc.program,
                        irfc.organization_name
                    FROM student_certificates_corporate scc
                    JOIN students s ON scc.student_id = s.id
                    JOIN internship_registration_forms_corporate irfc ON scc.registration_id = irfc.id
                    $whereClause
                    ORDER BY scc.upload_date DESC
                ";

                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute($params);
                    $certificates = $stmt->fetchAll();
                } catch (PDOException $e) {
                    error_log("Corporate Certificate Download PDO Error: " . $e->getMessage());
                    error_log("Query: " . $query);
                    error_log("Params: " . print_r($params, true));
                    throw new Exception("Database query failed: " . $e->getMessage());
                }

                if (empty($certificates)) {
                    $zip = new ZipArchive();
                    $tempFile = tempnam(sys_get_temp_dir(), 'corporate_certs_');
                    if ($zip->open($tempFile, ZipArchive::CREATE) === TRUE) {
                        $zip->addFromString('error.txt', 'No corporate certificates found matching the criteria');
                        $zip->close();
                        readfile($tempFile);
                        unlink($tempFile);
                    } else {
                        echo 'No certificates found';
                    }
                    exit;
                }

                $zip = new ZipArchive();
                $tempFile = tempnam(sys_get_temp_dir(), 'corporate_certs_');

                if ($zip->open($tempFile, ZipArchive::CREATE) === TRUE) {
                    $addedFiles = 0;
                    $baseDir = realpath(__DIR__ . '/../../');
                    foreach ($certificates as $cert) {
                        $filePath = $baseDir . DIRECTORY_SEPARATOR . $cert['file_path'];
                        if (file_exists($filePath)) {
                            $filename = $cert['student_name'] . "_" . $cert['cms_id'] . "_corporate_certificate." . pathinfo($cert['file_path'], PATHINFO_EXTENSION);
                            $zip->addFile($filePath, $filename);
                            $addedFiles++;
                        }
                    }

                    if ($addedFiles === 0) {
                        $zip->close();
                        unlink($tempFile);
                        http_response_code(404);
                        echo json_encode(['success' => false, 'message' => 'No certificate files found']);
                        exit;
                    }

                    $zip->close();

                    readfile($tempFile);
                    unlink($tempFile);
                    exit;
                } else {
                    throw new Exception("Failed to create ZIP file");
                }
            }
        }
        
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    // Check if headers were already sent
    if (!headers_sent()) {
        // Check if we were in download mode
        if (isset($_GET['action']) && in_array($_GET['action'], ['download_feedback', 'download_certificates', 'download_certificates_corporate'])) {
            // Output as CSV or ZIP error
            if ($_GET['action'] === 'download_feedback') {
                header('Content-Type: text/csv');
                echo "Error," . $e->getMessage() . "\n";
            } else {
                // For certificates, create error ZIP
                header('Content-Type: application/zip');
                $zip = new ZipArchive();
                $tempFile = tempnam(sys_get_temp_dir(), 'error_');
                if ($zip->open($tempFile, ZipArchive::CREATE) === TRUE) {
                    $zip->addFromString('error.txt', 'Error: ' . $e->getMessage());
                    $zip->close();
                    readfile($tempFile);
                    unlink($tempFile);
                }
            }
        } else {
            // JSON response for API calls
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    } else {
        // Headers already sent, just log the error
        error_log('Download Service Error: ' . $e->getMessage());
    }
}
?>

