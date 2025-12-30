<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Forgot Password - SIBA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <style>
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
    
    .btn-secondary {
      background: white;
      border: 2px solid #e9ecef;
      border-radius: 12px;
      padding: 12px;
      font-weight: 500;
      transition: all 0.3s ease;
      color: #495057;
    }
    
    .btn-secondary:hover {
      border-color: #667eea;
      transform: translateY(-1px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .form-label {
      font-weight: 600;
      color: #495057;
      margin-bottom: 8px;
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
    
    .step-indicator {
      display: flex;
      justify-content: space-between;
      margin: 30px 0;
      position: relative;
    }
    
    .step-indicator::before {
      content: '';
      position: absolute;
      top: 20px;
      left: 0;
      right: 0;
      height: 2px;
      background: #e9ecef;
      z-index: 1;
    }
    
    .step {
      flex: 1;
      text-align: center;
      position: relative;
      z-index: 2;
    }
    
    .step-number {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: #e9ecef;
      color: #6c757d;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 10px;
      font-weight: 600;
      transition: all 0.3s ease;
    }
    
    .step.active .step-number {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    
    .step.completed .step-number {
      background: #28a745;
      color: white;
    }
    
    .step-title {
      font-size: 14px;
      font-weight: 600;
      color: #495057;
    }
    
    .otp-input-group {
      display: flex;
      gap: 10px;
      justify-content: center;
    }
    
    .otp-input {
      width: 50px;
      height: 60px;
      text-align: center;
      font-size: 24px;
      font-weight: 600;
      border: 2px solid #e9ecef;
      border-radius: 12px;
      transition: all 0.3s ease;
    }
    
    .otp-input:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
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
  </style>
</head>
<body>
  <div class="container mt-4">
    <div class="row justify-content-center">
      <div class="col-lg-6 col-md-8">
        <div class="registration-container p-4">
          <!-- Header Section -->
          <div class="text-center mb-4">
            <div class="graduation-icon mb-3">
              <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" class="bi bi-mortarboard-fill" viewBox="0 0 16 16">
                <path d="M8.211 2.047a.5.5 0 0 0-.422 0l-7.5 3.5a.5.5 0 0 0 .025.917l7.5 3a.5.5 0 0 0 .372 0L14 7.14V13a1 1 0 0 0-1 1v2h3v-2a1 1 0 0 0-1-1V6.739l.686-.275a.5.5 0 0 0 .025-.917z"/>
                <path d="M4.176 9.032a.5.5 0 0 0-.656.327l-.5 1.7a.5.5 0 0 0 .294.605l4.5 1.8a.5.5 0 0 0 .372 0l4.5-1.8a.5.5 0 0 0 .294-.605l-.5-1.7a.5.5 0 0 0-.656-.327L8 10.466z"/>
              </svg>
            </div>
            <h1 class="card-title mb-2">Reset Admin Password</h1>
            <p class="text-muted">Enter your admin email to receive an OTP code</p>
          </div>

          <!-- Step Indicator -->
          <div class="step-indicator">
            <div class="step active" id="step1">
              <div class="step-number">1</div>
              <div class="step-title">Email</div>
            </div>
            <div class="step" id="step2">
              <div class="step-number">2</div>
              <div class="step-title">Verify OTP</div>
            </div>
            <div class="step" id="step3">
              <div class="step-number">3</div>
              <div class="step-title">New Password</div>
            </div>
          </div>

          <!-- Step 1: Enter Email -->
          <div id="emailStep" class="step-content">
            <div class="mb-3">
              <label for="email" class="form-label">
                <i class="fas fa-envelope me-2"></i>Email Address
              </label>
              <input type="email" class="form-control" id="email" placeholder="you@example.com" required>
              <div class="form-text">We'll send a 6-digit OTP code to this email address</div>
            </div>
            <button type="button" class="btn btn-primary w-100 mb-3" id="sendOtpBtn">
              <i class="fas fa-paper-plane me-2"></i>Send OTP
            </button>
          </div>

          <!-- Step 2: Verify OTP -->
          <div id="otpStep" class="step-content" style="display: none;">
            <div class="text-center mb-4">
              <p class="text-muted">We've sent a 6-digit OTP code to your email</p>
              <p class="text-muted"><small id="emailDisplay"></small></p>
            </div>
            <div class="mb-3">
              <label class="form-label">Enter OTP Code</label>
              <div class="otp-input-group">
                <input type="text" class="form-control otp-input" maxlength="1" id="otp1" required>
                <input type="text" class="form-control otp-input" maxlength="1" id="otp2" required>
                <input type="text" class="form-control otp-input" maxlength="1" id="otp3" required>
                <input type="text" class="form-control otp-input" maxlength="1" id="otp4" required>
                <input type="text" class="form-control otp-input" maxlength="1" id="otp5" required>
                <input type="text" class="form-control otp-input" maxlength="1" id="otp6" required>
              </div>
            </div>
            <button type="button" class="btn btn-primary w-100 mb-3" id="verifyOtpBtn">
              <i class="fas fa-check-circle me-2"></i>Verify OTP
            </button>
            <button type="button" class="btn btn-secondary w-100" id="resendOtpBtn">
              <i class="fas fa-redo me-2"></i>Resend OTP
            </button>
          </div>

          <!-- Step 3: Reset Password -->
          <div id="passwordStep" class="step-content" style="display: none;">
            <div class="mb-3">
              <label for="newPassword" class="form-label">
                <i class="fas fa-lock me-2"></i>New Password
              </label>
              <div class="input-group">
                <input type="password" class="form-control" id="newPassword" placeholder="Enter new password" required>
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
              <label for="confirmPassword" class="form-label">
                <i class="fas fa-lock me-2"></i>Confirm Password
              </label>
              <div class="input-group">
                <input type="password" class="form-control" id="confirmPassword" placeholder="Confirm your password" required>
                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                  <i class="fas fa-eye" id="confirmPasswordIcon"></i>
                </button>
              </div>
            </div>
            
            <button type="button" class="btn btn-primary w-100 mb-3" id="resetPasswordBtn">
              <i class="fas fa-sync-alt me-2"></i>Reset Password
            </button>
          </div>

          <!-- Messages -->
          <div id="messageDiv" class="alert mt-3" style="display: none;"></div>

          <!-- Footer -->
          <div class="text-center mt-4">
            <p class="text-muted">Remember your password? 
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
    let currentStep = 1;
    let userEmail = '';
    let verificationToken = '';
    let verifiedOtp = '';

    // OTP Input Handling
    const otpInputs = ['otp1', 'otp2', 'otp3', 'otp4', 'otp5', 'otp6'];
    otpInputs.forEach((id, index) => {
      const input = document.getElementById(id);
      input.addEventListener('input', function() {
        if (this.value.length === 1 && index < otpInputs.length - 1) {
          document.getElementById(otpInputs[index + 1]).focus();
        }
      });
      input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && this.value === '' && index > 0) {
          document.getElementById(otpInputs[index - 1]).focus();
        }
      });
    });

    // Password validation
    function validatePassword(password) {
      const requirements = {
        length: password.length >= 6,
        uppercase: /[A-Z]/.test(password),
        number: /[0-9]/.test(password),
        special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
      };
      
      document.getElementById('req-length').className = requirements.length ? 'text-success' : 'text-danger';
      document.getElementById('req-uppercase').className = requirements.uppercase ? 'text-success' : 'text-danger';
      document.getElementById('req-number').className = requirements.number ? 'text-success' : 'text-danger';
      document.getElementById('req-special').className = requirements.special ? 'text-success' : 'text-danger';
      
      return Object.values(requirements).every(req => req);
    }

    document.getElementById('newPassword').addEventListener('input', function() {
      validatePassword(this.value);
    });

    // Password toggle
    document.getElementById('togglePassword').addEventListener('click', function() {
      const passwordInput = document.getElementById('newPassword');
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

    // Send OTP
    document.getElementById('sendOtpBtn').addEventListener('click', async function() {
      const email = document.getElementById('email').value;
      const messageDiv = document.getElementById('messageDiv');
      const btn = this;

      if (!email) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Please enter your email address.';
        messageDiv.style.display = 'block';
        return;
      }

      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
      messageDiv.style.display = 'none';

      try {
        const response = await fetch('backend/forgot-password.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'request_otp', email: email })
        });

        const data = await response.json();

        if (data.success) {
          userEmail = email;
          
          messageDiv.className = 'alert alert-success mt-3';
          messageDiv.textContent = data.message;
          messageDiv.style.display = 'block';

          // Move to next step
          goToStep(2);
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
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Send OTP';
      }
    });

    // Verify OTP
    document.getElementById('verifyOtpBtn').addEventListener('click', async function() {
      const otp = otpInputs.map(id => document.getElementById(id).value).join('');
      const messageDiv = document.getElementById('messageDiv');
      const btn = this;

      if (otp.length !== 6) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Please enter the complete 6-digit OTP.';
        messageDiv.style.display = 'block';
        return;
      }

      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying...';
      messageDiv.style.display = 'none';

      try {
        const response = await fetch('backend/forgot-password.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ 
            action: 'verify_otp', 
            email: userEmail,
            otp: otp 
          })
        });

        const data = await response.json();

        if (data.success) {
          verificationToken = data.verification_token;
          verifiedOtp = otp; // Store the verified OTP
          
          messageDiv.className = 'alert alert-success mt-3';
          messageDiv.textContent = data.message;
          messageDiv.style.display = 'block';

          // Move to next step
          goToStep(3);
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
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Verify OTP';
      }
    });

    // Resend OTP
    document.getElementById('resendOtpBtn').addEventListener('click', function() {
      // Clear OTP inputs
      otpInputs.forEach(id => document.getElementById(id).value = '');
      
      // Resend by going back to step 1
      goToStep(1);
      document.getElementById('sendOtpBtn').click();
    });

    // Reset Password
    document.getElementById('resetPasswordBtn').addEventListener('click', async function() {
      const newPassword = document.getElementById('newPassword').value;
      const confirmPassword = document.getElementById('confirmPassword').value;
      const messageDiv = document.getElementById('messageDiv');
      const btn = this;

      // Validate password
      if (!validatePassword(newPassword)) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Password does not meet requirements. Please check the criteria above.';
        messageDiv.style.display = 'block';
        return;
      }

      if (newPassword !== confirmPassword) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Passwords do not match!';
        messageDiv.style.display = 'block';
        return;
      }

      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Resetting...';
      messageDiv.style.display = 'none';

      try {
        const response = await fetch('backend/forgot-password.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ 
            action: 'reset_password', 
            email: userEmail,
            otp: verifiedOtp,
            new_password: newPassword 
          })
        });

        const data = await response.json();

        if (data.success) {
          messageDiv.className = 'alert alert-success mt-3';
          messageDiv.textContent = data.message;
          messageDiv.style.display = 'block';

          setTimeout(() => {
            window.location.href = 'login.php';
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
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Reset Password';
      }
    });

    function goToStep(step) {
      // Hide all step contents
      document.getElementById('emailStep').style.display = 'none';
      document.getElementById('otpStep').style.display = 'none';
      document.getElementById('passwordStep').style.display = 'none';

      // Show current step content
      if (step === 1) {
        document.getElementById('emailStep').style.display = 'block';
      } else if (step === 2) {
        document.getElementById('otpStep').style.display = 'block';
        document.getElementById('emailDisplay').textContent = userEmail;
      } else if (step === 3) {
        document.getElementById('passwordStep').style.display = 'block';
      }

      // Update step indicators
      for (let i = 1; i <= 3; i++) {
        const stepEl = document.getElementById(`step${i}`);
        if (i < step) {
          stepEl.classList.remove('active');
          stepEl.classList.add('completed');
        } else if (i === step) {
          stepEl.classList.add('active');
          stepEl.classList.remove('completed');
        } else {
          stepEl.classList.remove('active', 'completed');
        }
      }

      currentStep = step;
    }
  </script>
</body>
</html>
