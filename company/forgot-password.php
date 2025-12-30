<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Forgot Password - SIBA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="../home.css">
  <style>
    .password-requirements {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 12px;
      margin-top: 8px;
      font-size: 13px;
    }
    .password-requirements ul {
      margin: 0;
      padding-left: 20px;
    }
    .password-requirements li {
      margin-bottom: 4px;
    }
    .text-success {
      color: #28a745 !important;
    }
    .text-danger {
      color: #dc3545 !important;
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
  </style>
</head>
<body>
  <div class="container mt-4">
    <div class="row justify-content-center">
      <div class="col-lg-6 col-md-8">
        <div class="card shadow rounded-4 p-4">
          <div class="text-center mb-4">
            <h1 class="card-title mb-2">Reset Your Password</h1>
            <p class="text-muted">Enter your email to receive an OTP code</p>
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
                <span class="input-group-text" id="togglePassword" style="cursor: pointer;">
                  <i class="fas fa-eye" id="passwordIcon"></i>
                </span>
              </div>
              <div class="password-requirements">
                <strong>Password Requirements:</strong>
                <ul class="list-unstyled mt-2">
                  <li id="req-length" class="text-danger">• At least 6 characters</li>
                  <li id="req-uppercase" class="text-danger">• One uppercase letter</li>
                  <li id="req-special" class="text-danger">• One special character</li>
                </ul>
              </div>
            </div>
            
            <div class="mb-3">
              <label for="confirmPassword" class="form-label">
                <i class="fas fa-lock me-2"></i>Confirm Password
              </label>
              <div class="input-group">
                <input type="password" class="form-control" id="confirmPassword" placeholder="Confirm your password" required>
                <span class="input-group-text" id="toggleConfirmPassword" style="cursor: pointer;">
                  <i class="fas fa-eye" id="confirmPasswordIcon"></i>
                </span>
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
        special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
      };
      
      document.getElementById('req-length').className = requirements.length ? 'text-success' : 'text-danger';
      document.getElementById('req-uppercase').className = requirements.uppercase ? 'text-success' : 'text-danger';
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
          verifiedOtp = otp;
          messageDiv.className = 'alert alert-success mt-3';
          messageDiv.textContent = data.message;
          messageDiv.style.display = 'block';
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
      otpInputs.forEach(id => document.getElementById(id).value = '');
      goToStep(1);
      document.getElementById('sendOtpBtn').click();
    });

    // Reset Password
    document.getElementById('resetPasswordBtn').addEventListener('click', async function() {
      const newPassword = document.getElementById('newPassword').value;
      const confirmPassword = document.getElementById('confirmPassword').value;
      const messageDiv = document.getElementById('messageDiv');
      const btn = this;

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
      document.getElementById('emailStep').style.display = 'none';
      document.getElementById('otpStep').style.display = 'none';
      document.getElementById('passwordStep').style.display = 'none';

      if (step === 1) {
        document.getElementById('emailStep').style.display = 'block';
      } else if (step === 2) {
        document.getElementById('otpStep').style.display = 'block';
        document.getElementById('emailDisplay').textContent = userEmail;
      } else if (step === 3) {
        document.getElementById('passwordStep').style.display = 'block';
      }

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

