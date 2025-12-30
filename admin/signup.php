<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Signup - SIBA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Google Icon -->
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="../home.css">
</head>
<body>
  <!-- Navigation Header -->
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: #011c38">
      <div class="container-fluid">
        <a class="navbar-brand" href="../index.php"><i class="fas fa-user-shield"></i> SIBA</a>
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
              <a class="nav-link" href="../company/company.php">
                <i class="fas fa-building me-1"></i> Company
              </a>
            </li>
            <!-- <li class="nav-item">
              <a class="nav-link active" href="Admin.html">
                <i class="fas fa-user-shield me-1"></i> Admin
              </a>
            </li> -->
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
            <button onclick="history.back()" class="btn btn-outline-light">
              <i class="fas fa-arrow-left me-1"></i> Back
            </button>
            <a href="login.php" class="btn btn-light">
              <i class="fas fa-sign-in-alt me-1"></i> Login
            </a>
          </div>
        </div>
      </div>
    </nav>
  </header>
  <div class="container mt-5">
    <div class="row justify-content-center">
      <div class="col-md-6">
        <div class="card shadow rounded-4">
          <div class="card-body">
            <div class="d-flex justify-content-center align-items-center p-4">
              <svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" fill="currentColor" class="bi bi-mortarboard-fill" viewBox="0 0 16 16">
                <path d="M8.211 2.047a.5.5 0 0 0-.422 0l-7.5 3.5a.5.5 0 0 0 .025.917l7.5 3a.5.5 0 0 0 .372 0L14 7.14V13a1 1 0 0 0-1 1v2h3v-2a1 1 0 0 0-1-1V6.739l.686-.275a.5.5 0 0 0 .025-.917z"/>
                <path d="M4.176 9.032a.5.5 0 0 0-.656.327l-.5 1.7a.5.5 0 0 0 .294.605l4.5 1.8a.5.5 0 0 0 .372 0l4.5-1.8a.5.5 0 0 0 .294-.605l-.5-1.7a.5.5 0 0 0-.656-.327L8 10.466z"/>
              </svg>
            </div>
            <h3 class="card-title text-center mb-4 p-2 mt-0 rounded">Sign Up</h3>

            <!-- Continue with Google -->
            <button class="btn google-btn w-100 mb-3">
              <img src="https://www.svgrepo.com/show/355037/google.svg" alt="Google" width="20" class="google-icon">
              Continue with Google
            </button>

            <!-- Divider -->
            <div class="text-center mb-3 text-muted">or</div>

            <!-- User Type Selection -->
            <div class="mb-3">
              <label class="form-label">Register as</label>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="userType" id="student" value="student" checked>
                <label class="form-check-label" for="student">Student</label>
              </div>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="userType" id="company" value="company">
                <label class="form-check-label" for="company">Company</label>
              </div>
            </div>

            <!-- Form Starts -->
            <form class="form" id="signupForm">
              <div class="mb-3">
                <label for="name" class="form-label">Full Name</label>
                <input type="text" class="form-control" id="name" placeholder="John Doe" required>
              </div>
              
              <!-- Student-specific fields -->
              <div id="studentFields">
                <div class="mb-3">
                  <label class="form-label d-block">Gender</label>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="gender" id="male" value="male">
                    <label class="form-check-label" for="male">Male</label>
                  </div>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="gender" id="female" value="female">
                    <label class="form-check-label" for="female">Female</label>
                  </div>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="gender" id="other" value="other">
                    <label class="form-check-label" for="other">Other</label>
                  </div>
                </div>
              </div>

              <!-- Company-specific fields -->
              <div id="companyFields" style="display: none;">
                <div class="mb-3">
                  <label for="company_name" class="form-label">Company Name</label>
                  <input type="text" class="form-control" id="company_name" placeholder="Your Company Name">
                </div>
                <div class="mb-3">
                  <label for="industry" class="form-label">Industry</label>
                  <input type="text" class="form-control" id="industry" placeholder="e.g., Technology, Healthcare">
                </div>
                <div class="mb-3">
                  <label for="website" class="form-label">Website (Optional)</label>
                  <input type="url" class="form-control" id="website" placeholder="https://yourcompany.com">
                </div>
              </div>

              <div class="mb-3">
                <label for="email" class="form-label">Email address</label>
                <input type="email" class="form-control" id="email" placeholder="you@example.com" required>
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" placeholder="at least 6 characters" required>
              </div>
              <div class="mb-3">
                <label for="confirmPassword" class="form-label">Confirm Password</label>
                <input type="password" class="form-control" id="confirmPassword" required>
              </div>
              <button type="submit" class="btn btn-primary w-100">Create Account</button>
            </form>

            <div id="signupMessage" class="alert mt-3" style="display: none;"></div>

            <p class="text-center mt-3">Already have an account? <a href="login.php">Log in</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  
  <script>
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
      
      // Validate passwords match
      if (password !== confirmPassword) {
        messageDiv.className = 'alert alert-danger mt-3';
        messageDiv.textContent = 'Passwords do not match!';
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
          const gender = document.querySelector('input[name="gender"]:checked')?.value;
          if (!gender) {
            messageDiv.className = 'alert alert-danger mt-3';
            messageDiv.textContent = 'Please select your gender.';
            messageDiv.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create Account';
            return;
          }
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
        
        const response = await fetch(`/api/auth/${userType}/register`, {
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
              window.location.href = '/student-dashboard';
            } else if (userType === 'company') {
              window.location.href = '/company-dashboard';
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
