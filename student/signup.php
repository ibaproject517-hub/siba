<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Sign Up - SIBA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <!-- Google Identity Services -->
  <script src="https://accounts.google.com/gsi/client" async defer></script>
  <script src="../assets/js/google-config.js"></script>
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background:white;
      min-height: 100vh;
    }
    
    .registration-container {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      border-radius: 20px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .form-control {
      border: 2px solid #e9ecef;
      border-radius: 12px;
      padding: 12px 16px;
      font-size: 14px;
      transition: all 0.3s ease;
      background: #fafbfc;
    }
    
    .form-control:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
      background: white;
    }
    
    .form-select {
      border: 2px solid #e9ecef;
      border-radius: 12px;
      padding: 12px 16px;
      font-size: 14px;
      transition: all 0.3s ease;
      background: #fafbfc;
    }
    
    .form-select:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
      background: white;
    }
    
    .btn-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      border-radius: 12px;
      padding: 14px;
      font-weight: 600;
      font-size: 16px;
      transition: all 0.3s ease;
    }
    
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
    }
    
    .google-btn {
      background: white;
      border: 2px solid #e9ecef;
      border-radius: 12px;
      padding: 12px;
      font-weight: 500;
      transition: all 0.3s ease;
    }
    
    .google-btn:hover {
      border-color: #667eea;
      transform: translateY(-1px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .form-label {
      font-weight: 600;
      color: #495057;
      margin-bottom: 8px;
    }
    
    .form-check-input:checked {
      background-color: #667eea;
      border-color: #667eea;
    }
    
    .form-check-label {
      font-weight: 500;
      color: #495057;
    }
    
    .input-group .btn {
      border: 2px solid #e9ecef;
      border-left: none;
      background: #fafbfc;
      transition: all 0.3s ease;
    }
    
    .input-group .btn:hover {
      background: #e9ecef;
    }
    
    .input-group .form-control {
      border-right: none;
    }
    
    .input-group:focus-within .btn {
      border-color: #667eea;
      background: white;
    }
    
    .password-requirements {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 12px;
      margin-top: 8px;
    }
    
    .password-requirements ul {
      margin: 0;
      padding-left: 20px;
    }
    
    .password-requirements li {
      font-size: 13px;
      margin-bottom: 4px;
    }
    
    .text-success {
      color: #28a745 !important;
    }
    
    .text-danger {
      color: #dc3545 !important;
    }
    
    .card-title {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      font-weight: 700;
      font-size: 28px;
    }
    
    .graduation-icon {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    
    .section-divider {
      height: 1px;
      background: linear-gradient(90deg, transparent, #e9ecef, transparent);
      margin: 24px 0;
    }
    
    .field-group {
      background: #f8f9fa;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
      border: 1px solid #e9ecef;
    }
    
    .field-group-title {
      font-weight: 600;
      color: #495057;
      margin-bottom: 16px;
      font-size: 16px;
      display: flex;
      align-items: center;
    }
    
    .field-group-title i {
      margin-right: 8px;
      color: #667eea;
    }
    
    .alert {
      border-radius: 12px;
      border: none;
      font-weight: 500;
    }
    
    .alert-success {
      background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
      color: #155724;
    }
    
    .alert-danger {
      background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
      color: #721c24;
    }
    
    .alert-info {
      background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
      color: #0c5460;
    }
    
    .capital-input {
      text-transform: uppercase;
    }
    
    .capital-input::placeholder {
      text-transform: none;
    }
  </style>
</head>
<body>
  <!-- Navigation Header -->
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
              <a class="nav-link active" href="student.php">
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
              <a class="nav-link" href="faqs.php">
                <i class="fas fa-question-circle me-1"></i> FAQs
              </a>
            </li>
          </ul>
          <div class="d-flex gap-2 justify-content-center align-items-center">
            <a href="login.php" class="btn btn-outline-light">
              <i class="fas fa-sign-in-alt me-1"></i> Login
            </a>
          </div>
        </div>
      </div>
    </nav>
  </header>
  <div class="container mt-4">
    <div class="row justify-content-center">
      <div class="col-lg-8 col-md-10">
        <div class="registration-container p-4">
          <!-- Header Section -->
          <div class="text-center mb-4">
            <div class="graduation-icon mb-3">
              <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" class="bi bi-mortarboard-fill" viewBox="0 0 16 16">
                <path d="M8.211 2.047a.5.5 0 0 0-.422 0l-7.5 3.5a.5.5 0 0 0 .025.917l7.5 3a.5.5 0 0 0 .372 0L14 7.14V13a1 1 0 0 0-1 1v2h3v-2a1 1 0 0 0-1-1V6.739l.686-.275a.5.5 0 0 0 .025-.917z"/>
                <path d="M4.176 9.032a.5.5 0 0 0-.656.327l-.5 1.7a.5.5 0 0 0 .294.605l4.5 1.8a.5.5 0 0 0 .372 0l4.5-1.8a.5.5 0 0 0 .294-.605l-.5-1.7a.5.5 0 0 0-.656-.327L8 10.466z"/>
              </svg>
            </div>
            <h1 class="card-title mb-2">Create Your Account</h1>
            <p class="text-muted">Join SIBA and start your journey</p>
          </div>

          <!-- Google Sign-Up -->
          <div class="text-center mb-4">
            <button id="googleBtn" class="btn google-btn w-100" disabled>
              <img src="https://www.svgrepo.com/show/355037/google.svg" alt="Google" width="20" class="me-2">
              Continue with Google
            </button>
            <div class="section-divider"></div>
          </div>

          <!-- User Type Selection -->
          <div class="field-group">
            <div class="field-group-title">
              <i class="fas fa-user-tag"></i>
              Registration Type
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="userType" id="student" value="student" checked>
              <label class="form-check-label" for="student">
                <i class="fas fa-user-graduate me-1"></i>Student
              </label>
            </div>
          </div>

          <!-- Registration Form -->
          <form class="form" id="signupForm">
            <!-- Personal Information Section -->
            <div class="field-group">
              <div class="field-group-title">
                <i class="fas fa-user"></i>
                Personal Information
              </div>
              
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="name" class="form-label">Full Name</label>
                  <input type="text" class="form-control capital-input" id="name" placeholder="MUHAMMAD NAEEM" required>
                  <div class="form-text">Enter your full name in capital letters</div>
                </div>
                
                <div class="col-md-6 mb-3">
                  <label for="email" class="form-label">Email Address</label>
                  <input type="email" class="form-control" id="email" placeholder="you@example.com" required>
                </div>
              </div>
            </div>

            <!-- Student Information Section -->
            <div id="studentFields">
              <div class="field-group">
                <div class="field-group-title">
                  <i class="fas fa-graduation-cap"></i>
                  Academic Information
                </div>
                
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label for="cms_id" class="form-label">CMS ID</label>
                    <input type="text" class="form-control" id="cms_id" placeholder="023-21-0306" required>
                    <div class="form-text">Format: XXX-XX-XXXX (e.g., 023-21-0306)</div>
                  </div>
                  
                  <div class="col-md-6 mb-3">
                    <label for="contact_number" class="form-label">Contact Number</label>
                    <input type="tel" class="form-control" id="contact_number" placeholder="+92 300 1234567" required>
                  </div>
                </div>
                
                <div class="row">
                  <div class="col-md-4 mb-3">
                    <label for="department" class="form-label">Department</label>
                    <select class="form-select" id="department" required>
                      <option value="">Select Department</option>
                      <option value="Business Administration">Business Administration</option>
                      <option value="Computer Science">Computer Science</option>
                      <option value="Mathematics">Mathematics</option>
                      <option value="Media & Communication">Media & Communication</option>
                      <option value="Physical Education">Physical Education</option>
                      <option value="Electrical Engineering">Electrical Engineering</option>
                      <option value="Computer System Engineering">Computer System Engineering</option>
                      <option value="Education">Education</option>
                    </select>
                  </div>
                  
                  <div class="col-md-4 mb-3">
                    <label for="degree_program" class="form-label">Degree Program</label>
                    <select class="form-select" id="degree_program" disabled>
                      <option value="">Select Department First</option>
                    </select>
                  </div>
                  
                  <div class="col-md-4 mb-3">
                    <label for="major" class="form-label">Major</label>
                    <select class="form-select" id="major" disabled>
                      <option value="">Select Degree Program First</option>
                    </select>
                  </div>
                </div>
                
                <div class="row">
                  <div class="col-md-4 mb-3">
                    <label for="semester" class="form-label">Semester</label>
                    <select class="form-select" id="semester" required>
                      <option value="">Select Semester</option>
                      <option value="1">1st Semester</option>
                      <option value="2">2nd Semester</option>
                      <option value="3">3rd Semester</option>
                      <option value="4">4th Semester</option>
                      <option value="5">5th Semester</option>
                      <option value="6">6th Semester</option>
                      <option value="7">7th Semester</option>
                      <option value="8">8th Semester</option>
                      <option value="pass_out">Pass Out</option>
                    </select>
                  </div>
                </div>
                
                <div class="mb-3">
                  <label class="form-label d-block">Gender</label>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="gender" id="male" value="male">
                    <label class="form-check-label" for="male">
                      <i class="fas fa-male me-1"></i>Male
                    </label>
                  </div>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="gender" id="female" value="female">
                    <label class="form-check-label" for="female">
                      <i class="fas fa-female me-1"></i>Female
                    </label>
                  </div>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="gender" id="other" value="other">
                    <label class="form-check-label" for="other">
                      <i class="fas fa-user me-1"></i>Other
                    </label>
                  </div>
                </div>
              </div>
            </div>

            <!-- Account Security Section -->
            <div class="field-group">
              <div class="field-group-title">
                <i class="fas fa-shield-alt"></i>
                Account Security
              </div>
              
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                  <input type="password" class="form-control" id="password" placeholder="Enter strong password" required>
                  <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                    <i class="fas fa-eye" id="passwordIcon"></i>
                  </button>
                </div>
                <div class="password-requirements">
                  <small id="passwordRequirements" class="text-muted">
                    <strong>Password Requirements:</strong>
                    <ul class="list-unstyled mt-2">
                      <li id="req-length" class="text-danger">• At least 6 characters</li>
                      <li id="req-uppercase" class="text-danger">• One uppercase letter</li>
                      <li id="req-number" class="text-danger">• One number</li>
                      <li id="req-special" class="text-danger">• One special character</li>
                    </ul>
                  </small>
                </div>
              </div>
              
              <div class="mb-3">
                <label for="confirmPassword" class="form-label">Confirm Password</label>
                <div class="input-group">
                  <input type="password" class="form-control" id="confirmPassword" placeholder="Confirm your password" required>
                  <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                    <i class="fas fa-eye" id="confirmPasswordIcon"></i>
                  </button>
                </div>
              </div>
            </div>

            <!-- Submit Button -->
            <div class="text-center">
              <button type="submit" class="btn btn-primary w-100 mb-3">
                <i class="fas fa-user-plus me-2"></i>Create Account
              </button>
            </div>
          </form>

          <!-- Messages -->
          <div id="signupMessage" class="alert mt-3" style="display: none;"></div>

          <!-- Footer -->
          <div class="text-center mt-4">
            <p class="text-muted">Already have an account? 
              <a href="login.php" class="text-decoration-none fw-semibold" style="color: #667eea;">Sign In</a>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  
  <script>
    const GOOGLE_CLIENT_ID = window.GOOGLE_CLIENT_ID || '';

    // Password validation function
    function validatePassword(password) {
      const requirements = {
        length: password.length >= 6,
        uppercase: /[A-Z]/.test(password),
        number: /[0-9]/.test(password),
        special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
      };
      
      // Update visual indicators
      document.getElementById('req-length').className = requirements.length ? 'text-success' : 'text-danger';
      document.getElementById('req-uppercase').className = requirements.uppercase ? 'text-success' : 'text-danger';
      document.getElementById('req-number').className = requirements.number ? 'text-success' : 'text-danger';
      document.getElementById('req-special').className = requirements.special ? 'text-success' : 'text-danger';
      
      return Object.values(requirements).every(req => req);
    }

    // CMS ID validation function
    function validateCMSId(cmsId) {
      const cmsPattern = /^\d{3}-\d{2}-\d{4}$/;
      return cmsPattern.test(cmsId);
    }

    // Real-time password validation
    document.getElementById('password').addEventListener('input', function() {
      const password = this.value;
      validatePassword(password);
      
      // Also check confirm password if it has a value
      const confirmPassword = document.getElementById('confirmPassword').value;
      if (confirmPassword) {
        validateConfirmPassword(password, confirmPassword);
      }
    });

    // Confirm password validation
    function validateConfirmPassword(password, confirmPassword) {
      const confirmField = document.getElementById('confirmPassword');
      if (password === confirmPassword) {
        confirmField.setCustomValidity('');
        confirmField.classList.remove('is-invalid');
        confirmField.classList.add('is-valid');
      } else {
        confirmField.setCustomValidity('Passwords do not match');
        confirmField.classList.remove('is-valid');
        confirmField.classList.add('is-invalid');
      }
    }

    document.getElementById('confirmPassword').addEventListener('input', function() {
      const password = document.getElementById('password').value;
      validateConfirmPassword(password, this.value);
    });

    // CMS ID format validation
    document.getElementById('cms_id').addEventListener('input', function() {
      const cmsId = this.value;
      if (cmsId && !validateCMSId(cmsId)) {
        this.setCustomValidity('CMS ID must be in format XXX-XX-XXXX (e.g., 023-21-0306)');
        this.classList.add('is-invalid');
      } else {
        this.setCustomValidity('');
        this.classList.remove('is-invalid');
        if (cmsId) this.classList.add('is-valid');
      }
    });

    // Helper to decode the Google credential (JWT) without verifying (client-side only for prefilling)
    function decodeJwt(credential) {
      const parts = credential.split('.');
      if (parts.length !== 3) return null;
      try {
        const payload = JSON.parse(atob(parts[1].replace(/-/g, '+').replace(/_/g, '/')));
        return payload;
      } catch (_) {
        return null;
      }
    }

    // Google Sign-Up: prefill name/email and only ask for password
    document.getElementById('googleBtn').addEventListener('click', () => {
      const messageDiv = document.getElementById('signupMessage');
      if (!GOOGLE_CLIENT_ID) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Google Sign-In is not configured. Please set GOOGLE_CLIENT_ID.';
        messageDiv.style.display = 'block';
        return;
      }

      window.google?.accounts.id.initialize({
        client_id: GOOGLE_CLIENT_ID,
        callback: (response) => {
          const payload = decodeJwt(response.credential);
          if (!payload || !payload.email) {
            messageDiv.className = 'alert alert-danger mt-3';
            messageDiv.textContent = 'Could not read Google account data.';
            messageDiv.style.display = 'block';
            return;
          }

          // Prefill
          const nameInput = document.getElementById('name');
          const emailInput = document.getElementById('email');
          nameInput.value = payload.name || payload.given_name || nameInput.value;
          emailInput.value = payload.email;

          // Lock fields the user doesn't need to edit
          nameInput.readOnly = true;
          emailInput.readOnly = true;

          // If Google provides gender claim (rare), map it
          const genderClaim = (payload.gender || '').toLowerCase();
          if (genderClaim === 'male') document.getElementById('male').checked = true;
          else if (genderClaim === 'female') document.getElementById('female').checked = true;
          else if (document.getElementById('other')) document.getElementById('other').checked = true;

          // Focus password so the user can set it and submit
          document.getElementById('password').focus();

          messageDiv.className = 'alert alert-info mt-3';
          messageDiv.textContent = 'Name and email filled from Google. Please set a password to create your account.';
          messageDiv.style.display = 'block';
        }
      });
      window.google?.accounts.id.prompt();
    });

    // Enable button if configured
    window.addEventListener('DOMContentLoaded', () => {
      if (GOOGLE_CLIENT_ID) {
        const btn = document.getElementById('googleBtn');
        if (btn) btn.disabled = false;
      }
    });

    // Capital letters input functionality
    document.getElementById('name').addEventListener('input', function() {
      this.value = this.value.toUpperCase();
    });

    // Password toggle functionality
    document.getElementById('togglePassword').addEventListener('click', function() {
      const passwordInput = document.getElementById('password');
      const passwordIcon = document.getElementById('passwordIcon');
      
      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        passwordIcon.classList.remove('fa-eye');
        passwordIcon.classList.add('fa-eye-slash');
      } else {
        passwordInput.type = 'password';
        passwordIcon.classList.remove('fa-eye-slash');
        passwordIcon.classList.add('fa-eye');
      }
    });

    document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
      const confirmPasswordInput = document.getElementById('confirmPassword');
      const confirmPasswordIcon = document.getElementById('confirmPasswordIcon');
      
      if (confirmPasswordInput.type === 'password') {
        confirmPasswordInput.type = 'text';
        confirmPasswordIcon.classList.remove('fa-eye');
        confirmPasswordIcon.classList.add('fa-eye-slash');
      } else {
        confirmPasswordInput.type = 'password';
        confirmPasswordIcon.classList.remove('fa-eye-slash');
        confirmPasswordIcon.classList.add('fa-eye');
      }
    });

    // Dynamic dropdowns for Department, Degree Program, and Major
    const programsData = {
      'Business Administration': {
        'BBA': ['Marketing', 'HRM', 'Finance'],
        'BBA (Agribusiness)': ['Agribusiness'],
        'BSA': ['Accounting & Finance - AF'],
        'BS-Economics': ['Economics'],
        'MBA 2 years': ['Marketing', 'HRM', 'Finance']
      },
      'Computer Science': {
        'BS-Computer Science': ['Computer Science - CS', 'Software Engineering - SE', 'Computer Science Specialization in Artificial Intelligence', 'BS Artificial Intelligence']
      },
      'Mathematics': {
        'BS Mathematics': ['Mathematics']
      },
      'Media & Communication': {
        'BS-Media & Communication': ['Media & Communication']
      },
      'Physical Education': {
        'BS-Physical Education': ['Physical Education'],
        'Associate Degree (AD)': ['Physical Education']
      },
      'Electrical Engineering': {
        'BE': ['Electronics', 'Power', 'Energy Systems Engineering (Renewable)']
      },
      'Computer System Engineering': {
        'BE-Computer System Engineering': ['Computer System Engineering']
      },
      'Education': {
        'B.Ed 2.5 years Extension': ['Education'],
        'B.Ed (Hons)': ['Education']
      }
    };

    // Department change handler
    document.getElementById('department').addEventListener('change', function() {
      const department = this.value;
      const degreeProgramSelect = document.getElementById('degree_program');
      const majorSelect = document.getElementById('major');
      
      // Reset degree program and major
      degreeProgramSelect.innerHTML = '<option value="">Select Degree Program</option>';
      majorSelect.innerHTML = '<option value="">Select Degree Program First</option>';
      majorSelect.disabled = true;
      majorSelect.removeAttribute('required');
      
      if (department && programsData[department]) {
        degreeProgramSelect.disabled = false;
        degreeProgramSelect.setAttribute('required', 'required');
        const programs = Object.keys(programsData[department]);
        programs.forEach(program => {
          const option = document.createElement('option');
          option.value = program;
          option.textContent = program;
          degreeProgramSelect.appendChild(option);
        });
      } else {
        degreeProgramSelect.disabled = true;
        degreeProgramSelect.removeAttribute('required');
      }
    });

    // Degree Program change handler
    document.getElementById('degree_program').addEventListener('change', function() {
      const department = document.getElementById('department').value;
      const degreeProgram = this.value;
      const majorSelect = document.getElementById('major');
      
      // Reset major
      majorSelect.innerHTML = '<option value="">Select Major</option>';
      
      if (department && degreeProgram && programsData[department] && programsData[department][degreeProgram]) {
        majorSelect.disabled = false;
        majorSelect.setAttribute('required', 'required');
        const majors = programsData[department][degreeProgram];
        majors.forEach(major => {
          const option = document.createElement('option');
          option.value = major;
          option.textContent = major;
          majorSelect.appendChild(option);
        });
      } else {
        majorSelect.disabled = true;
        majorSelect.removeAttribute('required');
      }
    });

    // Toggle form fields based on user type
    document.querySelectorAll('input[name="userType"]').forEach(radio => {
      radio.addEventListener('change', function() {
        const studentFields = document.getElementById('studentFields');
        const companyFields = document.getElementById('companyFields');
        
        if (this.value === 'student') {
          studentFields.style.display = 'block';
          companyFields.style.display = 'none';
          // Make gender required for students
          document.querySelectorAll('input[name="gender"]').forEach(genderRadio => {
            genderRadio.required = true;
          });
          // Make company fields not required
          document.getElementById('company_name').required = false;
          document.getElementById('industry').required = false;
        } else {
          studentFields.style.display = 'none';
          companyFields.style.display = 'block';
          // Make gender not required for companies
          document.querySelectorAll('input[name="gender"]').forEach(genderRadio => {
            genderRadio.required = false;
          });
          // Make company fields required
          document.getElementById('company_name').required = true;
          document.getElementById('industry').required = true;
        }
      });
    });

    // Handle form submission
    document.getElementById('signupForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      
      const userType = document.querySelector('input[name="userType"]:checked').value;
      const name = document.getElementById('name').value;
      const email = document.getElementById('email').value;
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirmPassword').value;
      
      const messageDiv = document.getElementById('signupMessage');
      const submitBtn = document.querySelector('button[type="submit"]');
      
      // Validate password strength
      if (!validatePassword(password)) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Password does not meet requirements. Please check the criteria above.';
        messageDiv.style.display = 'block';
        return;
      }
      
      // Validate passwords match
      if (password !== confirmPassword) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Passwords do not match!';
        messageDiv.style.display = 'block';
        return;
      }
      
      // Validate CMS ID format
      const cms_id = document.getElementById('cms_id').value;
      if (!validateCMSId(cms_id)) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'CMS ID must be in format XXX-XX-XXXX (e.g., 023-21-0306)';
        messageDiv.style.display = 'block';
        return;
      }
      
      // Show loading state
      submitBtn.disabled = true;
      submitBtn.textContent = 'Creating Account...';
      messageDiv.style.display = 'none';
      
      try {
        let requestBody = {
          name,
          email,
          password
        };
        
        // Add user type specific fields
        if (userType === 'student') {
          const cms_id = document.getElementById('cms_id').value;
          const department = document.getElementById('department').value;
          const degree_program = document.getElementById('degree_program').value;
          const major = document.getElementById('major').value;
          const semester = document.getElementById('semester').value;
          const contact_number = document.getElementById('contact_number').value;
          const gender = document.querySelector('input[name="gender"]:checked')?.value;
          
          // Validate required student fields
          if (!cms_id || !department || !degree_program || !major || !semester || !contact_number || !gender) {
            messageDiv.className = 'alert alert-danger mt-3';
            messageDiv.textContent = 'Please fill in all required fields including Department, Degree Program, Major, and Semester.';
            messageDiv.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create Account';
            return;
          }
          
          requestBody.cms_id = cms_id;
          requestBody.department = department;
          requestBody.degree_program = degree_program;
          requestBody.major = major;
          requestBody.semester = semester;
          requestBody.contact_number = contact_number;
          requestBody.gender = gender;
        } else if (userType === 'company') {
          const company_name = document.getElementById('company_name').value;
          const industry = document.getElementById('industry').value;
          const website = document.getElementById('website').value;
          
          if (!company_name || !industry) {
            messageDiv.className = 'alert alert-danger mt-3';
            messageDiv.textContent = 'Please fill in all required company fields.';
            messageDiv.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create Account';
            return;
          }
          
          requestBody.company_name = company_name;
          requestBody.industry = industry;
          if (website) requestBody.website = website;
        }
        
        const response = await fetch(`backend/register.php`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify(requestBody)
        });
        
        const data = await response.json();
        
        if (data.success) {
          // Store token and user data
          localStorage.setItem('token', data.token);
          localStorage.setItem('userData', JSON.stringify(data.data));
          
          // Show success message
          messageDiv.className = 'alert alert-success mt-3';
          messageDiv.textContent = data.message;
          messageDiv.style.display = 'block';
          
          // Redirect based on user type
          setTimeout(() => {
            if (userType === 'student') {
              window.location.href = '../student/student-dashboard.php';
            } else if (userType === 'company') {
              window.location.href = 'company-dashboard.php';
            }
          }, 1000);
        } else {
          messageDiv.className = 'alert alert-danger mt-3';
          messageDiv.textContent = data.message;
          messageDiv.style.display = 'block';
        }
      } catch (error) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Network error. Please try again.';
        messageDiv.style.display = 'block';
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Create Account';
      }
    });
  </script>
</body>
</html>
