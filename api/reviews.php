<?php
require_once __DIR__ . '/../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    http_response_code(405);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $safeLimit = max(1, min(200, $limit));

    // Public, approved reviews across internships
    $sql = "
        SELECT 
            r.id,
            r.rating,
            r.review_text,
            r.created_at,
            s.name AS student_name,
            COALESCE(r.student_role, 'Intern') AS student_role,
            i.title AS internship_title,
            c.company_name
        FROM reviews r
        LEFT JOIN students s ON r.student_id = s.id
        LEFT JOIN internships i ON r.internship_id = i.id
        LEFT JOIN companies c ON i.company_id = c.id
        WHERE r.is_approved = 1
        ORDER BY r.created_at DESC
        LIMIT $safeLimit
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => [
            'reviews' => array_map(function($r){
                return [
                    'id' => $r['id'],
                    'rating' => (int)$r['rating'],
                    'review_text' => $r['review_text'],
                    'created_at' => $r['created_at'],
                    'student_name' => $r['student_name'],
                    'student_role' => $r['student_role'],
                    'internship_title' => $r['internship_title'],
                    'company_name' => $r['company_name']
                ];
            }, $rows),
            'total' => count($rows)
        ]
    ]);
    http_response_code(200);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>


