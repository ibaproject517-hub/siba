<?php
require_once __DIR__ . '/../../database/config.php';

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
    try { $db->exec("ALTER TABLE completed_internships ADD COLUMN number_of_internship INT NULL"); } catch (Exception $e) {}
	
	// Decode token to get user ID
	$tokenData = base64_decode($token);
	$tokenParts = explode('|', $tokenData);
	
	if (count($tokenParts) < 2) {
		send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
	}
	
	$userId = $tokenParts[0];
	$userEmail = $tokenParts[1];
	
	// Get user data
	$stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
	$stmt->execute([$userId, $userEmail]);
	$user = $stmt->fetch();
	
	if (!$user) {
		send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
	}
	
	if ($_SERVER['REQUEST_METHOD'] === 'GET') {
		// Get completed internships for student (existing table)
		$stmt = $db->prepare("
            SELECT ci.*, i.title as internship_title, c.company_name, c.email as company_email
            FROM completed_internships ci
            JOIN internships i ON ci.internship_id = i.id
            JOIN companies c ON ci.company_id = c.id
            WHERE ci.student_id = ?
            ORDER BY ci.completion_date DESC
        ");
		$stmt->execute([$user['id']]);
		$completedInternships = $stmt->fetchAll();

		// Also infer completions from approved certificates on registration forms
        $stmt2 = $db->prepare("
            SELECT 
                irf.organization_name AS company_name,
                irf.start_date,
                irf.end_date,
                irf.number_of_internship,
                sc.reviewed_at AS completion_date,
                irf.contact_person_name AS supervisor_name
            FROM internship_registration_forms irf
            JOIN student_certificates sc ON sc.registration_id = irf.id
            WHERE irf.student_id = ? AND sc.status = 'approved'
            ORDER BY sc.reviewed_at DESC, irf.end_date DESC
        ");
		$stmt2->execute([$user['id']]);
		$approvedCerts = $stmt2->fetchAll();

		$mappedFromCerts = array_map(function($row) {
			return [
				'id' => null,
				'student_id' => null,
				'internship_id' => null,
				'company_id' => null,
				'start_date' => $row['start_date'] ?? null,
				'end_date' => $row['end_date'] ?? null,
				'final_grade' => null,
				'supervisor_name' => $row['supervisor_name'] ?? null,
				'supervisor_email' => null,
				'supervisor_phone' => null,
				'completion_certificate' => null,
				'final_report' => null,
				'status' => 'completed',
				'completion_date' => $row['completion_date'] ?? null,
				'created_at' => $row['completion_date'] ?? null,
				'updated_at' => $row['completion_date'] ?? null,
				'internship_title' => 'Internship at ' . ($row['company_name'] ?? 'Company'),
				'company_name' => $row['company_name'] ?? 'Company',
				'company_email' => null,
				'source' => 'certificate',
                'number_of_internship' => $row['number_of_internship'] ?? null,
			];
		}, $approvedCerts ?: []);

		// Merge lists while avoiding duplicates by company + dates
		$merged = $completedInternships ?: [];
		foreach ($mappedFromCerts as $certItem) {
			$exists = false;
			foreach ($merged as $existing) {
				if ((($existing['company_name'] ?? '') === ($certItem['company_name'] ?? '')) &&
					(($existing['start_date'] ?? '') === ($certItem['start_date'] ?? '')) &&
					(($existing['end_date'] ?? '') === ($certItem['end_date'] ?? ''))) {
					$exists = true; break;
				}
			}
			if (!$exists) { $merged[] = $certItem; }
		}

		send_json_response([
			'success' => true,
			'data' => [
				'completed_internships' => $merged,
				'total' => count($merged)
			]
		]);
		
	} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
		// Mark internship as completed
		$input = json_decode(file_get_contents('php://input'), true);
		
		if (!$input) {
			send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
		}
		
		$required_fields = ['internship_id', 'start_date', 'end_date'];
		$missing_fields = validate_required_fields($required_fields, $input);
		
		if (!empty($missing_fields)) {
			send_json_response([
				'success' => false, 
				'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
			], 400);
		}
		
		$internship_id = (int)$input['internship_id'];
		$start_date = sanitize_input($input['start_date']);
		$end_date = sanitize_input($input['end_date']);
		$final_grade = isset($input['final_grade']) ? sanitize_input($input['final_grade']) : null;
		$supervisor_name = isset($input['supervisor_name']) ? sanitize_input($input['supervisor_name']) : null;
		$supervisor_email = isset($input['supervisor_email']) ? sanitize_input($input['supervisor_email']) : null;
		$supervisor_phone = isset($input['supervisor_phone']) ? sanitize_input($input['supervisor_phone']) : null;
		$final_report = isset($input['final_report']) ? sanitize_input($input['final_report']) : null;
		
		// Get company_id from internship
		$stmt = $db->prepare("SELECT company_id FROM internships WHERE id = ?");
		$stmt->execute([$internship_id]);
		$internship = $stmt->fetch();
		
		if (!$internship) {
			send_json_response(['success' => false, 'message' => 'Internship not found'], 404);
		}
		
		// Check if already completed
		$stmt = $db->prepare("SELECT * FROM completed_internships WHERE student_id = ? AND internship_id = ?");
		$stmt->execute([$user['id'], $internship_id]);
		$existing = $stmt->fetch();
		
		if ($existing) {
			send_json_response(['success' => false, 'message' => 'Internship already marked as completed'], 400);
		}
		
		// Insert completed internship
		$stmt = $db->prepare("
            INSERT INTO completed_internships (
                student_id, internship_id, company_id, start_date, end_date, 
                final_grade, supervisor_name, supervisor_email, supervisor_phone, 
                final_report, status, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW(), NOW())
        ");
		$stmt->execute([
			$user['id'], $internship_id, $internship['company_id'], $start_date, $end_date,
			$final_grade, $supervisor_name, $supervisor_email, $supervisor_phone, $final_report
		]);
		
		send_json_response([
			'success' => true,
			'message' => 'Internship marked as completed successfully'
		]);
	}
	
} catch (Exception $e) {
	send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
