<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Login - SIBA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../home.css">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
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
              <a class="nav-link active" href="admin.php">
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
            <a href="#" class="btn btn-light" onclick="alert('Admin registration is not available. Please contact system administrator.')">
              <i class="fas fa-user-plus me-1"></i> Register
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
          <div class="card-header-title">Login</div>
          <div class="card-body">
            <div class="d-flex justify-content-center align-items-center p-3">
              <svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" fill="currentColor" class="bi bi-mortarboard-fill" viewBox="0 0 16 16">
                <path d="M8.211 2.047a.5.5 0 0 0-.422 0l-7.5 3.5a.5.5 0 0 0 .025.917l7.5 3a.5.5 0 0 0 .372 0L14 7.14V13a1 1 0 0 0-1 1v2h3v-2a1 1 0 0 0-1-1V6.739l.686-.275a.5.5 0 0 0 .025-.917z"/>
                <path d="M4.176 9.032a.5.5 0 0 0-.656.327l-.5 1.7a.5.5 0 0 0 .294.605l4.5 1.8a.5.5 0 0 0 .372 0l4.5-1.8a.5.5 0 0 0 .294-.605l-.5-1.7a.5.5 0 0 0-.656-.327L8 10.466z"/>
              </svg>
            </div>

            <!-- Google Login -->
            <button class="btn google-btn w-100 mb-3">
              <img src="https://www.svgrepo.com/show/355037/google.svg" alt="Google" class="google-icon">
              Continue with Google
            </button>

            <div class="text-center text-muted mb-3">or</div>

            <!-- User Type Selection (Hidden for Admin Login) -->
            <input type="hidden" name="userType" value="admin" checked>

            <!-- Login Form -->
            <form id="loginForm">
              <div class="mb-3">
                <label for="email" class="form-label">Email address</label>
                <input type="email" class="form-control" id="email" placeholder="you@example.com" required>
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" placeholder="Enter password" required>
              </div>
              <div class="mb-3 text-end">
                <a href="forgot-password.php" class="text-decoration-none" style="color: #667eea;">Forgot Password?</a>
              </div>
              <button type="submit" class="btn btn-primary w-100">Log In</button>
            </form>

            <div id="loginMessage" class="alert mt-3" style="display: none;"></div>

            <p class="text-center mt-3">Admin registration is not available. Contact system administrator.</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  
  <script>
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      
      const email = document.getElementById('email').value;
      const password = document.getElementById('password').value;
      const userType = 'admin'; // Always admin for this page
      
      const messageDiv = document.getElementById('loginMessage');
      const submitBtn = document.querySelector('button[type="submit"]');
      
      // Show loading state
      submitBtn.disabled = true;
      submitBtn.textContent = 'Logging in...';
      messageDiv.style.display = 'none';
      
      try {
        let endpoint = '';
        if (userType === 'student') {
          endpoint = '../student/backend/login.php';
        } else if (userType === 'company') {
          endpoint = '../company/backend/login.php';
        } else if (userType === 'admin') {
          endpoint = 'backend/login.php';
        }
        
        const response = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({ email, password })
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
              window.location.href = '../company/company-dashboard.php';
            } else if (userType === 'admin') {
              window.location.href = 'admin-dashboard.php';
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
        submitBtn.textContent = 'Log In';
      }
    });
  </script>
</body>
</html>
