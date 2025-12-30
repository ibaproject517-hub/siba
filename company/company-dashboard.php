<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        :root {
            --brand-navy: #011c38;
            --brand-navy-dark: #001328;
            --brand-sky: #0aa5d8;
            --brand-sky-dark: #066c9b;
            --brand-gold: #fcca46;
            --brand-cloud: #eef3f9;
            --brand-snow: #f8fafc;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: var(--brand-cloud);
            min-height: 100vh;
        }
        
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 24px;
            background: linear-gradient(135deg, var(--brand-navy), #022b56);
            color: #fff;
            box-shadow: 0 10px 25px rgba(1, 28, 56, 0.4);
        }
        
        .logo {
            display: flex;
            align-items: center;
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            letter-spacing: -0.5px;
        }
        
        .logo img {
            height: 36px;
            margin-right: 12px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(1, 28, 56, 0.2);
        }

        .nav-links-header {
            display: flex;
            align-items: center;
            margin-left: 20px;
        }

        .home-link {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: linear-gradient(135deg, #011c38 0%, #012b59 100%);
            color: #fff;
            text-decoration: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(1, 28, 56, 0.3);
        }

        .home-link:hover {
            background: linear-gradient(135deg, #012b59 0%, #011c38 100%);
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(1, 28, 56, 0.4);
        }

        .home-link i {
            font-size: 16px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
        }
        
        .user-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0dcaf0 0%, #0891b2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(13, 202, 240, 0.3);
            border: 2px solid rgba(13, 202, 240, 0.2);
        }
        
        .user-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(13, 202, 240, 0.4);
            border-color: rgba(13, 202, 240, 0.4);
        }
        
        .user-name {
            font-weight: 600;
            color: #f8fafc;
            font-size: 15px;
        }
        
        .dropdown-arrow {
            color: #64748b;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .dropdown-arrow.active {
            transform: rotate(180deg);
        }
        
        .dropdown-menu {
            display: none;
            position: absolute;
            background: white;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            border-radius: 12px;
            top: 100%;
            right: 0;
            margin-top: 12px;
            z-index: 1000;
            min-width: 220px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .dropdown-menu.show {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .dropdown-header {
            padding: 16px 20px;
            background: linear-gradient(135deg, #011c38 0%, #012b59 100%);
            color: white;
            border-bottom: 1px solid rgba(13, 202, 240, 0.1);
        }
        
        .dropdown-header .company-name {
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        .dropdown-header .company-email {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .dropdown-menu a {
            display: block;
            padding: 12px 20px;
            color: #4a5568;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .dropdown-menu a:hover {
            background: rgba(13, 202, 240, 0.1);
            color: #011c38;
            border-left-color: #0dcaf0;
        }
        
        .dropdown-menu a.logout {
            color: #e53e3e;
            border-top: 1px solid #edf2f7;
        }
        
        .dropdown-menu a.logout:hover {
            background: #fed7d7;
            border-left-color: #e53e3e;
        }
        
        .layout {
            display: flex;
            height: calc(100vh - 70px);
            margin-top: 70px;
        }
        
        .sidebar {
            position: fixed;
            width: 280px;
            height: 100vh;
            background: var(--brand-navy);
            color: #e2e8f0;
            padding-top: 24px;
            transition: transform 0.3s ease;
            z-index: 900;
            box-shadow: 4px 0 25px rgba(0, 10, 20, 0.4);
        }
        
        .nav-links {
            list-style: none;
            padding: 0 16px;
        }
        
        .nav-links li {
            margin-bottom: 8px;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .nav-links li:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(4px);
        }
        
        .nav-links li.active {
            background: linear-gradient(135deg, var(--brand-gold), var(--brand-sky));
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
        }
        
        .nav-links li.active a {
            color: #0f172a;
        }
        
        .nav-links a {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            color: #cfd8e3;
            text-decoration: none;
            font-weight: 500;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .nav-links a:hover {
            color: var(--brand-gold);
        }
        
        .nav-links i {
            margin-right: 16px;
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .brand-hero {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 32px;
            background: #fff;
            border-radius: 24px;
            padding: 36px;
            box-shadow: 0 20px 45px rgba(5, 24, 52, 0.15);
            border: 1px solid rgba(1, 28, 56, 0.08);
            margin-bottom: 32px;
        }

        .brand-hero .eyebrow {
            text-transform: uppercase;
            letter-spacing: 3px;
            font-size: 12px;
            color: var(--brand-gold);
            font-weight: 700;
        }

        .brand-hero h1 {
            font-size: 2.4rem;
            color: var(--brand-navy);
            margin: 12px 0;
        }

        .brand-hero p {
            color: #475569;
            line-height: 1.6;
        }

        .hero-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }

        .hero-buttons .btn-primary {
            background: linear-gradient(135deg, var(--brand-gold), var(--brand-sky));
            color: #0f172a;
        }

        .hero-buttons .btn-outline {
            border: 2px solid rgba(1, 28, 56, 0.12);
            color: var(--brand-navy);
            border-radius: 12px;
            padding: 12px 20px;
            font-weight: 600;
        }

        .quick-metrics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 32px;
        }

        .metric-card {
            background: #fff;
            border-radius: 18px;
            padding: 20px;
            border: 1px solid rgba(1, 28, 56, 0.08);
            box-shadow: 0 14px 35px rgba(1, 28, 56, 0.12);
        }

        .metric-card span {
            color: #64748b;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .metric-card strong {
            display: block;
            font-size: 2rem;
            color: var(--brand-navy);
            margin-top: 8px;
        }

        .featured-section {
            background: #fff;
            border-radius: 24px;
            padding: 28px;
            border: 1px solid rgba(1, 28, 56, 0.08);
            box-shadow: 0 12px 30px rgba(1, 28, 56, 0.12);
        }

        .featured-section h3 {
            margin-bottom: 12px;
            color: var(--brand-navy);
        }

        .featured-students {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .featured-card {
            border-radius: 16px;
            border: 1px solid rgba(1, 28, 56, 0.08);
            padding: 16px;
            background: rgba(245, 249, 252, 0.9);
        }

        .featured-card strong {
            display: block;
            color: var(--brand-navy);
        }

        .featured-empty {
            margin: 16px 0 0;
            color: #738092;
        }

        .hero-illustration {
            background: linear-gradient(135deg, rgba(1,28,56,0.9), rgba(6,108,155,0.9));
            border-radius: 20px;
            padding: 24px;
            color: #fff;
            display: flex;
            flex-direction: column;
            gap: 14px;
            min-height: 260px;
        }

        .hero-illustration ul {
            list-style: none;
            padding: 0;
            margin: 8px 0 0;
        }

        .hero-illustration li {
            list-style: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .hero-illustration li i {
            color: var(--brand-gold);
        }
        
        .main-content {
            margin-left: 280px;
            padding: 24px;
            background: transparent;
            width: calc(100% - 280px);
            height: calc(100vh - 70px);
            overflow-y: auto;
            transition: margin-left 0.3s ease, width 0.3s ease;
        }
        
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 28px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(1, 28, 56, 0.1);
            text-align: center;
            border: 1px solid rgba(1, 28, 56, 0.1);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 48px rgba(1, 28, 56, 0.15);
        }
        
        .card i {
            font-size: 48px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #0dcaf0 0%, #0891b2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .card h3 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 12px;
            color: #011c38;
            letter-spacing: -1px;
        }
        
        .card p {
            color: #64748b;
            font-size: 16px;
            font-weight: 500;
        }
        
        .main-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }
        
        .internships-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 28px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(1, 28, 56, 0.1);
            border: 1px solid rgba(1, 28, 56, 0.1);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-header h3 {
            font-size: 24px;
            color: #011c38;
            font-weight: 700;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--brand-gold), var(--brand-sky));
            color: #0f172a;
            box-shadow: 0 6px 18px rgba(1, 28, 56, 0.25);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(1, 28, 56, 0.35);
            color: #0f172a;
            background: linear-gradient(135deg, var(--brand-sky), var(--brand-gold));
        }
        
        .internship-item {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            transition: box-shadow 0.3s ease;
        }
        
        .internship-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .internship-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .internship-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .internship-meta {
            display: flex;
            gap: 15px;
            color: #666;
            font-size: 14px;
        }
        
        .internship-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-active {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-inactive {
            background: #ffebee;
            color: #c62828;
        }
        
        .applications-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 28px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(1, 28, 56, 0.1);
            border: 1px solid rgba(1, 28, 56, 0.1);
        }
        
        .application-item {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
        }
        
        .application-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .student-name {
            font-weight: bold;
            color: #333;
        }
        
        .application-status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-accepted {
            background: #d4edda;
            color: #155724;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        .application-details {
            color: #666;
            font-size: 14px;
        }
        
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 20px;
            color: #333;
            cursor: pointer;
            margin-right: 15px;
        }
        
        @media (max-width: 768px) {
            .mobile-toggle {
                display: block;
            }
            
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .main-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 576px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
        }

        .internship-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .internship-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .internship-header h5 {
            margin: 0;
            color: #1f2937;
            font-weight: 600;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: capitalize;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-inactive {
            background: #f3f4f6;
            color: #6b7280;
        }

        .internship-details {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: #6b7280;
        }

        .internship-details span {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .talent-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 28px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(1, 28, 56, 0.1);
            border: 1px solid rgba(1, 28, 56, 0.08);
        }

        .talent-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
        }

        .talent-filters .filter-control {
            flex: 1 1 200px;
            display: flex;
            flex-direction: column;
            font-size: 0.9rem;
        }

        .talent-filters label {
            font-weight: 600;
            margin-bottom: 6px;
            color: #0f172a;
        }

        .talent-filters select,
        .talent-filters input {
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #0f172a;
        }

        .talent-results-summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
            color: #475569;
            font-size: 0.95rem;
        }
        
        .talent-results-summary button {
            margin-left: auto;
        }

        .talent-students {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
        }

        .talent-student-card {
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 16px;
            padding: 20px;
            background: #fff;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .talent-student-card .profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .talent-student-card img {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e2e8f0;
        }

        .talent-student-card h4 {
            margin: 0;
            font-size: 1.1rem;
            color: #0f172a;
        }

        .talent-meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            font-size: 0.85rem;
            color: #475569;
        }

        .talent-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .badge-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .badge-list span {
            background: rgba(13, 202, 240, 0.15);
            color: #0369a1;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 0.8rem;
        }

        .talent-actions {
            margin-top: auto;
            display: flex;
            justify-content: flex-end;
        }

        .talent-empty,
        .talent-error {
            padding: 40px;
            text-align: center;
            color: #475569;
            border: 1px dashed #cbd5f5;
            border-radius: 16px;
            background: #f8fafc;
        }
    </style>
</head>
<body>
    <header class="header">
        <button class="mobile-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="logo">
            <!-- <img src="images/Logo.jpg" alt="SIBA Logo" style="width: 45px; height: 40px;"> -->
            <span> Company Dashboard</span>
        </div>
        <!-- <div class="nav-links-header">
            <a href="../index.php" class="home-link">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
        </div> -->
        
        <div class="user-info">
            <i class="fas fa-bell" id="notificationBell" style="color: #64748b; font-size: 18px; cursor: pointer; padding: 8px; border-radius: 8px; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(13, 202, 240, 0.1)'; this.style.color='#0dcaf0'" onmouseout="this.style.background='transparent'; this.style.color='#64748b'"></i>
            <div class="dropdown-menu" id="notificationDropdown" style="right: 40px; min-width: 300px;"></div>
            
            <div class="user-avatar" id="userAvatarDropdown" onclick="toggleUserDropdown()">
                <span id="companyInitials">C</span>
            </div>
            <span class="user-name" id="companyName">Company</span>
            <i class="fas fa-chevron-down dropdown-arrow" id="dropdownArrow" onclick="toggleUserDropdown()"></i>
            
            <div class="dropdown-menu" id="userDropdownMenu">
                <div class="dropdown-header">
                    <div class="company-name" id="dropdownCompanyName">Company Name</div>
                    <div class="company-email" id="dropdownCompanyEmail">company@email.com</div>
                </div>
                <a href="#" id="logoutLink" class="logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </header>
    
    <div class="layout">
        <div class="sidebar" id="sidebar">
            <ul class="nav-links">
                <li class="active">
                    <a href="#/dashboard">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#/talent">
                        <i class="fas fa-user-tie"></i>
                        <span>Find Students</span>
                    </a>
                </li>
                <li>
                    <a href="#/post-internship">
                        <i class="fas fa-briefcase"></i>
                        <span>Post Internship</span>
                    </a>
                </li>
                <li>
                    <a href="#/view-internships">
                        <i class="fas fa-list-alt"></i>
                        <span>View Posted Internships</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="main-content" id="mainContent">
            <!-- Dashboard Section -->
            <div id="dashboardSection">
                <div class="brand-hero">
                    <div>
                        <p class="eyebrow">Internship partner hub</p>
                        <h1>Find internship-ready students in minutes.</h1>
                        <p>View complete student records, filter by degree program, CGPA, majors, or city, and contact the right candidates directly from your dashboard.</p>
                        <div class="hero-buttons">
                            <button class="btn btn-primary" onclick="navigateTo('talent')">
                                <i class="fas fa-search"></i> Find Students Now
                            </button>
                            <button class="btn btn-outline" onclick="navigateTo('talent')">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                        </div>
                    </div>
                    <div class="hero-illustration">
                        <strong>What you can do</strong>
                        <ul class="hero-list">
                            <li><i class="fas fa-check-circle"></i>Preview resumes and skills instantly</li>
                            <li><i class="fas fa-check-circle"></i>Bookmark candidates for upcoming drives</li>
                            <li><i class="fas fa-check-circle"></i>Request interviews in one click</li>
                            <li><i class="fas fa-check-circle"></i>Export filtered lists for your HR team</li>
                        </ul>
                    </div>
                </div>

                <div class="quick-metrics">
                    <div class="metric-card">
                        <span>Internships Posted</span>
                        <strong id="dashboardInternshipCount">0</strong>
                    </div>
                    <div class="metric-card">
                        <span>Students loaded</span>
                        <strong id="dashboardStudentCount">0</strong>
                    </div>
                    <div class="metric-card">
                        <span>Cities represented</span>
                        <strong id="dashboardCityCount">0</strong>
                    </div>
                    <div class="metric-card">
                        <span>Unique majors</span>
                        <strong id="dashboardMajorCount">0</strong>
                    </div>
                </div>

                <div class="featured-section">
                    <div class="section-header" style="justify-content: space-between; align-items: center;">
                        <h3>Featured students</h3>
                        <button class="btn btn-primary" onclick="navigateTo('talent')">
                            Browse Directory
                        </button>
                    </div>
                    <div class="featured-students" id="featuredStudents"></div>
                    <p class="featured-empty" id="featuredEmptyState">We will highlight top matches here once you load the student directory.</p>
                </div>
            </div>
            
            <!-- View Posted Internships Section -->
            <div id="internshipsSection" style="display: none;">
                <div class="section-header">
                    <h3>View Posted Internships</h3>
                    <button class="btn btn-primary" onclick="navigateTo('post-internship')">
                        <i class="fas fa-plus"></i> Post New Internship
                    </button>
                </div>
                <div id="allInternships">
                    <!-- All internships will be loaded here -->
                </div>
            </div>
            
            <!-- Post Internship Section -->
            <div id="postInternshipSection" style="display: none;">
                <div class="section-header">
                    <h3>Post New Internship</h3>
                    <p style="color: #64748b; margin-top: 8px;">Create and publish new internship opportunities</p>
                </div>
                
                <div style="background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    <form id="internshipForm">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="title" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Internship Title *</label>
                                <input type="text" id="title" name="title" required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                            </div>
                            <div>
                                <label for="company_name" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Company Name *</label>
                                <input type="text" id="company_name" name="company_name" required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="industry" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Industry Name *</label>
                                <input type="text" id="industry" name="industry" required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                            </div>
                            <div>
                                <label for="department" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Department / Degree Program *</label>
                                <select id="department" name="department" required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                                    <option value="">Select Department / Program</option>
                                    <option value="Computer Science">Computer Science</option>
                                    <option value="Business Administration">Business Administration</option>
                                    <option value="Engineering">Engineering</option>
                                    <option value="Marketing">Marketing</option>
                                    <option value="Finance">Finance</option>
                                    <option value="Human Resources">Human Resources</option>
                                    <option value="Information Technology">Information Technology</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="term" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Term / Season *</label>
                                <select id="term" name="term" required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                                    <option value="">Select Term</option>
                                    <option value="Spring">Spring</option>
                                    <option value="Summer">Summer</option>
                                    <option value="Fall">Fall</option>
                                    <option value="Winter">Winter</option>
                                    <option value="Year Round">Year Round</option>
                                </select>
                            </div>
                            <div>
                                <label for="location" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Location *</label>
                                <input type="text" id="location" name="location" required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="duration" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Duration *</label>
                                <select id="duration" name="duration" required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                                    <option value="">Select Duration</option>
                                    <option value="1 month">1 month</option>
                                    <option value="2 months">2 months</option>
                                    <option value="3 months">3 months</option>
                                    <option value="4 months">4 months</option>
                                    <option value="5 months">5 months</option>
                                    <option value="6 months">6 months</option>
                                    <option value="1 year">1 year</option>
                                </select>
                            </div>
                            <div>
                                <label for="application_deadline" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Application Deadline *</label>
                                <input type="date" id="application_deadline" name="application_deadline" required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="application_url" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Application URL</label>
                            <input type="url" id="application_url" name="application_url" placeholder="https://example.com/apply" style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                            <small style="color: #64748b; font-size: 12px; margin-top: 4px; display: block;">External URL where students can apply for this internship</small>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="max_applications" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Max Applications</label>
                            <input type="number" id="max_applications" name="max_applications" value="50" min="1" style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="description" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Internship Description *</label>
                            <textarea id="description" name="description" rows="6" placeholder="Describe the internship role, responsibilities, and what the intern will learn..." required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; resize: vertical; font-size: 14px;"></textarea>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="requirements" style="display: block; margin-bottom: 8px; font-weight: 600; color: #0f172a;">Requirements *</label>
                            <textarea id="requirements" name="requirements" rows="6" placeholder="List the skills, qualifications, and requirements for this internship..." required style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; resize: vertical; font-size: 14px;"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 16px; margin-top: 10px;">
                            <i class="fas fa-paper-plane"></i> Post Internship
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Applications Section -->
            <div id="applicationsSection" style="display: none;">
                <div class="section-header">
                    <h3>All Applications</h3>
                    <button class="btn btn-primary" onclick="navigateTo('dashboard')">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </button>
                </div>
                <div id="allApplications">
                    <!-- All applications will be loaded here -->
                </div>
            </div>
            
            <!-- Find Talent Section -->
            <div id="findTalentSection" style="display: none;">
                <div class="section-header">
                    <h3>Find Students for Internships</h3>
                    <button class="btn btn-primary" onclick="loadTalentStudents(true)">
                        <i class="fas fa-sync-alt"></i> Refresh List
                    </button>
                </div>
                <div class="talent-section">
                    <div class="talent-filters">
                        <div class="filter-control">
                            <label for="filterDegree">Degree Program</label>
                            <select id="filterDegree">
                                <option value="">All Programs</option>
                            </select>
                        </div>
                        <div class="filter-control">
                            <label for="filterMajor">Majors</label>
                            <select id="filterMajor">
                                <option value="">All Majors</option>
                            </select>
                        </div>
                        <div class="filter-control">
                            <label for="filterGender">Gender</label>
                            <select id="filterGender">
                                <option value="">All</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="filter-control">
                            <label for="filterCity">City</label>
                            <select id="filterCity">
                                <option value="">All Cities</option>
                            </select>
                        </div>
                        <div class="filter-control">
                            <label for="filterCgpa">CGPA (Min)</label>
                            <input type="number" step="0.1" min="0" max="4" id="filterCgpa" placeholder="e.g., 3.0">
                        </div>
                        <div class="filter-control" style="flex: 0 0 auto; align-self: flex-end;">
                            <button class="btn btn-primary" id="resetTalentFilters" type="button">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div class="talent-results-summary">
                        <span id="talentResultCount">Showing 0 students</span>
                        <span id="talentActiveFilters">No filters applied</span>
                        <button class="btn btn-primary" id="downloadFilteredBtn" onclick="downloadFilteredStudents()" style="display: none;">
                            <i class="fas fa-download"></i> Download Filtered Students
                        </button>
                    </div>
                    <div id="talentStudentsContainer" class="talent-students">
                        <!-- Student cards -->
                    </div>
                    <div id="talentEmptyState" class="talent-empty" style="display: none;">
                        <i class="fas fa-user-search mb-2"></i>
                        <p>No students match the selected filters yet. Try adjusting the filters.</p>
                    </div>
                </div>
            </div>
            
            <!-- Profile Section -->
            <div id="profileSection" style="display: none;">
                <div class="section-header">
                    <h3>Company Profile</h3>
                    <button class="btn btn-primary" onclick="showDashboard()">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </button>
                </div>
                
                <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <form id="profileForm">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="profileName" style="display: block; margin-bottom: 5px; font-weight: bold;">Contact Person Name *</label>
                                <input type="text" id="profileName" name="name" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="profileCompanyName" style="display: block; margin-bottom: 5px; font-weight: bold;">Company Name *</label>
                                <input type="text" id="profileCompanyName" name="company_name" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="profileIndustry" style="display: block; margin-bottom: 5px; font-weight: bold;">Industry *</label>
                                <input type="text" id="profileIndustry" name="industry" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="profileWebsite" style="display: block; margin-bottom: 5px; font-weight: bold;">Website</label>
                                <input type="url" id="profileWebsite" name="website" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 16px;">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Check authentication on page load
        document.addEventListener('DOMContentLoaded', function() {
            checkAuth();
            // Initialize router after auth
            renderRoute(location.hash);
            initTalentFilterListeners();
            
            // Always load dashboard data on page load so stats and alerts are correct
            setTimeout(() => {
                loadDashboardData();
            }, 500);
            // Notifications logic
            const token = localStorage.getItem('token');
            const bell = document.getElementById('notificationBell');
            const dropdown = document.getElementById('notificationDropdown');
            bell.addEventListener('click', async function() {
                if (dropdown.style.display === 'block') {
                    dropdown.style.display = 'none';
                    return;
                }
                dropdown.innerHTML = '<div style="padding:10px">Loading...</div>';
                dropdown.style.display = 'block';
                try {
                    const res = await fetch('/api/company/notifications', { headers: { 'Authorization': `Bearer ${token}` } });
                    const data = await res.json();
                    if (!data.success || !data.data.notifications.length) {
                        dropdown.innerHTML = '<div style="padding:10px">No notifications</div>';
                        return;
                    }
                    dropdown.innerHTML = data.data.notifications.map(n => `<div style='padding:10px;border-bottom:1px solid #eee'><b>${n.title}</b><br>${n.message}<br><small>${new Date(n.created_at).toLocaleString()}</small></div>`).join('');
                } catch (e) {
                    dropdown.innerHTML = '<div style="padding:10px">Error loading notifications</div>';
                }
            });
            window.addEventListener('click', function(e) {
                if (!bell.contains(e.target)) dropdown.style.display = 'none';
            });
        });

        // Lightweight client-side router for smooth section navigation
        function navigateTo(route) {
            const normalized = route.startsWith('#/') ? route : `#/` + route;
            if (location.hash !== normalized) {
                location.hash = normalized;
            } else {
                renderRoute(normalized);
            }
        }

        window.addEventListener('hashchange', () => renderRoute(location.hash));

        function renderRoute(hash) {
            const route = (hash || '#/dashboard').replace('#/', '');
            switch (route) {
                case 'dashboard':
                    showDashboard();
                    break;
                case 'talent':
                    showFindTalent();
                    break;
                case 'post-internship':
                    showPostInternship();
                    break;
                case 'view-internships':
                    showInternships();
                    break;
                default:
                    showDashboard();
            }
        }

        // Authentication check
        function checkAuth() {
            const token = localStorage.getItem('token');
            const userData = JSON.parse(localStorage.getItem('userData') || '{}');
            
            if (!token || userData.userType !== 'company') {
                window.location.href = 'login.php';
                return;
            }
            
            // Update company name in header
            const companyName = userData.company_name || 'Company';
            const companyEmail = userData.email || 'company@email.com';
            
            document.getElementById('companyName').textContent = companyName;
            document.getElementById('dropdownCompanyName').textContent = companyName;
            document.getElementById('dropdownCompanyEmail').textContent = companyEmail;
            
            // Update avatar with company initials
            const initials = companyName.split(' ').map(word => word.charAt(0)).join('').toUpperCase().substring(0, 2);
            document.getElementById('companyInitials').textContent = initials;
            
            // Update page title with company name
            document.title = `${companyName} - Company Dashboard - SIBA`;
        }

        // Toggle user dropdown
        function toggleUserDropdown() {
            const dropdown = document.getElementById('userDropdownMenu');
            const arrow = document.getElementById('dropdownArrow');
            
            if (dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
                arrow.classList.remove('active');
            } else {
                dropdown.classList.add('show');
                arrow.classList.add('active');
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const userInfo = document.querySelector('.user-info');
            const dropdown = document.getElementById('userDropdownMenu');
            const arrow = document.getElementById('dropdownArrow');
            
            if (!userInfo.contains(event.target)) {
                dropdown.classList.remove('show');
                arrow.classList.remove('active');
            }
        });

        // Navigation functions
        function showDashboard() {
            hideAllSections();
            document.getElementById('dashboardSection').style.display = 'block';
            setActive('dashboard');
            loadDashboardData();
            // Auto-refresh student data
            if (!talentOptionsLoaded && !talentLoading) {
                loadTalentStudents(true);
            } else if (talentOptionsLoaded) {
                // Refresh even if already loaded
                loadTalentStudents(true);
            }
        }

        function showInternships() {
            hideAllSections();
            document.getElementById('internshipsSection').style.display = 'block';
            setActive('internships');
            loadAllInternships();
        }

        function showPostInternship() {
            hideAllSections();
            document.getElementById('postInternshipSection').style.display = 'block';
            setActive('post');
        }

        function showApplications() {
            hideAllSections();
            document.getElementById('applicationsSection').style.display = 'block';
            setActive('applications');
            loadAllApplications();
        }

        function showFindTalent() {
            hideAllSections();
            document.getElementById('findTalentSection').style.display = 'block';
            setActive('talent');
            if (!talentOptionsLoaded && !talentLoading) {
                loadTalentStudents();
            }
        }

        function showProfile() {
            hideAllSections();
            document.getElementById('profileSection').style.display = 'block';
            setActive('profile');
            loadProfileData();
        }

        function hideAllSections() {
            document.querySelectorAll('.nav-links li').forEach(li => li.classList.remove('active'));
            const sections = [
                'dashboardSection',
                'internshipsSection',
                'postInternshipSection',
                'applicationsSection',
                'profileSection',
                'findTalentSection'
            ];
            sections.forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.display = 'none';
            });
        }

        // Set active nav item based on route key
        function setActive(routeKey) {
            const links = document.querySelectorAll('.nav-links a[href^="#/"]');
            links.forEach(a => {
                const li = a.closest('li');
                if (!li) return;
                const href = a.getAttribute('href');
                if (href === `#/${routeKey}` || 
                    (routeKey === 'post' && href === '#/post-internship') ||
                    (routeKey === 'internships' && href === '#/view-internships')) {
                    li.classList.add('active');
                } else {
                    li.classList.remove('active');
                }
            });
        }

        const talentFilters = {
            degree_program: '',
            major: '',
            gender: '',
            city: '',
            cgpa: ''
        };
        let talentOptionsLoaded = false;
        let talentLoading = false;

        // Load dashboard data
        async function loadDashboardData() {
            try {
                const token = localStorage.getItem('token');
                if (!token) {
                    window.location.href = 'login.php';
                    return;
                }

                const response = await fetch(`backend/dashboard.php?token=${encodeURIComponent(token)}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });

                if (!response.ok) {
                    if (response.status === 401) {
                        window.location.href = 'login.php';
                        return;
                    }
                    throw new Error('Failed to load dashboard data');
                }

                const data = await response.json();
                
                if (data.success) {
                    if (data.data && data.data.user && data.data.user.company_name) {
                        document.getElementById('companyName').textContent = data.data.user.company_name;
                        document.title = `${data.data.user.company_name} - Company Dashboard - SIBA`;
                    }

                    // Update internships total from dashboard stats if available
                    if (data.data && data.data.stats && typeof data.data.stats.totalInternships !== 'undefined') {
                        const totalEl = document.getElementById('dashboardInternshipCount');
                        if (totalEl) {
                            totalEl.textContent = data.data.stats.totalInternships;
                        }
                    } else {
                        // Fallback: fetch count from internships endpoint
                        loadInternshipCount();
                    }

                    // Show success notification on every successful load
                    if (sessionStorage.getItem('justLoggedIn') === 'true') {
                        showSuccess('Successfully logged in! Dashboard loaded.');
                        sessionStorage.removeItem('justLoggedIn');
                    } else {
                        showSuccess('Dashboard data loaded successfully.');
                    }
                    
                    // Don't show error if data loaded successfully
                    return;
                } else {
                    // Only throw error if data.success is explicitly false
                    throw new Error(data.message || 'Failed to load dashboard data');
                }
                
            } catch (error) {
                console.error('Error loading dashboard data:', error);
                // Only show error if it's a real error, not if data loaded successfully
                if (error.message && !error.message.includes('Failed to load dashboard data')) {
                    showError('Failed to load dashboard data: ' + error.message);
                }
            }
        }

        // Load all internships
        // Load internship count for dashboard
        async function loadInternshipCount() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?token=${encodeURIComponent(token)}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    const count = data.data && data.data.internships ? data.data.internships.length : 0;
                    const countElement = document.getElementById('dashboardInternshipCount');
                    if (countElement) {
                        countElement.textContent = count;
                    }
                }
            } catch (error) {
                console.error('Error loading internship count:', error);
            }
        }

        async function loadAllInternships() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?token=${encodeURIComponent(token)}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to load internships');
                }

                const data = await response.json();
                updateAllInternships(data.data.internships);
                
                // Update count in dashboard
                const count = data.data && data.data.internships ? data.data.internships.length : 0;
                const countElement = document.getElementById('dashboardInternshipCount');
                if (countElement) {
                    countElement.textContent = count;
                }
                
            } catch (error) {
                console.error('Error loading internships:', error);
                showError('Failed to load internships');
            }
        }

        // Load all applications
        async function loadAllApplications() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?token=${encodeURIComponent(token)}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to load applications');
                }

                const data = await response.json();
                
                // Get all applications from all internships
                let allApplications = [];
                for (const internship of data.data.internships) {
                    const appResponse = await fetch(`backend/internships.php?id=${internship.id}`, {
                        headers: {
                            'Authorization': `Bearer ${token}`
                        }
                    });
                    
                    if (appResponse.ok) {
                        const appData = await appResponse.json();
                        allApplications = allApplications.concat(appData.data.applications);
                    }
                }
                
                updateAllApplications(allApplications);
                
            } catch (error) {
                console.error('Error loading applications:', error);
                showError('Failed to load applications');
            }
        }

        // Load profile data
        async function loadProfileData() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch('backend/profile.php', {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to load profile');
                }

                const data = await response.json();
                const profile = data.data;
                
                // Fill form fields
                document.getElementById('profileName').value = profile.name || '';
                document.getElementById('profileCompanyName').value = profile.company_name || '';
                document.getElementById('profileIndustry').value = profile.industry || '';
                document.getElementById('profileWebsite').value = profile.website || '';
                
            } catch (error) {
                console.error('Error loading profile:', error);
                showError('Failed to load profile data');
            }
        }

        function initTalentFilterListeners() {
            const degreeSelect = document.getElementById('filterDegree');
            const majorSelect = document.getElementById('filterMajor');
            const genderSelect = document.getElementById('filterGender');
            const citySelect = document.getElementById('filterCity');
            const cgpaInput = document.getElementById('filterCgpa');
            const resetBtn = document.getElementById('resetTalentFilters');

            if (!degreeSelect) return;

            degreeSelect.addEventListener('change', (e) => applyTalentFilter('degree_program', e.target.value));
            majorSelect.addEventListener('change', (e) => applyTalentFilter('major', e.target.value));
            genderSelect.addEventListener('change', (e) => applyTalentFilter('gender', e.target.value));
            citySelect.addEventListener('change', (e) => applyTalentFilter('city', e.target.value));
            cgpaInput.addEventListener('input', (e) => applyTalentFilter('cgpa', e.target.value));
            resetBtn.addEventListener('click', () => resetTalentFilters());
        }

        function applyTalentFilter(key, value) {
            if (talentFilters[key] === value) return;
            talentFilters[key] = value;
            loadTalentStudents();
        }

        function resetTalentFilters() {
            talentFilters.degree_program = '';
            talentFilters.major = '';
            talentFilters.gender = '';
            talentFilters.city = '';
            talentFilters.cgpa = '';
            document.getElementById('filterDegree').value = '';
            document.getElementById('filterMajor').value = '';
            document.getElementById('filterGender').value = '';
            document.getElementById('filterCity').value = '';
            document.getElementById('filterCgpa').value = '';
            loadTalentStudents();
        }

        function updateTalentSummary(count) {
            const summary = document.getElementById('talentResultCount');
            const active = document.getElementById('talentActiveFilters');
            if (summary) {
                summary.textContent = `Showing ${count} student${count === 1 ? '' : 's'}`;
            }
            if (active) {
                const applied = Object.entries(talentFilters)
                    .filter(([, value]) => value)
                    .map(([key, value]) => `${key.replace('_', ' ')}: ${value}`);
                active.textContent = applied.length ? `Filters: ${applied.join(', ')}` : 'No filters applied';
            }
        }

        async function loadTalentStudents(forceRefresh = false) {
            const container = document.getElementById('talentStudentsContainer');
            const emptyState = document.getElementById('talentEmptyState');
            if (!container) return;
            if (talentLoading) return;
            talentLoading = true;
            emptyState.style.display = 'none';
            container.innerHTML = '<div class="talent-empty" style="grid-column: 1 / -1;">Loading students...</div>';

            const token = localStorage.getItem('token');
            if (!token) {
                window.location.href = 'login.php';
                return;
            }

            const params = new URLSearchParams();
            Object.entries(talentFilters).forEach(([key, value]) => {
                if (value) {
                    if (key === 'cgpa') {
                        const numeric = parseFloat(value);
                        if (!isNaN(numeric) && numeric >= 0 && numeric <= 4) {
                            params.append(key, numeric.toString());
                        }
                    } else {
                        params.append(key, value);
                    }
                }
            });
            if (forceRefresh) params.append('ts', Date.now());

            try {
                const tokenParam = `token=${encodeURIComponent(token)}`;
                const existingParams = params.toString();
                const separator = existingParams ? '&' : '?';
                const response = await fetch(`backend/students.php${existingParams ? `?${existingParams}&${tokenParam}` : `?${tokenParam}`}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });

                if (response.status === 401) {
                    window.location.href = 'login.php';
                    return;
                }

                if (!response.ok) {
                    throw new Error('Failed to load students');
                }

                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Unable to load students');
                }

                const students = data.data.students || [];
                renderTalentStudents(students);
                updateTalentSummary(students.length);

                if (!talentOptionsLoaded || forceRefresh) {
                    populateTalentFilterOptions(data.data.filters || {});
                    talentOptionsLoaded = true;
                }
            } catch (error) {
                console.error('Talent load error', error);
                container.innerHTML = '';
                emptyState.className = 'talent-error';
                emptyState.textContent = error.message || 'Unable to load students. Please try again.';
                emptyState.style.display = 'block';
            } finally {
                talentLoading = false;
            }
        }

        function populateTalentFilterOptions(filters) {
            populateSelectOptions('filterDegree', filters.degree_programs || [], 'All Programs');
            populateSelectOptions('filterMajor', filters.majors || [], 'All Majors');
            populateSelectOptions('filterCity', filters.cities || [], 'All Cities');

            if ((filters.genders || []).length) {
                const genderSelect = document.getElementById('filterGender');
                const current = genderSelect.value;
                const baseHtml = `
                    <option value="">All</option>
                    ${filters.genders.map(g => `<option value="${g}">${g}</option>`).join('')}
                `;
                genderSelect.innerHTML = baseHtml;
                genderSelect.value = current;
            }
        }

        function populateSelectOptions(selectId, values, placeholder) {
            const select = document.getElementById(selectId);
            if (!select) return;
            const current = select.value;
            select.innerHTML = '';
            const baseOption = document.createElement('option');
            baseOption.value = '';
            baseOption.textContent = placeholder;
            select.appendChild(baseOption);

            const uniqueValues = [...new Set(values.filter(Boolean))].sort((a, b) => a.localeCompare(b));
            uniqueValues.forEach(value => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value;
                select.appendChild(option);
            });
            select.value = current;
        }

        function renderTalentStudents(students) {
            const container = document.getElementById('talentStudentsContainer');
            const emptyState = document.getElementById('talentEmptyState');
            const downloadBtn = document.getElementById('downloadFilteredBtn');
            container.innerHTML = '';
            updateDashboardSnapshot(students);

            // Normalize and cache student data for downloads/resume
            currentFilteredStudents = students.map(student => {
                const studentId = getStudentIdentifier(student);
                const cgpaNumeric = parseFloat(student.cgpa);
                const normalized = { 
                    ...student, 
                    student_id: studentId,
                    cgpa_numeric: (!isNaN(cgpaNumeric) && cgpaNumeric >= 0 && cgpaNumeric <= 4) ? Number(cgpaNumeric.toFixed(2)) : null
                };
                if (studentId) {
                    studentDetailsCache.set(Number(studentId), normalized);
                }
                return normalized;
            });
            const normalizedStudents = currentFilteredStudents;
            
            // Show/hide download button
            if (downloadBtn) {
                downloadBtn.style.display = normalizedStudents.length > 0 ? 'inline-flex' : 'none';
            }

            if (!normalizedStudents.length) {
                emptyState.className = 'talent-empty';
                emptyState.innerHTML = '<i class="fas fa-user-slash mb-2"></i><p>No students found for the selected filters.</p>';
                emptyState.style.display = 'block';
                updateFeaturedStudents([]);
                return;
            }

            emptyState.style.display = 'none';
            normalizedStudents.forEach(student => {
                const studentId = student.student_id;
                if (!studentId) return;
                const card = document.createElement('div');
                card.className = 'talent-student-card';
                const initialsFallback = encodeURIComponent((student.name || 'Student').split(' ').map(word => word.charAt(0)).join('').substring(0, 2));
                const photo = student.photo_path || `https://ui-avatars.com/api/?background=0D8ABC&color=fff&name=${initialsFallback || 'ST'}`;
                const skills = formatTalentList(student.skills);
                const specialization = student.specialization || 'Specialization not provided';
                const city = student.city || 'Not specified';
                const cgpa = student.cgpa ? parseFloat(student.cgpa).toFixed(2) : 'N/A';
                const safeStudentName = (student.name || student.full_name || 'Student').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

                card.innerHTML = `
                    <div class="profile">
                        <img src="${photo}" alt="${student.name || 'Student'}">
                        <div>
                            <h4>${student.name || 'Student'}</h4>
                            <p style="margin:0;color:#64748b;">${student.degree_program || 'Degree Program'} • ${student.major || 'Major'}</p>
                        </div>
                    </div>
                    <div class="talent-meta">
                        <span><i class="fas fa-map-marker-alt"></i>${city}</span>
                        <span><i class="fas fa-venus-mars"></i>${student.gender || 'N/A'}</span>
                        <span><i class="fas fa-id-card"></i>${student.cms_id || 'CMS N/A'}</span>
                        <span><i class="fas fa-chart-line"></i>CGPA: ${cgpa}</span>
                    </div>
                    <div>
                        <small class="text-uppercase text-muted">Focus</small>
                        <p style="margin:4px 0 0;">${specialization}</p>
                    </div>
                    <div>
                        <small class="text-uppercase text-muted">Skills</small>
                        <div class="badge-list">
                            ${skills.length ? skills.slice(0, 4).map(skill => `<span>${skill}</span>`).join('') : '<span>Skills Not Added</span>'}
                        </div>
                    </div>
                    <div class="talent-actions">
                        <button class="btn btn-outline-primary btn-sm" onclick="openStudentResume(${studentId})">
                            <i class="fas fa-eye"></i> View Details
                        </button>
                        <button class="btn btn-outline-success btn-sm" onclick="downloadStudentProfile(${studentId}, '${safeStudentName}')" style="margin-left: 8px;">
                            <i class="fas fa-download"></i> Download
                        </button>
                    </div>
                `;
                container.appendChild(card);
            });
            updateFeaturedStudents(normalizedStudents);
        }

        function formatTalentList(rawValue) {
            if (!rawValue) return [];
            if (Array.isArray(rawValue)) return rawValue;
            try {
                const parsed = JSON.parse(rawValue);
                if (Array.isArray(parsed)) return parsed;
            } catch (e) {}
            if (typeof rawValue === 'string') {
                return rawValue.split(/[,•]/).map(item => item.trim()).filter(Boolean);
            }
            return [];
        }

        function triggerFileDownload(blob, filename) {
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(url);
        }

        function escapeHtml(text) {
            if (text === null || text === undefined) return '';
            const div = document.createElement('div');
            div.textContent = String(text);
            return div.innerHTML;
        }

        function formatResumeText(text) {
            if (!text) return 'Not provided';
            if (Array.isArray(text)) {
                return text.map(item => {
                    if (Array.isArray(item)) return item.filter(v => v != null && v !== '').join(', ');
                    if (typeof item === 'object' && item !== null) {
                        const entries = Object.entries(item)
                            .filter(([k, v]) => v != null && v !== '')
                            .map(([k, v]) => {
                                if (Array.isArray(v)) {
                                    return `${k}: ${v.filter(x => x != null && x !== '').join(', ')}`;
                                }
                                return `${k}: ${v}`;
                            });
                        return entries.join(' | ');
                    }
                    return String(item || '');
                }).filter(item => item && item.trim() !== '').join(' | ');
            }
            if (typeof text === 'string') {
                const trimmed = text.trim();
                if (!trimmed) return 'Not provided';
                try {
                    const parsed = JSON.parse(trimmed);
                    if (Array.isArray(parsed)) {
                        return parsed.map(item => {
                            if (Array.isArray(item)) {
                                return item.filter(v => v != null && v !== '').join(', ');
                            }
                            if (typeof item === 'object' && item !== null) {
                                const entries = Object.entries(item)
                                    .filter(([k, v]) => v != null && v !== '')
                                    .map(([k, v]) => {
                                        if (Array.isArray(v)) {
                                            return `${k}: ${v.filter(x => x != null && x !== '').join(', ')}`;
                                        }
                                        return `${k}: ${v}`;
                                    });
                                return entries.join(' | ');
                            }
                            return String(item || '');
                        }).filter(item => item && item.trim() !== '').join(' | ');
                    }
                    if (parsed && typeof parsed === 'object') {
                        const entries = Object.entries(parsed)
                            .filter(([k, v]) => v != null && v !== '')
                            .map(([k, v]) => {
                                if (Array.isArray(v)) {
                                    return `${k}: ${v.filter(x => x != null && x !== '').join(', ')}`;
                                }
                                return `${k}: ${v}`;
                            });
                        return entries.join(' | ');
                    }
                } catch (e) {
                    // Not JSON, return as-is
                }
                return trimmed;
            }
            if (typeof text === 'object' && text !== null) {
                const entries = Object.entries(text)
                    .filter(([k, v]) => v != null && v !== '')
                    .map(([k, v]) => {
                        if (Array.isArray(v)) {
                            return `${k}: ${v.filter(x => x != null && x !== '').join(', ')}`;
                        }
                        return `${k}: ${v}`;
                    });
                return entries.join(' | ');
            }
            return String(text || 'Not provided');
        }

        function parseScholasticsData(rawValue) {
            if (!rawValue) return [];
            if (Array.isArray(rawValue)) return rawValue;
            if (typeof rawValue === 'string') {
                try {
                    const parsed = JSON.parse(rawValue);
                    return Array.isArray(parsed) ? parsed : [];
                } catch (e) {
                    return [];
                }
            }
            return [];
        }

        function extractCgpaFromScholasticsData(student, scholasticsData) {
            const existing = parseFloat(student?.cgpa);
            if (!isNaN(existing) && existing > 0 && existing <= 4) {
                return existing;
            }

            if (!scholasticsData || !scholasticsData.length) {
                return null;
            }

            const lastEntry = scholasticsData[scholasticsData.length - 1] || {};
            if (lastEntry.grade) {
                const gradeStr = String(lastEntry.grade);
                const cgpaMatch = gradeStr.match(/(\d+\.?\d*)\s*\/\s*4/i) || gradeStr.match(/^(\d+\.?\d*)$/);
                if (cgpaMatch) {
                    const value = parseFloat(cgpaMatch[1]);
                    if (!isNaN(value) && value >= 0 && value <= 4) {
                        return value;
                    }
                }
            }

            for (let i = scholasticsData.length - 1; i >= 0; i--) {
                const item = scholasticsData[i];
                if (!item || typeof item !== 'object') continue;
                if (item.cgpa || item.CGPA) {
                    const value = parseFloat(item.cgpa || item.CGPA);
                    if (!isNaN(value) && value >= 0 && value <= 4) {
                        return value;
                    }
                }
            }

            return null;
        }

        function slugifyFileName(text, fallback = 'student') {
            const base = (text || fallback).toString().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
            return base || fallback.toLowerCase();
        }

        let html2pdfLoaderPromise = null;
        let jsZipLoaderPromise = null;

        function loadExternalScript(url) {
            return new Promise((resolve, reject) => {
                const existing = document.querySelector(`script[src="${url}"]`);
                if (existing) {
                    if (existing.getAttribute('data-loaded') === 'true') {
                        resolve();
                        return;
                    }
                    existing.addEventListener('load', () => resolve());
                    existing.addEventListener('error', () => reject(new Error(`Failed to load script: ${url}`)));
                    return;
                }

                const script = document.createElement('script');
                script.src = url;
                script.async = true;
                script.onload = () => {
                    script.setAttribute('data-loaded', 'true');
                    resolve();
                };
                script.onerror = () => reject(new Error(`Failed to load script: ${url}`));
                document.head.appendChild(script);
            });
        }

        function ensureHtml2PdfLoaded() {
            if (window.html2pdf) return Promise.resolve();
            if (!html2pdfLoaderPromise) {
                html2pdfLoaderPromise = loadExternalScript('https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js');
            }
            return html2pdfLoaderPromise;
        }

        function ensureJSZipLoaded() {
            if (window.JSZip) return Promise.resolve();
            if (!jsZipLoaderPromise) {
                jsZipLoaderPromise = loadExternalScript('https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js');
            }
            return jsZipLoaderPromise;
        }

        const studentDetailsCache = new Map();
        let currentFilteredStudents = [];
        let companyDownloadInProgress = false;

        function getStudentIdentifier(student) {
            if (!student) return null;
            return student.student_id || student.resume_student_id || student.id || null;
        }

        async function fetchStudentDetails(studentId) {
            const id = parseInt(studentId, 10);
            if (!id) {
                throw new Error('Invalid student identifier');
            }

            if (studentDetailsCache.has(id)) {
                return studentDetailsCache.get(id);
            }

            const token = localStorage.getItem('token');
            if (!token) {
                throw new Error('Authentication required');
            }

            const response = await fetch(`backend/students.php?student_id=${id}&token=${encodeURIComponent(token)}`, {
                headers: { 
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                }
            });

            if (!response.ok) {
                throw new Error('Failed to load student resume');
            }

            const data = await response.json();
            if (!data.success || !data.data.student) {
                throw new Error('Student resume not found');
            }

            const student = data.data.student;
            studentDetailsCache.set(id, student);
            return student;
        }

        async function openStudentResume(studentId) {
            try {
                const student = await fetchStudentDetails(studentId);
                showStudentResumeModal(student);
            } catch (error) {
                console.error('Error loading student resume:', error);
                showError('Failed to load student resume: ' + error.message);
            }
        }

        function showStudentResumeModal(student) {
            const photo = student.photo_path || `https://ui-avatars.com/api/?background=0D8ABC&color=fff&name=${encodeURIComponent(student.name || 'Student')}`;
            const skills = formatTalentList(student.skills);
            const resumeStudentId = getStudentIdentifier(student);
            const safeModalName = (student.name || student.full_name || 'Student').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
            const formatText = (text) => {
                if (!text) return 'Not provided';
                try {
                    const parsed = JSON.parse(text);
                    if (Array.isArray(parsed)) {
                        // Handle nested arrays
                        return parsed.map(item => {
                            if (Array.isArray(item)) {
                                return item.join(', ');
                            } else if (typeof item === 'object') {
                                return Object.entries(item).map(([k, v]) => `${k}: ${v}`).join(', ');
                            }
                            return item;
                        }).join(' | ');
                    }
                    return parsed;
                } catch {
                    return text;
                }
            };
            
            // Extract CGPA from scholastics - get from last institution's grade field
            let cgpa = student.cgpa;
            let scholasticsData = [];
            
            if (student.scholastics) {
                try {
                    scholasticsData = typeof student.scholastics === 'string' 
                        ? JSON.parse(student.scholastics) 
                        : student.scholastics;
                    
                    if (Array.isArray(scholasticsData) && scholasticsData.length > 0) {
                        // Get CGPA from the last institution (most recent)
                        const lastEntry = scholasticsData[scholasticsData.length - 1];
                        
                        if (lastEntry && lastEntry.grade) {
                            // Extract CGPA from grade field (format: "3.5 / 4" or "3.5" or "85%")
                            const gradeStr = String(lastEntry.grade);
                            
                            // Try to extract number between 1-4 (CGPA scale)
                            // Look for patterns like "3.5 / 4", "3.5", "3.5/4", etc.
                            const cgpaMatch = gradeStr.match(/(\d+\.?\d*)\s*\/\s*4/i) || 
                                             gradeStr.match(/(\d+\.?\d*)(?:\s*\/\s*4)?/);
                            
                            if (cgpaMatch) {
                                const extractedCgpa = parseFloat(cgpaMatch[1]);
                                // Only use if it's between 0-4 (valid CGPA range)
                                if (extractedCgpa >= 0 && extractedCgpa <= 4) {
                                    cgpa = extractedCgpa;
                                }
                            }
                        }
                        
                        // Also check for direct cgpa field in any entry
                        if (!cgpa) {
                            for (let i = scholasticsData.length - 1; i >= 0; i--) {
                                const item = scholasticsData[i];
                                if (item && (item.cgpa || item.CGPA)) {
                                    const val = parseFloat(item.cgpa || item.CGPA);
                                    if (val >= 0 && val <= 4) {
                                        cgpa = val;
                                        break;
                                    }
                                }
                            }
                        }
                    }
                } catch (e) {
                    console.error('Error parsing scholastics:', e);
                }
            }
            
            const cgpaDisplay = cgpa ? parseFloat(cgpa).toFixed(2) : 'N/A';

            const modalHtml = `
                <div class="modal fade" id="studentResumeModal" tabindex="-1">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header" style="background: linear-gradient(135deg, #011c38, #012b59); color: white;">
                                <h5 class="modal-title">
                                    <i class="fas fa-user-graduate me-2"></i>Student Resume - ${student.name || student.full_name || 'Student'}
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" style="padding: 20px;">
                                <!-- Header: photo + basic info, left-aligned -->
                                <div style="display: flex; align-items: flex-start; gap: 16px; margin-bottom: 20px;">
                                    <img src="${photo}" alt="${student.name}" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid #0dcaf0;">
                                    <div>
                                        <h5 class="mb-1" style="margin: 0; font-size: 1.15rem;">${student.name || student.full_name || 'Student'}</h5>
                                        <p class="text-muted mb-1" style="margin: 0; font-size: 0.9rem;">${student.degree_program || 'Degree Program'}</p>
                                        <p class="text-muted mb-0" style="margin: 0; font-size: 0.9rem;">${student.major || 'Major'}</p>
                                    </div>
                                </div>
                                
                                <!-- Key info in rows, left aligned -->
                                <div style="max-width: 900px; margin: 0; text-align: left;">
                                    <div style="display: flex; flex-direction: column; gap: 10px;">
                                        <div style="display: flex; align-items: flex-start; width: 100%;">
                                            <strong style="min-width: 130px; margin-right: 12px; flex-shrink: 0;"><i class="fas fa-envelope me-2"></i>Email:</strong>
                                            <span style="flex: 1; word-wrap: break-word; word-break: break-word;">${student.email || 'N/A'}</span>
                                        </div>
                                        <div style="display: flex; align-items: flex-start; width: 100%;">
                                            <strong style="min-width: 130px; margin-right: 12px; flex-shrink: 0;"><i class="fas fa-id-card me-2"></i>CMS ID:</strong>
                                            <span style="flex: 1; word-wrap: break-word; word-break: break-word;">${student.cms_id || 'N/A'}</span>
                                        </div>
                                        <div style="display: flex; align-items: flex-start; width: 100%;">
                                            <strong style="min-width: 130px; margin-right: 12px; flex-shrink: 0;"><i class="fas fa-phone me-2"></i>Contact:</strong>
                                            <span style="flex: 1; word-wrap: break-word; word-break: break-word;">${student.contact_number || 'N/A'}</span>
                                        </div>
                                        <div style="display: flex; align-items: flex-start; width: 100%;">
                                            <strong style="min-width: 130px; margin-right: 12px; flex-shrink: 0;"><i class="fas fa-map-marker-alt me-2"></i>City:</strong>
                                            <span style="flex: 1; word-wrap: break-word; word-break: break-word;">${student.city || student.current_town || student.home_town || 'N/A'}</span>
                                        </div>
                                        <div style="display: flex; align-items: flex-start; width: 100%;">
                                            <strong style="min-width: 130px; margin-right: 12px; flex-shrink: 0;"><i class="fas fa-venus-mars me-2"></i>Gender:</strong>
                                            <span style="flex: 1; word-wrap: break-word; word-break: break-word;">${student.gender || 'N/A'}</span>
                                        </div>
                                        <div style="display: flex; align-items: flex-start; width: 100%;">
                                            <strong style="min-width: 130px; margin-right: 12px; flex-shrink: 0;"><i class="fas fa-chart-line me-2"></i>CGPA:</strong>
                                            <span style="flex: 1; word-wrap: break-word; word-break: break-word;">${cgpaDisplay}</span>
                                        </div>
                                        ${student.date_of_birth ? `
                                        <div style="display: flex; align-items: flex-start; width: 100%;">
                                            <strong style="min-width: 130px; margin-right: 12px; flex-shrink: 0;"><i class="fas fa-birthday-cake me-2"></i>Date of Birth:</strong>
                                            <span style="flex: 1; word-wrap: break-word; word-break: break-word;">${new Date(student.date_of_birth).toLocaleDateString()}</span>
                                        </div>
                                        ` : ''}
                                    </div>
                                </div>

                                ${student.specialization ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 20px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-bullseye me-2"></i>Specialization
                                    </h6>
                                    <div style="word-wrap: break-word; word-break: break-word; line-height: 1.6; color: #475569;">${student.specialization}</div>
                                </div>
                                ` : ''}

                                ${skills.length ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-tools me-2"></i>Skills
                                    </h6>
                                    <div class="badge-list" style="display: flex; justify-content: flex-start; flex-wrap: wrap; gap: 8px;">
                                        ${skills.map(skill => `<span>${skill}</span>`).join('')}
                                    </div>
                                </div>
                                ` : ''}

                                ${scholasticsData && scholasticsData.length > 0 ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-graduation-cap me-2"></i>Scholastics
                                    </h6>
                                    <div style="background: #f8fafc; padding: 12px; border-radius: 8px; overflow-x: auto;">
                                        <table class="table table-bordered mb-0" style="background: white; width: 100%;">
                                            <thead style="background: #011c38; color: white;">
                                                <tr>
                                                    <th style="padding: 8px; text-align: center;">Qualification</th>
                                                    <th style="padding: 8px; text-align: center;">Year</th>
                                                    <th style="padding: 8px; text-align: center;">Institution</th>
                                                    <th style="padding: 8px; text-align: center;">CGPA/Grade</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${scholasticsData.map(item => `
                                                    <tr>
                                                        <td style="padding: 8px; text-align: center;">${item.qualification || 'N/A'}</td>
                                                        <td style="padding: 8px; text-align: center;">${item.year || 'N/A'}</td>
                                                        <td style="padding: 8px; text-align: center;">${item.institution || 'N/A'}</td>
                                                        <td style="padding: 8px; text-align: center;">${item.grade || 'N/A'}</td>
                                                    </tr>
                                                `).join('')}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                ` : student.scholastics ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-graduation-cap me-2"></i>Scholastics
                                    </h6>
                                    <div style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word; background: #f8fafc; padding: 12px; border-radius: 8px; line-height: 1.6; color: #475569;">
                                        ${formatText(student.scholastics)}
                                    </div>
                                </div>
                                ` : ''}

                                ${student.work_experience ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-briefcase me-2"></i>Work Experience
                                    </h6>
                                    <div style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word; line-height: 1.6; color: #475569;">${formatText(student.work_experience)}</div>
                                </div>
                                ` : ''}

                                ${student.major_projects ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-project-diagram me-2"></i>Major Projects
                                    </h6>
                                    <div style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word; line-height: 1.6; color: #475569;">${formatText(student.major_projects)}</div>
                                </div>
                                ` : ''}

                                ${student.achievements ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-trophy me-2"></i>Achievements
                                    </h6>
                                    <div style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word; line-height: 1.6; color: #475569;">${formatText(student.achievements)}</div>
                                </div>
                                ` : ''}

                                ${student.certifications ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-certificate me-2"></i>Certifications
                                    </h6>
                                    <div style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word; line-height: 1.6; color: #475569;">${formatText(student.certifications)}</div>
                                </div>
                                ` : ''}

                                ${student.extra_curricular ? `
                                <div class="mb-4" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-users me-2"></i>Extra Curricular
                                    </h6>
                                    <div style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word; line-height: 1.6; color: #475569;">${formatText(student.extra_curricular)}</div>
                                </div>
                                ` : ''}

                                ${student.interests ? `
                                <div class="mb-2" style="max-width: 900px; margin-top: 10px; text-align: left;">
                                    <h6 style="color: #011c38; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin-bottom: 8px;">
                                        <i class="fas fa-heart me-2"></i>Interests
                                    </h6>
                                    <div style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word; line-height: 1.6; color: #475569;">${formatText(student.interests)}</div>
                                </div>
                                ` : ''}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-primary" onclick="downloadStudentProfile(${resumeStudentId}, '${safeModalName}')">
                                    <i class="fas fa-download"></i> Download Profile
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Remove existing modal if any
            const existingModal = document.getElementById('studentResumeModal');
            if (existingModal) {
                existingModal.remove();
            }

            // Add modal to body
            document.body.insertAdjacentHTML('beforeend', modalHtml);

            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('studentResumeModal'));
            modal.show();
        }

        function updateDashboardSnapshot(students) {
            const totalEl = document.getElementById('dashboardStudentCount');
            const cityEl = document.getElementById('dashboardCityCount');
            const majorEl = document.getElementById('dashboardMajorCount');
            if (!totalEl) return;
            totalEl.textContent = students.length;
            if (cityEl) {
                const citySet = new Set();
                students.forEach(student => {
                    const city = (student.city || student.current_town || '').trim();
                    if (city) citySet.add(city);
                });
                cityEl.textContent = citySet.size;
            }
            if (majorEl) {
                const majorSet = new Set();
                students.forEach(student => {
                    const major = (student.major || '').trim();
                    if (major) majorSet.add(major);
                });
                majorEl.textContent = majorSet.size;
            }
        }

        function updateFeaturedStudents(students) {
            const container = document.getElementById('featuredStudents');
            const emptyState = document.getElementById('featuredEmptyState');
            if (!container || !emptyState) return;
            if (!students.length) {
                container.innerHTML = '';
                emptyState.style.display = 'block';
                return;
            }
            emptyState.style.display = 'none';
            const topStudents = students.slice(0, 3);
            container.innerHTML = topStudents.map(student => {
                const focus = student.specialization || student.degree_program || 'Focus area not set';
                const city = student.city || student.current_town || 'City N/A';
                const skills = formatTalentList(student.skills).slice(0, 3).join(', ') || 'Skills coming soon';
                return `
                    <div class="featured-card">
                        <strong>${student.name || 'Student'}</strong>
                        <small>${focus}</small>
                        <p style="margin:8px 0 0; color:#4a5568;"><i class="fas fa-map-marker-alt" style="color:var(--brand-gold); margin-right:6px;"></i>${city}</p>
                        <p style="margin:4px 0 0; color:#4a5568;"><i class="fas fa-star" style="color:var(--brand-gold); margin-right:6px;"></i>${skills}</p>
                    </div>
                `;
            }).join('');
        }

        // Update recent internships display
        function renderInternships(internships) {
            const container = document.getElementById('recentInternships');
            
            if (!internships.length) {
                container.innerHTML = '<p class="text-muted">No internships posted yet.</p>';
                return;
            }
            
            const html = internships.map(internship => `
                <div class="internship-card">
                    <div class="internship-header">
                        <h5>${internship.title}</h5>
                        <span class="status-badge status-${internship.status}">${internship.status}</span>
                    </div>
                    <p class="text-muted">${internship.description.substring(0, 100)}...</p>
                    <div class="internship-details">
                        <span><i class="fas fa-map-marker-alt"></i> ${internship.location}</span>
                        <span><i class="fas fa-clock"></i> ${internship.duration}</span>
                        <span><i class="fas fa-money-bill"></i> ${internship.stipend}</span>
                    </div>
                    ${internship.status === 'pending' ? 
                        '<div class="alert alert-warning mt-2"><small><i class="fas fa-info-circle"></i> This internship is pending admin approval</small></div>' : 
                        ''
                    }
                </div>
            `).join('');
            
            container.innerHTML = html;
        }

        // View internship details
        async function viewInternshipDetails(internshipId) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?id=${internshipId}&token=${encodeURIComponent(token)}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });

                const responseData = await response.json();

                if (!response.ok) {
                    const errorMessage = responseData.message || `HTTP ${response.status}: ${response.statusText}`;
                    throw new Error(errorMessage);
                }

                if (!responseData.success) {
                    throw new Error(responseData.message || 'Server returned an error');
                }

                const internship = responseData.data.internship;
                const applications = responseData.data.applications;

                // Create modal content
                const modalContent = `
                    <div class="modal fade" id="internshipDetailsModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Internship Details</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    ${internship.status === 'rejected' && internship.rejection_reason ? `
                                        <div class="alert alert-danger" style="margin-bottom: 20px;">
                                            <h6><i class="fas fa-exclamation-circle"></i> Rejection Reason:</h6>
                                            <p style="margin: 0;">${internship.rejection_reason}</p>
                                        </div>
                                    ` : ''}
                                    <div class="row">
                                        <div class="col-md-8">
                                            <h4>${internship.title}</h4>
                                            <p><strong>Status:</strong> <span class="badge bg-${internship.status === 'active' ? 'success' : internship.status === 'pending' ? 'warning' : internship.status === 'rejected' ? 'danger' : 'secondary'}">${internship.status}</span></p>
                                            <p><strong>Company:</strong> ${internship.company_name || 'N/A'}</p>
                                            <p><strong>Industry:</strong> ${internship.industry || 'N/A'}</p>
                                            <p><strong>Department:</strong> ${internship.department || 'N/A'}</p>
                                            <p><strong>Term:</strong> ${internship.term || 'N/A'}</p>
                                            <p><strong>Location:</strong> ${internship.location || 'N/A'}</p>
                                            <p><strong>Duration:</strong> ${internship.duration || 'N/A'}</p>
                                            ${internship.application_deadline ? `<p><strong>Application Deadline:</strong> ${new Date(internship.application_deadline).toLocaleDateString()}</p>` : ''}
                                            ${internship.application_url ? `<p><strong>Application URL:</strong> <a href="${internship.application_url}" target="_blank">${internship.application_url}</a></p>` : ''}
                                            ${internship.max_applications ? `<p><strong>Max Applications:</strong> ${internship.max_applications}</p>` : ''}
                                            <hr>
                                            <h5>Description</h5>
                                            <p>${internship.description || 'N/A'}</p>
                                            <h5>Requirements</h5>
                                            <p>${internship.requirements || 'N/A'}</p>
                                        </div>
                                        <div class="col-md-4">
                                            <h5>Applications (${applications.length})</h5>
                                            ${applications.length > 0 ? applications.map(app => `
                                                <div class="card mb-2">
                                                    <div class="card-body">
                                                        <h6>${app.student_name}</h6>
                                                        <p class="text-muted">${app.student_email}</p>
                                                        <p><strong>Status:</strong> <span class="badge bg-${app.status === 'accepted' ? 'success' : app.status === 'rejected' ? 'danger' : 'warning'}">${app.status}</span></p>
                                                        <p><strong>Applied:</strong> ${new Date(app.applied_at).toLocaleDateString()}</p>
                                                        ${app.cover_letter ? `<p><strong>Cover Letter:</strong> ${app.cover_letter.substring(0, 100)}...</p>` : ''}
                                                    </div>
                                                </div>
                                            `).join('') : '<p class="text-muted">No applications yet</p>'}
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-danger" onclick="deleteInternship(${internship.id}, '${internship.title}')">
                                        <i class="fas fa-trash"></i> Delete Internship
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                // Remove existing modal if any
                const existingModal = document.getElementById('internshipDetailsModal');
                if (existingModal) {
                    existingModal.remove();
                }

                // Add modal to body
                document.body.insertAdjacentHTML('beforeend', modalContent);

                // Show modal
                const modal = new bootstrap.Modal(document.getElementById('internshipDetailsModal'));
                modal.show();

            } catch (error) {
                console.error('Error loading internship details:', error);
                showError(`Failed to load internship details: ${error.message}`);
            }
        }

        // Delete internship
        async function deleteInternship(internshipId, internshipTitle) {
            if (!confirm(`Are you sure you want to delete the internship "${internshipTitle}"? This action cannot be undone.`)) {
                return;
            }

            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?id=${internshipId}&token=${encodeURIComponent(token)}`, {
                    method: 'DELETE',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to delete internship');
                }

                showSuccess('Internship deleted successfully!');
                
                // Close modal if open
                const modal = bootstrap.Modal.getInstance(document.getElementById('internshipDetailsModal'));
                if (modal) {
                    modal.hide();
                }
                
                // Reload internships
                loadAllInternships();
                
            } catch (error) {
                console.error('Error deleting internship:', error);
                showError('Failed to delete internship');
            }
        }

        // Update all internships display
        function updateAllInternships(internships) {
            const container = document.getElementById('allInternships');
            
            if (!internships || internships.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 40px; background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <i class="fas fa-briefcase" style="font-size: 48px; color: #cbd5e1; margin-bottom: 16px;"></i>
                        <p style="color: #64748b; font-size: 16px; margin: 0;">No internships posted yet.</p>
                        <button class="btn btn-primary" onclick="navigateTo('post-internship')" style="margin-top: 20px;">
                            <i class="fas fa-plus"></i> Post Your First Internship
                        </button>
                    </div>
                `;
                return;
            }

            container.innerHTML = internships.map(internship => {
                const status = (internship.status || 'pending').toLowerCase();
                let statusClass = 'status-pending';
                let statusText = 'Pending';
                let statusColor = '#f59e0b';
                let rejectionReason = '';
                
                if (status === 'active') {
                    statusClass = 'status-active';
                    statusText = 'Active';
                    statusColor = '#10b981';
                } else if (status === 'rejected') {
                    statusClass = 'status-rejected';
                    statusText = 'Rejected';
                    statusColor = '#ef4444';
                    rejectionReason = internship.rejection_reason || 'No reason provided';
                }
                
                const deadline = internship.application_deadline ? new Date(internship.application_deadline).toLocaleDateString() : 'N/A';
                const posted = internship.created_at ? new Date(internship.created_at).toLocaleDateString() : 'N/A';
                
                return `
                    <div class="internship-item" style="background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <div class="internship-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                            <div style="flex: 1;">
                                <div class="internship-title" style="font-size: 20px; font-weight: 700; color: #0f172a; margin-bottom: 12px;">
                                    ${internship.title || 'Untitled Internship'}
                                </div>
                                <div class="internship-meta" style="display: flex; flex-wrap: wrap; gap: 16px; color: #64748b; font-size: 14px; margin-bottom: 12px;">
                                    ${internship.company_name ? `<span><i class="fas fa-building"></i> ${internship.company_name}</span>` : ''}
                                    ${internship.location ? `<span><i class="fas fa-map-marker-alt"></i> ${internship.location}</span>` : ''}
                                    ${internship.duration ? `<span><i class="fas fa-clock"></i> ${internship.duration}</span>` : ''}
                                    ${internship.industry ? `<span><i class="fas fa-industry"></i> ${internship.industry}</span>` : ''}
                                    ${internship.department ? `<span><i class="fas fa-graduation-cap"></i> ${internship.department}</span>` : ''}
                                </div>
                                <div style="display: flex; gap: 16px; color: #64748b; font-size: 13px;">
                                    <span><i class="fas fa-calendar-alt"></i> Deadline: ${deadline}</span>
                                    <span><i class="fas fa-calendar-check"></i> Posted: ${posted}</span>
                                </div>
                            </div>
                            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 12px;">
                                <span class="status-badge" style="padding: 6px 16px; border-radius: 20px; font-size: 12px; font-weight: 600; background: ${statusColor}15; color: ${statusColor};">
                                    ${statusText}
                                </span>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn btn-primary" onclick="viewInternshipDetails(${internship.id})" style="padding: 8px 16px; font-size: 13px;">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <button class="btn btn-danger" onclick="deleteInternship(${internship.id}, '${(internship.title || 'Untitled').replace(/'/g, "\\'")}')" style="padding: 8px 16px; font-size: 13px;">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                        ${internship.description ? `
                            <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e2e8f0;">
                                <p style="color: #475569; font-size: 14px; line-height: 1.6; margin: 0;">
                                    ${internship.description.length > 150 ? internship.description.substring(0, 150) + '...' : internship.description}
                                </p>
                            </div>
                        ` : ''}
                        ${status === 'rejected' && rejectionReason ? `
                            <div style="margin-top: 16px; padding: 12px; background: #fef2f2; border-left: 4px solid #ef4444; border-radius: 6px;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                                    <i class="fas fa-exclamation-circle" style="color: #ef4444;"></i>
                                    <strong style="color: #991b1b; font-size: 14px;">Rejection Reason:</strong>
                                </div>
                                <p style="color: #7f1d1d; font-size: 13px; margin: 0; line-height: 1.5;">${rejectionReason}</p>
                            </div>
                        ` : ''}
                    </div>
                `;
            }).join('');
        }

        // Update recent applications display
        function updateRecentApplications(applications) {
            const container = document.getElementById('recentApplications');
            
            if (applications.length === 0) {
                container.innerHTML = '<p style="text-align: center; color: #666;">No applications yet.</p>';
                return;
            }

            container.innerHTML = applications.slice(0, 5).map(app => `
                <div class="application-item">
                    <div class="application-header">
                        <span class="student-name">${app.student_name}</span>
                        <span class="application-status status-${app.status}">${app.status}</span>
                    </div>
                    <div class="application-details">
                        <div>${app.internship_title}</div>
                        <div>Applied: ${new Date(app.applied_at).toLocaleDateString()}</div>
                    </div>
                </div>
            `).join('');
        }

        // Update all applications display
        function updateAllApplications(applications) {
            const container = document.getElementById('allApplications');
            
            if (applications.length === 0) {
                container.innerHTML = '<p style="text-align: center; color: #666;">No applications yet.</p>';
                return;
            }

            container.innerHTML = applications.map(app => `
                <div class="application-item" style="background: #fff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <div class="application-header" style="display: flex; justify-content: between; align-items: center; margin-bottom: 15px;">
                        <div>
                            <h5 style="margin: 0; color: #333;">${app.student_name}</h5>
                            <p style="margin: 0; color: #666; font-size: 14px;">${app.student_email}</p>
                        </div>
                        <span class="badge bg-${app.status === 'accepted' ? 'success' : app.status === 'rejected' ? 'danger' : 'warning'}" style="font-size: 12px;">
                            ${app.status}
                        </span>
                    </div>
                    
                    <div class="application-details" style="margin-bottom: 15px;">
                        <div style="margin-bottom: 8px;"><strong>Internship:</strong> ${app.internship_title}</div>
                        <div style="margin-bottom: 8px;"><strong>Applied:</strong> ${new Date(app.applied_at).toLocaleDateString()}</div>
                        ${app.availability ? `<div style="margin-bottom: 8px;"><strong>Availability:</strong> ${app.availability}</div>` : ''}
                    </div>
                    
                    ${app.motivation ? `
                        <div style="margin-bottom: 15px;">
                            <strong>Motivation:</strong>
                            <p style="margin: 5px 0 0 0; color: #555; font-size: 14px; line-height: 1.4;">${app.motivation.substring(0, 150)}${app.motivation.length > 150 ? '...' : ''}</p>
                        </div>
                    ` : ''}
                    
                    ${app.skills ? `
                        <div style="margin-bottom: 15px;">
                            <strong>Skills & Experience:</strong>
                            <p style="margin: 5px 0 0 0; color: #555; font-size: 14px; line-height: 1.4;">${app.skills.substring(0, 150)}${app.skills.length > 150 ? '...' : ''}</p>
                        </div>
                    ` : ''}
                    
                    ${app.cover_letter ? `
                        <div style="margin-bottom: 15px;">
                            <strong>Cover Letter:</strong>
                            <p style="margin: 5px 0 0 0; color: #555; font-size: 14px; line-height: 1.4;">${app.cover_letter.substring(0, 150)}${app.cover_letter.length > 150 ? '...' : ''}</p>
                        </div>
                    ` : ''}
                    
                    <div style="display: flex; gap: 10px; margin-top: 15px;">
                        <button class="btn btn-success btn-sm" onclick="updateApplicationStatus(${app.id}, 'accepted')" 
                                ${app.status === 'accepted' ? 'disabled' : ''}>
                            <i class="fas fa-check"></i> Accept
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="updateApplicationStatus(${app.id}, 'rejected')"
                                ${app.status === 'rejected' ? 'disabled' : ''}>
                            <i class="fas fa-times"></i> Reject
                        </button>
                        <button class="btn btn-info btn-sm" onclick="viewApplicationDetails(${app.id})">
                            <i class="fas fa-eye"></i> View Details
                        </button>
                    </div>
                </div>
            `).join('');
        }

        // View application details in modal
        async function viewApplicationDetails(applicationId) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/applications.php?id=${applicationId}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                const responseData = await response.json();

                if (!response.ok) {
                    const errorMessage = responseData.message || `HTTP ${response.status}: ${response.statusText}`;
                    throw new Error(errorMessage);
                }

                if (!responseData.success) {
                    throw new Error(responseData.message || 'Server returned an error');
                }

                const app = responseData.data.application;

                // Create and show modal
                const modalHtml = `
                    <div class="modal fade" id="applicationDetailsModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Application Details - ${app.student_name}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Student Information</h6>
                                            <p><strong>Name:</strong> ${app.student_name}</p>
                                            <p><strong>Email:</strong> ${app.student_email}</p>
                                            <p><strong>Applied:</strong> ${new Date(app.applied_at).toLocaleDateString()}</p>
                                            <p><strong>Status:</strong> <span class="badge bg-${app.status === 'accepted' ? 'success' : app.status === 'rejected' ? 'danger' : 'warning'}">${app.status}</span></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Internship Details</h6>
                                            <p><strong>Position:</strong> ${app.internship_title}</p>
                                            ${app.availability ? `<p><strong>Availability:</strong> ${app.availability}</p>` : ''}
                                        </div>
                                    </div>
                                    
                                    ${app.motivation ? `
                                        <hr>
                                        <h6>Why are you interested in this internship?</h6>
                                        <p style="background: #f8f9fa; padding: 15px; border-radius: 8px; line-height: 1.6;">${app.motivation}</p>
                                    ` : ''}
                                    
                                    ${app.skills ? `
                                        <h6>Relevant Skills & Experience</h6>
                                        <p style="background: #f8f9fa; padding: 15px; border-radius: 8px; line-height: 1.6;">${app.skills}</p>
                                    ` : ''}
                                    
                                    ${app.expected_learning ? `
                                        <h6>Learning Goals</h6>
                                        <p style="background: #f8f9fa; padding: 15px; border-radius: 8px; line-height: 1.6;">${app.expected_learning}</p>
                                    ` : ''}
                                    
                                    ${app.cover_letter ? `
                                        <h6>Cover Letter</h6>
                                        <p style="background: #f8f9fa; padding: 15px; border-radius: 8px; line-height: 1.6;">${app.cover_letter}</p>
                                    ` : ''}
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-success" onclick="updateApplicationStatus(${app.id}, 'accepted')" ${app.status === 'accepted' ? 'disabled' : ''}>
                                        Accept Application
                                    </button>
                                    <button type="button" class="btn btn-danger" onclick="updateApplicationStatus(${app.id}, 'rejected')" ${app.status === 'rejected' ? 'disabled' : ''}>
                                        Reject Application
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                // Remove existing modal if any
                const existingModal = document.getElementById('applicationDetailsModal');
                if (existingModal) {
                    existingModal.remove();
                }

                // Add modal to body
                document.body.insertAdjacentHTML('beforeend', modalHtml);

                // Show modal
                const modal = new bootstrap.Modal(document.getElementById('applicationDetailsModal'));
                modal.show();

            } catch (error) {
                console.error('Error loading application details:', error);
                showError(`Failed to load application details: ${error.message}`);
            }
        }

        // Post new internship
        document.getElementById('internshipForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const internshipData = Object.fromEntries(formData.entries());
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    },
                    body: JSON.stringify(internshipData)
                });

                if (!response.ok) {
                    throw new Error('Failed to post internship');
                }

                const result = await response.json();
                showSuccess('Internship posted successfully! It is now pending admin approval and will be visible to students once approved.');
                e.target.reset();
                showDashboard();
                
            } catch (error) {
                console.error('Error posting internship:', error);
                showError('Failed to post internship');
            }
        });

        // Update profile
        document.getElementById('profileForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const profileData = Object.fromEntries(formData.entries());
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch('backend/profile.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify(profileData)
                });

                if (!response.ok) {
                    throw new Error('Failed to update profile');
                }

                showSuccess('Profile updated successfully!');
                
            } catch (error) {
                console.error('Error updating profile:', error);
                showError('Failed to update profile');
            }
        });

        // Update application status
        async function updateApplicationStatus(applicationId, status) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/applications.php?id=${applicationId}`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify({ status })
                });

                const responseData = await response.json();

                if (!response.ok) {
                    // Show the actual error message from the server
                    const errorMessage = responseData.message || `HTTP ${response.status}: ${response.statusText}`;
                    throw new Error(errorMessage);
                }

                if (!responseData.success) {
                    throw new Error(responseData.message || 'Server returned an error');
                }

                showSuccess(`Application ${status} successfully!`);
                loadAllApplications();
                
            } catch (error) {
                console.error('Error updating application status:', error);
                showError(`Failed to update application status: ${error.message}`);
            }
        }

        // Utility functions
        function showSuccess(message) {
            // Create a toast notification
            const toast = document.createElement('div');
            toast.className = 'toast-notification success';
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #10b981, #059669);
                color: white;
                padding: 16px 24px;
                border-radius: 12px;
                box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
                z-index: 10000;
                font-weight: 600;
                animation: slideInRight 0.3s ease;
                max-width: 400px;
            `;
            toast.innerHTML = `<i class="fas fa-check-circle me-2"></i>${message}`;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        function showError(message) {
            // Create a toast notification
            const toast = document.createElement('div');
            toast.className = 'toast-notification error';
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #ef4444, #dc2626);
                color: white;
                padding: 16px 24px;
                border-radius: 12px;
                box-shadow: 0 10px 30px rgba(239, 68, 68, 0.3);
                z-index: 10000;
                font-weight: 600;
                animation: slideInRight 0.3s ease;
                max-width: 400px;
            `;
            toast.innerHTML = `<i class="fas fa-exclamation-circle me-2"></i>${message}`;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }
        
        // Add CSS animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInRight {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            @keyframes slideOutRight {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Mobile sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // Download functions
        async function downloadStudentProfile(studentId, studentName) {
            if (companyDownloadInProgress) {
                showError('Another download is already in progress. Please wait...');
                return;
            }

            const token = localStorage.getItem('token');
            if (!token) {
                showError('Authentication required');
                return;
            }

            showSuccess('Generating PDF... Please wait.');
            companyDownloadInProgress = true;

            try {
                const student = await fetchStudentDetails(studentId);
                const displayName = student.name || student.full_name || studentName || 'Student';
                await generatePDFFromStudent(student, displayName, { save: true });
                showSuccess('PDF downloaded successfully!');
            } catch (error) {
                console.error('Download error:', error);
                showError('Failed to download PDF: ' + error.message);
            } finally {
                companyDownloadInProgress = false;
            }
        }
        
        function buildResumeHTML(student) {
            const photo = student.photo_path || `https://ui-avatars.com/api/?background=0D8ABC&color=fff&name=${encodeURIComponent(student.name || 'Student')}`;
            const skills = formatTalentList(student.skills);
            const scholasticsData = parseScholasticsData(student.scholastics);
            const cgpaValue = extractCgpaFromScholasticsData(student, scholasticsData);
            const cgpaDisplay = cgpaValue ? parseFloat(cgpaValue).toFixed(2) : 'N/A';
            const formatSection = (title, value) => {
                const normalizedValue = normalizeResumeValue(value);
                const sanitized = escapeHtml(normalizedValue).replace(/\n/g, '<br>');
                return `
                <div style="margin-bottom: 25px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; background: #fff; width: 100%; box-sizing: border-box; text-align: left;">
                    <h2 style="color: #011c38; font-size: 18px; font-weight: bold; border-bottom: 2px solid #0dcaf0; padding-bottom: 8px; margin: 0 0 12px 0; text-align: left;">
                        <span style="color: #0dcaf0;">●</span> ${title}
                    </h2>
                    <div style="margin: 0; color: #475569; line-height: 1.6; white-space: pre-wrap; text-align: left; word-wrap: break-word; word-break: break-word; overflow-wrap: break-word; width: 100%;">${sanitized}</div>
                </div>
                `;
            };

            function normalizeResumeValue(value) {
                if (value === null || value === undefined) return 'Not provided';
                if (Array.isArray(value)) {
                    if (!value.length) return 'Not provided';
                    return value.map(normalizeResumeValue).join(', ');
                }
                if (typeof value === 'object') {
                    try {
                        return Object.entries(value).map(([k, v]) => `${k}: ${normalizeResumeValue(v)}`).join(', ');
                    } catch {
                        return 'Not provided';
                    }
                }
                const str = String(value).trim();
                return str.length ? str : 'Not provided';
            }

            const scholasticsTable = scholasticsData.length ? `
                <div style="margin-bottom: 25px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; background: #fff; width: 100%; box-sizing: border-box; text-align: left;">
                    <h2 style="color: #011c38; font-size: 18px; font-weight: bold; border-bottom: 2px solid #0dcaf0; padding-bottom: 8px; margin: 0 0 12px 0; text-align: left;">
                        <span style="color: #0dcaf0;">●</span> Scholastics
                    </h2>
                    <div style="overflow-x: auto; width: 100%;">
                        <table style="width: 100%; border-collapse: collapse; margin: 0; min-width: 100%;">
                            <thead>
                                <tr style="background: #011c38; color: white;">
                                    <th style="padding: 10px; text-align: left; border: 1px solid #ddd; word-wrap: break-word;">Qualification</th>
                                    <th style="padding: 10px; text-align: left; border: 1px solid #ddd; word-wrap: break-word;">Year</th>
                                    <th style="padding: 10px; text-align: left; border: 1px solid #ddd; word-wrap: break-word;">Institution</th>
                                    <th style="padding: 10px; text-align: left; border: 1px solid #ddd; word-wrap: break-word;">CGPA/Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${scholasticsData.map(item => `
                                    <tr>
                                        <td style="padding: 10px; border: 1px solid #ddd; text-align: left; word-wrap: break-word; word-break: break-word;">${escapeHtml(item.qualification || 'N/A')}</td>
                                        <td style="padding: 10px; border: 1px solid #ddd; text-align: left; word-wrap: break-word; word-break: break-word;">${escapeHtml(item.year || 'N/A')}</td>
                                        <td style="padding: 10px; border: 1px solid #ddd; text-align: left; word-wrap: break-word; word-break: break-word;">${escapeHtml(item.institution || 'N/A')}</td>
                                        <td style="padding: 10px; border: 1px solid #ddd; text-align: left; word-wrap: break-word; word-break: break-word;">${escapeHtml(item.grade || 'N/A')}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            ` : (student.scholastics ? formatSection('Scholastics', formatResumeText(student.scholastics)) : '');

            const skillsContent = skills.length
                ? skills.map(skill => escapeHtml(skill)).join(', ')
                : 'Not provided';

            const safeName = escapeHtml(student.name || student.full_name || 'Student');
            const safeDegree = escapeHtml(student.degree_program || 'Degree Program');
            const safeMajor = escapeHtml(student.major || 'Major');
            const safeEmail = escapeHtml(student.email || 'N/A');
            const safeCms = escapeHtml(student.cms_id || 'N/A');
            const safeContact = escapeHtml(student.contact_number || 'N/A');
            const safeCity = escapeHtml(student.city || student.current_town || student.home_town || 'N/A');
            const safeGender = escapeHtml(student.gender || 'N/A');
            const safeCgpa = escapeHtml(cgpaDisplay);

            return `
                <div style="font-family: Arial, sans-serif; color: #333; width: 100%; margin: 0; padding: 0; box-sizing: border-box;">
                    <div style="background: linear-gradient(135deg, #011c38, #012b59); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center; width: 100%;">
                        <h1 style="color: white; margin: 0 0 10px 0; font-size: 28px; font-weight: bold;">${safeName}</h1>
                        <p style="margin: 5px 0; color: rgba(255,255,255,0.9); font-size: 16px;">${safeDegree} - ${safeMajor}</p>
                    </div>
                    
                    <div style="display: flex; align-items: flex-start; gap: 24px; margin-bottom: 30px; width: 100%;">
                        <div style="flex: 0 0 auto; text-align: center;">
                            <img src="${photo}" alt="${student.name || 'Student'}" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #0dcaf0; display: block;">
                        </div>
                        <div style="flex: 1; text-align: left;">
                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                <div style="display: flex; align-items: flex-start;">
                                    <div style="font-weight: bold; color: #011c38; min-width: 110px; margin-right: 12px; flex-shrink: 0;">Email:</div>
                                    <div style="color: #475569; flex: 1; word-wrap: break-word; word-break: break-word;">${safeEmail}</div>
                                </div>
                                <div style="display: flex; align-items: flex-start;">
                                    <div style="font-weight: bold; color: #011c38; min-width: 110px; margin-right: 12px; flex-shrink: 0;">CMS ID:</div>
                                    <div style="color: #475569; flex: 1; word-wrap: break-word; word-break: break-word;">${safeCms}</div>
                                </div>
                                <div style="display: flex; align-items: flex-start;">
                                    <div style="font-weight: bold; color: #011c38; min-width: 110px; margin-right: 12px; flex-shrink: 0;">Contact:</div>
                                    <div style="color: #475569; flex: 1; word-wrap: break-word; word-break: break-word;">${safeContact}</div>
                                </div>
                                <div style="display: flex; align-items: flex-start;">
                                    <div style="font-weight: bold; color: #011c38; min-width: 110px; margin-right: 12px; flex-shrink: 0;">City:</div>
                                    <div style="color: #475569; flex: 1; word-wrap: break-word; word-break: break-word;">${safeCity}</div>
                                </div>
                                <div style="display: flex; align-items: flex-start;">
                                    <div style="font-weight: bold; color: #011c38; min-width: 110px; margin-right: 12px; flex-shrink: 0;">Gender:</div>
                                    <div style="color: #475569; flex: 1; word-wrap: break-word; word-break: break-word;">${safeGender}</div>
                                </div>
                                <div style="display: flex; align-items: flex-start;">
                                    <div style="font-weight: bold; color: #011c38; min-width: 110px; margin-right: 12px; flex-shrink: 0;">CGPA:</div>
                                    <div style="color: #475569; flex: 1; word-wrap: break-word; word-break: break-word;">${safeCgpa}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    ${formatSection('Specialization', student.specialization)}
                    ${formatSection('Skills', skillsContent)}
                    ${scholasticsTable}
                    ${formatSection('Work Experience', formatResumeText(student.work_experience))}
                    ${formatSection('Major Projects', formatResumeText(student.major_projects))}
                    ${formatSection('Achievements', formatResumeText(student.achievements))}
                    ${formatSection('Certifications', formatResumeText(student.certifications))}
                    ${formatSection('Extra Curricular', formatResumeText(student.extra_curricular))}
                    ${formatSection('Interests', formatResumeText(student.interests))}
                </div>
            `;
        }

        async function generatePDFFromStudent(student, studentName, options = { save: true }) {
            await ensureHtml2PdfLoaded();
            const htmlContent = buildResumeHTML(student);
            if (!htmlContent || htmlContent.trim().length < 50) {
                throw new Error('Student resume has insufficient content for PDF.');
            }

            const container = document.createElement('div');
            container.style.position = 'absolute';
            container.style.left = '-9999px';
            container.style.top = '0';
            container.style.width = '8.5in';
            container.style.maxWidth = '8.5in';
            container.style.background = '#ffffff';
            container.style.pointerEvents = 'none';
            container.style.zIndex = '-1';
            container.style.margin = '0';
            container.style.padding = '0';
            container.style.boxSizing = 'border-box';

            const element = document.createElement('div');
            element.innerHTML = htmlContent;
            element.style.width = '100%';
            element.style.maxWidth = '100%';
            element.style.minWidth = '0';
            element.style.background = '#ffffff';
            element.style.padding = '20px';
            element.style.color = '#000000';
            element.style.fontSize = '12px';
            element.style.lineHeight = '1.5';
            element.style.margin = '0';
            element.style.boxSizing = 'border-box';
            element.style.textAlign = 'left';

            container.appendChild(element);
            document.body.appendChild(container);

            const cleanup = () => {
                if (container.parentNode) {
                    document.body.removeChild(container);
                }
            };

            try {
                const images = Array.from(element.querySelectorAll('img'));
                if (images.length) {
                    await Promise.all(images.map((img, index) => {
                        if (img.complete && img.naturalWidth > 0) return Promise.resolve();
                        return new Promise(resolve => {
                            const timeout = setTimeout(() => {
                                console.warn(`Image ${index} load timeout`);
                                resolve();
                            }, 5000);
                            img.onload = () => {
                                clearTimeout(timeout);
                                resolve();
                            };
                            img.onerror = () => {
                                clearTimeout(timeout);
                                console.warn(`Image ${index} failed to load, continuing without it.`);
                                resolve();
                            };
                        });
                    }));
                }

                await new Promise(resolve => {
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            setTimeout(resolve, 500);
                        });
                    });
                });

                const fileBase = slugifyFileName(studentName || student.full_name || 'Student');
                const opt = {
                    margin: [0.2, 0.2, 0.2, 0.2],
                    filename: `${fileBase}_Resume.pdf`,
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: {
                        scale: 2,
                        useCORS: true,
                        allowTaint: true,
                        logging: false,
                        backgroundColor: '#ffffff',
                        windowWidth: 816,
                        windowHeight: Math.max(element.scrollHeight, element.offsetHeight),
                        x: 0,
                        y: 0
                    },
                    jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' },
                    pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
                };

                return await new Promise((resolve, reject) => {
                    try {
                        const worker = html2pdf().set(opt).from(element);
                        if (options.save) {
                            worker.save().then(() => {
                                cleanup();
                                resolve();
                            }).catch(err => {
                                cleanup();
                                reject(err);
                            });
                        } else {
                            worker.toPdf().get('pdf').then(pdf => {
                                const blob = pdf.output('blob');
                                cleanup();
                                resolve(blob);
                            }).catch(err => {
                                cleanup();
                                reject(err);
                            });
                        }
                    } catch (err) {
                        cleanup();
                        reject(err);
                    }
                });
            } catch (error) {
                cleanup();
                console.error('PDF generation failed:', error);
                throw error;
            }
        }

        function downloadFilteredStudents() {
            if (!currentFilteredStudents || currentFilteredStudents.length === 0) {
                showError('No students to download');
                return;
            }

            // Directly download filtered students as PDF ZIP (no Excel option)
            downloadFilteredAsPDF();
        }

        async function downloadFilteredAsPDF() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('downloadFormatModal'));
            if (modal) modal.hide();

            if (!currentFilteredStudents.length) {
                showError('No students to download');
                return;
            }

            showSuccess('Generating PDFs... This may take a moment.');

            try {
                await ensureHtml2PdfLoaded();
                await ensureJSZipLoaded();

                const zip = new JSZip();
                for (const student of currentFilteredStudents) {
                    const studentId = getStudentIdentifier(student);
                    if (!studentId) continue;
                    const studentDetails = await fetchStudentDetails(studentId);
                    const studentName = studentDetails.name || studentDetails.full_name || 'Student';
                    const blob = await generatePDFFromStudent(studentDetails, studentName, { save: false });
                    const filename = `${slugifyFileName(studentName)}_Resume.pdf`;
                    zip.file(filename, blob);
                }

                const zipBlob = await zip.generateAsync({ type: 'blob' });
                const filename = `Filtered_Students_${Date.now()}.zip`;
                triggerFileDownload(zipBlob, filename);
                showSuccess(`Downloaded ${currentFilteredStudents.length} student profiles as PDF (ZIP)!`);
            } catch (error) {
                console.error('PDF ZIP error:', error);
                showError('Failed to download PDFs: ' + error.message);
            }
        }

        async function downloadFilteredAsExcel() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('downloadFormatModal'));
            if (modal) modal.hide();

            if (!currentFilteredStudents.length) {
                showError('No students to download');
                return;
            }

            const token = localStorage.getItem('token');
            if (!token) {
                showError('Authentication required');
                return;
            }

            const studentIds = currentFilteredStudents
                .map(student => getStudentIdentifier(student))
                .filter(Boolean);

            if (!studentIds.length) {
                showError('Unable to determine student identifiers');
                return;
            }

            showSuccess('Generating Excel file... Please wait.');

            try {
                const response = await fetch('backend/download_student.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify({ student_ids: studentIds, format: 'excel' })
                });

                if (!response.ok) {
                    let message = 'Failed to download Excel file';
                    try {
                        const errorData = await response.json();
                        message = errorData.message || message;
                    } catch {
                        message = await response.text() || message;
                    }
                    throw new Error(message);
                }

                const blob = await response.blob();
                const contentType = blob.type || '';
                const isExcel = contentType.includes('spreadsheet') || contentType.includes('excel') || contentType.includes('vnd.openxmlformats');
                const filename = `Filtered_Students_${Date.now()}.${isExcel ? 'xlsx' : 'csv'}`;
                triggerFileDownload(blob, filename);
                showSuccess(`Downloaded ${studentIds.length} student profiles as Excel!`);
            } catch (error) {
                console.error('Excel download error:', error);
                showError(error.message || 'Failed to download Excel file');
            }
        }

        // Logout functionality
        document.getElementById('logoutLink').addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                localStorage.removeItem('token');
                localStorage.removeItem('userData');
                window.location.href = '../index.php';
            }
        });

    </script>
</body>
</html> 
</html> 