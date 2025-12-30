<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Pending Approval - SIBA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="../home.css">
  <style>
    .pending-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    .pending-card {
      background: white;
      border-radius: 20px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
      padding: 40px;
      max-width: 500px;
      text-align: center;
    }
    .pending-icon {
      font-size: 80px;
      color: #ffc107;
      margin-bottom: 20px;
    }
    .pending-title {
      font-size: 28px;
      font-weight: 700;
      color: #333;
      margin-bottom: 15px;
    }
    .pending-message {
      color: #666;
      font-size: 16px;
      line-height: 1.6;
      margin-bottom: 30px;
    }
  </style>
</head>
<body>
  <div class="pending-container">
    <div class="pending-card">
      <div class="pending-icon">
        <i class="fas fa-clock"></i>
      </div>
      <h1 class="pending-title">Registration Pending Approval</h1>
      <p class="pending-message">
        Thank you for registering! Your company registration is currently under review by our admin team. 
        You will be notified via email once your account has been approved.
      </p>
      <p class="pending-message">
        <strong>What happens next?</strong><br>
        • Our admin team will review your registration<br>
        • You'll receive an email notification when approved<br>
        • Once approved, you can log in to your company dashboard
      </p>
      <div class="d-flex gap-2 justify-content-center">
        <a href="login.php" class="btn btn-primary">
          <i class="fas fa-sign-in-alt me-2"></i>Go to Login
        </a>
        <a href="../index.php" class="btn btn-outline-secondary">
          <i class="fas fa-home me-2"></i>Back to Home
        </a>
      </div>
    </div>
  </div>
  
  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

