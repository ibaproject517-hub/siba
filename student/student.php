<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CareerBridge - Student</title>
  <script src="../home.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="../home.css">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
    crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"
    integrity="sha512-ZwR1/gSZM3ai6vCdI+LVF1zSq/5HznD3ZSTk7kajkaj4D292NLuduDCO1c/NT8Id+jE58KYLKT7hXnbtryGmMg=="
    crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <style>
    /* Hero Section Styles */
    .hero-section {
      background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
      min-height: 100vh;
      position: relative;
      overflow: hidden;
      display: flex;
      align-items: center;
    }

    .hero-container {
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
      z-index: 2;
      position: relative;
    }

    .hero-content {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
      align-items: center;
    }

    .hero-text {
      color: white;
    }

    .hero-title {
      font-size: 3.5rem;
      font-weight: 800;
      line-height: 1.2;
      margin-bottom: 1.5rem;
      text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    .gradient-text {
      background: linear-gradient(45deg, #00d4ff, #00ff88, #00d4ff);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      animation: shimmer 2s ease-in-out infinite;
    }

    @keyframes shimmer {
      0%, 100% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
    }

    .hero-subtitle {
      font-size: 1.3rem;
      line-height: 1.7;
      margin-bottom: 2rem;
      opacity: 0.95;
      font-weight: 400;
      text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }

    .hero-buttons {
      display: flex;
      gap: 20px;
      margin-bottom: 3rem;
    }

    .hero-btn {
      padding: 15px 30px;
      border-radius: 50px;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.3s ease;
      border: 2px solid transparent;
    }

    .hero-btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }

    .btn-primary {
      background: linear-gradient(45deg, #00d4ff, #00ff88);
      color: #1e3c72;
      border: none;
      font-weight: 700;
    }

    .btn-outline-light {
      background: transparent;
      color: white;
      border: 2px solid white;
      font-weight: 600;
    }

    .btn-outline-light:hover {
      background: white;
      color: #1e3c72;
    }

    .hero-stats {
      display: flex;
      gap: 40px;
      margin-top: 2rem;
      padding-top: 2rem;
      border-top: 1px solid rgba(255,255,255,0.2);
    }

    .stat-item {
      text-align: center;
      background: rgba(255,255,255,0.1);
      padding: 20px;
      border-radius: 15px;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255,255,255,0.2);
    }

    .stat-item h3 {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      color: #00d4ff;
      text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    .stat-item p {
      font-size: 1rem;
      opacity: 0.95;
      font-weight: 600;
      text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }

    .hero-visual {
      position: relative;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .floating-cards {
      position: absolute;
      width: 100%;
      height: 100%;
    }

    .floating-card {
      position: absolute;
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(15px);
      border: 1px solid rgba(255, 255, 255, 0.3);
      border-radius: 20px;
      padding: 25px;
      color: white;
      text-align: center;
      animation: float 6s ease-in-out infinite;
      box-shadow: 0 8px 32px rgba(0,0,0,0.1);
    }

    .floating-card i {
      font-size: 2.5rem;
      margin-bottom: 12px;
      display: block;
      color: #00d4ff;
    }

    .floating-card span {
      font-size: 1rem;
      font-weight: 700;
      text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }

    .card-1 {
      top: 10%;
      left: 10%;
      animation-delay: 0s;
    }

    .card-2 {
      top: 20%;
      right: 10%;
      animation-delay: 1.5s;
    }

    .card-3 {
      bottom: 30%;
      left: 5%;
      animation-delay: 3s;
    }

    .card-4 {
      bottom: 10%;
      right: 20%;
      animation-delay: 4.5s;
    }

    @keyframes float {
      0%, 100% { transform: translateY(0px) rotate(0deg); }
      50% { transform: translateY(-20px) rotate(5deg); }
    }

    .hero-image {
      z-index: 1;
      position: relative;
    }

    .hero-image img {
      width: 100%;
      max-width: 500px;
      border-radius: 20px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    }

    .hero-wave {
      position: absolute;
      bottom: 0;
      left: 0;
      width: 100%;
      height: 80px;
      z-index: 1;
    }

    .hero-wave svg {
      width: 100%;
      height: 100%;
      fill: #f8f9fa;
    }

    /* Dashboard Section Styles */
    .dashboard-section {
      padding: 2rem 0;
      background: #f8f9fa;
      min-height: 100vh;
    }

    /* Search Section Styles */
    .search-section {
      background: white;
      padding: 2rem 0;
      border-bottom: 1px solid #e9ecef;
    }

    .search-container {
      position: relative;
    }

    .search {
      display: flex;
      align-items: center;
      padding: 15px 20px;
      gap: 12px;
      border: 2px solid #e9ecef;
      border-radius: 50px;
      background: white;
      box-shadow: 0 4px 20px rgba(0,0,0,0.1);
      transition: all 0.3s ease;
    }

    .search:focus-within {
      border-color: #007bff;
      box-shadow: 0 4px 20px rgba(0,123,255,0.2);
    }

    .search i {
      color: #6c757d;
      font-size: 18px;
    }

    .search input {
      border: none;
      outline: none;
      width: 100%;
      font-size: 16px;
      color: #2c3e50;
      font-weight: 500;
    }

    .search input::placeholder {
      color: #6c757d;
      font-weight: 400;
    }

    /* Internship Grid */
    .internship-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
      margin-bottom: 2rem;
    }

    .internship-card {
      background: white;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .internship-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }

    .card-image {
      height: 120px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      overflow: hidden;
    }

    .card-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .card-content {
      padding: 20px;
    }

    .card-title {
      font-size: 18px;
      font-weight: 600;
      margin-bottom: 10px;
      color:rgb(252, 255, 255);
    }

    .card-details {
      display: flex;
      flex-direction: column;
      gap: 5px;
      margin-bottom: 15px;
    }

    .card-detail {
      display: flex;
      align-items: center;
      gap: 8px;
      color: #6c757d;
      font-size: 14px;
    }

    .card-detail i {
      color: #007bff;
    }

    .apply-btn {
      width: 100%;
      background: #ffc107;
      color: #212529;
      border: none;
      padding: 12px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.3s ease;
    }

    .apply-btn:hover {
      background: #e0a800;
    }

    /* Dashboard Cards */
    .dashboard-card {
      background: white;
      border-radius: 15px;
      padding: 25px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      height: 100%;
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    .card-header h5 {
      color: #2c3e50;
      font-weight: 600;
    }

    .chart-legend {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .legend-item {
      display: flex;
      align-items: center;
      gap: 5px;
      font-size: 12px;
      color: #6c757d;
    }

    .legend-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
    }

    .legend-dot.materials {
      background: #6f42c1;
    }

    .legend-dot.exams {
      background: #e83e8c;
    }

    .semester-select {
      border: 1px solid #ddd;
      border-radius: 5px;
      padding: 5px 10px;
      font-size: 12px;
    }

    .chart-container {
      height: 250px;
      position: relative;
    }

    /* Tasks Section */
    .tasks-section {
      margin-bottom: 30px;
      padding-bottom: 20px;
      border-bottom: 1px solid #e9ecef;
    }

    .tasks-section h5 {
      color: #2c3e50;
      font-weight: 600;
    }

    .tasks-section h2 {
      color: #2c3e50;
      font-weight: 700;
    }

    .books-icon {
      width: 60px;
      height: 60px;
      border-radius: 10px;
    }

    /* Achievements Section */
    .achievements-section h5 {
      color: #2c3e50;
      font-weight: 600;
    }

    .achievement-progress {
      background: #e9ecef;
      color: #6c757d;
      padding: 5px 10px;
      border-radius: 15px;
      font-size: 12px;
      font-weight: 600;
    }

    .achievements-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 15px;
    }

    .achievement-medal {
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 15px;
      border-radius: 10px;
      text-align: center;
      transition: transform 0.3s ease;
    }

    .achievement-medal:hover {
      transform: scale(1.05);
    }

    .achievement-medal i {
      font-size: 30px;
      margin-bottom: 8px;
    }

    .achievement-medal span {
      font-size: 12px;
      font-weight: 600;
    }

    .achievement-medal.gold {
      background: linear-gradient(135deg, #ffd700, #ffed4e);
      color: #8b6914;
    }

    .achievement-medal.silver {
      background: linear-gradient(135deg, #c0c0c0, #e8e8e8);
      color: #666;
    }

    .achievement-medal.gray {
      background: linear-gradient(135deg, #6c757d, #adb5bd);
      color: white;
    }

    .achievement-medal.light-gray {
      background: linear-gradient(135deg, #f8f9fa, #e9ecef);
      color: #6c757d;
    }

    /* Button Styles */
    .btn-primary {
      background: #007bff;
      border-color: #007bff;
      border-radius: 8px;
      font-weight: 600;
    }

    .btn-outline-primary {
      border-color: #007bff;
      color: #007bff;
      border-radius: 8px;
      font-weight: 600;
    }

    /* Responsive Design */
    @media (max-width: 1200px) {
      .hero-content {
        gap: 40px;
      }
      
      .hero-title {
        font-size: 3rem;
      }
    }

    @media (max-width: 992px) {
      .hero-content {
        grid-template-columns: 1fr;
        gap: 40px;
        text-align: center;
      }
      
      .hero-title {
        font-size: 2.8rem;
      }
      
      .hero-stats {
        justify-content: center;
        flex-wrap: wrap;
        gap: 20px;
      }
      
      .floating-cards {
        display: none;
      }
      
      .search-section {
        padding: 1.5rem 0;
      }
    }

    @media (max-width: 768px) {
      .hero-section {
        min-height: 80vh;
        padding: 2rem 0;
      }
      
      .hero-title {
        font-size: 2.2rem;
      }
      
      .hero-subtitle {
        font-size: 1.1rem;
      }
      
      .hero-buttons {
        flex-direction: column;
        align-items: center;
        gap: 15px;
      }
      
      .hero-btn {
        width: 250px;
      }
      
      .hero-stats {
        flex-direction: column;
        gap: 15px;
        margin-top: 1.5rem;
        padding-top: 1.5rem;
      }
      
      .stat-item {
        padding: 15px;
      }
      
      .stat-item h3 {
        font-size: 2rem;
      }
      
      .search-section {
        padding: 1rem 0;
      }
      
      .search {
        padding: 12px 16px;
      }
      
      .search input {
        font-size: 14px;
      }
      
      .internship-grid {
        grid-template-columns: 1fr;
        gap: 15px;
      }
      
      .chart-legend {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
      }
      
      .achievements-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
      }
      
      .achievement-medal {
        padding: 12px;
      }
      
      .achievement-medal i {
        font-size: 24px;
      }
      
      .achievement-medal span {
        font-size: 11px;
      }
    }

    @media (max-width: 576px) {
      .hero-section {
        min-height: 70vh;
        padding: 1.5rem 0;
      }
      
      .hero-container {
        padding: 0 15px;
      }
      
      .hero-title {
        font-size: 1.8rem;
        line-height: 1.3;
      }
      
      .hero-subtitle {
        font-size: 1rem;
        margin-bottom: 1.5rem;
      }
      
      .hero-btn {
        width: 200px;
        padding: 12px 20px;
        font-size: 14px;
      }
      
      .hero-stats {
        margin-top: 1rem;
        padding-top: 1rem;
      }
      
      .stat-item {
        padding: 12px;
      }
      
      .stat-item h3 {
        font-size: 1.8rem;
      }
      
      .stat-item p {
        font-size: 0.9rem;
      }
      
      .search-section {
        padding: 0.8rem 0;
      }
      
      .search {
        padding: 10px 14px;
        border-radius: 25px;
      }
      
      .search input {
        font-size: 13px;
      }
      
      .search input::placeholder {
        font-size: 13px;
      }
      
      .dashboard-section {
        padding: 1rem 0;
      }
      
      .dashboard-card {
        padding: 15px;
        margin-bottom: 1rem;
      }
      
      .card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
      }
      
      .card-header h5 {
        font-size: 1.1rem;
      }
      
      .chart-container {
        height: 200px;
      }
      
      .achievements-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
      }
      
      .achievement-medal {
        padding: 8px;
      }
      
      .achievement-medal i {
        font-size: 18px;
        margin-bottom: 5px;
      }
      
      .achievement-medal span {
        font-size: 9px;
      }
      
      .card-title {
        font-size: 16px;
      }
      
      .card-detail {
        font-size: 13px;
      }
      
      .apply-btn {
        padding: 10px;
        font-size: 14px;
      }
    }

    @media (max-width: 400px) {
      .hero-title {
        font-size: 1.6rem;
      }
      
      .hero-subtitle {
        font-size: 0.95rem;
      }
      
      .hero-btn {
        width: 180px;
        padding: 10px 16px;
        font-size: 13px;
      }
      
      .stat-item h3 {
        font-size: 1.6rem;
      }
      
      .stat-item p {
        font-size: 0.85rem;
      }
      
      .search {
        padding: 8px 12px;
      }
      
      .search input {
        font-size: 12px;
      }
      
      .search input::placeholder {
        font-size: 12px;
      }
    }
  </style>

</head>

<body>
  <!-- Home Student Page appears from here -->
  <!-- header -->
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
            <!-- <li class="nav-item">
              <a class="nav-link" href="../admin/Admin.html">
                <i class="fas fa-user-shield me-1"></i> Admin
              </a>
            </li> -->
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
            <div class="dropdown">
              <button class="btn btn-outline-light dropdown-toggle px-3 py-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-sign-in-alt me-1"></i> Login
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><h6 class="dropdown-header">Choose Login Type</h6></li>
                <li><a class="dropdown-item" href="login.php"><i class="fas fa-user-graduate me-2"></i>Student Login</a></li>
                <li><a class="dropdown-item" href="../company/login.php"><i class="fas fa-building me-2"></i>Company Login</a></li>
                <li><hr class="dropdown-divider"></li>
                <!-- <li><a class="dropdown-item" href="../admin/login.html"><i class="fas fa-user-shield me-2"></i>Admin Login</a></li> -->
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
                <li><hr class="dropdown-divider"></li>
                <!-- <li><a class="dropdown-item" href="../admin/signup.html"><i class="fas fa-user-shield me-2"></i>Admin</a></li> -->
              </ul>
            </div>
          </div>
        </div>
      </div>
    </nav>
  </header>
  <!-- Modern Hero Section -->
  <section class="hero-section">
    <div class="hero-container">
      <div class="hero-content">
        <div class="hero-text">
          <h1 class="hero-title">
            <span class="gradient-text">Amazing</span> Career Opportunities
            <br>Await You!
          </h1>
          <p class="hero-subtitle">
            Discover incredible internship opportunities in top companies and kickstart your career journey with hands-on experience in your field of interest.
          </p>
          <div class="hero-buttons">
            <a href="signup.php" class="btn btn-primary btn-lg hero-btn">
              <i class="fas fa-rocket me-2"></i>Get Started
            </a>
            <a href="login.php" class="btn btn-outline-light btn-lg hero-btn">
              <i class="fas fa-sign-in-alt me-2"></i>Sign In
            </a>
      </div>
          <div class="hero-stats">
            <div class="stat-item">
              <h3>500+</h3>
              <p>Top Companies</p>
          </div>
            <div class="stat-item">
              <h3>1000+</h3>
              <p>Internships</p>
        </div>
            <div class="stat-item">
              <h3>95%</h3>
              <p>Success Rate</p>
            </div>
          </div>
        </div>
        <div class="hero-visual">
          <div class="floating-cards">
            <div class="floating-card card-1">
              <i class="fas fa-code"></i>
              <span>Tech & Development</span>
            </div>
            <div class="floating-card card-2">
              <i class="fas fa-palette"></i>
              <span>Design & Creative</span>
          </div>
            <div class="floating-card card-3">
              <i class="fas fa-chart-line"></i>
              <span>Business & Marketing</span>
        </div>
            <div class="floating-card card-4">
              <i class="fas fa-database"></i>
              <span>Data & Analytics</span>
      </div>
          </div>
          <div class="hero-image">
            <img src="../assets/images/career-success.jpg" alt="Career Success">
          </div>
        </div>
      </div>
    </div>
    <div class="hero-wave">
      <svg viewBox="0 0 1200 120" preserveAspectRatio="none">
        <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z"></path>
      </svg>
    </div>
  </section>

  <!-- Search Bar Section -->
  <!-- <section class="search-section">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
          <div class="search-container">
            <div class="search">
              <i class="bi bi-search"></i>
              <input type="text" id="search" placeholder="Search internships by title, company, or location">
          </div>
        </div>
        </div>
      </div>
    </div>
  </section> -->
        <div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasNavbar"
          aria-labelledby="offcanvasNavbarLabel">
          <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="offcanvasNavbarLabel"><i class="bi bi-duffle"></i>SIBA student - Dashboard
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
          </div>
          <div class="offcanvas-body">
            <ul class="navbar-nav justify-content-end flex-grow-1 pe-0">
              <li class="nav-item navitem">
                <a class="nav-link link" href="#"><i class="bi bi-person-fill"></i> Profile</a>
              </li>
              <li class="nav-item navitem">
                <a class="nav-link link" href="#"><i class="bi bi-bell-fill"></i> Notifications</a>
              </li>
              <li class="nav-item navitem">
                <a class="nav-link link" href="joblisting.php"><i
                    class="bi bi-briefcase-fill"></i> Internships</a>
              </li>
              <li class="nav-item navitem">
                <a class="nav-link link" href="#"><i class="bi bi-envelope-paper-fill"></i> Application</a>
              </li>
              <li class="nav-item navitem">
                <a class="nav-link link" href="#"><i class="bi bi-gear-fill"></i> Settings</a>
              </li>
            <li class="nav-item navitem">
                <a class="nav-link link" href="faqs.php"><i class="bi bi-question-circle-fill"></i> FAQs</a>
            </li>
            </ul>
          </div>
        </div>
      </div>
    </nav>
  </header>


  <!-- Profile Section contents -->



  <!-- <section class="dashboard-section">
    <div class="container-fluid">
      <div class="container"> -->
        <!-- Active Internships Section -->
        <!-- <div class="row mb-4">
          <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3"> -->
              <!-- <h4 class="mb-0">Active Internships</h4> -->
              <!-- <div class="d-flex gap-2">
                <button id="show-less-btn" class="btn btn-outline-primary btn-sm" style="display: none;">Show Less</button>
                <button id="see-all-btn" class="btn btn-primary btn-sm">See All</button>
          </div> -->
        <!-- </div> -->
            <!-- <div class="internship-grid" id="studentInternships">
                <!-- Internships will be loaded here dynamically -->
            <!-- </div> --> 
          <!-- </div>
        </div> -->

        <!-- Dashboard Cards Row -->
        <!-- <div class="row"> -->
          <!-- Learning Activity Chart -->
          <!-- <div class="col-12 col-md-6 mb-4">
            <div class="dashboard-card">
              <div class="card-header">
                <h5 class="mb-0">Learning Activity</h5>
                <div class="chart-legend">
                  <span class="legend-item">
                    <span class="legend-dot materials"></span> Materials
                  </span>
                  <span class="legend-item">
                    <span class="legend-dot exams"></span> Exams
                  </span>
                  <select class="semester-select">
                    <option>3rd semester</option>
                  </select>
                </div>
              </div>
              <div class="chart-container">
                  <canvas id="lineChart"></canvas>
                </div>
              </div>
                    </div> -->

          <!-- Tasks and Achievements
          <div class="col-12 col-md-6 mb-4">
            <div class="dashboard-card"> -->
              <!-- Total Tasks -->
              <!-- <div class="tasks-section">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <h5 class="mb-1">Total Tasks</h5>
                    <h2 class="mb-0">10+</h2>
                  </div>
                  <img src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" 
                       alt="Books" class="books-icon">
                    </div>
                    </div> -->

              <!-- Achievements -->
              <!-- <div class="achievements-section">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h5 class="mb-0">Achievements</h5>
                  <span class="achievement-progress">2/4</span>
                  </div>
                <div class="achievements-grid">
                  <div class="achievement-medal gold">
                    <i class="fas fa-medal"></i>
                    <span>Complete 5</span>
                </div>
                  <div class="achievement-medal silver">
                    <i class="fas fa-medal"></i>
                    <span>Available</span>
                  </div>
                  <div class="achievement-medal gray">
                    <i class="fas fa-medal"></i>
                    <span>Complete</span>
                  </div>
                  <div class="achievement-medal light-gray">
                    <i class="fas fa-medal"></i>
                    <span>Clear 10</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div> -->
              <!-- </div>
            </div>
  </section> -->

  <!-- Internship Overview Section -->
  <section style="padding: 60px 20px; background-color: #f8f9fa;">
    <div style="max-width: 1200px; margin: 0 auto;">
      <h2 style="text-align:center; margin-bottom: 50px; color:#333; font-size:36px; font-weight:700;">Internship Overview</h2>
      <div style="display:flex; flex-direction:column; gap:24px;">
        <div data-policy="what-is" style="background:#fff; border-radius:16px; box-shadow:0 4px 12px rgba(0,0,0,0.1); overflow:hidden; cursor:pointer; transition:transform 0.3s ease, box-shadow 0.3s ease; display:flex; align-items:center;">
          <div style="width:280px; height:180px; flex-shrink:0; overflow:hidden; background:linear-gradient(135deg, #e3f2fd, #bbdefb); display:flex; align-items:center; justify-content:center;">
            <img src="https://images.unsplash.com/photo-1434030216411-0b793f4b4173?q=80&w=800&auto=format&fit=crop" alt="Internship concept" style="width:100%; height:100%; object-fit:cover; opacity:0.85;" />
          </div>
          <div style="padding:24px; flex:1;">
            <h4 style="color:#007bff; margin:0 0 10px 0; font-size:20px; font-weight:700;">What is an Internship?</h4>
            <p style="font-size:15px; color:#555; margin:0; line-height:1.6;">
              Short-term practical training that builds real-world skills and bridges theory with professional work.
            </p>
          </div>
        </div>

        <div data-policy="eligibility" style="background:#fff; border-radius:16px; box-shadow:0 4px 12px rgba(0,0,0,0.1); overflow:hidden; cursor:pointer; transition:transform 0.3s ease, box-shadow 0.3s ease; display:flex; align-items:center;">
          <div style="width:280px; height:180px; flex-shrink:0; overflow:hidden; background:linear-gradient(135deg, #fff3e0, #ffe0b2); display:flex; align-items:center; justify-content:center;">
            <img src="https://images.unsplash.com/photo-1554224155-6726b3ff858f?q=80&w=800&auto=format&fit=crop" alt="Eligibility criteria" style="width:100%; height:100%; object-fit:cover; opacity:0.85;" />
          </div>
          <div style="padding:24px; flex:1;">
            <h4 style="color:#007bff; margin:0 0 10px 0; font-size:20px; font-weight:700;">Eligibility Criteria</h4>
            <p style="font-size:15px; color:#555; margin:0; line-height:1.6;">
              3rd year (4-year) or 2nd semester (2-year). Duration: 6–8 weeks. No ongoing course or FYP.
            </p>
          </div>
        </div>

        <div data-policy="where" style="background:#fff; border-radius:16px; box-shadow:0 4px 12px rgba(0,0,0,0.1); overflow:hidden; cursor:pointer; transition:transform 0.3s ease, box-shadow 0.3s ease; display:flex; align-items:center;">
          <div style="width:280px; height:180px; flex-shrink:0; overflow:hidden; background:linear-gradient(135deg, #e8f5e9, #c8e6c9); display:flex; align-items:center; justify-content:center;">
            <img src="https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?q=80&w=800&auto=format&fit=crop" alt="Internship location" style="width:100%; height:100%; object-fit:cover; opacity:0.85;" />
          </div>
          <div style="padding:24px; flex:1;">
            <h4 style="color:#007bff; margin:0 0 10px 0; font-size:20px; font-weight:700;">Internship Type</h4>
            <p style="font-size:15px; color:#555; margin:0; line-height:1.6;">
              On-site or remote in registered organizations. Self-found internships allowed with prior approval.
            </p>
          </div>
        </div>

        <div data-policy="behaviour" style="background:#fff; border-radius:16px; box-shadow:0 4px 12px rgba(0,0,0,0.1); overflow:hidden; cursor:pointer; transition:transform 0.3s ease, box-shadow 0.3s ease; display:flex; align-items:center;">
          <div style="width:280px; height:180px; flex-shrink:0; overflow:hidden; background:linear-gradient(135deg, #f3e5f5, #e1bee7); display:flex; align-items:center; justify-content:center;">
            <img src="https://images.unsplash.com/photo-1552664730-d307ca884978?q=80&w=800&auto=format&fit=crop" alt="Professional behaviour" style="width:100%; height:100%; object-fit:cover; opacity:0.85;" />
          </div>
          <div style="padding:24px; flex:1;">
            <h4 style="color:#007bff; margin:0 0 10px 0; font-size:20px; font-weight:700;">Professional Etiquette</h4>
            <p style="font-size:15px; color:#555; margin:0; line-height:1.6;">
              Be punctual, respectful, and responsible—represent the university with integrity and a positive attitude.
            </p>
          </div>
        </div>
      </div>
    </div>
    <style>
      [data-policy]:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.15) !important;
      }
      @media (max-width: 768px) {
        [data-policy] {
          flex-direction: column !important;
        }
        [data-policy] > div:first-child {
          width: 100% !important;
          height: 200px !important;
        }
      }
    </style>
  </section>

  <!-- Policy Details Modal -->
  <div class="modal fade" id="policyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="policyModalTitle">Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body" id="policyModalBody"></div>
      </div>
    </div>
  </div>

  <!-- FAQs Section - Link to separate page -->
  <section style="padding:40px; background:#fff; text-align:center;">
    <div class="container">
      <h2 style="color:#333; margin-bottom:20px; font-size:32px; font-weight:700;">Have Questions?</h2>
      <p style="color:#666; margin-bottom:30px; font-size:18px;">Find answers to frequently asked questions about internships</p>
      <a href="faqs.php" class="btn btn-primary btn-lg" style="padding:12px 30px; border-radius:8px; font-weight:600; text-decoration:none;">
        <i class="fas fa-question-circle me-2"></i>View FAQs
      </a>
    </div>
  </section>

  <div class="container-fluid w-100 p-0 m-0" style="margin: 0 !important; padding: 0 !important;">

    <!-- Footer -->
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
                <a href="../student/login.php" class="text-white">Login</a>
              </p>
              
              <p>
                <a href="../student/signup.php" class="text-white">Signup</a>
              </p>
            </div>
            
            <!-- <div class="col-md-3 col-lg-2 col-xl-2 mx-auto mb-4">
              <h6 class="text-uppercase fw-bold">Resources</h6>
              <hr class="mb-4 mt-0 d-inline-block mx-auto"
                style="width: 60px; background-color: #7c4dff; height: 2px" />
              <p>
                <a href="#!" class="text-white">Career Tips</a>
              </p>
              <p>
                <a href="#!" class="text-white">Success Stories</a>
              </p>
              <p>
                <a href="#!" class="text-white">FAQ</a>
              </p>
            </div>
             -->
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
    // Global variables
    let allInternships = [];
    let filteredInternships = [];
    let isShowingAll = false;
    const initialLimit = 3;

    // Check if user is logged in and redirect to dashboard
    document.addEventListener('DOMContentLoaded', function() {
      const token = localStorage.getItem('token');
      const userData = JSON.parse(localStorage.getItem('userData') || '{}');
      
      if (token && userData.userType === 'student') {
        // Redirect to PHP dashboard
        window.location.href = 'student-dashboard.php';
        return;
      }
      
      // If not logged in, show public student page
      loadStudentInternships();
      initializeSearch();
      initializeButtons();
      initializeChart();
    });

    // Initialize search functionality
    function initializeSearch() {
      const searchInput = document.getElementById('search');
      searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        filterInternships(searchTerm);
      });
    }

    // Initialize button functionality
    function initializeButtons() {
      const seeAllBtn = document.getElementById('see-all-btn');
      const showLessBtn = document.getElementById('show-less-btn');

      seeAllBtn.addEventListener('click', function() {
        showAllInternships();
      });

      showLessBtn.addEventListener('click', function() {
        showLessInternships();
      });
    }

    // Filter internships based on search term
    function filterInternships(searchTerm) {
      if (!searchTerm) {
        filteredInternships = [...allInternships];
      } else {
        filteredInternships = allInternships.filter(internship => 
          internship.title.toLowerCase().includes(searchTerm) ||
          internship.type.toLowerCase().includes(searchTerm) ||
          internship.location.toLowerCase().includes(searchTerm) ||
          internship.industry.toLowerCase().includes(searchTerm)
        );
      }
      
      displayInternships();
    }

    // Show all internships
    function showAllInternships() {
      isShowingAll = true;
      document.getElementById('see-all-btn').style.display = 'none';
      document.getElementById('show-less-btn').style.display = 'inline-block';
      displayInternships();
    }

    // Show limited internships
    function showLessInternships() {
      isShowingAll = false;
      document.getElementById('see-all-btn').style.display = 'inline-block';
      document.getElementById('show-less-btn').style.display = 'none';
      displayInternships();
    }

    // Display internships
    function displayInternships() {
        const internshipsContainer = document.getElementById('studentInternships');
      const internshipsToShow = isShowingAll ? filteredInternships : filteredInternships.slice(0, initialLimit);
        
      if (internshipsToShow.length === 0) {
          internshipsContainer.innerHTML = `
          <div class="col-12 text-center py-5">
            <h5 class="text-muted">No internships found</h5>
            <p class="text-muted">Try adjusting your search criteria</p>
          </div>
          `;
          return;
        }

      internshipsContainer.innerHTML = '';
      
      internshipsToShow.forEach(internship => {
        const card = createInternshipCard(internship);
        internshipsContainer.appendChild(card);
      });
    }

    // Create internship card
    function createInternshipCard(internship) {
      const card = document.createElement('div');
      card.className = 'internship-card';
      
      // Get appropriate online image based on industry
      let imageSrc = getIndustryImage(internship.industry);
      
      card.innerHTML = `
        <div class="card-image">
          <img src="${imageSrc}" alt="${internship.title}" onerror="this.src='https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80'">
        </div>
        <div class="card-content">
          <h5 class="card-title">${internship.title}</h5>
          <div class="card-details">
            <div class="card-detail">
              <i class="fas fa-clock"></i>
              <span>${internship.type}</span>
            </div>
            <div class="card-detail">
              <i class="fas fa-map-marker-alt"></i>
              <span>${internship.location}</span>
            </div>
          </div>
            <button class="apply-btn" onclick="viewInternshipDetails(${internship.id})">Apply Now</button>
        </div>
      `;
      
      return card;
    }

    // Get industry-specific field-relevant image
    function getIndustryImage(industry) {
      const fieldImages = {
        'ui/ux': 'https://images.unsplash.com/photo-1558655146-d09347e92766?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'web development': 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'project management': 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'cybersecurity': 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'data science': 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'marketing': 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'design': 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'software': 'https://images.unsplash.com/photo-1517077304055-6e89abbf09b0?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'programming': 'https://images.unsplash.com/photo-1517077304055-6e89abbf09b0?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'coding': 'https://images.unsplash.com/photo-1517077304055-6e89abbf09b0?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'technology': 'https://images.unsplash.com/photo-1518709268805-4e9042af2176?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'business': 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'finance': 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'accounting': 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'sales': 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'human resources': 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'hr': 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'engineering': 'https://images.unsplash.com/photo-1581094794329-c8112a89af12?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'mechanical': 'https://images.unsplash.com/photo-1581094794329-c8112a89af12?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'electrical': 'https://images.unsplash.com/photo-1581094794329-c8112a89af12?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'civil': 'https://images.unsplash.com/photo-1581094794329-c8112a89af12?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'healthcare': 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'medical': 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'education': 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'teaching': 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'research': 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'science': 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'media': 'https://images.unsplash.com/photo-1598300042247-d088f8ab3a91?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'journalism': 'https://images.unsplash.com/photo-1598300042247-d088f8ab3a91?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'communication': 'https://images.unsplash.com/photo-1598300042247-d088f8ab3a91?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'law': 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'legal': 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'consulting': 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'operations': 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'logistics': 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'supply chain': 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'retail': 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'e-commerce': 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'startup': 'https://images.unsplash.com/photo-1559136555-9303baea8ebd?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80',
        'entrepreneurship': 'https://images.unsplash.com/photo-1559136555-9303baea8ebd?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80'
      };
      
      const industryLower = industry.toLowerCase();
      
      // Check for field-relevant keywords
      for (const [key, image] of Object.entries(fieldImages)) {
        if (industryLower.includes(key)) {
          return image;
        }
      }
      
      // Default professional image
      return 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80';
    }

    // Load internships from API
    async function loadStudentInternships() {
      try {
        const response = await fetch('../api/internships.php?limit=20');
        
        if (!response.ok) {
          throw new Error('Failed to load internships');
        }
        
        const data = await response.json();
        allInternships = data.data.internships || [];
        filteredInternships = [...allInternships];
        
        displayInternships();
        
      } catch (error) {
        console.error('Error loading internships:', error);
        const internshipsContainer = document.getElementById('studentInternships');
        internshipsContainer.innerHTML = `
          <div class="col-12 text-center py-5">
            <h5 class="text-muted">Failed to load internships</h5>
            <p class="text-muted">Please try again later.</p>
          </div>
        `;
      }
    }

    // Initialize learning activity chart
    function initializeChart() {
      const ctx = document.getElementById('lineChart').getContext('2d');
      
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: ['Aug', 'Sept', 'Oct', 'Nov', 'Dec', 'Jan'],
          datasets: [{
            label: 'Materials',
            data: [20, 35, 45, 55, 62, 70],
            borderColor: '#6f42c1',
            backgroundColor: 'rgba(111, 66, 193, 0.1)',
            fill: true,
            tension: 0.4
          }, {
            label: 'Exams',
            data: [15, 25, 35, 40, 45, 50],
            borderColor: '#e83e8c',
            backgroundColor: 'rgba(232, 62, 140, 0.1)',
            fill: true,
            tension: 0.4
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              max: 100,
              ticks: {
                stepSize: 20
              }
            }
          },
          elements: {
            point: {
              radius: 4,
              hoverRadius: 6
            }
          }
        }
      });
    }

    function viewInternshipDetails(internshipId) {
      // Check if user is logged in
      const token = localStorage.getItem('token');
      const userData = JSON.parse(localStorage.getItem('userData') || '{}');
      
      if (!token || userData.userType !== 'student') {
        alert('Please login as a student to view internship details and apply.');
        window.location.href = 'login.php';
        return;
      }
      
      // Redirect to internship details page
      window.location.href = `../internship-details.php?id=${internshipId}`;
    }

    // Policy modal: show details for clicked card only
    (function(){
      const titleEl = document.getElementById('policyModalTitle');
      const bodyEl = document.getElementById('policyModalBody');
      let modalInstance = null;
      document.addEventListener('click', function(e){
        const card = e.target.closest('[data-policy]');
        if(!card) return;
        const key = card.getAttribute('data-policy');
        const c = getContent(key);
        if(!c) return;
        titleEl.textContent = c.title;
        bodyEl.innerHTML = c.body;
        if(!modalInstance){ modalInstance = new bootstrap.Modal(document.getElementById('policyModal')); }
        modalInstance.show();
      });

      function getContent(key){
        switch(key){
          case 'what-is':
            return {
              title: 'What is an internship?',
              body: '<p>An internship is a short-term practical training opportunity that allows students to gain hands-on experience in a professional environment related to their field of study. It helps students bridge the gap between theoretical knowledge and workplace skills, enhancing their employability and career readiness.</p>'
            };
          case 'eligibility':
            return {
              title: 'Eligibility Criteria',
              body: '<ul style="margin-left:18px"><li>4-year degree: student should be in the third year.</li><li>2-year degree: student should be in the second semester.</li><li>No course or Final Year Project (FYP) during the internship.</li><li>Complete 6–8 weeks in a registered organization.</li></ul>'
            };
          case 'where':
            return {
              title: 'Where can the internship be done?',
              body: '<p>Internships can be completed in registered organizations, firms, or industries aligned with the student's area of study. Students may choose:</p><ul style="margin-left:18px"><li>On-site Internship (Physical)</li><li>Virtual Internship (Remote)</li></ul><p class="mb-1">Self-found internships are allowed if:</p><ul style="margin-left:18px"><li>The organization is registered</li><li>A reference letter is obtained from the Student Affairs Office (CDC) before starting</li></ul><p><strong>Note:</strong> Internships started without an official reference letter will not be accepted unless later approved by the respective Head of Department/Dean.</p>'
            };
          case 'behaviour':
            return {
              title: 'Expected Professional Behaviour',
              body: '<ul style="margin-left:18px"><li><strong>Professionalism</strong> – Be punctual, responsible, and respectful.</li><li><strong>Commitment</strong> – Perform assigned tasks diligently and meet deadlines.</li><li><strong>Integrity</strong> – Follow organizational rules and maintain confidentiality.</li><li><strong>Communication Skills</strong> – Keep clear and courteous communication.</li><li><strong>Positive Attitude</strong> – Show eagerness to learn, adapt, and contribute.</li></ul>'
            };
          default:
            return null;
        }
      }
    })();
  </script>
</body>

</html>