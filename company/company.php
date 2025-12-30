<?php
require_once '../database/config.php';

$featuredDepartments = [
    'Computer Science' => ['computer science', 'cs', 'bs computer science', 'software engineering'],
    'BBA' => ['bba', 'business administration'],
    'CSE' => ['computer systems engineering', 'computer system engineering', 'cse'],
    'Electrical Engineering' => ['electrical engineering', 'ee']
];

$topStudentsByDepartment = [];

try {
    $database = new Database();
    $db = $database->getConnection();
    $candidatePool = fetchCandidatePool($db);
    $topStudentsByDepartment = selectTopStudentsByDepartment($candidatePool, $featuredDepartments);
} catch (Exception $e) {
    error_log('Company landing page top students error: ' . $e->getMessage());
    foreach ($featuredDepartments as $department => $_) {
        $topStudentsByDepartment[$department] = null;
    }
}

function fetchCandidatePool(PDO $db): array {
    $sql = "
        SELECT
            s.id,
            COALESCE(sr.full_name, s.name) AS full_name,
            COALESCE(s.degree_program, '') AS degree_program,
            COALESCE(s.major, '') AS major,
            COALESCE(sr.specialization, '') AS specialization,
            sr.cgpa_value,
            s.cgpa AS student_cgpa,
            sr.scholastics,
            sr.skills,
            sr.photo_path
        FROM students s
        INNER JOIN student_resumes sr ON sr.student_id = s.id
        ORDER BY s.id DESC
        LIMIT 500
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function selectTopStudentsByDepartment(array $candidates, array $departments): array {
    $results = [];
    foreach ($candidates as $candidate) {
        $cgpa = normalizeCgpaValue($candidate);
        $score = $cgpa !== null ? $cgpa : -1;

        foreach ($departments as $label => $keywords) {
            if (!matchesDepartment($candidate, $keywords)) {
                continue;
            }

            if (
                !isset($results[$label]) ||
                $score > ($results[$label]['cgpa_score'] ?? -1)
            ) {
                $results[$label] = array_merge($candidate, [
                    'cgpa_normalized' => $cgpa,
                    'cgpa_display' => $cgpa !== null ? number_format($cgpa, 2) : 'CGPA not shared',
                    'cgpa_score' => $score,
                    'skills_list' => formatSkillList($candidate['skills'])
                ]);
            }
        }
    }

    return $results;
}

function matchesDepartment(array $student, array $keywords): bool {
    $haystack = strtolower(
        ($student['degree_program'] ?? '') . ' ' .
        ($student['major'] ?? '') . ' ' .
        ($student['specialization'] ?? '')
    );
    foreach ($keywords as $keyword) {
        $needle = strtolower($keyword);
        if ($needle === '') {
            continue;
        }
        if (strpos($haystack, $needle) !== false) {
            return true;
        }
    }
    return false;
}

function formatSkillList($raw): array {
    if (empty($raw)) {
        return [];
    }

    $items = [];
    if (is_array($raw)) {
        $items = $raw;
    } elseif (is_string($raw)) {
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $items = $decoded;
        } else {
            $items = preg_split('/[,•\n]/', $raw);
        }
    }

    return array_values(array_filter(array_map(function ($value) {
        if (is_array($value)) {
            $value = implode(' ', $value);
        }
        return trim((string)$value);
    }, $items)));
}

function buildStudentPhotoUrl(?string $path, string $name): string {
    if (!empty($path)) {
        $trimmed = trim($path);
        if (preg_match('/^https?:\/\//i', $trimmed)) {
            return $trimmed;
        }
        $startsWithSlash = function_exists('str_starts_with')
            ? str_starts_with($trimmed, '/')
            : substr($trimmed, 0, 1) === '/';
        if ($startsWithSlash) {
            return $trimmed;
        }
        return '../' . ltrim($trimmed, '/');
    }

    $encodedName = urlencode($name ?: 'Student');
    return "https://ui-avatars.com/api/?background=0D8ABC&color=fff&name={$encodedName}";
}

function normalizeCgpaValue(array $student): ?float {
    $sources = [
        $student['cgpa_value'] ?? null,
        $student['student_cgpa'] ?? null
    ];

    foreach ($sources as $value) {
        if ($value !== null && $value !== '') {
            $numeric = filter_var($value, FILTER_VALIDATE_FLOAT);
            if ($numeric !== false && $numeric >= 0 && $numeric <= 4) {
                return (float)$numeric;
            }
        }
    }

    if (!empty($student['scholastics'])) {
        $extracted = extractCgpaFromScholastics($student['scholastics']);
        if ($extracted !== null) {
            return $extracted;
        }
    }

    return null;
}

function extractCgpaFromScholastics($raw): ?float {
    if (!$raw) {
        return null;
    }

    $data = is_string($raw) ? json_decode($raw, true) : $raw;
    if (json_last_error() !== JSON_ERROR_NONE) {
        $data = $raw;
    }

    if (is_array($data)) {
        $items = $data;
        if (isset($data['items']) && is_array($data['items'])) {
            $items = $data['items'];
        }

        for ($i = count($items) - 1; $i >= 0; $i--) {
            $entry = $items[$i];
            if (!is_array($entry)) {
                continue;
            }

            foreach (['cgpa', 'CGPA', 'gpa', 'GPA'] as $key) {
                if (isset($entry[$key])) {
                    $value = parseFloatStrict($entry[$key]);
                    if ($value !== null) {
                        return $value;
                    }
                }
            }

            if (!empty($entry['grade'])) {
                $value = parseCgpaFromGrade($entry['grade']);
                if ($value !== null) {
                    return $value;
                }
            }
        }
    } elseif (is_string($data)) {
        $value = parseCgpaFromGrade($data);
        if ($value !== null) {
            return $value;
        }
    }

    return null;
}

function parseCgpaFromGrade($grade): ?float {
    $gradeStr = trim((string)$grade);
    if ($gradeStr === '') {
        return null;
    }

    if (preg_match('/(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)/i', $gradeStr, $matches)) {
        $value = (float)$matches[1];
        $denominator = (float)$matches[2];
        if ($denominator > 0 && $value >= 0 && $value <= 4 && ($denominator <= 4.2 || $denominator >= 3.5)) {
            return $value;
        }
    }

    if (preg_match_all('/\d+(?:\.\d+)?/', $gradeStr, $matches)) {
        $numbers = array_reverse($matches[0]);
        foreach ($numbers as $number) {
            $value = (float)$number;
            if ($value >= 0 && $value <= 4) {
                return $value;
            }
        }
    }

    return null;
}

function parseFloatStrict($value): ?float {
    if ($value === null || $value === '') {
        return null;
    }
    $numeric = filter_var($value, FILTER_VALIDATE_FLOAT);
    if ($numeric === false) {
        return null;
    }
    if ($numeric < 0 || $numeric > 4) {
        return null;
    }
    return (float)$numeric;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company - SIBA</title>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="../home.css">
    <style>
        :root {
            --brand-navy: #011c38;
            --brand-sky: #0aa5d8;
            --brand-sky-dark: #066c9b;
            --brand-gold: #fcca46;
            --brand-cloud: #f4f7fb;
        }
        body {
            background: var(--brand-cloud);
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #0f172a;
        }
        .company-hero {
            min-height: 70vh;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: #fff;
            display: flex;
            align-items: center;
            padding: 80px 0;
        }
        .hero-content h1 {
            font-size: 3.2rem;
            font-weight: 800;
            letter-spacing: -1px;
        }
        .hero-content p {
            font-size: 1.15rem;
            max-width: 520px;
            opacity: 0.9;
        }
        .hero-actions .btn {
            border-radius: 12px;
            padding: 14px 28px;
            font-weight: 600;
            margin-right: 15px;
        }
        .hero-actions .btn-primary {
            background: linear-gradient(135deg, var(--brand-gold), var(--brand-sky));
            border: none;
            color: #0f172a;
        }
        .hero-actions .btn-outline-light {
            border-width: 2px;
            border-color: rgba(255,255,255,0.8);
            color: #fff;
        }
        .hero-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        .stat-card {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
        }
        .stat-card h3 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--brand-gold);
        }
        .section-title {
            text-align: center;
            margin: 60px 0 30px;
        }
        .section-title span {
            display: inline-block;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 3px;
            color: var(--brand-gold);
            font-weight: 700;
            background: rgba(1,28,56,0.07);
            padding: 6px 14px;
            border-radius: 999px;
        }
        .section-title h2 {
            font-size: 2.4rem;
            font-weight: 800;
            margin-top: 10px;
        }
        .talent-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }
        .talent-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(1,17,34,0.08);
            padding: 20px;
            border: 1px solid rgba(1,28,56,0.08);
        }
        .talent-card img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 12px;
        }
        .talent-card h5 {
            margin: 0;
            font-weight: 700;
        }
        .talent-card p {
            color: #64748b;
        }
        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }
        .benefit-card {
            border-radius: 16px;
            padding: 24px;
            background: #fff;
            border: 1px solid rgba(15,23,42,0.08);
            box-shadow: 0 10px 30px rgba(30,41,59,0.08);
        }
        .benefit-card i {
            font-size: 28px;
            color: var(--brand-sky);
            margin-bottom: 12px;
        }
        .step-card {
            background: var(--brand-navy);
            color: #fff;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .cta-section {
            background: var(--brand-navy);
            color: #fff;
            border-radius: 24px;
            padding: 40px;
            margin: 60px 0;
            box-shadow: 0 25px 60px rgba(1,28,56,0.35);
        }
    </style>
</head>
<body>

    <header>
        <nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: #011c38">
            <div class="container-fluid">
                <a class="navbar-brand" href="../index.php"><i class="fas fa-building"></i> SIBA</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                    aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse me-auto" id="navbarSupportedContent">
                    <ul class="navbar-nav d-flex w-100 justify-content-center mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link" href="../index.php">
                                <i class="fas fa-home me-1"></i> Home
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../student/student.php">
                                <i class="fas fa-user-graduate me-1"></i> Student
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="company.php">
                                <i class="fas fa-building me-1"></i> Company
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../contactus/contactus.php">
                                <i class="fas fa-envelope me-1"></i> Contact Us
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../student/faqs.php">
                                <i class="fas fa-question-circle me-1"></i> FAQs
                            </a>
                        </li>
                    </ul>
                    <div class="d-flex gap-2 justify-content-center align-items-center">
                        <div class="dropdown">
                            <button class="btn btn-outline-light dropdown-toggle px-3 py-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><h6 class="dropdown-header">Choose Login Type</h6></li>
                                <li><a class="dropdown-item" href="../student/login.php"><i class="fas fa-user-graduate me-2"></i>Student Login</a></li>
                                <li><a class="dropdown-item" href="login.php"><i class="fas fa-building me-2"></i>Company Login</a></li>
                                <li><hr class="dropdown-divider"></li>
                            </ul>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-light dropdown-toggle px-3 py-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user-plus me-1"></i> Register
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><h6 class="dropdown-header">Join as</h6></li>
                                <li><a class="dropdown-item" href="../student/signup.php"><i class="fas fa-user-graduate me-2"></i>Student</a></li>
                                <li><a class="dropdown-item" href="signup.php"><i class="fas fa-building me-2"></i>Company</a></li>
                                <li><hr class="dropdown-divider"></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <section class="company-hero">
      <div class="container">
        <div class="row align-items-center">
          <div class="col-lg-7 hero-content">
            <span class="badge bg-light text-dark mb-3 px-3 py-2 rounded-pill">For Employers</span>
            <h1>Find your next standout intern from SIBA.</h1>
            <p>Access a curated pipeline of vetted students across Business, Engineering, Computer Science, and Social Sciences—ready to contribute from day one.</p>
            <div class="hero-actions">
              <a href="login.php" class="btn btn-primary"><i class="fas fa-building me-2"></i>Go to Dashboard</a>
              <a href="signup.php" class="btn btn-outline-light">Create Company Account</a>
            </div>
            <div class="hero-stats">
              <div class="stat-card">
                <h3>1,200+</h3>
                <p>Active Students</p>
              </div>
              <div class="stat-card">
                <h3>450+</h3>
                <p>Internships Posted</p>
              </div>
              <div class="stat-card">
                <h3>96%</h3>
                <p>Offer Acceptance</p>
              </div>
            </div>
          </div>
          <div class="col-lg-5">
            <img src="https://images.unsplash.com/photo-1529333166437-7750a6dd5a70?q=80&w=2070&auto=format&fit=crop" class="img-fluid rounded-4 shadow" alt="Recruiting team">
          </div>
        </div>
      </div>
    </section>

    <section class="container py-5">
      <div class="section-title">
        <span>Talent Network</span>
        <h2>Meet students who are ready for impact</h2>
        <p class="text-muted">Top CGPA profiles across Computer Science, BBA, CSE, and Electrical Engineering are refreshed live from the student resume database.</p>
      </div>
      <div class="talent-grid mb-4">
        <?php foreach ($featuredDepartments as $departmentLabel => $keywords):
            $student = $topStudentsByDepartment[$departmentLabel] ?? null;
            ?>
            <div class="talent-card">
              <?php if ($student): 
                  $studentName = $student['full_name'] ?? 'Student';
                  $photoUrl = htmlspecialchars(buildStudentPhotoUrl($student['photo_path'] ?? '', $studentName));
                  $degreeProgram = !empty($student['degree_program']) ? $student['degree_program'] : $departmentLabel;
                  $skillsList = $student['skills_list'] ?? [];
                  $skillsPreview = $skillsList ? implode(', ', array_slice($skillsList, 0, 3)) : 'Skills not added yet';
              ?>
                  <img src="<?php echo $photoUrl; ?>" alt="<?php echo htmlspecialchars($studentName); ?>">
                  <h5><?php echo htmlspecialchars($studentName); ?></h5>
                  <p class="mb-1"><?php echo htmlspecialchars($degreeProgram); ?></p>
                  <span class="badge bg-light text-dark mb-2">CGPA <?php echo htmlspecialchars($student['cgpa_display']); ?></span>
                  <p class="small mb-1"><strong>Skills:</strong> <?php echo htmlspecialchars($skillsPreview); ?></p>
                  <small class="text-muted text-uppercase">Dept: <?php echo htmlspecialchars($departmentLabel); ?></small>
              <?php else: ?>
                  <div class="d-flex flex-column justify-content-center align-items-start" style="min-height: 190px;">
                    <span class="badge bg-warning text-dark mb-2"><?php echo htmlspecialchars($departmentLabel); ?></span>
                    <p class="mb-1 fw-semibold">No resumes highlighted yet</p>
                    <p class="small text-muted mb-0">Once students from this department submit resumes with CGPA data, the top profile will appear here automatically.</p>
                  </div>
              <?php endif; ?>
            </div>
        <?php endforeach; ?>
      </div>
      <div class="text-center">
        <a href="login.php" class="btn btn-primary px-4">Browse full student directory</a>
      </div>
    </section>

    <section class="container py-5">
      <div class="section-title">
        <span>Why companies choose us</span>
        <h2>A single dashboard to attract, evaluate, and hire interns</h2>
      </div>
      <div class="benefits-grid mb-5">
        <div class="benefit-card">
          <i class="fas fa-filter"></i>
          <h5>Smart Matching</h5>
          <p>Filter students by degree program, skills, CGPA, city, and availability. Save searches and reach candidates instantly.</p>
        </div>
        <div class="benefit-card">
          <i class="fas fa-clipboard-check"></i>
          <h5>Verified Profiles</h5>
          <p>Every resume is sourced directly from Sukkur IBA’s academic records and certified internship submissions.</p>
        </div>
        <div class="benefit-card">
          <i class="fas fa-handshake"></i>
          <h5>Engage Seamlessly</h5>
          <p>Post internship roles, track applications, and message shortlisted students—all from your dashboard.</p>
        </div>
        <div class="benefit-card">
          <i class="fas fa-bolt"></i>
          <h5>Faster Hiring</h5>
          <p>Average time from posting to filled internship is under 10 days thanks to our ready-to-interview talent bench.</p>
        </div>
      </div>

      <div class="section-title">
        <span>How it works</span>
        <h2>Launch your internship hiring in three steps</h2>
      </div>
      <div class="row g-4">
        <div class="col-md-4">
          <div class="step-card">
            <h4>1. Create your company space</h4>
            <p>Register or log in to manage internships, review resumes, and collaborate with your team.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="step-card">
            <h4>2. Browse curated talent</h4>
            <p>Use advanced filters to shortlist students. View resumes, skills, availability, and portfolio links.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="step-card">
            <h4>3. Post & engage</h4>
            <p>Publish openings, schedule interviews, and hire seamlessly—our team supports every step.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="container cta-section">
      <div class="row align-items-center">
        <div class="col-md-8">
          <h2 class="mb-3">Ready to meet your next intern?</h2>
          <p class="mb-0">Thousands of motivated students are waiting to contribute to your product, marketing, engineering, and research teams.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
          <a href="login.php" class="btn btn-primary me-2">Launch Dashboard</a>
          <a href="signup.php" class="btn btn-outline-light">Create Account</a>
        </div>
      </div>
    </section>

    <div class="container-fluid w-100 p-0 m-0" style="margin: 0 !important; padding: 0 !important;">

    <footer class="text-center text-lg-start text-white" style="background-color: #1c2331; width: 100%; margin: 0; padding: 0;">
      <section class="d-flex justify-content-between p-4" style="background-color: #6351ce; width: 100%; margin: 0; padding-left: 15px; padding-right: 15px;">
        <div class="me-5">
          <span>Get connected with us on social networks:</span>
        </div>
        <div>
          <a href="https://www.facebook.com/cdcsibau/" class="text-white me-4">
            <i class="fab fa-facebook-f"></i>
          </a>
          <a href="https://x.com/Sukkur_IBA?ref_src=twsrc%5Egoogle%7Ctwcamp%5Eserp%7Ctwgr%5Eauthor" class="text-white me-4">
            <i class="fab fa-twitter"></i>
          </a>
          <a href="https://pk.linkedin.com/school/sukkur-iba-university/" class="text-white me-4">
            <i class="fab fa-linkedin"></i>
          </a>
        </div>
      </section>

      <section class="" style="width: 100%; margin: 0; padding: 0;">
        <div class="container-fluid text-center text-md-start mt-5" style="padding-left: 15px; padding-right: 15px;">
          <div class="row mt-3">
            <div class="col-md-3 col-lg-4 col-xl-3 mx-auto mb-4">
              <h6 class="text-uppercase fw-bold">SIBA</h6>
              <hr class="mb-4 mt-0 d-inline-block mx-auto"
                style="width: 60px; background-color: #7c4dff; height: 2px" />
              <p>
                Connecting talented students with amazing internship opportunities at top companies.
              </p>
            </div>
            <div class="col-md-2 col-lg-2 col-xl-2 mx-auto mb-4">
              <h6 class="text-uppercase fw-bold">Quick Links</h6>
              <hr class="mb-4 mt-0 d-inline-block mx-auto"
                style="width: 60px; background-color: #7c4dff; height: 2px" />
                <p>
                <a href="index.php" class="text-white">Home</a>
              </p>
              <p>
                <a href="login.php" class="text-white">Login</a>
              </p>
              <p>
                <a href="signup.php" class="text-white">Signup</a>
              </p>
            </div>
            <div class="col-md-4 col-lg-3 col-xl-3 mx-auto mb-md-0 mb-4">
              <h6 class="text-uppercase fw-bold">Contact</h6>
              <hr class="mb-4 mt-0 d-inline-block mx-auto"
                style="width: 60px; background-color: #7c4dff; height: 2px" />
              <p><i class="fas fa-home mr-3"></i> CDC Office, Room No. 113, Sukkur IBA University, Sukkur, Sindh, Pakistan</p>
              <p><i class="fas fa-envelope mr-3"></i>sao@iba-suk.edu.pk</p>
              <p><i class="fas fa-phone mr-3"></i>(071) 5644000</p>
            </div>
          </div>
        </div>
      </section>

      <div class="text-center p-3" style="background-color: rgba(0, 0, 0, 0.2)">
        © 2025 Sukkur IBA University. All rights reserved.
      </div>
    </footer>

  </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
      const token = localStorage.getItem('token');
      const userData = JSON.parse(localStorage.getItem('userData') || '{}');
      if (token && userData.userType === 'company') {
        window.location.href = 'company-dashboard.php';
      }
    });
  </script>
</body>
</html>

