<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FAQs - SIBA</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="../home.css">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
    crossorigin="anonymous"></script>

  <style>
    .faqs-hero {
      background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
      padding: 80px 20px;
      text-align: center;
      color: white;
    }

    .faqs-hero h1 {
      font-size: 3rem;
      font-weight: 800;
      margin-bottom: 1rem;
      text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    .faqs-hero p {
      font-size: 1.2rem;
      opacity: 0.95;
      max-width: 600px;
      margin: 0 auto;
    }

    .faqs-section {
      padding: 60px 20px;
      background: #f8f9fa;
      min-height: 70vh;
    }

    .faqs-container {
      max-width: 900px;
      margin: 0 auto;
    }

    .faq-item {
      background: #ffffff;
      padding: 20px;
      border-radius: 10px;
      border: 1px solid #e5e7eb;
      margin-bottom: 16px;
      transition: all 0.3s ease;
    }

    .faq-item:hover {
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      transform: translateY(-2px);
    }

    .faq-item summary {
      font-weight: 700;
      font-size: 1.1rem;
      cursor: pointer;
      color: #333;
      padding: 8px 0;
      list-style: none;
    }

    .faq-item summary::-webkit-details-marker {
      display: none;
    }

    .faq-item summary::before {
      content: '+';
      display: inline-block;
      width: 24px;
      height: 24px;
      line-height: 24px;
      text-align: center;
      background: #007bff;
      color: white;
      border-radius: 50%;
      margin-right: 12px;
      font-weight: bold;
      transition: transform 0.3s ease;
    }

    .faq-item[open] summary::before {
      content: '−';
      transform: rotate(180deg);
    }

    .faq-item p,
    .faq-item ul,
    .faq-item ol {
      margin-top: 16px;
      color: #555;
      line-height: 1.7;
    }

    .faq-item ul,
    .faq-item ol {
      margin-left: 24px;
    }

    .faq-item li {
      margin-bottom: 8px;
    }

    .back-link {
      display: inline-block;
      margin-bottom: 30px;
      color: #007bff;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .back-link:hover {
      color: #0056b3;
      transform: translateX(-5px);
    }

    @media (max-width: 768px) {
      .faqs-hero {
        padding: 60px 20px;
      }

      .faqs-hero h1 {
        font-size: 2.2rem;
      }

      .faqs-hero p {
        font-size: 1rem;
      }

      .faqs-section {
        padding: 40px 15px;
      }

      .faq-item {
        padding: 16px;
      }

      .faq-item summary {
        font-size: 1rem;
      }
    }
  </style>
</head>

<body>
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: #011c38">
      <div class="container-fluid">
        <a class="navbar-brand" href="../index.php"><i class="fas fa-graduation-cap"></i> SIBA</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent"
          aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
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
              <a class="nav-link" href="student.php">
                <i class="fas fa-user-graduate me-1"></i> Student
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="../company/company.php">
                <i class="fas fa-building me-1"></i> Company
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="../contactus/contactus.php">
                <i class="fas fa-envelope me-1"></i> Contact Us
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link active" href="faqs.php">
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
                <li><a class="dropdown-item" href="login.php"><i class="fas fa-user-graduate me-2"></i>Student Login</a></li>
                <li><a class="dropdown-item" href="../company/login.php"><i class="fas fa-building me-2"></i>Company Login</a></li>
              </ul>
            </div>
            <div class="dropdown">
              <button class="btn btn-light dropdown-toggle px-3 py-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-user-plus me-1"></i> Register
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><h6 class="dropdown-header">Join as</h6></li>
                <li><a class="dropdown-item" href="signup.php"><i class="fas fa-user-graduate me-2"></i>Student</a></li>
                <li><a class="dropdown-item" href="../company/signup.php"><i class="fas fa-building me-2"></i>Company</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </nav>
  </header>

  <!-- FAQs Hero Section -->
  <section class="faqs-hero">
    <div class="container">
      <h1><i class="fas fa-question-circle me-2"></i>Frequently Asked Questions</h1>
      <p>Find answers to common questions about internships at Sukkur IBA University</p>
    </div>
  </section>

  <!-- FAQs Content Section -->
  <section class="faqs-section">
    <div class="container">
      <div class="faqs-container">
        <a href="student.php" class="back-link">
          <i class="fas fa-arrow-left me-2"></i>Back to Student Page
        </a>

        <div class="faq-item">
          <details>
            <summary>1. What is an internship?</summary>
            <p>An internship is a short-term practical training opportunity that allows students to gain hands-on experience in a professional environment related to their field of study. It helps students bridge the gap between theoretical knowledge and workplace skills, enhancing their employability and career readiness.</p>
          </details>
        </div>

        <div class="faq-item">
          <details>
            <summary>2. What are the eligibility criteria?</summary>
            <ul>
              <li>4-year degree: student should be in the third year.</li>
              <li>2-year degree: student should be in the second semester.</li>
              <li>No enrollment in any course or Final Year Project (FYP) during the internship.</li>
              <li>Complete a minimum of 6 weeks and a maximum of 8 weeks in a registered firm/organization.</li>
            </ul>
          </details>
        </div>

        <div class="faq-item">
          <details>
            <summary>3. Where can the internship be done?</summary>
            <p>Internships can be completed in registered organizations, firms, or industries aligned with the student's area of study. Students may choose:</p>
            <ul>
              <li>On-site Internship (Physical): work physically at the host organization</li>
              <li>Virtual Internship (Remote): work online without being physically present</li>
            </ul>
            <p style="margin-top: 12px;">Self-found internships are allowed if the organization is registered and a reference letter is obtained from the Student Affairs Office (Career Development Centre) before starting. Internships started without an official reference letter will not be accepted unless approved later by the respective Head of Department/Dean.</p>
          </details>
        </div>

        <div class="faq-item">
          <details>
            <summary>4. How to get an internship?</summary>
            <ol>
              <li>Students submit their information to their Program Coordinator two months before summer.</li>
              <li>Program Coordinators share the list of eligible students with the Student Affairs Office (SAO).</li>
              <li>SAO reaches out to companies for available internship slots.</li>
              <li>Opportunities are shared with students via official email (sao@iba-suk.edu.pk).</li>
              <li>Interested students submit their Expression of Interest.</li>
              <li>Internships (with or without stipend) are awarded based on CGPA and program requirements.</li>
              <li>Final nominations are made jointly by the Program Coordinator and SAO.</li>
            </ol>
          </details>
        </div>

        <div class="faq-item">
          <details>
            <summary>5. What to do after joining?</summary>
            <ul>
              <li>Share your immediate supervisor details (Name, Designation, Contact, Email, Company Address).</li>
              <li>Follow the guidelines provided by SAO or the Program Coordinator.</li>
            </ul>
          </details>
        </div>

        <div class="faq-item">
          <details>
            <summary>6. What documents to submit after completion?</summary>
            <ol>
              <li>Upload Internship Completion Certificate (PDF) to SAO.</li>
              <li>Submit Internship Report to your Program Coordinator/department.</li>
              <li>If required, submit the Evaluation/Feedback Form from the host organization.</li>
            </ol>
            <p style="margin-top: 12px;">Internship clearance from CDC for final transcript and degree certificate processing will be based on: internship completion certificate, feedback from students, and feedback from the host organization.</p>
          </details>
        </div>

        <div class="faq-item">
          <details>
            <summary>7. What behaviour/etiquette is expected?</summary>
            <ul>
              <li><strong>Professionalism</strong> – Be punctual, responsible, and respectful.</li>
              <li><strong>Commitment</strong> – Perform tasks diligently and meet deadlines.</li>
              <li><strong>Integrity</strong> – Follow organizational rules and maintain confidentiality.</li>
              <li><strong>Communication Skills</strong> – Maintain clear and courteous communication.</li>
              <li><strong>Positive Attitude</strong> – Show eagerness to learn, adapt, and contribute.</li>
            </ul>
            <p style="margin-top: 12px;">Adherence to professional etiquette reflects the university's image and strengthens relationships with partner organizations.</p>
          </details>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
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
                <a href="../index.php" class="text-white">Home</a>
              </p>
              <p>
                <a href="student.php" class="text-white">Student Portal</a>
              </p>
              <p>
                <a href="faqs.php" class="text-white">FAQs</a>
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
</body>

</html>

