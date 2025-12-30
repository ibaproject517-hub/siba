<?php
require_once __DIR__ . '/../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    send_json_response(['success' => false, 'message' => 'Invalid internship id'], 400);
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Allow details view for any existing internship record.
    // Visibility (active/expired) is controlled at listing level.
    $stmt = $db->prepare("
        SELECT i.*, a.name AS posted_by_admin
        FROM internships i
        LEFT JOIN admin a ON i.posted_by_admin_id = a.id
        WHERE i.id = ?
    ");
    $stmt->execute([$id]);
    $r = $stmt->fetch();

    if (!$r) {
        send_json_response(['success' => false, 'message' => 'Internship not found'], 404);
    }

    $internship = [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'description' => $r['description'],
        'requirements' => $r['requirements'],
        'location' => $r['location'],
        'type' => $r['type'],
        'duration' => $r['duration'],
        'stipend' => $r['stipend'],
        'status' => $r['status'],
        'created_at' => $r['created_at'],
        'company_name' => $r['company_name'],
        'department' => $r['department'],
        'term' => $r['term'],
        'industry' => $r['industry'],
        'posted_by_admin' => $r['posted_by_admin'],
        'start_date' => $r['start_date'],
        'end_date' => $r['end_date'],
        'application_deadline' => $r['application_deadline'],
        'application_url' => $r['application_url'],
        'max_applications' => $r['max_applications'],
        'current_applications' => $r['current_applications']
    ];

    send_json_response(['success' => true, 'data' => ['internship' => $internship]]);

} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>


