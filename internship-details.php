<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Internship Details</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="home.css">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    .hero { 
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: #fff; 
      padding: 40px 0; 
      position: relative;
      overflow: hidden;
    }
    .hero::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
      opacity: 0.3;
    }
    .hero-content {
      position: relative;
      z-index: 1;
    }
    .pill { 
      display: inline-block; 
      background: rgba(255, 255, 255, 0.2); 
      color: #fff; 
      padding: 8px 16px; 
      border-radius: 20px; 
      font-size: 14px; 
      margin-right: 8px; 
      margin-bottom: 8px;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.1);
    }
    .apply-card { 
      position: sticky; 
      top: 20px;
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      border: none;
    }
    .detail-card {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
      border: none;
      margin-bottom: 24px;
    }
    .detail-card .card-body {
      padding: 32px;
    }
    .section-title {
      color: #2d3748;
      font-weight: 600;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .section-title i {
      color: #667eea;
    }
    .application-form {
      background: #f8f9fa;
      border-radius: 16px;
      padding: 32px;
      margin-top: 24px;
    }
    .form-control, .form-select {
      border-radius: 12px;
      border: 2px solid #e2e8f0;
      padding: 12px 16px;
      transition: all 0.3s ease;
    }
    .form-control:focus, .form-select:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }
    .btn-apply {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      border-radius: 12px;
      padding: 16px 32px;
      font-weight: 600;
      font-size: 16px;
      transition: all 0.3s ease;
      width: 100%;
    }
    .btn-apply:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
    }
    .info-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 0;
      border-bottom: 1px solid #e2e8f0;
    }
    .info-item:last-child {
      border-bottom: none;
    }
    .info-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 16px;
    }
    .info-content h6 {
      margin: 0;
      color: #2d3748;
      font-weight: 600;
    }
    .info-content p {
      margin: 0;
      color: #718096;
      font-size: 14px;
    }
    .loading-spinner {
      display: flex;
      justify-content: center;
      align-items: center;
      height: 200px;
    }
    .spinner-border {
      color: #667eea;
    }
    .timeline-item {
      position: relative;
      padding-left: 30px;
      margin-bottom: 20px;
    }
    .timeline-item::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      width: 12px;
      height: 12px;
      background: #667eea;
      border-radius: 50%;
    }
    .timeline-item::after {
      content: '';
      position: absolute;
      left: 5px;
      top: 12px;
      width: 2px;
      height: calc(100% + 8px);
      background: #e2e8f0;
    }
    .timeline-item:last-child::after {
      display: none;
    }
    .timeline-content h6 {
      color: #2d3748;
      font-weight: 600;
      margin-bottom: 4px;
    }
    .timeline-content p {
      color: #718096;
      font-size: 14px;
      margin: 0;
    }
    .back-btn {
      background: rgba(255, 255, 255, 0.2);
      border: 1px solid rgba(255, 255, 255, 0.3);
      color: white;
      padding: 10px 20px;
      border-radius: 25px;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s ease;
      backdrop-filter: blur(10px);
    }
    .back-btn:hover {
      background: rgba(255, 255, 255, 0.3);
      color: white;
      transform: translateY(-2px);
    }
  </style>
  <script>
    let internshipData = null;

    document.addEventListener('DOMContentLoaded', async () => {
      const params = new URLSearchParams(location.search);
      const id = params.get('id');
      if (!id) { 
        showError('Invalid internship ID provided.');
        return; 
      }

      try {
        showLoading();
        const res = await fetch(`api/internship.php?id=${encodeURIComponent(id)}`);
        let json = null;

        try {
          json = await res.json();
        } catch (parseErr) {
          console.error('Failed to parse internship details response:', parseErr);
        }

        if (!res.ok || !json || json.success === false) {
          const apiMessage = json && json.message ? json.message : `HTTP ${res.status}`;
          console.error('Failed to load internship details from API:', apiMessage);
          showError('Failed to load internship details: ' + apiMessage);
          return;
        }

        const it = json?.data?.internship;
        if (!it) {
          console.error('Internship payload missing in API response:', json);
          showError('Internship not found or has been removed.');
          return;
        }

        internshipData = it;
        hideLoading();
        // This will also call configureApplicationActions(internship) internally
        displayInternshipDetails(it);

        // Load student data in background (for future use), but don't break the page if it fails
        try {
          await loadStudentData();
        } catch (studentErr) {
          console.warn('Unable to load student data for internship details (non-fatal):', studentErr);
        }
        
      } catch (e) {
        console.error('Unexpected error loading internship:', e);
        showError('Failed to load internship details. Please try again later.');
      }
    });

    function showLoading() {
      // Don't replace the content, just show a loading overlay
      const content = document.getElementById('content');
      if (content) {
        const loadingOverlay = document.createElement('div');
        loadingOverlay.id = 'loadingOverlay';
        loadingOverlay.style.cssText = `
          position: absolute;
          top: 0;
          left: 0;
          right: 0;
          bottom: 0;
          background: rgba(255, 255, 255, 0.9);
          display: flex;
          justify-content: center;
          align-items: center;
          z-index: 1000;
        `;
        loadingOverlay.innerHTML = `
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
        `;
        
        // Make content container relative positioned
        content.style.position = 'relative';
        content.appendChild(loadingOverlay);
      }
    }
    
    function hideLoading() {
      const loadingOverlay = document.getElementById('loadingOverlay');
      if (loadingOverlay) {
        loadingOverlay.remove();
      }
    }

    function showError(message) {
      hideLoading();
      const content = document.getElementById('content');
      if (content) {
        // Create error overlay
        const errorOverlay = document.createElement('div');
        errorOverlay.style.cssText = `
          position: absolute;
          top: 50%;
          left: 50%;
          transform: translate(-50%, -50%);
          background: white;
          padding: 40px;
          border-radius: 12px;
          box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
          text-align: center;
          z-index: 1001;
          max-width: 500px;
          width: 90%;
        `;
        errorOverlay.innerHTML = `
          <div class="alert alert-danger" style="margin-bottom: 20px;">
            <i class="fas fa-exclamation-triangle me-2"></i>
            ${message}
          </div>
          <a href="index.php" class="btn btn-primary">Return to Home</a>
        `;
        
        // Add backdrop
        const backdrop = document.createElement('div');
        backdrop.id = 'errorBackdrop';
        backdrop.style.cssText = `
          position: absolute;
          top: 0;
          left: 0;
          right: 0;
          bottom: 0;
          background: rgba(0, 0, 0, 0.5);
          z-index: 1000;
        `;
        
        content.appendChild(backdrop);
        content.appendChild(errorOverlay);
      }
    }

    async function loadStudentData() {
      const token = localStorage.getItem('token');
      const userData = JSON.parse(localStorage.getItem('userData') || '{}');
      
      if (!token || userData.userType !== 'student') {
        return null;
      }

      try {
        const response = await fetch('student/backend/profile.php', {
          headers: { 'Authorization': `Bearer ${token}` }
        });
        
        if (response.ok) {
          const data = await response.json();
          return data.data?.student || null;
        }
      } catch (e) {
        console.error('Error loading student data:', e);
      }
      
      return null;
    }

    function displayInternshipDetails(internship) {
      const titleEl = document.getElementById('title');
      const companyEl = document.getElementById('company');
      const locationEl = document.getElementById('location');
      const typeEl = document.getElementById('type');
      const industryEl = document.getElementById('industry');
      const postedByPill = document.getElementById('postedByPill');
      
      if (titleEl) titleEl.textContent = internship.title || 'Untitled';
      if (companyEl) companyEl.innerHTML = `<i class="fas fa-building me-2"></i>${internship.company_name || 'Unknown Company'}`;
      if (locationEl) locationEl.innerHTML = `<i class="fas fa-map-marker-alt me-2"></i>${internship.location || 'Remote'}`;
      if (typeEl) typeEl.innerHTML = `<i class="fas fa-clock me-2"></i>${internship.type || internship.duration || 'Flexible'}`;
      if (industryEl) industryEl.innerHTML = `<i class="fas fa-industry me-2"></i>${internship.industry || 'General'}`;
      if (postedByPill) postedByPill.innerHTML = `<i class="fas fa-user-tie me-2"></i>${internship.posted_by_admin || 'Admin Team'}`;
      
      const descriptionEl = document.getElementById('description');
      const requirementsEl = document.getElementById('requirements');
      const durationEl = document.getElementById('duration');
      const stipendEl = document.getElementById('stipend');
      const startDateEl = document.getElementById('startDate');
      const deadlineEl = document.getElementById('applicationDeadline');
      const departmentInfo = document.getElementById('departmentInfo');
      const termInfo = document.getElementById('termInfo');
      const postedByInfo = document.getElementById('postedByInfo');
      const deadlineInfo = document.getElementById('deadlineInfo');
      
      if (descriptionEl) descriptionEl.innerHTML = internship.description || 'No description provided.';
      if (requirementsEl) requirementsEl.innerHTML = internship.requirements || 'No specific requirements listed.';
      if (durationEl) durationEl.textContent = internship.duration || internship.type || 'Not specified';
      if (stipendEl) stipendEl.textContent = internship.stipend ? `PKR ${Number(internship.stipend).toLocaleString()}` : 'Unpaid / Not specified';
      if (startDateEl) startDateEl.textContent = formatDisplayDate(internship.start_date, 'Flexible');
      if (deadlineEl) deadlineEl.textContent = formatDisplayDate(internship.application_deadline, 'Rolling basis');
      if (departmentInfo) departmentInfo.textContent = internship.department || 'General Programs';
      if (termInfo) termInfo.textContent = internship.term || 'All Seasons';
      if (postedByInfo) postedByInfo.textContent = internship.posted_by_admin || 'Admin Team';
      if (deadlineInfo) deadlineInfo.textContent = formatDisplayDate(internship.application_deadline, 'Open until filled');
      
      configureApplicationActions(internship);
    }

    function formatDisplayDate(value, fallback = 'Not specified') {
      if (!value) return fallback;
      const date = new Date(value);
      if (Number.isNaN(date.getTime())) return fallback;
      return date.toLocaleDateString();
    }

    function configureApplicationActions(internship) {
      const button = document.getElementById('primaryApplyButton');
      const helper = document.getElementById('applyHelper');
      const instructions = document.getElementById('applyInstructions');
      if (!button || !instructions) return;
      button.onclick = null;
      
      const token = localStorage.getItem('token');
      const userData = JSON.parse(localStorage.getItem('userData') || '{}');
      const isStudentLoggedIn = token && userData.userType === 'student';
      
      if (!isStudentLoggedIn) {
        button.href = 'student/login.php';
        button.target = '_self';
        button.textContent = 'Login to Apply';
        instructions.textContent = 'Only registered students can access application instructions.';
        if (helper) helper.textContent = 'You will be redirected to the student login page.';
        return;
      }

      if (internship.application_url) {
        button.href = internship.application_url;
        button.target = '_blank';
        button.textContent = 'Apply on Company Site';
        instructions.textContent = 'This role uses an external application portal.';
        if (helper) helper.textContent = 'Opens in a new tab provided by the employer.';
      } else {
        button.href = '#';
        button.target = '_self';
        button.textContent = 'Contact CDC to Apply';
        instructions.textContent = 'Applications for this posting are handled by the Career Development Center.';
        if (helper) helper.textContent = 'Visit CDC or email cdc@siba.edu.pk to complete your application.';
        button.onclick = (e) => {
          e.preventDefault();
          alert('This internship is routed through CDC. Please contact the Career Development Center to apply.');
        };
      }
    }
  </script>
</head>
<body>
  <header class="hero">
    <div class="container hero-content">
      <a href="index.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
        Back to Home
      </a>
      <h1 id="title" class="mt-4 mb-3" style="font-size: 2.5rem; font-weight: 700;"></h1>
      <div class="mt-3 d-flex flex-wrap gap-2">
        <span id="company" class="pill">
          <i class="fas fa-building me-2"></i>
        </span>
        <span id="location" class="pill">
          <i class="fas fa-map-marker-alt me-2"></i>
        </span>
        <span id="type" class="pill">
          <i class="fas fa-clock me-2"></i>
        </span>
        <span id="industry" class="pill">
          <i class="fas fa-industry me-2"></i>
        </span>
        <span id="postedByPill" class="pill">
          <i class="fas fa-user-tie me-2"></i>
        </span>
      </div>
    </div>
  </header>

  <main class="container my-5" id="content">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="detail-card">
          <div class="card-body">
            <h3 class="section-title">
              <i class="fas fa-clipboard-list"></i>
              Role Snapshot
            </h3>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="info-item">
                  <div class="info-icon"><i class="fas fa-graduation-cap"></i></div>
                  <div class="info-content">
                    <h6>Department</h6>
                    <p id="departmentInfo">Loading...</p>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="info-item">
                  <div class="info-icon"><i class="fas fa-sun"></i></div>
                  <div class="info-content">
                    <h6>Term / Season</h6>
                    <p id="termInfo">Loading...</p>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="info-item">
                  <div class="info-icon"><i class="fas fa-user-tie"></i></div>
                  <div class="info-content">
                    <h6>Posted By</h6>
                    <p id="postedByInfo">Loading...</p>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="info-item">
                  <div class="info-icon"><i class="fas fa-hourglass-half"></i></div>
                  <div class="info-content">
                    <h6>Deadline</h6>
                    <p id="deadlineInfo">Loading...</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- About Section -->
        <div class="detail-card">
          <div class="card-body">
            <h3 class="section-title">
              <i class="fas fa-info-circle"></i>
              About this Internship
            </h3>
            <div id="description" class="mb-4" style="line-height: 1.7; color: #4a5568;"></div>
          </div>
        </div>

        <!-- Requirements Section -->
        <div class="detail-card">
          <div class="card-body">
            <h3 class="section-title">
              <i class="fas fa-list-check"></i>
              Requirements & Qualifications
            </h3>
            <div id="requirements" style="line-height: 1.7; color: #4a5568;"></div>
          </div>
        </div>

        <!-- Application CTA -->
        <div class="detail-card">
          <div class="card-body">
            <h3 class="section-title">
              <i class="fas fa-paper-plane"></i>
              Ready to Apply?
            </h3>
            <p id="applyInstructions" class="text-muted mb-3">
              Loading application instructions...
            </p>
            <a id="primaryApplyButton" href="#" class="btn btn-apply" target="_blank" rel="noopener">
              Apply Now
            </a>
            <small id="applyHelper" class="text-muted d-block mt-2"></small>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <!-- Quick Info Card -->
        <div class="card apply-card">
          <div class="card-body">
            <h5 class="card-title mb-4">
              <i class="fas fa-info-circle me-2"></i>
              Quick Information
            </h5>
            
            <div class="info-item">
              <div class="info-icon">
                <i class="fas fa-clock"></i>
              </div>
              <div class="info-content">
                <h6>Duration</h6>
                <p id="duration">Loading...</p>
              </div>
            </div>

            <div class="info-item">
              <div class="info-icon">
                <i class="fas fa-dollar-sign"></i>
              </div>
              <div class="info-content">
                <h6>Stipend</h6>
                <p id="stipend">Loading...</p>
              </div>
            </div>

            <div class="info-item">
              <div class="info-icon">
                <i class="fas fa-calendar-alt"></i>
              </div>
              <div class="info-content">
                <h6>Start Date</h6>
                <p id="startDate">Loading...</p>
              </div>
            </div>

            <div class="info-item">
              <div class="info-icon">
                <i class="fas fa-calendar-times"></i>
              </div>
              <div class="info-content">
                <h6>Application Deadline</h6>
                <p id="applicationDeadline">Loading...</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Application Process -->
        <div class="card detail-card">
          <div class="card-body">
            <h5 class="card-title mb-4">
              <i class="fas fa-route me-2"></i>
              Application Process
            </h5>
            
            <div class="timeline-item">
              <div class="timeline-content">
                <h6>Submit Application</h6>
                <p>Fill out the application form and submit your details</p>
              </div>
            </div>

            <div class="timeline-item">
              <div class="timeline-content">
                <h6>Company Review</h6>
                <p>Company will review your application within 3-5 business days</p>
              </div>
            </div>

            <div class="timeline-item">
              <div class="timeline-content">
                <h6>Interview (if selected)</h6>
                <p>You may be contacted for an interview or assessment</p>
              </div>
            </div>

            <div class="timeline-item">
              <div class="timeline-content">
                <h6>Final Decision</h6>
                <p>Company will notify you of their decision</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</body>
</html>


