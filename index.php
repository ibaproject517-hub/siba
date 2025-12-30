<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SIBA</title>
  <link rel="stylesheet" href="home.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />

  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
    integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r"
    crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.min.js"
    integrity="sha384-RuyvpeZCxMJCqVUGFI0Do1mQrods/hhxYlcVfGPOfQtPJh0JCw12tUAZ/Mv10S7D"
    crossorigin="anonymous"></script>
  <script defer src="home.js"></script>

</head>

<body>
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: #011c38">
      <div class="container-fluid">
        <a class="navbar-brand" href="#"><i class="bi bi-duffle"></i> SIBA</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent"
          aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse me-auto" id="navbarSupportedContent">
          <ul class="navbar-nav d-flex w-100 justify-content-center mb-2 mb-lg-0">
            <li class="nav-item">
              <a class="nav-link active" href="index.php">
                <i class="fas fa-home me-1"></i> Home
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="student/student.php" id="studentNavLink">
                <i class="fas fa-user-graduate me-1"></i> Student
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="company/company.php" id="companyNavLink">
                <i class="fas fa-building me-1"></i> Company
              </a>
            </li>
            <!-- <li class="nav-item">
              <a class="nav-link" href="admin/Admin.php">
                <i class="fas fa-user-shield me-1"></i> Admin
              </a>
            </li> -->
            <li class="nav-item">
              <a class="nav-link" href="contactus/contactus.php">
                <i class="fas fa-envelope me-1"></i> Contact Us
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="student/faqs.php">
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
                <li><a class="dropdown-item" href="student/login.php"><i class="fas fa-user-graduate me-2"></i>Student Login</a></li>
                <li><a class="dropdown-item" href="company/login.php"><i class="fas fa-building me-2"></i>Company Login</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="admin/login.php"><i class="fas fa-user-shield me-2"></i>Admin Login</a></li>
              </ul>
            </div>
            <div class="dropdown">
              <button class="btn btn-light dropdown-toggle px-3 py-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-user-plus me-1"></i> Register
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><h6 class="dropdown-header">Join as</h6></li>
                <li><a class="dropdown-item" href="student/signup.php"><i class="fas fa-user-graduate me-2"></i>Student</a></li>
                <li><a class="dropdown-item" href="company/signup.php"><i class="fas fa-building me-2"></i>Company</a></li>
                <li><hr class="dropdown-divider"></li>
                <!-- <li><a class="dropdown-item" href="admin/signup.php"><i class="fas fa-user-shield me-2"></i>Admin</a></li> -->
              </ul>
            </div>
          </div>
        </div>
      </div>
    </nav>
  </header>
  <main>
  <style>
    /* Enhanced UI polish for internships list */
    .recent-posts .head { align-items: stretch; gap: 16px; }
    .internship-controls { display:flex; gap:12px; align-items:center; margin-top:10px; flex-wrap: wrap; }
    @media(min-width: 768px){ .internship-controls{ margin-top:0; } }
    .internship-search { flex:1; }
    .internship-search .search-wrap { display:flex; align-items:center; border:1px solid #e5e7eb; border-radius:999px; padding:10px 14px; background:#fff; box-shadow:0 2px 8px rgba(0,0,0,.06); transition:box-shadow .2s ease,border-color .2s ease; }
    .internship-search .search-wrap:focus-within{ border-color:#2563eb; box-shadow:0 4px 14px rgba(37,99,235,.18); }
    .internship-search input{ border:none; outline:none; width:100%; font-size:15px; }
    
    /* Enhanced Card Design */
    .recent-posts .job-listings { 
      display: flex; 
      flex-direction: column; 
      gap: 24px; 
      max-width: 1000px; 
      width: 100%; 
      padding: 0 10px;
    }
    
    .recent-posts .job-listings .job-box { 
      border-radius: 20px; 
      border: 1px solid #e8ecf1; 
      box-shadow: 0 4px 20px rgba(11, 53, 86, 0.08), 0 1px 3px rgba(0, 0, 0, 0.05); 
      padding: 28px 32px; 
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
      background: #fff; 
      display: flex; 
      flex-direction: column; 
      gap: 20px;
      position: relative;
      overflow: hidden;
    }
    
    .recent-posts .job-listings .job-box::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #ffc043 0%, #3677ff 100%);
      transform: scaleX(0);
      transform-origin: left;
      transition: transform 0.3s ease;
    }
    
    .recent-posts .job-listings .job-box:hover { 
      transform: translateY(-4px); 
      box-shadow: 0 12px 40px rgba(11, 53, 86, 0.15), 0 4px 12px rgba(0, 0, 0, 0.08);
      border-color: #d0d7de;
    }
    
    .recent-posts .job-listings .job-box:hover::before {
      transform: scaleX(1);
    }
    
    .job-card-header { 
      display: flex; 
      justify-content: space-between; 
      align-items: center; 
      gap: 12px; 
      flex-wrap: wrap;
    }
    
    .time-badge { 
      background: linear-gradient(135deg, #eaf3ff 0%, #d6e7ff 100%); 
      color: #2155d6; 
      font-weight: 700; 
      font-size: 11px; 
      padding: 6px 14px; 
      border-radius: 20px; 
      text-transform: uppercase;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 4px rgba(33, 85, 214, 0.1);
    }
    
    .posted-label { 
      font-size: 12px; 
      color: #64748b; 
      font-weight: 500;
    }
    
    .job-main { 
      display: flex; 
      align-items: flex-start; 
      gap: 20px; 
      flex-wrap: wrap;
    }
    
    .logo-circle { 
      width: 64px; 
      height: 64px; 
      border-radius: 18px; 
      display: flex; 
      align-items: center; 
      justify-content: center; 
      background: linear-gradient(135deg, #ffd26f 0%, #3677ff 100%); 
      color: #fff; 
      font-weight: 800; 
      font-size: 24px;
      box-shadow: 0 4px 12px rgba(54, 119, 255, 0.25);
      flex-shrink: 0;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .job-box:hover .logo-circle {
      transform: scale(1.05) rotate(2deg);
      box-shadow: 0 6px 20px rgba(54, 119, 255, 0.35);
    }
    
    .job-titles { 
      flex: 1; 
      min-width: 200px;
    }
    
    .job-titles h2 { 
      font-size: 22px; 
      margin: 0 0 6px 0; 
      font-weight: 800; 
      color: #0f172a; 
      line-height: 1.3;
      letter-spacing: -0.3px;
    }
    
    .job-titles p { 
      margin: 0; 
      font-size: 14px; 
      color: #64748b; 
      font-weight: 500;
    }
    
    .job-actions { 
      display: flex; 
      align-items: center; 
      gap: 12px; 
      flex-direction: row;
      flex-wrap: wrap;
    }
    
    .btn-apply { 
      background: linear-gradient(135deg, #ffc043 0%, #ffb21a 100%); 
      color: #0b2f55; 
      border: none; 
      padding: 12px 24px; 
      border-radius: 12px; 
      font-weight: 700; 
      font-size: 14px;
      letter-spacing: 0.3px; 
      box-shadow: 0 4px 12px rgba(255, 192, 67, 0.4); 
      text-decoration: none; 
      display: inline-block;
      transition: all 0.3s ease;
      cursor: pointer;
    }
    
    .btn-apply:hover { 
      background: linear-gradient(135deg, #ffb21a 0%, #ffa500 100%); 
      color: #0b2f55; 
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(255, 192, 67, 0.5);
    }
    
    .meta-row { 
      display: flex; 
      gap: 12px; 
      align-items: center; 
      flex-wrap: wrap; 
      padding: 4px 0;
    }
    
    .meta-row .meta-item { 
      color: #334155; 
      font-size: 13px; 
      display: flex; 
      align-items: center; 
      gap: 8px; 
      background: #f8fafc; 
      padding: 8px 14px; 
      border-radius: 10px; 
      font-weight: 500;
      border: 1px solid #e2e8f0;
      transition: all 0.2s ease;
    }
    
    .meta-row .meta-item:hover {
      background: #f1f5f9;
      border-color: #cbd5e1;
      transform: translateY(-1px);
    }
    
    .meta-row .meta-item i { 
      color: #2155d6; 
      font-size: 14px;
    }
    
    .job-footer { 
      display: flex; 
      justify-content: space-between; 
      align-items: center; 
      flex-wrap: wrap; 
      gap: 16px; 
      padding-top: 8px;
      border-top: 1px solid #f1f5f9;
      margin-top: 4px;
    }
    
    .deadline-chip { 
      font-size: 12px; 
      color: #0b2f55; 
      background: linear-gradient(135deg, #e2e8ff 0%, #d6e2ff 100%); 
      padding: 8px 14px; 
      border-radius: 10px; 
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 6px;
      box-shadow: 0 2px 4px rgba(11, 53, 86, 0.1);
    }
    
    .deadline-chip i {
      color: #2155d6;
    }
    
    .btn-details { 
      background: linear-gradient(135deg, #0b3556 0%, #0a2d4a 100%); 
      color: #fff; 
      border-radius: 12px; 
      padding: 12px 24px; 
      font-weight: 700; 
      font-size: 14px;
      text-decoration: none; 
      display: inline-block; 
      box-shadow: 0 4px 12px rgba(11, 53, 86, 0.3); 
      border: none;
      transition: all 0.3s ease;
      cursor: pointer;
    }
    
    .btn-details:hover {
      background: linear-gradient(135deg, #0a2d4a 0%, #08223d 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(11, 53, 86, 0.4);
      color: #fff;
    }
    
    /* Responsive Design */
    @media(max-width: 768px) {
      .recent-posts .job-listings .job-box {
        padding: 20px 24px;
        gap: 16px;
      }
      
      .job-main {
        flex-direction: column;
        align-items: flex-start;
      }
      
      .job-actions {
        width: 100%;
        justify-content: flex-start;
        margin-top: 8px;
      }
      
      .btn-apply, .btn-details {
        flex: 1;
        min-width: 140px;
        text-align: center;
      }
      
      .job-titles h2 {
        font-size: 20px;
      }
      
      .logo-circle {
        width: 56px;
        height: 56px;
        font-size: 20px;
      }
    }
    
    @media(max-width: 576px) {
      .recent-posts .job-listings .job-box {
        padding: 18px 20px;
        border-radius: 16px;
      }
      
      .job-card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
      }
      
      .job-footer {
        flex-direction: column;
        align-items: flex-start;
      }
      
      .meta-row {
        gap: 8px;
      }
      
      .meta-row .meta-item {
        font-size: 12px;
        padding: 6px 12px;
      }
    }

    /* Reviews UI */
    .reviews .review-cont{ display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:16px; width:100%; }
    .reviews .review-box{ background:#fff; border:1px solid #eaeef3; border-radius:14px; padding:18px; box-shadow:0 8px 20px rgba(0,0,0,.06); transition: transform 0.2s ease, box-shadow 0.2s ease; }
    .reviews .review-box:hover{ transform: translateY(-2px); box-shadow:0 12px 28px rgba(0,0,0,.1); }
    .review-header{ display:flex; align-items:center; gap:12px; margin-bottom:10px; }
    .avatar{ width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#eaf2ff; color:#2155d6; font-weight:800; }
    .avatar-circle{ width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:#fff; font-weight:800; font-size:16px; box-shadow:0 4px 12px rgba(102,126,234,0.3); }
    .r-meta h5{ margin:0; font-size:16px; font-weight:800; color:#0f172a; }
    .r-meta p{ margin:0; font-size:12px; color:#64748b; }
    .stars i{ color:#f59e0b; margin-right:2px; }
    .review-text{ margin:10px 0 6px 0; color:#334155; font-size:14px; line-height:1.5; min-height:48px; }
    .review-foot{ font-size:12px; color:#64748b; display:flex; justify-content:space-between; align-items:center; }
    .profile{ display:flex; align-items:center; gap:12px; }
    .profile .data h5{ margin:0; font-size:14px; font-weight:600; color:#0f172a; }
    .profile .data p{ margin:0; font-size:12px; color:#64748b; }
    .divider{ height:1px; background:#e5e7eb; margin:12px 0; }
    .quote-symbol{ height:20px; }
  </style>
    <div class="image-slider">
      <div id="carouselExampleAutoplaying" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">
        <div class="carousel-indicators">
          <button type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide-to="0" class="active"
            aria-current="true" aria-label="Slide 1"></button>
          <button type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide-to="1"
            aria-label="Slide 2"></button>
          <button type="button" data-bs-target="#carouselExampleAutoplaying" data-bs-slide-to="2"
            aria-label="Slide 3"></button>
        </div>
        <div class="carousel-inner">
          <div class="caption-one">
            <h3>Internship Program Overview</h3>
            <p>
              Diverse internships offer hands-on experience, letting you apply
              knowledge in real-world settings and explore various career
              paths.
            </p>
            <button>Learn More</button>
          </div>
          <div class="carousel-item active" data-bs-interval="5000">
            <div class="image-wrapper">
              <img id="slider-image" src="assets/images/ss1.jpg" class="d-block w-100" />
              <div class="overlay"></div>
            </div>
            <!-- <div class="carousel-caption caption d-none  d-md-block">
        <h3>Internship Program Overview</h3>
        <p>Diverse internships offer hands-on experience, letting you apply knowledge in real-world settings and explore various career paths.</p>
        <button>Learn More</button>
      </div> -->
          </div>
          <div class="carousel-item" data-bs-interval="5000">
            <div class="image-wrapper">
              <img id="slider-image" src="assets/images/ss2.jpg" class="d-block w-100" />
              <div class="overlay"></div>
            </div>
            <!-- <div class="carousel-caption caption d-none  d-md-block">
        <h3>Internship Program Overview</h3>
        <p>Diverse internships offer hands-on experience, letting you apply knowledge in real-world settings and explore various career paths.</p>
        <button>Learn More</button>
      </div> -->
          </div>
          <div class="carousel-item" data-bs-interval="5000">
            <div class="image-wrapper">
              <img id="slider-image" src="assets/images/ss4.jpg" class="d-block w-100" />
              <div class="overlay"></div>
            </div>
            <!-- <div class="carousel-caption caption d-none  d-md-block">
        <h3>Internship Program Overview</h3>
        <p>Diverse internships offer hands-on experience, letting you apply knowledge in real-world settings and explore various career paths.</p>
        <button>Learn More</button>
      </div> -->
          </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleAutoplaying"
          data-bs-slide="prev">
          <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleAutoplaying"
          data-bs-slide="next">
          <span class="carousel-control-next-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Next</span>
        </button>
      </div>
    </div>
    <section>
      <div class="recent-posts">
        <div class="head">
          <div>
            <h1>Recent Internship Opportunities</h1>
            <p>Discover new opportunities tailored for your career growth!</p>
          </div>
          <div class="internship-controls">
            <div class="internship-search">
              <div class="search-wrap">
                <i class="fa fa-search" style="margin-right:8px;color:#6b7280"></i>
                <input id="homeSearch" type="text" placeholder="Search internships by title, company, location" />
              </div>
            </div>
            <div class="internship-actions">
              <button id="homeShowLess" style="display:none" class="btn btn-outline-primary">Show Less</button>
              <button id="homeSeeAll" class="btn btn-primary">See All</button>
            </div>
          </div>
        </div>
        <div class="job-listings" id="jobListings">

        </div>
      </div>

    </section>
    <!-- <section>
      <div class="overview">
        <div class="one">
          <h1>Overview</h1>
          <p>
            Start your career journey with opportunities tailored for growth.
            Discover internships, connect with industry leaders, and build a
            pathway to success.
          </p>
        </div>
        <div class="two">
          <div class="services">
            <i class="fa-solid fa-graduation-cap"></i>
            <p>Explore Internships</p>
          </div>
          <div class="services">
            <i class="fa-solid fa-handshake-angle"></i>
            <p>Find top talent</p>
          </div>
          <div class="services">
            <i class="fa-solid fa-location-dot"></i>
            <p>Bhuild real skills</p>
          </div>
          <div class="services">
            <i class="fa-solid fa-suitcase"></i>

            <p>Track your journey</p>
          </div>
        </div>
      </div>
    </section> -->
    <!-- <section>
      <div style="padding: 40px; background-color: #f8f9fa;">
        <h2 style="text-align:center; margin-bottom: 40px; color:#333; font-size:32px; font-weight:700;">Internship Overview</h2>
        <div style="max-width:1200px; margin:0 auto; display:flex; flex-direction:column; gap:20px;">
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
    </section> -->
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
    <!-- <section>
      <div class="reviews">
        <div class="head">
          <h1>What Our Interns Say</h1>
          <p>Hear from interns who have transformed their careers with us</p>
        </div>
        <div class="review-cont" id="reviewsContainer">
          Reviews will be loaded dynamically from database
          <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fa fa-spinner fa-spin" style="font-size: 2rem; margin-bottom: 1rem;"></i>
            <h3>Loading Reviews...</h3>
            <p>Fetching testimonials from our interns</p>
          </div>
        </div>
      </div>
    </section> -->
  </main>
  <script>
    // Inline logic for Recent Internship Opportunities on home page
    (function(){
      let allInternships = [];
      let filteredInternships = [];
      let showAll = false;
      const INITIAL_LIMIT = 3;

      document.addEventListener('DOMContentLoaded', function(){
        initControls();
        fetchInternships();
        setupSessionManagement();
      });

      // Session Management - Redirect logged-in users to their dashboards
      function setupSessionManagement() {
        const token = localStorage.getItem('token');
        const userData = JSON.parse(localStorage.getItem('userData') || '{}');
        const userType = userData.userType;

        // Handle Student section click
        const studentNavLink = document.getElementById('studentNavLink');
        if (studentNavLink) {
          studentNavLink.addEventListener('click', function(e) {
            if (token && userType === 'student') {
              e.preventDefault();
              window.location.href = 'student/student-dashboard.php';
            }
            // If not logged in, let the default link behavior proceed to student.php
          });
        }

        // Handle Company section click
        const companyNavLink = document.getElementById('companyNavLink');
        if (companyNavLink) {
          companyNavLink.addEventListener('click', function(e) {
            if (token && userType === 'company') {
              e.preventDefault();
              window.location.href = 'company/company-dashboard.php';
            }
            // If not logged in, let the default link behavior proceed to company.php
          });
        }
      }

      async function fetchInternships(){
        try {
          const res = await fetch('api/internships.php?limit=100');
          if(!res.ok) throw new Error('Failed to load internships');
          const data = await res.json();
          allInternships = data?.data?.internships || [];
          filteredInternships = [...allInternships];
          render();
        } catch (e) {
          const c = document.getElementById('jobListings');
          if(!c) return;
          c.innerHTML = '<div style="text-align:center;padding:40px;color:#666"><h3>Failed to load internships</h3><p>Please try again later.</p></div>';
        }
      }

      function initControls(){
        const listings = document.getElementById('jobListings');
        if(!listings) return;

        // Wire events on existing header controls
        const searchInput = document.getElementById('homeSearch');
        const seeAllBtn = document.getElementById('homeSeeAll');
        const showLessBtn = document.getElementById('homeShowLess');

        if (searchInput) searchInput.addEventListener('input', function(){
          const q = (this.value || '').toLowerCase().trim();
          if(!q){
            filteredInternships = [...allInternships];
          } else {
            filteredInternships = allInternships.filter(i =>
              (i.title||'').toLowerCase().includes(q) ||
              (i.company_name||'').toLowerCase().includes(q) ||
              (i.industry||'').toLowerCase().includes(q) ||
              (i.location||'').toLowerCase().includes(q)
            );
          }
          showAll = false;
          render();
        });

        if (seeAllBtn) seeAllBtn.addEventListener('click', function(){ showAll = true; render(); });
        if (showLessBtn) showLessBtn.addEventListener('click', function(){ showAll = false; render(); });
      }

      function render(){
        const c = document.getElementById('jobListings');
        if(!c) return;
        const list = showAll ? filteredInternships : filteredInternships.slice(0, INITIAL_LIMIT);

        if(list.length === 0){
          c.innerHTML = '<div style="text-align:center;padding:40px;color:#666"><h3>No internships match your search</h3><p>Try different keywords or clear the search.</p></div>';
          updateButtons();
          return;
        }

        c.innerHTML = '';
        list.forEach(internship => {
          const createdAt = internship.created_at ? new Date(internship.created_at) : new Date();
          const daysAgo = Math.max(0, Math.floor((Date.now() - createdAt.getTime())/(1000*60*60*24)));
          const timeAgo = daysAgo === 0 ? 'Today' : (daysAgo === 1 ? '1 day ago' : daysAgo + ' days ago');
          const deadline = internship.application_deadline ? new Date(internship.application_deadline) : null;
          const deadlineText = deadline ? deadline.toLocaleDateString() : 'Rolling basis';
          const department = internship.department || internship.industry || 'General';
          const postedBy = internship.posted_by_admin || 'Admin Team';
          const box = document.createElement('div');
          box.className = 'job-box';
          const initials = (internship.company_name||'').trim().slice(0,1).toUpperCase() || 'I';
          
          // Check if user is logged in as student
          const token = localStorage.getItem('token');
          const userData = JSON.parse(localStorage.getItem('userData')||'{}');
          const isStudentLoggedIn = token && userData.userType === 'student';
          
          // Apply button behavior:
          // - Logged-in student: always go to details screen first (details page shows actual apply link)
          // - Not logged in: go to student login
          let applyButtonHtml = '';
          if (isStudentLoggedIn) {
            applyButtonHtml = `<button class="btn-apply" data-details-id="${internship.id||''}">Apply Now</button>`;
          } else {
            applyButtonHtml = `<button class="btn-apply" data-login-apply="${internship.id||''}">Login to Apply</button>`;
          }
          
          box.innerHTML = '\
            <div class="job-card-header">\
              <span class="time-badge">'+timeAgo+'</span>\
              <span class="posted-label">Posted by '+postedBy+'</span>\
            </div>\
            <div class="job-main">\
              <div class="logo-circle">'+initials+'</div>\
              <div class="job-titles">\
                <h2>'+(internship.title||'')+'</h2>\
                <p>'+(internship.company_name||'')+' • '+department+'</p>\
              </div>\
              <div class="job-actions">\
                '+applyButtonHtml+'\
                <button class="btn-details" data-details-id="'+(internship.id||'')+'">Internship Details</button>\
              </div>\
            </div>\
            <div class="meta-row">\
              <div class="meta-item"><i class="fa-regular fa-clock"></i> '+(internship.duration || internship.term || 'Flexible')+'</div>\
              <div class="meta-item"><i class="fa-solid fa-location-dot"></i> '+(internship.location||'Remote')+'</div>\
              <div class="meta-item"><i class="fa-solid fa-industry"></i> '+(internship.industry||'N/A')+'</div>\
            </div>\
            <div class="job-footer">\
              <span class="deadline-chip"><i class="fa-solid fa-hourglass-half me-1"></i> Apply by '+deadlineText+'</span>\
              <span class="posted-label">Dept: '+department+'</span>\
            </div>';

          c.appendChild(box);
        });

        updateButtons();
      }

      function updateButtons(){
        const total = filteredInternships.length;
        const overflow = total > INITIAL_LIMIT;
        const seeAllBtn = document.getElementById('homeSeeAll');
        const showLessBtn = document.getElementById('homeShowLess');
        if(seeAllBtn) seeAllBtn.style.display = (!showAll && overflow) ? 'inline-block' : 'none';
        if(showLessBtn) showLessBtn.style.display = (showAll && overflow) ? 'inline-block' : 'none';
      }

      // Handle Apply button clicks (login check)
      document.addEventListener('click', function(e){
        const loginBtn = e.target.closest('[data-login-apply]');
        if(loginBtn){
          window.location.href = 'student/login.php';
          return;
        }

        const detailBtn = e.target.closest('[data-details-id]');
        if(detailBtn){
          const internshipId = detailBtn.getAttribute('data-details-id');
          window.location.href = 'internship-details.php?id=' + internshipId;
        }
      });

      // ===== Reviews: fetch all and render nicely =====
      document.addEventListener('DOMContentLoaded', function(){
        fetchAllReviews();
      });

      async function fetchAllReviews(){
        const container = document.getElementById('reviewsContainer');
        if(!container) return;
        
        try {
          const response = await fetch('api/reviews.php?limit=3');
          if(!response.ok) throw new Error('Failed to load reviews');
          
          const data = await response.json();
          const reviews = data?.data?.reviews || [];
          
          if(reviews.length > 0){
            container.innerHTML = reviews.map(r => renderReviewCard(r)).join('');
          } else {
            container.innerHTML = `
              <div style="text-align: center; padding: 40px; color: #666;">
                <i class="fa fa-comment" style="font-size: 2rem; margin-bottom: 1rem; color: #ccc;"></i>
                <h3>No Reviews Yet</h3>
                <p>Be the first to share your experience!</p>
              </div>
            `;
          }
        } catch (e){
          console.error('Error loading reviews:', e);
          container.innerHTML = `
            <div style="text-align: center; padding: 40px; color: #666;">
              <i class="fa fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 1rem; color: #f39c12;"></i>
              <h3>Unable to Load Reviews</h3>
              <p>Please try refreshing the page</p>
            </div>
          `;
        }
      }

      function renderReviewCard(review){
        const name = review.student_name || 'Student';
        const role = review.student_role || 'Intern';
        const rating = Math.max(0, Math.min(5, Number(review.rating) || 5));
        const text = review.review_text || '';
        const initials = name.trim().slice(0,1).toUpperCase();
        
        // Generate stars based on rating
        const stars = Array.from({length: 5}).map((_, i) => 
          `<i class="fa-solid fa-star ${i < rating ? 'text-warning' : 'text-muted'}"></i>`
        ).join('');
        
        return `
          <div class="review-box">
            <div class="stars">
              ${stars}
            </div>
            <p>${escapeHtml(text)}</p>
            <div class="quote-symbol"></div>
            <div class="divider"></div>
            <div class="profile">
              <div class="avatar-circle">${initials}</div>
              <div class="data">
                <h5>${escapeHtml(name)}</h5>
                <p>${escapeHtml(role)}</p>
              </div>
            </div>
          </div>
        `;
      }

      function escapeHtml(str){
        return (str||'').replace(/[&<>"']/g, function(m){
          return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[m]);
        });
      }

      // Auto-refresh reviews every 5 minutes to reflect new ones
      setInterval(fetchAllReviews, 300000);
    })();
  </script>
  <script>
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
              body: '<ul style="margin-left:18px">\
                      <li>4-year degree: student should be in the third year.</li>\
                      <li>2-year degree: student should be in the second semester.</li>\
                      <li>No course or Final Year Project (FYP) during the internship.</li>\
                      <li>Complete 6–8 weeks in a registered organization.</li>\
                    </ul>'
            };
          case 'where':
            return {
              title: 'Where can the internship be done?',
              body: '<p>Internships can be completed in registered organizations, firms, or industries aligned with the student’s area of study. Students may choose:</p>\
                    <ul style="margin-left:18px">\
                      <li>On-site Internship (Physical)</li>\
                      <li>Virtual Internship (Remote)</li>\
                    </ul>\
                    <p class="mb-1">Self-found internships are allowed if:</p>\
                    <ul style="margin-left:18px">\
                      <li>The organization is registered</li>\
                      <li>A reference letter is obtained from the Student Affairs Office (CDC) before starting</li>\
                    </ul>\
                    <p><strong>Note:</strong> Internships started without an official reference letter will not be accepted unless later approved by the respective Head of Department/Dean.</p>'
            };
          case 'behaviour':
            return {
              title: 'Expected Professional Behaviour',
              body: '<ul style="margin-left:18px">\
                      <li><strong>Professionalism</strong> – Be punctual, responsible, and respectful.</li>\
                      <li><strong>Commitment</strong> – Perform assigned tasks diligently and meet deadlines.</li>\
                      <li><strong>Integrity</strong> – Follow organizational rules and maintain confidentiality.</li>\
                      <li><strong>Communication Skills</strong> – Keep clear and courteous communication.</li>\
                      <li><strong>Positive Attitude</strong> – Show eagerness to learn, adapt, and contribute.</li>\
                    </ul>'
            };
          default:
            return null;
        }
      }
    })();
  </script>
  <!-- <footer class="app-footer">
    <div class="brand"><i class="bi bi-duffle"></i> CareerBridge</div>
    <div class="brand-slogan">Connecting talent with oppurtunity</div>
    <div class="container mt-5">
      <div class="row">
        <div class="col-md-3 col-6">
          <h5>Quick Links</h5>
          <ul class="footer-list">
            <li>Internships</li>
            <li>Student Portal</li>
            <li>Company Portal</li>
          </ul>
        </div>
        <div class="col-md-3 col-6">
          <h5>Resources</h5>
          <ul class="footer-list">
            <li>FAQs</li>
            <li>Application Tips</li>
            <li>Legal Info</li>
          </ul>
        </div>
        <div class="col-md-3 col-6">
          <h5>About Us</h5>
          <ul class="footer-list">
            <li>Overview</li>
            <li>About Program</li>
            <li>Success Stories</li>
          </ul>
        </div>
        <div class="col-md-3 col-6">
          <h5>Contact</h5>
          <ul class="footer-list">
            <li>Contact Us</li>
            <li>Support</li>
            <li>Feedback</li>
          </ul>
        </div>
      </div>
    </div>
  </footer> -->

   <div class="container-fluid w-100 p-0 m-0" style="margin: 0 !important; padding: 0 !important;">

    <!-- Footer -->
    <footer class="text-center text-lg-start text-white" style="background-color: #1c2331; width: 100%; margin: 0; padding: 0;">
      <!-- Section: Social media -->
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
                <a href="index.php" class="text-white">Home</a>
              </p>
              <p>
                <a href="student/student.php" class="text-white">Student Portal</a>
              </p>
              <p>
                <a href="company/company.php" class="text-white">Company </a>
              </p>
              <p>
                <a href="contactus/contactus.php" class="text-white">Contact Us</a>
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

</body>

</html>