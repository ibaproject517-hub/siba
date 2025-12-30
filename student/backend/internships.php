<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get query parameters
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $status = isset($_GET['status']) ? $_GET['status'] : 'active';
    
    // Build query
    $query = "
        SELECT i.*, 
               a.name as posted_by_admin,
               CASE 
                   WHEN i.current_applications >= i.max_applications THEN 'full'
                   WHEN i.application_deadline < CURDATE() THEN 'expired'
                   WHEN i.start_date <= CURDATE() AND i.end_date >= CURDATE() THEN 'ongoing'
                   WHEN i.start_date > CURDATE() THEN 'upcoming'
                   ELSE 'active'
               END as application_status
        FROM internships i
        LEFT JOIN admin a ON i.posted_by_admin_id = a.id
        WHERE 1=1
    ";
    
    $params = [];
    
    // Add status filter
    if ($status === 'active') {
        $query .= " AND i.status = 'active' AND i.application_deadline >= CURDATE()";
    } elseif ($status !== 'all') {
        $query .= " AND i.status = ?";
        $params[] = $status;
    }
    
    if (!empty($search)) {
        $query .= " AND (i.title LIKE ? OR i.company_name LIKE ? OR i.location LIKE ? OR i.description LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    $query .= " ORDER BY i.created_at DESC";
    
    // Add limit (can't be parameterized in MySQL)
    if ($limit > 0) {
        $safeLimit = max(1, min(100, (int)$limit));
        $query .= " LIMIT $safeLimit";
    }
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $internships = $stmt->fetchAll();
    
    // Format dates for better display
    foreach ($internships as &$internship) {
        $internship['start_date_formatted'] = date('M j, Y', strtotime($internship['start_date']));
        $internship['end_date_formatted'] = date('M j, Y', strtotime($internship['end_date']));
        $internship['application_deadline_formatted'] = date('M j, Y', strtotime($internship['application_deadline']));
        $internship['created_at_formatted'] = date('M j, Y', strtotime($internship['created_at']));
        
        // Calculate days remaining
        $deadline = new DateTime($internship['application_deadline']);
        $now = new DateTime();
        $daysRemaining = $now->diff($deadline)->days;
        $internship['days_remaining'] = $daysRemaining;
        $internship['is_expired'] = $deadline < $now;
        
        // Format stipend
        if ($internship['stipend']) {
            $internship['stipend_formatted'] = 'PKR ' . number_format($internship['stipend']);
        } else {
            $internship['stipend_formatted'] = 'Not specified';
        }
    }
    
    send_json_response([
        'success' => true,
        'data' => [
            'internships' => $internships,
            'total' => count($internships)
        ]
    ]);
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
