<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us - CareerBridge</title>
  <link rel="stylesheet" href="../home.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
    crossorigin="anonymous"></script>

  <style>
    /* Fix body and html overflow issues */
    html, body {
      width: 100%;
      max-width: 100%;
      overflow-x: hidden;
      margin: 0;
      padding: 0;
    }

    body {
      padding-top: 70px !important;
    }

    /* Remove gap below navbar */
    header {
      margin-bottom: 0 !important;
      padding: 0;
    }

    header + section,
    header + .contact-hero {
      margin-top: 0 !important;
      padding-top: 0 !important;
    }

    /* Fix navbar container */
    .navbar .container-fluid {
      padding-left: 15px;
      padding-right: 15px;
    }

    /* Modern Contact Us Styles */
    .contact-hero {
      background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
      min-height: 60vh;
      display: flex;
      align-items: center;
      position: relative;
      overflow: hidden;
      margin: 0;
      padding: 0;
      width: 100%;
      max-width: 100%;
    }

    .contact-hero::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 600"><defs><pattern id="contactPattern" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="20" cy="20" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="30" r="1.5" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="70" r="2" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="1200" height="600" fill="url(%23contactPattern)"/></svg>');
      opacity: 0.3;
    }

    .contact-hero-content {
      position: relative;
      z-index: 2;
      text-align: center;
      color: white;
    }

    /* Remove left padding and margin from container in contact hero */
    .contact-hero .container-fluid {
      padding-left: 0 !important;
      padding-right: 0 !important;
      margin-left: 0 !important;
      margin-right: 0 !important;
    }

    .contact-hero .container {
      width: 100%;
      padding-left: 15px;
      padding-right: 15px;
    }

    .contact-hero h1 {
      font-size: 3.5rem;
      font-weight: 800;
      margin-bottom: 1rem;
      text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    .contact-hero p {
      font-size: 1.3rem;
      opacity: 0.9;
      margin-bottom: 2rem;
      text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }

    .contact-stats {
      display: flex;
      justify-content: center;
      gap: 60px;
      margin-top: 3rem;
    }

    .stat-box {
      text-align: center;
      background: rgba(255,255,255,0.1);
      padding: 25px;
      border-radius: 20px;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255,255,255,0.2);
    }

    .stat-box h3 {
      font-size: 2.5rem;
      font-weight: 700;
      color: #00d4ff;
      margin-bottom: 0.5rem;
    }

    .stat-box p {
      font-size: 1rem;
      font-weight: 600;
      opacity: 0.9;
    }

    /* Ensure all sections are full width */
    section {
      width: 100%;
      max-width: 100%;
      overflow-x: hidden;
    }

    .container, .container-fluid {
      width: 100%;
      max-width: 100%;
      padding-left: 15px;
      padding-right: 15px;
    }

    /* Contact Form Section */
    .contact-form-section {
      padding: 80px 0;
      background: #f8f9fa;
      width: 100%;
      max-width: 100%;
    }

    .form-container {
      background: white;
      border-radius: 20px;
      padding: 50px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.1);
      position: relative;
      overflow: hidden;
    }

    .form-container::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: linear-gradient(90deg, #00d4ff, #00ff88);
    }

    .form-heading {
      font-size: 2.5rem;
      font-weight: 700;
      color: #2c3e50;
      margin-bottom: 1rem;
      text-align: center;
    }

    .form-subtitle {
      font-size: 1.2rem;
      color: #6c757d;
      text-align: center;
      margin-bottom: 3rem;
    }

    .contact-form {
      max-width: 600px;
      margin: 0 auto;
    }

    .form-group {
      margin-bottom: 25px;
    }

    .form-group label {
      display: block;
      font-size: 1rem;
      font-weight: 600;
      color: #2c3e50;
      margin-bottom: 8px;
    }

    .form-group input,
    .form-group textarea,
    .form-group select {
      width: 100%;
      padding: 15px 20px;
      border: 2px solid #e9ecef;
      border-radius: 12px;
      font-size: 1rem;
      background: white;
      transition: all 0.3s ease;
      font-family: inherit;
    }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
      outline: none;
      border-color: #00d4ff;
      box-shadow: 0 0 0 3px rgba(0,212,255,0.1);
    }

    .form-group textarea {
      resize: vertical;
      min-height: 120px;
    }

    .submit-btn {
      background: linear-gradient(45deg, #00d4ff, #00ff88);
      color: white;
      border: none;
      padding: 18px 40px;
      border-radius: 12px;
      font-size: 1.1rem;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.3s ease;
      width: 100%;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .submit-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 30px rgba(0,212,255,0.3);
    }

    /* Contact Info Cards */
    .contact-info-section {
      padding: 80px 0;
      background: white;
      width: 100%;
      max-width: 100%;
    }

    .info-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 30px;
      margin-bottom: 60px;
    }

    .info-card {
      background: white;
      border-radius: 20px;
      padding: 40px;
      text-align: center;
      box-shadow: 0 10px 40px rgba(0,0,0,0.1);
      transition: transform 0.3s ease;
      border: 1px solid #f0f0f0;
    }

    .info-card:hover {
      transform: translateY(-10px);
    }

    .info-card-icon {
      width: 80px;
      height: 80px;
      background: linear-gradient(45deg, #00d4ff, #00ff88);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 25px;
      font-size: 2rem;
      color: white;
    }

    .info-card h3 {
      font-size: 1.5rem;
      font-weight: 700;
      color: #2c3e50;
      margin-bottom: 15px;
    }

    .info-card p {
      font-size: 1rem;
      color: #6c757d;
      line-height: 1.6;
    }

    /* Education Partners Section */
    .education-partners {
      padding: 80px 0;
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    }

    .section-title {
      text-align: center;
      margin-bottom: 60px;
    }

    .section-title h2 {
      font-size: 2.5rem;
      font-weight: 700;
      color: #2c3e50;
      margin-bottom: 1rem;
    }

    .section-title p {
      font-size: 1.2rem;
      color: #6c757d;
    }

    .partners-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 30px;
      margin-bottom: 60px;
    }

    .partner-card {
      background: white;
      border-radius: 15px;
      padding: 30px;
      text-align: center;
      box-shadow: 0 5px 20px rgba(0,0,0,0.1);
      transition: transform 0.3s ease;
    }

    .partner-card:hover {
      transform: translateY(-5px);
    }

    .partner-logo {
      width: 80px;
      height: 80px;
      background: #f8f9fa;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      font-size: 2rem;
      color: #6c757d;
    }

    .partner-card h4 {
      font-size: 1.2rem;
      font-weight: 600;
      color: #2c3e50;
      margin-bottom: 10px;
    }

    .partner-card p {
      font-size: 0.9rem;
      color: #6c757d;
    }

    /* Company Partners */
    .company-partners {
      padding: 80px 0;
      background: white;
    }

    .companies-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 20px;
      align-items: center;
    }

    .company-logo {
      background: white;
      border-radius: 10px;
      padding: 20px;
      text-align: center;
      box-shadow: 0 3px 15px rgba(0,0,0,0.1);
      transition: transform 0.3s ease;
      filter: grayscale(100%);
    }

    .company-logo:hover {
      transform: scale(1.05);
      filter: grayscale(0%);
    }

    .company-logo img {
      max-width: 100%;
      height: 40px;
      object-fit: contain;
    }

    /* Map Section */
    .map-section {
      padding: 0;
      background: #f8f9fa;
      width: 100%;
      max-width: 100%;
      margin: 0;
    }

    .map-container {
      height: 400px;
      border-radius: 0;
      overflow: hidden;
      width: 100%;
      max-width: 100%;
      margin: 0;
    }

    .map-container iframe {
      width: 100%;
      height: 100%;
      border: none;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .contact-hero h1 {
        font-size: 2.5rem;
      }
      
      .contact-hero p {
        font-size: 1.1rem;
      }
      
      .contact-stats {
        flex-direction: column;
        gap: 20px;
      }
      
      .form-container {
        padding: 30px 20px;
      }
      
      .form-heading {
        font-size: 2rem;
      }
      
      .info-cards {
        grid-template-columns: 1fr;
      }
      
      .partners-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      
      .companies-grid {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    @media (max-width: 576px) {
      .contact-hero {
        min-height: 50vh;
        padding: 2rem 0;
      }
      
      .contact-hero h1 {
        font-size: 2rem;
      }
      
      .contact-stats {
        margin-top: 2rem;
      }
      
      .stat-box {
        padding: 20px;
      }
      
      .stat-box h3 {
        font-size: 2rem;
      }
      
      .contact-form-section {
        padding: 40px 0;
      }
      
      .contact-info-section {
        padding: 40px 0;
      }
      
      .education-partners {
        padding: 40px 0;
      }
      
      .company-partners {
        padding: 40px 0;
      }
      
      .partners-grid {
        grid-template-columns: 1fr;
      }
      
      .companies-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
  </style>
</head>

<body>
  <!-- Header -->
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
              <a class="nav-link" href="../student/student.php">
                <i class="fas fa-user-graduate me-1"></i> Student
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="../company/company.php">
                <i class="fas fa-building me-1"></i> Company
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link active" href="contactus.php">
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
                <li><a class="dropdown-item" href="../company/login.php"><i class="fas fa-building me-2"></i>Company Login</a></li>
              </ul>
            </div>
            <div class="dropdown">
              <button class="btn btn-light dropdown-toggle px-3 py-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-user-plus me-1"></i> Register
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><h6 class="dropdown-header">Join as</h6></li>
                <li><a class="dropdown-item" href="../student/signup.php"><i class="fas fa-user-graduate me-2"></i>Student</a></li>
                <li><a class="dropdown-item" href="../company/signup.php"><i class="fas fa-building me-2"></i>Company</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </nav>
  </header>

  <!-- Contact Hero Section -->
  <section class="contact-hero">
    <div class="container">
      <div class="contact-hero-content">
        <h1>Get in Touch</h1>
        <p>We're here to help you succeed in your career journey. Reach out to us anytime!</p>
        
        <div class="contact-stats">
          <div class="stat-box">
            <h3>24/7</h3>
            <p>Support Available</p>
          </div>
          <div class="stat-box">
            <h3>500+</h3>
            <p>Happy Students</p>
          </div>
          <div class="stat-box">
            <h3>100+</h3>
            <p>Partner Companies</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact Form Section -->
  <!-- <section class="contact-form-section">
    <div class="container">
      <div class="form-container">
        <h2 class="form-heading">Send us a Message</h2>
        <p class="form-subtitle">We'd love to hear from you. Send us a message and we'll respond as soon as possible.</p>
        
        <form class="contact-form">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="firstName">First Name</label>
                <input type="text" id="firstName" name="firstName" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="lastName">Last Name</label>
                <input type="text" id="lastName" name="lastName" required>
              </div>
            </div>
          </div>
          
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone">
              </div>
            </div>
          </div>
          
          <div class="form-group">
            <label for="subject">Subject</label>
            <select id="subject" name="subject" required>
              <option value="">Select a subject</option>
              <option value="general">General Inquiry</option>
              <option value="internship">Internship Opportunities</option>
              <option value="support">Technical Support</option>
              <option value="partnership">Partnership Inquiry</option>
              <option value="feedback">Feedback</option>
            </select>
          </div>
          
          <div class="form-group">
            <label for="message">Message</label>
            <textarea id="message" name="message" placeholder="Tell us how we can help you..." required></textarea>
          </div>
          
          <button type="submit" class="submit-btn">
            <i class="fas fa-paper-plane me-2"></i>Send Message
          </button>
        </form>
      </div>
    </div>
  </section> -->

  <!-- Contact Info Section -->
  <section class="contact-info-section">
    <div class="container">
      <div class="info-cards">
        <div class="info-card">
          <div class="info-card-icon">
            <i class="fas fa-envelope"></i>
          </div>
          <h3>Email Us</h3>
          <p>sao@iba-suk.edu.pk</p>
        </div>
        
        <div class="info-card">
          <div class="info-card-icon">
            <i class="fas fa-phone"></i>
          </div>
          <h3>Call Us</h3>
          <p>(071) 5644000</p>
        </div>
        
        <div class="info-card">
          <div class="info-card-icon">
            <i class="fas fa-map-marker-alt"></i>
          </div>
          <h3>Visit Us</h3>
          <p>CDC Office, Room No. 113, Sukkur IBA University, Sukkur, Sindh, Pakistan<br>Office Hours: 9 AM - 5 PM</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Education Partners Section -->
  <!-- <section class="education-partners">
    <div class="container">
      <div class="section-title">
        <h2>Our Education Partners</h2>
        <p>Collaborating with leading educational institutions to provide quality internship opportunities</p>
      </div>
      
      <div class="partners-grid">
        <div class="partner-card">
          <div class="partner-logo">
            <i class="fas fa-university"></i>
          </div>
          <h4>SIBA University</h4>
          <p>Premier educational institution</p>
        </div>
        
        <div class="partner-card">
          <div class="partner-logo">
            <i class="fas fa-graduation-cap"></i>
          </div>
          <h4>Tech Institute</h4>
          <p>Technology-focused education</p>
        </div>
        
        <div class="partner-card">
          <div class="partner-logo">
            <i class="fas fa-book"></i>
          </div>
          <h4>Business School</h4>
          <p>Business and management studies</p>
        </div>
        
        <div class="partner-card">
          <div class="partner-logo">
            <i class="fas fa-laptop-code"></i>
          </div>
          <h4>Computer Science</h4>
          <p>Software development programs</p>
        </div>
      </div>
    </div>
  </section> -->

  <!-- Company Partners Section -->
  <!-- <section class="company-partners">
    <div class="container">
      <div class="section-title">
        <h2>Trusted by Leading Companies</h2>
        <p>Our students have interned at these amazing companies</p>
      </div>
      
      <div class="companies-grid">
        <div class="company-logo">
          <img src="https://upload.wikimedia.org/wikipedia/commons/7/7b/Zoom_Communications_Logo.svg" alt="Zoom">
        </div>
        <div class="company-logo">
          <img src="https://upload.wikimedia.org/wikipedia/commons/2/2b/Tinder_Logo.svg" alt="Tinder">
        </div>
        <div class="company-logo">
          <img src="https://upload.wikimedia.org/wikipedia/commons/9/91/Dribbble_logo.svg" alt="Dribbble">
        </div>
        <div class="company-logo">
          <img src="https://upload.wikimedia.org/wikipedia/commons/e/e7/Asana_logo.svg" alt="Asana">
        </div>
        <div class="company-logo">
          <img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_%282019%29.png" alt="Facebook">
        </div>
        <div class="company-logo">
          <img src="https://upload.wikimedia.org/wikipedia/commons/4/4a/Amazon_icon.svg" alt="Amazon">
        </div>
        <div class="company-logo">
          <img src="https://upload.wikimedia.org/wikipedia/commons/2/2f/Google_2015_logo.svg" alt="Google">
        </div>
        <div class="company-logo">
          <img src="https://upload.wikimedia.org/wikipedia/commons/9/96/Microsoft_logo_%282012%29.svg" alt="Microsoft">
        </div>
      </div>
    </div>
  </section> -->

  <!-- Map Section -->
  <section class="map-section">
    <div class="map-container">
      <iframe 
        src="https://maps.google.com/maps?q=Sukkur+Sindh+Pakistan&t=&z=13&ie=UTF8&iwloc=&output=embed"
        frameborder="0" 
        allowfullscreen="">
      </iframe>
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
                <a href="../student/student.php" class="text-white">Student Portal</a>
              </p>
              <p>
                <a href="../company/company.php" class="text-white">Company</a>
              </p>
              <p>
                <a href="contactus.php" class="text-white">Contact Us</a>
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
              <p><i class="fas fa-phone mr-3"></i>+92 331 3058084</p>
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
    // Form submission handling
    document.querySelector('.contact-form').addEventListener('submit', function(e) {
      e.preventDefault();
      
      // Get form data
      const formData = new FormData(this);
      
      // Show success message
      alert('Thank you for your message! We will get back to you soon.');
      
      // Reset form
      this.reset();
    });

    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href')).scrollIntoView({
          behavior: 'smooth'
        });
      });
    });
  </script>
</body>

</html>