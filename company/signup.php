<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Company Registration - SIBA</title>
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
    .navbar .nav-link,
    .navbar .nav-link i {
      color: rgba(255, 255, 255, 0.85) !important;
      transition: color 0.2s ease;
    }
    .navbar .nav-link:hover,
    .navbar .nav-link.active {
      color: #ffffff !important;
    }
    .navbar .nav-link:hover i,
    .navbar .nav-link.active i {
      color: #ffffff !important;
    }
    body {
      font-family: 'Inter', sans-serif;
      background: white;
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
    
    .company-icon {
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
  </style>
</head>
<body>
  <!-- Navigation Header -->
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: #011c38">
      <div class="container-fluid">
        <a class="navbar-brand" href="../index.php"><i class="fas fa-building"></i> SIBA</a>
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
            <div class="company-icon mb-3">
              <i class="fas fa-building" style="font-size: 80px;"></i>
            </div>
            <h1 class="card-title mb-2">Company Registration</h1>
            <p class="text-muted">Join SIBA as a Company Partner</p>
          </div>

          <!-- Google Sign-Up -->
          <div class="text-center mb-4">
            <button id="googleBtn" class="btn google-btn w-100" disabled>
              <img src="https://www.svgrepo.com/show/355037/google.svg" alt="Google" width="20" class="me-2">
              Continue with Google
            </button>
            <div class="section-divider"></div>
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
                  <input type="text" class="form-control" id="name" placeholder="John Doe" required style="text-transform: capitalize;">
                </div>
                
                <div class="col-md-6 mb-3">
                  <label class="form-label d-block">Gender</label>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="company_gender" id="company_male" value="male" required>
                    <label class="form-check-label" for="company_male">
                      <i class="fas fa-male me-1"></i>Male
                    </label>
                  </div>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="company_gender" id="company_female" value="female" required>
                    <label class="form-check-label" for="company_female">
                      <i class="fas fa-female me-1"></i>Female
                    </label>
                  </div>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="company_gender" id="company_other" value="other" required>
                    <label class="form-check-label" for="company_other">
                      <i class="fas fa-user me-1"></i>Other
                    </label>
                  </div>
                </div>
              </div>
              
              <div class="mb-3">
                <label for="designation" class="form-label">Designation</label>
                <input type="text" class="form-control" id="designation" placeholder="e.g., HR Manager, CEO" required>
              </div>
            </div>

            <!-- Company Information Section -->
            <div class="field-group">
              <div class="field-group-title">
                <i class="fas fa-building"></i>
                Company Information
              </div>
              
              <div class="mb-3">
                <label for="company_name" class="form-label">Company Name</label>
                <input type="text" class="form-control" id="company_name" placeholder="Enter your company name" required>
              </div>
              
              <div class="mb-3">
                <label for="company_address" class="form-label">Company Address</label>
                <textarea class="form-control" id="company_address" rows="3" placeholder="Enter complete company address" required></textarea>
              </div>
              
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="city" class="form-label">City</label>
                  <input type="text" class="form-control" id="city" placeholder="Enter city" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label for="industry" class="form-label">Industry</label>
                  <input type="text" class="form-control" id="industry" placeholder="e.g., Technology, Healthcare" required>
                </div>
              </div>
              
              <div class="mb-3">
                <label for="website" class="form-label">Website <small class="text-muted">(Optional)</small></label>
                <input type="url" class="form-control" id="website" placeholder="https://yourcompany.com">
              </div>
            </div>

            <!-- Account Credentials Section -->
            <div class="field-group">
              <div class="field-group-title">
                <i class="fas fa-shield-alt"></i>
                Account Security
              </div>
              
              <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" class="form-control" id="email" placeholder="you@example.com" required>
              </div>
              
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                  <input type="password" class="form-control" id="password" placeholder="Enter password" required>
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
                <i class="fas fa-user-plus me-2"></i>Create Company Account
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

    // Google Sign-Up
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

          const nameInput = document.getElementById('name');
          const emailInput = document.getElementById('email');
          nameInput.value = payload.name || payload.given_name || nameInput.value;
          emailInput.value = payload.email;
          nameInput.readOnly = true;
          emailInput.readOnly = true;

          document.getElementById('password').focus();

          messageDiv.className = 'alert alert-info mt-3';
          messageDiv.textContent = 'Name and email filled from Google. Please complete the form and set a password.';
          messageDiv.style.display = 'block';
        }
      });
      window.google?.accounts.id.prompt();
    });

    window.addEventListener('DOMContentLoaded', () => {
      if (GOOGLE_CLIENT_ID) {
        const btn = document.getElementById('googleBtn');
        if (btn) btn.disabled = false;
      }
      
      // Auto-capitalize name input
      const nameInput = document.getElementById('name');
      nameInput.addEventListener('input', function() {
        const words = this.value.split(' ');
        const capitalized = words.map(word => {
          if (word.length > 0) {
            return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
          }
          return word;
        }).join(' ');
        this.value = capitalized;
      });
      
      // Password validation
      const passwordInput = document.getElementById('password');
      passwordInput.addEventListener('input', function() {
        validatePassword(this.value);
      });
      
      // Password toggle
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
      
      // Confirm password toggle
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
    });
    
    // Password validation function
    function validatePassword(password) {
      const requirements = {
        length: password.length >= 6,
        uppercase: /[A-Z]/.test(password),
        special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
      };
      
      document.getElementById('req-length').className = requirements.length ? 'text-success' : 'text-danger';
      document.getElementById('req-uppercase').className = requirements.uppercase ? 'text-success' : 'text-danger';
      document.getElementById('req-special').className = requirements.special ? 'text-success' : 'text-danger';
      
      return Object.values(requirements).every(req => req);
    }

    // Handle form submission
    document.getElementById('signupForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      
      const name = document.getElementById('name').value;
      const email = document.getElementById('email').value;
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirmPassword').value;
      
      const messageDiv = document.getElementById('signupMessage');
      const submitBtn = document.querySelector('button[type="submit"]');
      
      // Validate password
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
      
      // Show loading state
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating Account...';
      messageDiv.style.display = 'none';
      
      try {
        const gender = document.querySelector('input[name="company_gender"]:checked')?.value;
        const designation = document.getElementById('designation').value;
        const company_name = document.getElementById('company_name').value;
        const company_address = document.getElementById('company_address').value;
        const city = document.getElementById('city').value;
        const industry = document.getElementById('industry').value;
        const website = document.getElementById('website').value;
        
        if (!gender || !designation || !company_name || !company_address || !city || !industry) {
          messageDiv.className = 'alert alert-danger mt-3';
          messageDiv.textContent = 'Please fill in all required fields.';
          messageDiv.style.display = 'block';
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="fas fa-user-plus me-2"></i>Create Company Account';
          return;
        }
        
        const requestBody = {
          name,
          email,
          password,
          gender,
          designation,
          company_name,
          address: company_address,
          city,
          industry,
          website: website || ''
        };
        
        const response = await fetch(`backend/register.php`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify(requestBody)
        });
        
        const data = await response.json();
        
        if (data.success) {
          messageDiv.className = 'alert alert-success mt-3';
          messageDiv.textContent = data.message || 'Registration successful! Your account is pending admin approval.';
          messageDiv.style.display = 'block';
          
          setTimeout(() => {
            window.location.href = 'pending-approval.php';
          }, 2000);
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
        submitBtn.innerHTML = '<i class="fas fa-user-plus me-2"></i>Create Company Account';
      }
    });
  </script>
</body>
</html>
