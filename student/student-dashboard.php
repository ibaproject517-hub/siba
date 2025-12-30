<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Student Dashboard - SIBA</title>
    <meta name="description" content="Student dashboard for internship management and tracking">
    <meta name="theme-color" content="#1A202C">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/realtime-notifications.js"></script>
    <!-- html2pdf.js for resume download (SRI removed to avoid integrity mismatch on some CDNs) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" referrerpolicy="no-referrer"></script>
    <script>
        // Debug: Check if real-time notifications script loaded
        window.addEventListener('load', function() {
            console.log('Page loaded, checking RealtimeNotifications...');
            if (typeof RealtimeNotifications !== 'undefined') {
                console.log('RealtimeNotifications is available');
            } else {
                console.error('RealtimeNotifications is NOT available - script may not have loaded');
            }
        });
    </script>
        <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #1A202C;
            color:rgb(22, 8, 8);
        }
        
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            background: #1A202C;
            color: #FFFFFF;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 100%;
            padding: 0 30px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: 700;
            color: #FFFFFF;
        }
        
        .logo img {
            height: 40px;
            margin-right: 15px;
            border-radius: 8px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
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
            background: linear-gradient(135deg,rgb(125, 165, 183) 0%,rgb(122, 180, 190) 100%);
            color: white;
            text-decoration: none;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.2);
        }

        .home-link:hover {
            background: linear-gradient(135deg, #0284c7 0%, #0891b2 100%);
            color: white;
            text-decoration: none;
            box-shadow: 0 6px 20px rgba(14, 165, 233, 0.3);
            transform: translateY(-1px);
        }

        .home-link i {
            font-size: 16px;
        }
        
        .search-bar {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .search-bar input {
            padding: 10px 40px 10px 15px;
            border: 1px solid #cccccc;
            border-radius: 25px;
            background: #FFFFFF;
            color: #333333;
            width: 300px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .search-bar input:focus {
            outline: none;
            border-color: #1a569a;
            box-shadow: 0 0 0 3px rgba(26, 86, 154, 0.1);
            background: white;
        }
        
        .search-bar input::placeholder {
            color: #666666;
        }
        
        .search-bar i {
            position: absolute;
            right: 15px;
            color: #666666;
        }
        
        .user-menu {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 8px 15px;
            border-radius: 25px;
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.1) 0%, rgba(6, 182, 212, 0.1) 100%);
            transition: all 0.3s ease;
            border: 1px solid rgba(14, 165, 233, 0.2);
        }
        
        .user-menu:hover {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.2) 0%, rgba(6, 182, 212, 0.2) 100%);
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.1);
        }
        
        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(14, 165, 233, 0.2);
        }
        
        .user-name {
            color:rgb(130, 173, 193);
            font-weight: 600;
            font-size: 14px;
        }
        
        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            min-width: 200px;
            padding: 10px 0;
            margin-top: 10px;
            display: none;
            z-index: 1001;
        }
        
        .dropdown-menu.show {
            display: block;
        }
        
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            color: #333;
            text-decoration: none;
            transition: background 0.3s ease;
        }
        
        .dropdown-item:hover {
            background: #f8f9fa;
        }
        
        .main-container {
            margin-top: 70px;
            display: flex;
            min-height: calc(100vh - 70px);
        }
        
        .sidebar {
            width: 280px;
            background: #F8FAFC;
            box-shadow: 1px 0 3px rgba(0, 0, 0, 0.1);
            padding: 30px 0;
            position: fixed;
            height: calc(100vh - 70px);
            overflow-y: auto;
            border-right: 1px solid #eeeeee;
            color: #333333;
        }
        
        .sidebar-header {
            padding: 0 30px 20px;
            border-bottom: 1px solid rgba(14, 165, 233, 0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        
        .sidebar-header h3 {
            color: #333333;
            font-size: 18px;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .sidebar-header p {
            color: #666666;
            font-size: 14px;
        }
        
        .sidebar-close {
            display: none;
            background: none;
            border: none;
            color: #666666;
            font-size: 20px;
            cursor: pointer;
            padding: 8px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .sidebar-close:hover {
            background: rgba(0, 0, 0, 0.1);
            color: #333333;
        }
        
        @media (max-width: 768px) {
            .sidebar-close {
                display: block;
            }
        }
        
        .nav-menu {
            list-style: none;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        /* Expandable Section Styles */
        .nav-section {
            margin: 10px 0;
        }
        
        .nav-section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 30px;
            color: #1a569a;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            position: relative;
            background: rgba(26, 86, 154, 0.05);
            user-select: none;
            -webkit-user-select: none;
            pointer-events: auto;
        }
        
        .nav-section-header:hover {
            background: rgba(26, 86, 154, 0.12);
            border-left-color: #1a569a;
            transform: translateX(3px);
        }
        
        .nav-section-header.active {
            background: rgba(26, 86, 154, 0.15);
            border-left-color: #1a569a;
            color: #1a569a;
        }
        
        .nav-section-arrow {
            margin-left: auto;
            font-size: 0.85rem;
            transition: transform 0.3s ease;
        }
        
        .nav-section-header.active .nav-section-arrow {
            transform: rotate(180deg);
        }
        
        .nav-section-items {
            overflow: hidden;
            transition: max-height 0.3s ease, opacity 0.3s ease, padding 0.3s ease;
            max-height: 0;
            opacity: 0;
            padding: 0;
            display: block !important;
            list-style: none;
            margin: 0;
            visibility: hidden;
        }
        
        .nav-section-items.expanded {
            max-height: 800px;
            opacity: 1;
            padding: 5px 0 10px;
            display: block !important;
            visibility: visible;
        }
        
        .nav-section-items li {
            margin: 0;
            padding: 0;
        }
        
        .nav-sub-link {
            padding-left: 50px !important;
            font-size: 0.95rem;
            background: rgba(0, 0, 0, 0.02);
        }
        
        .nav-sub-link:hover {
            background: rgba(26, 86, 154, 0.1);
            transform: translateX(3px);
        }
        
        .nav-sub-link.active {
            background: rgba(26, 86, 154, 0.15);
            color: #1a569a;
            font-weight: 500;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 30px;
            color: #333333;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            font-weight: 500;
            position: relative;
        }
        
        .nav-link:hover {
            background: rgba(26, 86, 154, 0.1);
            color: #1a569a;
            border-left-color: #1a569a;
            transform: translateX(5px);
        }
        
        .nav-link.active {
            background: rgba(26, 86, 154, 0.2);
            color: #1a569a;
            border-left-color: #1a569a;
            box-shadow: 0 4px 12px rgba(26, 86, 154, 0.2);
        }
        
        .nav-link i {
            width: 20px;
            text-align: center;
        }
        
        .notification-badge {
            background: #ff4444;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 11px;
            font-weight: bold;
            margin-left: auto;
            min-width: 18px;
            text-align: center;
            line-height: 14px;
        }

        /* Notification Banner */
        .notification-banner {
            position: fixed;
            top: 70px;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            z-index: 1001;
            padding: 15px 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideDown 0.3s ease-out;
        }

        .banner-content {
            display: flex;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
        }

        .banner-icon {
            font-size: 20px;
            margin-right: 15px;
            color: #ffd700;
        }

        .banner-text {
            flex: 1;
        }

        .banner-text strong {
            display: block;
            font-size: 16px;
            margin-bottom: 2px;
        }

        .banner-text span {
            font-size: 14px;
            opacity: 0.9;
        }

        .banner-close {
            background: none;
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
            transition: background 0.3s ease;
        }

        .banner-close:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Priority-based banner colors */
        .notification-banner.high-priority {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
        }

        .notification-banner.medium-priority {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .notification-banner.low-priority {
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
        }

        /* Notifications Container - Prevent Overflow and Match Theme */
        #notificationsContainer {
            max-height: 70vh;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 1rem;
            margin-top: 1rem;
        }

        #notificationsContainer::-webkit-scrollbar {
            width: 8px;
        }

        #notificationsContainer::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        #notificationsContainer::-webkit-scrollbar-thumb {
            background: rgba(102, 126, 234, 0.5);
            border-radius: 10px;
        }

        #notificationsContainer::-webkit-scrollbar-thumb:hover {
            background: rgba(102, 126, 234, 0.7);
        }

        /* Notification Item Styles */
        .notification-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .notification-item:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(102, 126, 234, 0.3);
            transform: translateX(5px);
        }

        .notification-item.unread {
            background: rgba(102, 126, 234, 0.15);
            border-left: 4px solid #667eea;
        }

        .notification-item.read {
            opacity: 0.7;
        }

        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.75rem;
        }

        .notification-title {
            color: #FFFFFF;
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            flex: 1;
        }

        .notification-time {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.875rem;
            margin-left: 1rem;
        }

        .notification-message {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .notification-actions {
            display: flex;
            gap: 0.5rem;
        }

        .notification-actions .btn {
            background: rgba(102, 126, 234, 0.2);
            border: 1px solid rgba(102, 126, 234, 0.4);
            color: #FFFFFF;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .notification-actions .btn:hover {
            background: rgba(102, 126, 234, 0.4);
            border-color: rgba(102, 126, 234, 0.6);
            transform: translateY(-2px);
        }

        .priority-indicator {
            display: inline-block;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #ff4444;
            color: white;
            text-align: center;
            line-height: 20px;
            font-weight: bold;
            font-size: 12px;
            margin-left: 0.5rem;
        }
        
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
            background: transparent;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 28px;
            font-weight: 700;
            color: #FFFFFF;
            margin-bottom: 10px;
        }
        
        .page-subtitle {
            color: #e0e0e0;
            font-size: 16px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(14, 165, 233, 0.1);
            border: 1px solid rgba(14, 165, 233, 0.1);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 16px 48px rgba(14, 165, 233, 0.15);
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }
        
        .stat-icon.blue { background: linear-gradient(135deg,rgb(161, 206, 227) 0%,rgb(156, 206, 215) 100%); }
        .stat-icon.green { background: linear-gradient(135deg, #10b981 0%, #34d399 100%); }
        .stat-icon.orange { background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); }
        .stat-icon.purple { background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%); }
        
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #0ea5e9;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: rgba(30, 41, 59, 0.7);
            font-size: 14px;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        
        .internships-section {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(14, 165, 233, 0.1);
            border: 1px solid rgba(14, 165, 233, 0.1);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color:rgb(6, 2, 2);
        }
        
        .view-all-btn {
            padding: 8px 20px;
            background: #1a569a;
            color: white;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(26, 86, 154, 0.2);
        }
        
        .view-all-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(26, 86, 154, 0.3);
            background: #0f4c8c;
        }
        
        /* Reference Option Styling */
        #cdcLabel:hover, #ownLabel:hover {
            border-color: #667eea !important;
            background-color: #f8f9ff;
        }
        
        #cdcLabel input[type="radio"]:checked + div,
        #ownLabel input[type="radio"]:checked + div {
            color: #667eea;
        }
        
        #cdcLabel:has(input[type="radio"]:checked),
        #ownLabel:has(input[type="radio"]:checked) {
            border-color: #667eea !important;
            background-color: #f0f4ff;
        }
        
        .internships-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .internship-card {
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 15px;
            padding: 20px;
            background: #FFFFFF;
            color: #333333;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .internship-card:hover {
            border-color: #1a569a;
            box-shadow: 0 8px 24px rgba(26, 86, 154, 0.15);
            transform: translateY(-3px);
        }
        
        .internship-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .company-logo {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: #1a569a;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            box-shadow: 0 4px 12px rgba(26, 86, 154, 0.2);
        }
        
        .internship-info h4 {
            font-size: 16px;
            font-weight: 700;
            color: #333333;
            margin-bottom: 5px;
        }
        
        .internship-info p {
            color: #666666;
            font-size: 14px;
        }
        
        .internship-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .meta-tag {
            padding: 4px 12px;
            background: #e2e8f0;
            border-radius: 15px;
            font-size: 12px;
            color: #4a5568;
            font-weight: 500;
        }
        
        .apply-btn {
            width: 100%;
            padding: 10px;
            background: #1a569a;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(26, 86, 154, 0.2);
        }
        
        .apply-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(26, 86, 154, 0.3);
            background: #0f4c8c;
        }
        
        .sidebar-widgets {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .widget {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(14, 165, 233, 0.1);
            border: 1px solid rgba(14, 165, 233, 0.1);
        }
        
        .widget-title {
            font-size: 18px;
            font-weight: 700;
            color:rgb(123, 189, 220);
            margin-bottom: 20px;
        }
        
        .recent-applications {
            list-style: none;
        }
        
        .application-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .application-item:last-child {
            border-bottom: none;
        }
        
        .application-status {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        
        .status-pending { background: #ffc107; }
        .status-accepted { background: #28a745; }
        .status-rejected { background: #dc3545; }
        
        .application-info h5 {
            font-size: 14px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .application-info p {
            font-size: 12px;
            color: #666;
        }
        
        .profile-section {
            text-align: center;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }
        
        .profile-name {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .profile-email {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .profile-stat {
            text-align: center;
        }
        
        .profile-stat-number {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
        }
        
        .profile-stat-label {
            font-size: 12px;
            color: #666;
        }
        
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
        }
        
        /* Mobile Toggle Button */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            color: #FFFFFF;
            font-size: 24px;
            cursor: pointer;
            padding: 8px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .mobile-toggle:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        /* Mobile Overlay */
        .mobile-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
        }
        
        .mobile-overlay.active {
            display: block;
        }

        /* Tablet Styles */
        @media (max-width: 1024px) {
            .sidebar {
                width: 250px;
            }
            
            .main-content {
                margin-left: 250px;
            }
            
            .search-bar input {
                width: 250px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .content-grid {
                grid-template-columns: 2fr 1fr;
                gap: 20px;
            }
        }

        /* Mobile Styles */
        @media (max-width: 768px) {
            .mobile-toggle {
                display: block;
            }
            
            .header-content {
                padding: 0 15px;
            }
            
            .search-bar {
                display: none;
            }
            
            .user-menu {
                padding: 6px 12px;
            }
            
            .user-name {
                display: none;
            }
            
            .sidebar {
                width: 280px;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                z-index: 999;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px 15px;
            }
            
            .page-title {
                font-size: 24px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .internships-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .internship-card {
                padding: 15px;
            }
            
            .widget {
                padding: 20px;
            }
            
            .nav-link {
                padding: 12px 20px;
                font-size: 14px;
            }
            
            .sidebar-header {
                padding: 0 20px 15px;
            }
            
            .sidebar-header h3 {
                font-size: 16px;
            }
        }

        /* Form Responsive Styles */
        @media (max-width: 768px) {
            .form-grid-responsive {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .reference-options {
                flex-direction: column;
                gap: 15px;
            }
            
            .reference-option {
                padding: 15px;
            }
            
            .form-field input,
            .form-field select,
            .form-field textarea {
                padding: 14px;
                font-size: 16px; /* Prevents zoom on iOS */
            }
            
            .table-responsive {
                margin: 0 -15px;
                border-radius: 0;
            }
            
            .table-responsive table {
                min-width: 500px;
            }
            
            .table-responsive th,
            .table-responsive td {
                padding: 10px 12px;
                font-size: 14px;
            }
        }
        
        /* Small Mobile Styles */
        @media (max-width: 480px) {
            .header-content {
                padding: 0 10px;
            }
            
            .logo {
                font-size: 20px;
            }
            
            .logo img {
                height: 35px;
                margin-right: 10px;
            }
            
            .main-content {
                padding: 15px 10px;
            }
            
            .page-title {
                font-size: 20px;
            }
            
            .page-subtitle {
                font-size: 14px;
            }
            
            .stats-grid {
                gap: 10px;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .stat-number {
                font-size: 20px;
            }
            
            .stat-label {
                font-size: 12px;
            }
            
            .internships-grid {
                gap: 10px;
            }
            
            .internship-card {
                padding: 12px;
            }
            
            .internship-header {
                gap: 10px;
                margin-bottom: 10px;
            }
            
            .company-logo {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }
            
            .form-grid-responsive {
                gap: 12px;
            }
            
            .reference-option {
                padding: 12px;
            }
            
            .reference-option-title {
                font-size: 14px;
            }
            
            .reference-option-subtitle {
                font-size: 11px;
            }
            
            .table-responsive table {
                min-width: 400px;
            }
            
            .table-responsive th,
            .table-responsive td {
                padding: 8px 10px;
                font-size: 13px;
            }
            
            .internship-info h4 {
                font-size: 14px;
            }
            
            .internship-info p {
                font-size: 12px;
            }
            
            .meta-tag {
                padding: 3px 8px;
                font-size: 11px;
            }
            
            .apply-btn {
                padding: 8px;
                font-size: 14px;
            }
            
            .widget {
                padding: 15px;
            }
            
            .widget-title {
                font-size: 16px;
                margin-bottom: 15px;
            }
            
            .profile-avatar {
                width: 60px;
                height: 60px;
                font-size: 20px;
            }
            
            .profile-name {
                font-size: 16px;
            }
            
            .profile-email {
                font-size: 12px;
            }
            
            .nav-link {
                padding: 10px 15px;
                font-size: 13px;
            }
            
            .sidebar {
                width: 100%;
                max-width: 320px;
            }
        }

        /* Extra Small Mobile Styles */
        @media (max-width: 360px) {
            .header-content {
                padding: 0 8px;
            }
            
            .logo {
                font-size: 18px;
            }
            
            .main-content {
                padding: 10px 8px;
            }
            
            .page-title {
                font-size: 18px;
            }
            
            .stat-card {
                padding: 12px;
            }
            
            .stat-number {
                font-size: 18px;
            }
            
            .internship-card {
                padding: 10px;
            }
            
            .widget {
                padding: 12px;
            }
            
            .nav-link {
                padding: 8px 12px;
                font-size: 12px;
            }
            
            .sidebar {
                width: 100%;
                max-width: 300px;
            }
            
            .sidebar-header {
                padding: 0 15px 15px;
            }
        }

        /* Landscape mobile optimization */
        @media (max-width: 768px) and (orientation: landscape) {
            .main-content {
                padding: 15px;
            }
            
            .page-title {
                font-size: 22px;
                margin-bottom: 8px;
            }
            
            .page-subtitle {
                font-size: 14px;
                margin-bottom: 20px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .stat-number {
                font-size: 22px;
            }
        }

        /* Form Responsive Improvements */
        .form-grid-responsive {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-field {
            display: flex;
            flex-direction: column;
        }
        
        .form-field label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-field input,
        .form-field select,
        .form-field textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        
        .form-field input:focus,
        .form-field select:focus,
        .form-field textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.2);
        }
        
        .form-field input[readonly],
        .form-field select[disabled] {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        /* Reference Option Responsive */
        .reference-options {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .reference-option {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 10px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .reference-option:hover {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        
        .reference-option input[type="radio"] {
            transform: scale(1.2);
        }
        
        .reference-option-content {
            flex: 1;
        }
        
        .reference-option-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 2px;
        }
        
        .reference-option-subtitle {
            font-size: 12px;
            color: #666;
        }
        
        /* Table Responsive Container */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .table-responsive table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
            background: white;
        }
        
        .table-responsive th,
        .table-responsive td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .table-responsive th {
            background: #f8f9fa;
            font-weight: 600;
            color: #374151;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .table-responsive tr:hover {
            background: #f8f9fa;
        }
        
        /* Touch-friendly improvements */
        @media (hover: none) and (pointer: coarse) {
            .nav-link,
            .apply-btn,
            .view-all-btn,
            .btn,
            .dropdown-item {
                min-height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .user-menu {
                min-height: 44px;
                min-width: 44px;
            }
            
            .mobile-toggle {
                min-height: 44px;
                min-width: 44px;
            }
            
            .stat-card {
                min-height: 44px;
            }
            
            .internship-card {
                min-height: 44px;
            }
        }

        /* Improved search bar for mobile */
        @media (max-width: 768px) {
            .search-bar {
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                background: #1A202C;
                padding: 15px;
                z-index: 997;
                transform: translateY(-100%);
                transition: transform 0.3s ease;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
            }
            
            .search-bar.active {
                transform: translateY(0);
            }
            
            .search-bar input {
                width: 100%;
                font-size: 16px; /* Prevents zoom on iOS */
            }
        }

        /* Mobile search toggle button */
        .search-toggle {
            display: none;
            background: none;
            border: none;
            color: #FFFFFF;
            font-size: 20px;
            cursor: pointer;
            padding: 8px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .search-toggle:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        @media (max-width: 768px) {
            .search-toggle {
                display: block;
            }
        }
        
        .loading {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        
        .no-data {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        
        .no-data i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .internship-details {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #eee;
        }
        
        .internship-details p {
            margin: 5px 0;
            font-size: 12px;
            color: #666;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #1a569a;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0f4c8c;
        }
        
        .alert {
            padding: 12px 16px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .alert-info {
            background-color: #d1ecf1;
            border-color: #bee5eb;
            color: #0c5460;
        }
        
        .registration-status {
            text-align: center;
        }
        
        .registration-card {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin: 10px 0;
        }
        
        .registration-status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin: 10px 0;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .status-approved {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status-not-submitted {
            background-color: #e2e3e5;
            color: #383d41;
            border: 1px solid #d6d8db;
        }
        
        .registration-details {
            margin-top: 15px;
            font-size: 12px;
            color: #666;
        }
        
        .registration-details p {
            margin: 5px 0;
        }

        /* Certificate Upload Styles */
        .internship-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
            overflow: hidden;
            border-left: 4px solid #2563eb;
        }

        .card-header {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h4 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .card-body {
            padding: 1.5rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .info-row .label {
            font-weight: 600;
            color: #374151;
            min-width: 100px;
        }

        .info-row .value {
            color: #6b7280;
            text-align: right;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .status-pending { background: #fef3c7; color: #92400e; }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-rejected { background: #fee2e2; color: #dc2626; }

        .upload-section {
            margin-top: 1rem;
            text-align: center;
        }

        .upload-btn {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(5, 150, 105, 0.3);
        }

        .upload-form {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 1rem;
        }

        .upload-area {
            border: 2px dashed #2563eb;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .upload-area:hover {
            background: #eff6ff;
            border-color: #1e40af;
        }

        .upload-area i {
            color: #2563eb;
            margin-bottom: 1rem;
        }

        .upload-area p {
            margin: 0.5rem 0;
            font-weight: 600;
            color: #374151;
        }

        .upload-area small {
            color: #6b7280;
        }

        .file-info {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .file-details {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .file-details i {
            color: #059669;
        }

        .file-details span {
            font-weight: 600;
            color: #065f46;
        }

        .file-details small {
            color: #6b7280;
        }

        .remove-btn {
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            cursor: pointer;
            margin-left: auto;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #374151;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.875rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .submit-btn {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(5, 150, 105, 0.3);
        }

        .submit-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
        }

        .cancel-btn {
            background: #6b7280;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .cancel-btn:hover {
            background: #4b5563;
        }

        .no-data-message, .error-message {
            text-align: center;
            padding: 3rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .success-message {
            text-align: center;
            padding: 2rem;
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            border-radius: 12px;
            margin-bottom: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .success-message i {
            font-size: 2rem;
            color: #059669;
            margin-bottom: 1rem;
        }

        .success-message h3 {
            margin-bottom: 0.5rem;
            color: #065f46;
        }

        .success-message p {
            color: #047857;
            margin: 0;
        }

        .no-data-message i, .error-message i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .no-data-message h3, .error-message h3 {
            margin-bottom: 1rem;
            color: #374151;
        }

        .no-data-message p, .error-message p {
            color: #6b7280;
            line-height: 1.6;
        }

        .resume-section {
            padding: 40px;
            background: #f5f7fb;
        }

        .resume-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.15);
            padding: 35px;
            border: 1px solid #dde3f1;
            margin-bottom: 30px;
        }

        .resume-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .resume-actions button {
            border-radius: 30px;
            padding: 10px 22px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            margin-left: 10px;
        }

        .resume-actions .edit-btn {
            background: linear-gradient(135deg, #007bff, #00b4d8);
            color: #fff;
        }

        .resume-actions .download-btn {
            background: #fff;
            border: 1px solid #cbd5f5;
            color: #1e3c72;
        }

        .resume-preview {
            border: 1px solid #cfd8f0;
            border-radius: 16px;
            padding: 30px;
            background: #fff;
            color: #111;
            font-family: 'Times New Roman', serif;
        }

        .resume-preview h2 {
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .resume-preview table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .resume-preview table,
        .resume-preview th,
        .resume-preview td {
            border: 1px solid #444;
        }

        .resume-preview th,
        .resume-preview td {
            padding: 8px 10px;
            font-size: 14px;
        }

        .resume-preview ul {
            margin: 0 0 16px 20px;
            padding: 0;
            font-size: 14px;
        }

        .resume-modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 30px;
            z-index: 9999;
        }

        .resume-modal.show {
            display: flex;
        }

        .resume-modal-content {
            background: #fff;
            width: 100%;
            max-width: 960px;
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 20px;
            padding: 30px;
            position: relative;
        }

        .resume-modal-content h3 {
            margin-bottom: 20px;
            color: #1e3c72;
        }

        .resume-form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .resume-form-grid label {
            font-weight: 600;
            margin-bottom: 6px;
            display: block;
            color: #374151;
        }

        .resume-form-grid input,
        .resume-form-grid textarea {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 14px;
        }

        .resume-form-grid textarea {
            min-height: 80px;
            resize: vertical;
        }

        .scholastics-table-editor {
            margin-top: 20px;
        }

        .scholastic-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }

        .scholastic-row input {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 8px;
        }

        .resume-modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
        }

        .resume-save-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #16a34a, #22c55e);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <button class="mobile-toggle" onclick="toggleSidebar()" aria-label="Toggle navigation menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="logo">
                <!-- <img src="/assets/images/sukkur-iba-logo.jpeg" alt="" style="height:40px;border-radius:8px;"> -->
                <span>       Student Dashboard</span>
            </div>
            
            
            
            <!-- <div class="nav-links-header">
                <a href="../index.php" class="home-link">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            </div> -->
            
            <div class="header-right">
                <!-- <button class="search-toggle" onclick="toggleSearch()" aria-label="Toggle search">
                    <i class="fas fa-search"></i>
                </button> -->
                
                <!-- <div class="search-bar" id="searchBar">
                    <input type="text" placeholder="Search internships..." id="searchInput">
                    <i class="fas fa-search"></i>
                </div> -->
                
                <div class="user-menu" id="userMenu">
                    <div class="user-avatar" id="userAvatar" style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: bold; color: white;">S</div>
                    <span id="userName">Student</span>
                    <i class="fas fa-chevron-down"></i>
                    
                    <div class="dropdown-menu" id="dropdownMenu">
                        <a href="#" class="dropdown-item" onclick="showProfile()">
                            <i class="fas fa-user"></i> Profile
                        </a>
                        <!-- <a href="#" class="dropdown-item" onclick="showRegistrationForm()">
                        <i class="fas fa-clipboard-list"></i> Social Internship Registration Form
                        </a> -->
                        <a href="#" class="dropdown-item" onclick="showSettings()">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <a href="#" class="dropdown-item" onclick="logout()">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <!-- Notification Banner -->
    <div id="notificationBanner" class="notification-banner" style="display: none;">
        <div class="banner-content">
            <i class="fas fa-bell banner-icon"></i>
            <div class="banner-text">
                <strong id="bannerTitle">New Notification</strong>
                <span id="bannerMessage">You have a new notification</span>
            </div>
            <button class="banner-close" onclick="closeNotificationBanner()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    
    <div class="main-container">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-header-content">
                    <div>
                        <h3>Welcome back!</h3>
                        <p id="sidebarUserName">Student</p>
                    </div>
                    <button class="sidebar-close" onclick="closeSidebar()" aria-label="Close sidebar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="../index.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Home
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link active" onclick="showDashboard()">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </li>
                <!-- <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showInternships()">
                        <i class="fas fa-briefcase"></i>
                        Browse Internships
                    </a>
                </li> -->
                <!-- <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showApplications()">
                        <i class="fas fa-file-alt"></i>
                        My Applications
                    </a>
                </li> -->
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showProfile()">
                        <i class="fas fa-user"></i>
                        Profile
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showResumeBuilder()">
                        <i class="fas fa-id-card"></i>
                        Resume Form
                    </a>
                </li>
                
                <!-- Reference Letters Section -->
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showReferenceLetters()">
                        <i class="fas fa-envelope-open-text"></i>
                        Reference Letters
                    </a>
                </li>
                
                <!-- Social Internship Section -->
                <li class="nav-section">
                    <div class="nav-section-header" data-section-toggle="social-internship">
                        <i class="fas fa-hands-helping"></i>
                        <span>Social Internship</span>
                        <i class="fas fa-chevron-down nav-section-arrow"></i>
                    </div>
                    <ul class="nav-section-items" id="social-internship-items">
                        <li><a href="#" class="nav-link nav-sub-link" onclick="showRegistrationForm()">
                            <i class="fas fa-clipboard-list"></i>
                            Registration Form
                        </a></li>
                        <li><a href="#" class="nav-link nav-sub-link" onclick="showCertificateUpload()">
                            <i class="fas fa-certificate"></i>
                            Upload Certificate
                        </a></li>
                        <li><a href="#" class="nav-link nav-sub-link" onclick="showCompletedInternships()">
                            <i class="fas fa-graduation-cap"></i>
                            Completed Internships
                        </a></li>
                    </ul>
                </li>

                <!-- Corporate Internship Section -->
                <li class="nav-section">
                    <div class="nav-section-header" data-section-toggle="corporate-internship">
                        <i class="fas fa-building"></i>
                        <span>Corporate Internship</span>
                        <i class="fas fa-chevron-down nav-section-arrow"></i>
                    </div>
                    <ul class="nav-section-items" id="corporate-internship-items">
                        <li><a href="#" class="nav-link nav-sub-link" onclick="showCorporateRegistrationForm()">
                            <i class="fas fa-clipboard-list"></i>
                            Registration Form
                        </a></li>
                        <li><a href="#" class="nav-link nav-sub-link" onclick="showCorporateCertificateUpload()">
                            <i class="fas fa-certificate"></i>
                            Upload Certificate
                        </a></li>
                        <li><a href="#" class="nav-link nav-sub-link" onclick="showCorporateCompletedInternships()">
                            <i class="fas fa-graduation-cap"></i>
                            Completed Internships
                        </a></li>
                    </ul>
                </li>
                
                <!-- Other Sections -->
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showProblemReports()">
                        <i class="fas fa-exclamation-triangle"></i>
                        Problem Reports
                        <span id="problemReportsBadge" class="notification-badge" style="display: none;">0</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showNotifications()">
                        <i class="fas fa-bell"></i>
                        Notifications
                        <span id="notificationsBadge" class="notification-badge" style="display: none;">0</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showSettings()">
                        <i class="fas fa-cog"></i>
                        Settings
                    </a>
                </li>
            </ul>
        </aside>
        
        <main class="main-content">
            <!-- Dashboard Section -->
            <div id="dashboardSection">
                <div class="page-header">
                    <h1 class="page-title">Dashboard</h1>
                    <p class="page-subtitle">Track your internship applications and progress</p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number" id="registrationStatus">Pending</div>
                                <div class="stat-label">Registration Status</div>
                            </div>
                            <div class="stat-icon blue">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number" id="problemReportsCount">0</div>
                                <div class="stat-label">Problem Reports</div>
                            </div>
                            <div class="stat-icon green">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number" id="corporateRegistrationStatus">-</div>
                                <div class="stat-label">Corporate Internship Status</div>
                            </div>
                            <div class="stat-icon purple">
                                <i class="fas fa-building"></i>
                            </div>
                        </div>
                    </div>
                    
                </div>
                
                <div class="content-grid">
                    
                    <div class="sidebar-widgets">
                        <!-- <div class="widget">
                            <h4 class="widget-title">Status Updates</h4>
                            <div id="statusUpdates">
                                <div class="loading">Loading status updates...</div>
                            </div>
                        </div> -->
                        
                    <div class="widget">
                        <h4 class="widget-title">Profile Overview</h4>
                        <div class="profile-section">
                            <div class="profile-avatar" id="profileAvatar">S</div>
                            <div class="profile-name" id="profileName">Student</div>
                            <div class="profile-email" id="profileEmail">student@example.com</div>
                            <div class="profile-stats">
                                <div class="profile-stat">
                                    <div class="profile-stat-number" id="profileRegistrationStatus">Pending</div>
                                    <div class="profile-stat-label">Registration</div>
                                </div>
                                <div class="profile-stat">
                                    <div class="profile-stat-number" id="profileProblemReports">0</div>
                                    <div class="profile-stat-label">Reports</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- <div class="widget">
                        <h4 class="widget-title">Registration Status</h4>
                        <div class="registration-status" id="registrationStatus">
                            <div class="loading">Loading registration status...</div>
                        </div>
                    </div> -->
                    </div>
                </div>
            </div>
            
            <!-- Corporate Internship Registration Form Section -->
            <div id="registrationFormCorporateSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Corporate Internship Registration Form</h1>
                    <p class="page-subtitle">Register for corporate internship opportunities</p>
                </div>
                
                <div class="internships-section">
                    <div class="section-header">
                        <h3 class="section-title">Personal Information</h3>
                        <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                    </div>
                    
                    <form id="registrationFormCorporate" method="post" onsubmit="return submitCorporateRegistrationForm(event);" style="max-width: 800px;">
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="corpEmail">Email *</label>
                                <input type="email" id="corpEmail" name="email" required readonly>
                            </div>
                            <div class="form-field">
                                <label for="corpName">Name *</label>
                                <input type="text" id="corpName" name="name" required readonly>
                            </div>
                        </div>
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="corpCmsId">CMS ID *</label>
                                <input type="text" id="corpCmsId" name="cms_id" required readonly>
                            </div>
                            <div class="form-field">
                                <label for="corpContactNumber">Contact Number *</label>
                                <input type="tel" id="corpContactNumber" name="contact_number" required readonly>
                            </div>
                        </div>
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="corpProgram">Program *</label>
                                <select id="corpProgram" name="program_display" disabled>
                                    <option value="">Select Program</option>
                                    <option value="BBA">BBA</option>
                                    <option value="BBA (Agribusiness)">BBA (Agribusiness)</option>
                                    <option value="BSA">BSA</option>
                                    <option value="BS-Economics">BS-Economics</option>
                                    <option value="MBA 2 years">MBA 2 years</option>
                                    <option value="BS-Computer Science">BS-Computer Science</option>
                                    <option value="BS Mathematics">BS Mathematics</option>
                                    <option value="BS-Media & Communication">BS-Media & Communication</option>
                                    <option value="BS-Physical Education">BS-Physical Education</option>
                                    <option value="Associate Degree (AD)">Associate Degree (AD)</option>
                                    <option value="BE">BE</option>
                                    <option value="BE-Computer System Engineering">BE-Computer System Engineering</option>
                                    <option value="B.Ed 2.5 years Extension">B.Ed 2.5 years Extension</option>
                                    <option value="B.Ed (Hons)">B.Ed (Hons)</option>
                                </select>
                                <input type="hidden" id="corpProgramHidden" name="program" value="">
                            </div>
                            <div class="form-field">
                                <label for="corpSemester">Semester *</label>
                                <select id="corpSemester" name="semester_display" disabled>
                                    <option value="">Select Semester</option>
                                    <option value="1">1st Semester</option>
                                    <option value="2">2nd Semester</option>
                                    <option value="3">3rd Semester</option>
                                    <option value="4">4th Semester</option>
                                    <option value="5">5th Semester</option>
                                    <option value="6">6th Semester</option>
                                    <option value="7">7th Semester</option>
                                    <option value="8">8th Semester</option>
                                    <option value="pass_out">Pass Out</option>
                                </select>
                                <input type="hidden" id="corpSemesterHidden" name="semester" value="">
                            </div>
                        </div>
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="corpMajors">Major *</label>
                                <select id="corpMajors" name="majors" required>
                                    <option value="">Select Major</option>
                                    <option value="Marketing">Marketing</option>
                                    <option value="Human Resource Management (HRM)">Human Resource Management (HRM)</option>
                                    <option value="Finance">Finance</option>
                                    <option value="Agribusiness">Agribusiness</option>
                                    <option value="Computer Science (CS)">Computer Science (CS)</option>
                                    <option value="Software Engineering (SE)">Software Engineering (SE)</option>
                                    <option value="Artificial Intelligence">Artificial Intelligence</option>
                                    <option value="Accounting & Finance (AF)">Accounting & Finance (AF)</option>
                                    <option value="Economics">Economics</option>
                                    <option value="Mathematics">Mathematics</option>
                                    <option value="Media & Communication">Media & Communication</option>
                                    <option value="Physical Education">Physical Education</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Power">Power</option>
                                    <option value="Energy Systems Engineering (Renewable)">Energy Systems Engineering (Renewable)</option>
                                    <option value="Computer System Engineering">Computer System Engineering</option>
                                    <option value="Education">Education</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="corpNumberOfInternship">Number of Internship *</label>
                                <input type="number" id="corpNumberOfInternship" name="number_of_internship" min="1" required placeholder="Enter number" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="corpCampus">Campus *</label>
                                <select id="corpCampus" name="campus" required>
                                    <option value="">Select Campus</option>
                                    <option value="Main Campus">Main Campus</option>
                                    <option value="Sub Campus">Sub Campus</option>
                                </select>
                            </div>
                        </div>
                        <!-- Reference Option Section (match social) -->
                        <div class="form-field" style="margin-bottom: 20px;">
                            <label>Reference Option *</label>
                            <div class="reference-options">
                                <label class="reference-option" id="corpCdcLabel">
                                    <input type="radio" name="reference_type" value="cdc" required>
                                    <div class="reference-option-content">
                                        <div class="reference-option-title">CDC Reference</div>
                                        <div class="reference-option-subtitle">Through Career Development Center</div>
                                    </div>
                                </label>
                                <label class="reference-option" id="corpOwnLabel">
                                    <input type="radio" name="reference_type" value="own_reference" required>
                                    <div class="reference-option-content">
                                        <div class="reference-option-title">Own Reference</div>
                                        <div class="reference-option-subtitle">Through personal connections</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: bold;">Are you enrolled in any course? *</label>
                            <div style="display: flex; gap: 20px;">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; opacity: .8;">
                                    <input type="radio" name="enrolled_course" value="yes" required style="transform: scale(1.2);">
                                    <span>Yes</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="radio" name="enrolled_course" value="no" required style="transform: scale(1.2);">
                                    <span>No</span>
                                </label>
                            </div>
                        </div>
                        <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
                        
                        <h4 style="margin-bottom: 20px; color: #333;">Internship Dates</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="corpStartDate" style="display: block; margin-bottom: 8px; font-weight: bold;">Internship Start Date *</label>
                                <input type="date" id="corpStartDate" name="start_date" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                            <div>
                                <label for="corpEndDate" style="display: block; margin-bottom: 8px; font-weight: bold;">Internship End Date *</label>
                                <input type="date" id="corpEndDate" name="end_date" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        
                        <h4 style="margin-bottom: 20px; color: #333;">Organization Information</h4>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="corpOrganizationName" style="display: block; margin-bottom: 8px; font-weight: bold;">Organization Name *</label>
                            <input type="text" id="corpOrganizationName" name="organization_name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="corpOrganizationCity" style="display: block; margin-bottom: 8px; font-weight: bold;">City *</label>
                            <input type="text" id="corpOrganizationCity" name="organization_city" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="corpOfficeAddress" style="display: block; margin-bottom: 8px; font-weight: bold;">Office Address *</label>
                            <textarea id="corpOfficeAddress" name="office_address" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; min-height: 80px; resize: vertical;"></textarea>
                        </div>
                        
                        <div style="margin-bottom: 30px;">
                            <label for="corpOfficeTelephone" style="display: block; margin-bottom: 8px; font-weight: bold;">Office Telephone Number *</label>
                            <input type="tel" id="corpOfficeTelephone" name="office_telephone" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <h4 style="margin-bottom: 20px; color: #333;">Supervisor Information</h4>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="corpSupervisorName" style="display: block; margin-bottom: 8px; font-weight: bold;">Supervisor Name *</label>
                            <input type="text" id="corpSupervisorName" name="supervisor_name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="corpSupervisorEmail" style="display: block; margin-bottom: 8px; font-weight: bold;">Supervisor Email *</label>
                                <input type="email" id="corpSupervisorEmail" name="supervisor_email" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                            <div>
                                <label for="corpSupervisorContact" style="display: block; margin-bottom: 8px; font-weight: bold;">Supervisor Contact Number *</label>
                                <input type="tel" id="corpSupervisorContact" name="supervisor_contact" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 30px;">
                            <label for="corpSupervisorDesignation" style="display: block; margin-bottom: 8px; font-weight: bold;">Supervisor Designation *</label>
                            <input type="text" id="corpSupervisorDesignation" name="supervisor_designation" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        <button type="submit" onclick="submitCorporateRegistrationForm(event)" class="view-all-btn" style="width: 100%; padding: 15px; font-size: 16px;">
                            <i class="fas fa-paper-plane"></i> Submit Corporate Internship Registration Form
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Internships Section -->
            <div id="internshipsSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Browse Internships</h1>
                    <p class="page-subtitle">Find the perfect internship opportunity</p>
                </div>
                
                <div class="internships-section">
                    <div class="section-header">
                        <h3 class="section-title">All Available Internships</h3>
                        <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                    </div>
                    <div class="internships-grid" id="allInternships">
                        <div class="loading">Loading internships...</div>
                    </div>
                </div>
            </div>
            
            <!-- Applications Section -->
            <div id="applicationsSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">My Applications</h1>
                    <p class="page-subtitle">Track your application status</p>
                </div>
                
                <div class="internships-section">
                    <div class="section-header">
                        <h3 class="section-title">Application History</h3>
                        <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                    </div>
                    <div id="applicationsList">
                        <div class="loading">Loading applications...</div>
                    </div>
                </div>
            </div>
            
            <!-- Completed Social Internships Section -->
            <div id="completedInternshipsSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Completed Social Internships</h1>
                    <p class="page-subtitle">View your completed social internship experiences</p>
                </div>
                
                <div class="content-grid">
                    <div class="internships-section">
                        <div class="section-header">
                            <h3 class="section-title">My Completed Social Internships</h3>
                            <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                        </div>
                        <div id="completedInternshipsList">
                            <div class="loading">Loading completed social internships...</div>
                        </div>
                    </div>
                    
                    <div class="sidebar-widgets">
                        <div class="widget">
                            <h4 class="widget-title">Completion Stats</h4>
                            <div id="completionStats">
                                <div class="loading">Loading stats...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Completed Corporate Internships Section -->
            <div id="completedCorporateInternshipsSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Completed Corporate Internships</h1>
                    <p class="page-subtitle">View your completed corporate internship experiences</p>
                </div>
                
                <div class="content-grid">
                    <div class="internships-section">
                        <div class="section-header">
                            <h3 class="section-title">My Completed Corporate Internships</h3>
                            <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                        </div>
                        <div id="completedCorporateInternshipsList">
                            <div class="loading">Loading completed corporate internships...</div>
                        </div>
                    </div>
                    
                    <div class="sidebar-widgets">
                        <div class="widget">
                            <h4 class="widget-title">Completion Stats</h4>
                            <div id="completionCorporateStats">
                                <div class="loading">Loading stats...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Reviews Section -->
            <div id="reviewsSection" style="display: none;">
                <!-- <div class="page-header">
                    <h1 class="page-title">My Reviews</h1>
                    <p class="page-subtitle">Rate and review your completed internships</p>
                </div> -->
                
                <div class="content-grid">
                    <div class="internships-section">
                        <div class="section-header">
                            <h3 class="section-title">Completed Social Internships</h3>
                            <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                        </div>
                        <div id="completedInternships">
                            <div class="loading">Loading completed internships...</div>
                        </div>
                    </div>
                    
                    <!-- <div class="sidebar-widgets">
                        <div class="widget">
                            <h4 class="widget-title">My Reviews</h4>
                            <div id="myReviews">
                                <div class="loading">Loading reviews...</div>
                            </div>
                        </div>
                    </div> -->
                </div>
            </div>
            
            <!-- Profile Section -->
            <div id="profileSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Profile</h1>
                    <p class="page-subtitle">View your account information</p>
                </div>
                
                <div class="internships-section">
                    <div class="section-header">
                        <h3 class="section-title">Personal Information</h3>
                        <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                    </div>
                    
                    <div style="max-width: 800px;">
                        <!-- Profile Avatar and Basic Info -->
                        <div style="display: flex; align-items: center; gap: 30px; margin-bottom: 30px; padding: 20px; background: #ffffff; border-radius: 15px;">
                            <div style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; font-size: 48px; font-weight: bold; color: white;" id="profileAvatarDisplay">S</div>
                            <div style="flex: 1;">
                                <h2 style="color: #222; margin: 0 0 10px 0; font-size: 28px;" id="profileDisplayName">Student Name</h2>
                                <p style="color: #444; margin: 0; font-size: 16px;" id="profileDisplayEmail">student@example.com</p>
                                <p style="color: #666; margin: 5px 0 0 0; font-size: 14px;" id="profileDisplayCmsId">CMS ID: Not Set</p>
                            </div>
                        </div>

                        <!-- Detailed Information Grid -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div style="background: #ffffff; padding: 20px; border-radius: 12px;">
                                <h4 style="color: #222; margin: 0 0 15px 0; font-size: 18px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">Personal Details</h4>
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">Full Name</label>
                                    <div style="color: #333; font-weight: 500;" id="profileDisplayName2">Not Set</div>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">Email Address</label>
                                    <div style="color: #333; font-weight: 500;" id="profileDisplayEmail2">Not Set</div>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">Gender</label>
                                    <div style="color: #333; font-weight: 500;" id="profileDisplayGender">Not Set</div>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">Contact Number</label>
                                    <div style="color: #333; font-weight: 500;" id="profileDisplayContact">Not Set</div>
                                </div>
                            </div>
                            
                            <div style="background: #ffffff; padding: 20px; border-radius: 12px;">
                                <h4 style="color: #222; margin: 0 0 15px 0; font-size: 18px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">Academic Information</h4>
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">CMS ID</label>
                                    <div style="color: #333; font-weight: 500;" id="profileDisplayCmsId2">Not Set</div>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">Department</label>
                                    <div style="color: #333; font-weight: 500;" id="profileDisplayDepartment">Not Set</div>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">Degree Program</label>
                                    <div style="color: #333; font-weight: 500;" id="profileDisplayDegreeProgram">Not Set</div>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">Semester</label>
                                    <div style="color: #333; font-weight: 500;" id="profileDisplaySemester">Not Set</div>
                                </div>
                            </div>
                        </div>

                        <!-- Account Information -->
                        <div style="background: #ffffff; padding: 20px; border-radius: 12px; margin-top: 20px;">
                            <h4 style="color: #222; margin: 0 0 15px 0; font-size: 18px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">Account Information</h4>
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; color: #666; font-size: 14px; margin-bottom: 5px;">Member Since</label>
                                <div style="color: #333; font-weight: 500;" id="profileDisplayCreatedAt">Not Set</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Social Internship Registration Form Section -->
            <div id="registrationFormSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Social Internship Registration Form</h1>
                    <p class="page-subtitle">Register for social internship opportunities</p>
                </div>
                
                <div class="internships-section">
                    <div class="section-header">
                        <h3 class="section-title">Personal Information</h3>
                        <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                    </div>
                    
                    <form id="registrationForm" method="post" onsubmit="return submitRegistrationForm(event);" style="max-width: 800px;">
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="regEmail">Email *</label>
                                <input type="email" id="regEmail" name="email" required readonly>
                            </div>
                            <div class="form-field">
                                <label for="regName">Name *</label>
                                <input type="text" id="regName" name="name" required readonly>
                            </div>
                        </div>
                        
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="regCmsId">CMS ID *</label>
                                <input type="text" id="regCmsId" name="cms_id" required readonly>
                            </div>
                            <div class="form-field">
                                <label for="regContactNumber">Contact Number *</label>
                                <input type="tel" id="regContactNumber" name="contact_number" required readonly>
                            </div>
                        </div>
                        
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="regProgram">Program *</label>
                                <select id="regProgram" name="program_display" disabled>
                                    <option value="">Select Program</option>
                                    <option value="BBA">BBA</option>
                                    <option value="BBA (Agribusiness)">BBA (Agribusiness)</option>
                                    <option value="BSA">BSA</option>
                                    <option value="BS-Economics">BS-Economics</option>
                                    <option value="MBA 2 years">MBA 2 years</option>
                                    <option value="BS-Computer Science">BS-Computer Science</option>
                                    <option value="BS Mathematics">BS Mathematics</option>
                                    <option value="BS-Media & Communication">BS-Media & Communication</option>
                                    <option value="BS-Physical Education">BS-Physical Education</option>
                                    <option value="Associate Degree (AD)">Associate Degree (AD)</option>
                                    <option value="BE">BE</option>
                                    <option value="BE-Computer System Engineering">BE-Computer System Engineering</option>
                                    <option value="B.Ed 2.5 years Extension">B.Ed 2.5 years Extension</option>
                                    <option value="B.Ed (Hons)">B.Ed (Hons)</option>
                                </select>
                                <input type="hidden" id="regProgramHidden" name="program" value="">
                            </div>
                            <div class="form-field">
                                <label for="regSemester">Semester *</label>
                                <select id="regSemester" name="semester_display" disabled>
                                    <option value="">Select Semester</option>
                                    <option value="1">1st Semester</option>
                                    <option value="2">2nd Semester</option>
                                    <option value="3">3rd Semester</option>
                                    <option value="4">4th Semester</option>
                                    <option value="5">5th Semester</option>
                                    <option value="6">6th Semester</option>
                                    <option value="7">7th Semester</option>
                                    <option value="8">8th Semester</option>
                                    <option value="pass_out">Pass Out</option>
                                </select>
                                <input type="hidden" id="regSemesterHidden" name="semester" value="">
                            </div>
                        </div>
                        
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="regMajors">Major *</label>
                                <select id="regMajors" name="majors" required>
                                    <option value="">Select Major</option>
                                    <option value="Marketing">Marketing</option>
                                    <option value="Human Resource Management (HRM)">Human Resource Management (HRM)</option>
                                    <option value="Finance">Finance</option>
                                    <option value="Agribusiness">Agribusiness</option>
                                    <option value="Computer Science (CS)">Computer Science (CS)</option>
                                    <option value="Software Engineering (SE)">Software Engineering (SE)</option>
                                    <option value="Artificial Intelligence">Artificial Intelligence</option>
                                    <option value="Accounting & Finance (AF)">Accounting & Finance (AF)</option>
                                    <option value="Economics">Economics</option>
                                    <option value="Mathematics">Mathematics</option>
                                    <option value="Media & Communication">Media & Communication</option>
                                    <option value="Physical Education">Physical Education</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Power">Power</option>
                                    <option value="Energy Systems Engineering (Renewable)">Energy Systems Engineering (Renewable)</option>
                                    <option value="Computer System Engineering">Computer System Engineering</option>
                                    <option value="Education">Education</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="regNumberOfInternship">Number of Internship *</label>
                                <input type="number" id="regNumberOfInternship" name="number_of_internship" min="1" required placeholder="Enter number" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        
                        <div class="form-grid-responsive">
                            <div class="form-field">
                                <label for="regCampus">Campus *</label>
                                <select id="regCampus" name="campus" required>
                                    <option value="">Select Campus</option>
                                    <option value="Main Campus">Main Campus</option>
                                    <option value="Sub Campus">Sub Campus</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Reference Option Section -->
                        <div class="form-field" style="margin-bottom: 20px;">
                            <label>Reference Option *</label>
                            <div class="reference-options">
                                <label class="reference-option" id="cdcLabel">
                                    <input type="radio" name="reference_type" value="cdc" required>
                                    <div class="reference-option-content">
                                        <div class="reference-option-title">CDC Reference</div>
                                        <div class="reference-option-subtitle">Through Career Development Center</div>
                                    </div>
                                </label>
                                <label class="reference-option" id="ownLabel">
                                    <input type="radio" name="reference_type" value="own_reference" required>
                                    <div class="reference-option-content">
                                        <div class="reference-option-title">Own Reference</div>
                                        <div class="reference-option-subtitle">Through personal connections</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: bold;">Are you enrolled in any course? *</label>
                            <div style="display: flex; gap: 20px;">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; opacity: .8;">
                                    <input type="radio" name="enrolled_course" value="yes" required style="transform: scale(1.2);">
                                    <span>Yes</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="radio" name="enrolled_course" value="no" required style="transform: scale(1.2);">
                                    <span>No</span>
                                </label>
                            </div>
                        </div>
                        
                        <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
                        
                        <h4 style="margin-bottom: 20px; color: #333;">Internship Dates</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="regStartDate" style="display: block; margin-bottom: 8px; font-weight: bold;">Internship Start Date *</label>
                                <input type="date" id="regStartDate" name="start_date" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                            <div>
                                <label for="regEndDate" style="display: block; margin-bottom: 8px; font-weight: bold;">Internship End Date *</label>
                                <input type="date" id="regEndDate" name="end_date" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        
                        <h4 style="margin-bottom: 20px; color: #333;">Organization Information</h4>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="regOrganizationName" style="display: block; margin-bottom: 8px; font-weight: bold;">Organization Name *</label>
                            <input type="text" id="regOrganizationName" name="organization_name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="regOrganizationCity" style="display: block; margin-bottom: 8px; font-weight: bold;">City *</label>
                            <input type="text" id="regOrganizationCity" name="organization_city" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="regOfficeAddress" style="display: block; margin-bottom: 8px; font-weight: bold;">Office Address *</label>
                            <textarea id="regOfficeAddress" name="office_address" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; min-height: 80px; resize: vertical;"></textarea>
                        </div>
                        
                        <div style="margin-bottom: 30px;">
                            <label for="regOfficeTelephone" style="display: block; margin-bottom: 8px; font-weight: bold;">Office Telephone Number *</label>
                            <input type="tel" id="regOfficeTelephone" name="office_telephone" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <h4 style="margin-bottom: 20px; color: #333;">Supervisor Information</h4>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="regSupervisorName" style="display: block; margin-bottom: 8px; font-weight: bold;">Supervisor Name *</label>
                            <input type="text" id="regSupervisorName" name="supervisor_name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="regSupervisorEmail" style="display: block; margin-bottom: 8px; font-weight: bold;">Supervisor Email *</label>
                                <input type="email" id="regSupervisorEmail" name="supervisor_email" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                            <div>
                                <label for="regSupervisorContact" style="display: block; margin-bottom: 8px; font-weight: bold;">Supervisor Contact Number *</label>
                                <input type="tel" id="regSupervisorContact" name="supervisor_contact" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 30px;">
                            <label for="regSupervisorDesignation" style="display: block; margin-bottom: 8px; font-weight: bold;">Supervisor Designation *</label>
                            <input type="text" id="regSupervisorDesignation" name="supervisor_designation" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <button type="submit" onclick="submitRegistrationForm(event)" class="view-all-btn" style="width: 100%; padding: 15px; font-size: 16px;">
                            <i class="fas fa-paper-plane"></i> Submit Social Internship Registration Form
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Certificate Upload Section -->
            <div id="certificateUploadSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Upload Certificate of Social Internship</h1>
                    <p class="page-subtitle">Upload your social internship completion certificate</p>
                </div>
                
                <div class="internships-section">
                    <div class="section-header">
                        <h3 class="section-title">Completed Social Internships</h3>
                        <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                    </div>
                    
                    <div id="certificateContent">
                        <div class="loading-container">
                            <div class="spinner"></div>
                            <p>Loading your completed social internships...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Corporate Certificate Upload Section -->
            <div id="certificateUploadCorporateSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Upload Certificate of Corporate Internship</h1>
                    <p class="page-subtitle">Upload your corporate internship completion certificate</p>
                </div>
                
                <div class="internships-section">
                    <div class="section-header">
                        <h3 class="section-title">Completed Corporate Internships</h3>
                        <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                    </div>
                    
                    <div id="certificateCorporateContent">
                        <div class="loading-container">
                            <div class="spinner"></div>
                            <p>Loading your completed corporate internships...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Reference Letters Section -->
            <div id="referenceLettersSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Reference Letters</h1>
                    <p class="page-subtitle">Request reference letters for your internships</p>
                </div>
                
                <div class="internships-section">
                    <div class="section-header">
                        <h3 class="section-title">Supervisor Information</h3>
                        <button class="view-all-btn" onclick="showDashboard()">Back to Dashboard</button>
                    </div>
                    
                    <div style="background: white; padding: 30px; border-radius: 12px; margin-bottom: 30px;">
                        <form id="referenceLetterForm" onsubmit="return submitReferenceLetter(event);">
                            <div class="form-grid-responsive">
                                <div class="form-field">
                                    <label for="refLetterType">Letter Type *</label>
                                    <select id="refLetterType" name="letter_type" required onchange="handleLetterTypeChange()">
                                        <option value="">Select Letter Type</option>
                                        <option value="accounting_finance">Accounting & Finance (6 Months Practicum)</option>
                                        <option value="corporate">Corporate Internship</option>
                                        <option value="social">Social Internship</option>
                                    </select>
                                </div>
                                <div class="form-field">
                                    <label for="refDepartment">Department *</label>
                                    <input type="text" id="refDepartment" name="department" required placeholder="e.g., Computer Science, Electrical Engineering">
                                </div>
                            </div>
                            
                            <div class="form-grid-responsive" id="refInternshipTypeContainer" style="display: none;">
                                <div class="form-field">
                                    <label for="refInternshipType">Specific Internship Type (Optional)</label>
                                    <select id="refInternshipType" name="internship_type">
                                        <option value="Corporate Internship">Corporate Internship (Default)</option>
                                        <option value="Industrial Internship">Industrial Internship</option>
                                        <option value="Financial Internship">Financial Internship</option>
                                    </select>
                                    <small style="color: #666; font-size: 12px;">Leave as default or select specific type</small>
                                </div>
                            </div>
                            
                            <div class="form-grid-responsive">
                                <div class="form-field">
                                    <label for="refSupervisorName">Supervisor Name *</label>
                                    <input type="text" id="refSupervisorName" name="supervisor_name" required>
                                </div>
                                <div class="form-field">
                                    <label for="refSupervisorTitle">Supervisor Title *</label>
                                    <input type="text" id="refSupervisorTitle" name="supervisor_title" required placeholder="e.g., Manager Human Resource">
                                </div>
                            </div>
                            
                            <div class="form-grid-responsive">
                                <div class="form-field">
                                    <label for="refOrganizationName">Organization Name *</label>
                                    <input type="text" id="refOrganizationName" name="organization_name" required>
                                </div>
                                <div class="form-field">
                                    <label for="refSupervisorEmail">Supervisor Email</label>
                                    <input type="email" id="refSupervisorEmail" name="supervisor_email">
                                </div>
                            </div>
                            
                            <div class="form-grid-responsive">
                                <div class="form-field">
                                    <label for="refSupervisorPhone">Supervisor Phone</label>
                                    <input type="tel" id="refSupervisorPhone" name="supervisor_phone">
                                </div>
                                <div class="form-field" id="refDurationContainer">
                                    <label for="refInternshipDuration">Internship Duration *</label>
                                    <select id="refInternshipDuration" name="internship_duration">
                                        <option value="">Select Duration</option>
                                        <option value="Six Weeks Internship">Six Weeks Internship</option>
                                        <option value="8 Weeks Internship">8 Weeks Internship</option>
                                        <option value="1 Month Internship">1 Month Internship</option>
                                        <option value="2 Months Internship">2 Months Internship</option>
                                        <option value="3 Months Internship">3 Months Internship</option>
                                        <option value="6 Months Internship">6 Months Internship</option>
                                    </select>
                                </div>
                            </div>
                            
                            <button type="submit" class="view-all-btn" style="width: 100%; padding: 15px; font-size: 16px; margin-top: 20px;">
                                <i class="fas fa-paper-plane"></i> Submit Reference Letter Request
                            </button>
                        </form>
                    </div>
                    
                    <div class="section-header" style="margin-top: 30px;">
                        <h3 class="section-title">My Reference Letter Requests</h3>
                    </div>
                    
                    <div id="referenceLettersList">
                        <div class="loading-container">
                            <div class="spinner"></div>
                            <p>Loading reference letters...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Query System Section (formerly Problem Reports) -->
            <div id="problemReportsSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Ask a Question</h1>
                    <p class="page-subtitle">Ask questions to admin and get quick responses</p>
                </div>
                
                <!-- Submit Query Card -->
                <div class="content-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; margin-bottom: 30px;">
                    <div class="card-header" style="border-bottom: 1px solid rgba(255,255,255,0.2);">
                        <h3 style="color: white; display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-question-circle" style="color: #ffd700;"></i>
                            Ask a Question
                        </h3>
                        <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Have a question? Ask the admin and get a response quickly.</p>
                    </div>
                    
                    <form id="problemReportForm" style="margin-top: 20px;">
                        <div class="form-group">
                            <label for="problemTitle" style="color: white; font-weight: 600;">Question Title *</label>
                            <input type="text" id="problemTitle" name="problem_title" required 
                                   placeholder="Brief title for your question"
                                   style="background: rgba(255,255,255,0.9); border: none; border-radius: 8px; padding: 12px; width: 100%; color: #333;">
                        </div>
                        
                        <div class="form-group">
                            <label for="problemDescription" style="color: white; font-weight: 600;">Your Question *</label>
                            <textarea id="problemDescription" name="problem_description" required 
                                      rows="5" placeholder="Ask your question in detail..."
                                      style="background: rgba(255,255,255,0.9); border: none; border-radius: 8px; padding: 12px; width: 100%; color: #333; resize: vertical;"></textarea>
                        </div>
                        
                        <button type="submit" class="view-all-btn" style="width: 100%; padding: 15px; font-size: 16px; background: #4CAF50; border: none; border-radius: 8px; color: white; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                            <i class="fas fa-paper-plane"></i> Submit Question
                        </button>
                    </form>
                </div>
                
                <!-- Query History -->
                <div class="content-card">
                    <div class="card-header">
                        <h3 style="display: flex; align-items: center; gap: 10px; color: white;">
                            <i class="fas fa-comments" style="color: #667eea;"></i>
                            Your Questions & Responses
                        </h3>
                        <p style="color: white; margin: 10px 0 0 0;">View all your questions and admin responses</p>
                    </div>
                    
                    <div id="problemReportsContainer" style="margin-top: 20px;">
                        <!-- Queries will be loaded here -->
                    </div>
                </div>
            </div>
            
            <!-- Notifications Section -->
            <div id="notificationsSection" style="display: none;">
                <div class="page-header">
                    <h1 class="page-title">Notifications</h1>
                    <p class="page-subtitle">Stay updated with your internship activities</p>
                </div>
                
                <div class="content-card">
                    <div class="card-header">
                        <h3 style="color: white;">Recent Notifications</h3>
                        <div style="display: flex; gap: 10px;">
                            <button id="markAllReadBtn" class="btn btn-secondary" style="display: none;">
                                <i class="fas fa-check"></i> Mark All as Read
                            </button>
                            <button id="showAllNotificationsBtn" class="btn btn-outline-light" onclick="loadNotificationsRealtime(false)" style="display: none;">
                                <i class="fas fa-list"></i> Show All
                            </button>
                            <button id="showUnreadOnlyBtn" class="btn btn-outline-light" onclick="loadNotificationsRealtime(true)" style="display: none;">
                                <i class="fas fa-filter"></i> Show Unread Only
                            </button>
                            <button class="btn btn-primary" onclick="testNotification()">
                                <i class="fas fa-bell"></i> Test Notification
                            </button>
                        </div>
                    </div>
                    
                    <div id="notificationsContainer">
                        <!-- Notifications will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Resume Section -->
            <section id="resumeBuilderSection" class="resume-section" style="display: none;">
                <div class="resume-card" id="resumePreviewCard">
                    <div class="resume-header">
                        <div>
                            <h2 style="margin:0;">Student Resume</h2>
                            <p style="color:#6b7280;">Auto populated with your profile data. Update details and export PDF.</p>
                        </div>
                        <div class="resume-actions">
                            <button class="download-btn" onclick="downloadResumePDF()">
                                <i class="fas fa-file-pdf"></i> Download PDF
                            </button>
                            <button class="edit-btn" onclick="openResumeModal()">
                                <i class="fas fa-edit"></i> Edit Resume
                            </button>
                        </div>
                    </div>
                    <div class="resume-preview" id="resumePreview">
                        <!-- Resume preview rendered by JS -->
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Notification Container -->
    <div id="notification-container" style="position: fixed; top: 20px; right: 20px; z-index: 10000; max-width: 400px;"></div>

    <!-- Resume Modal -->
    <div id="resumeModal" class="resume-modal">
        <div class="resume-modal-content">
            <button class="resume-modal-close" onclick="closeResumeModal()">&times;</button>
            <h3>Edit Resume Details</h3>
            <form id="resumeForm" onsubmit="saveResume(event)">
                <div class="resume-form-grid">
                    <div>
                        <label for="resumeFullName">Full Name</label>
                        <input type="text" id="resumeFullName" required>
                    </div>
                    <div>
                        <label for="resumeEmail">Email</label>
                        <input type="email" id="resumeEmail" required>
                    </div>
                    <div>
                        <label for="resumeContact">Contact Number</label>
                        <input type="text" id="resumeContact" required>
                    </div>
                    <div>
                        <label for="resumeDOB">Date of Birth</label>
                        <input type="date" id="resumeDOB">
                    </div>
                    <div>
                        <label for="resumeHomeTown">Home Town</label>
                        <input type="text" id="resumeHomeTown">
                    </div>
                    <div>
                        <label for="resumeCurrentTown">Current Town</label>
                        <input type="text" id="resumeCurrentTown">
                    </div>
                    <div style="grid-column: span 2;">
                        <label for="resumeSpecialization">Specialization</label>
                        <textarea id="resumeSpecialization" rows="2"></textarea>
                    </div>
                    <div style="grid-column: span 2; display:flex; align-items:flex-end; gap:20px;">
                        <div>
                            <label>Passport Size Photo</label>
                            <img id="resumePhotoPreview" src="" alt="Passport Photo Preview" style="width:130px;height:170px;border:1px solid #d1d5db;border-radius:12px;object-fit:cover;background:#f3f4f6;">
                        </div>
                        <div style="flex:1;">
                            <label for="resumePhotoInput">Upload Photo</label>
                            <input type="file" id="resumePhotoInput" accept="image/*" onchange="handleResumePhotoChange(event)" style="width:100%;">
                            <small style="color:#6b7280;">PNG/JPG, max 2MB</small>
                        </div>
                    </div>
                </div>

                <div class="scholastics-table-editor">
                    <div style="display:flex; justify-content: space-between; align-items:center; margin-bottom:10px;">
                        <h4 style="margin:0; color:#1e3c72;">Scholastics</h4>
                        <button type="button" class="edit-btn" style="padding:6px 16px;" onclick="addScholasticRow()">Add Row</button>
                    </div>
                    <div id="scholasticsContainer"></div>
                </div>

                <div class="resume-form-grid" style="margin-top:25px;">
                    <div style="grid-column: span 2;">
                        <label for="resumeAchievements">Academic Achievements (one per line)</label>
                        <textarea id="resumeAchievements"></textarea>
                    </div>
                    <div style="grid-column: span 2;">
                        <label for="resumeElectives">Elective Courses (one per line)</label>
                        <textarea id="resumeElectives"></textarea>
                    </div>
                    <div style="grid-column: span 2;">
                        <label for="resumeExperience">Work Experience (one per line)</label>
                        <textarea id="resumeExperience"></textarea>
                    </div>
                    <div style="grid-column: span 2;">
                        <label for="resumeCertifications">Professional Certifications (one per line)</label>
                        <textarea id="resumeCertifications"></textarea>
                    </div>
                    <div style="grid-column: span 2;">
                        <label for="resumeProjects">Major Papers / Projects (one per line)</label>
                        <textarea id="resumeProjects"></textarea>
                    </div>
                    <div style="grid-column: span 2;">
                        <label for="resumeActivities">Extra-Curricular Activities (one per line)</label>
                        <textarea id="resumeActivities"></textarea>
                    </div>
                    <div style="grid-column: span 2;">
                        <label for="resumeSkills">Skills (one per line)</label>
                        <textarea id="resumeSkills"></textarea>
                    </div>
                    <div style="grid-column: span 2;">
                        <label for="resumeInterests">Interests (one per line)</label>
                        <textarea id="resumeInterests"></textarea>
                    </div>
                </div>

                <button type="submit" class="resume-save-btn">
                    <i class="fas fa-save"></i> Save Resume
                </button>
            </form>
        </div>
    </div>

    <script>
        let currentUser = null;
        let currentSection = 'dashboard';
        let resumeData = null;

        // Check authentication on page load
        document.addEventListener('DOMContentLoaded', function() {
            checkAuth();
            setupEventListeners();
            initializeRealtimeNotifications();
            
            // Also initialize nav sections directly as fallback
            setTimeout(function() {
                initializeNavSections();
            }, 200);
        });

        // Authentication check
        function checkAuth() {
            const token = localStorage.getItem('token');
            const userData = JSON.parse(localStorage.getItem('userData') || '{}');
            
            if (!token || userData.userType !== 'student') {
                window.location.href = 'login.php';
                return;
            }
            
            currentUser = userData;
            updateUserInterface();
            loadDashboardData();
            // Ensure avatar/profile details are loaded immediately on dashboard
            loadProfileData();
            loadResumeData();
        }

        // Update user interface with user data
        function updateUserInterface() {
            document.getElementById('userName').textContent = currentUser.name || 'Student';
            document.getElementById('sidebarUserName').textContent = currentUser.name || 'Student';
            document.getElementById('profileName').textContent = currentUser.name || 'Student';
            document.getElementById('profileEmail').textContent = currentUser.email || 'student@example.com';
            
            // Set user menu avatar (top-right) and profile avatar initials
            const userAvatarEl = document.getElementById('userAvatar');
            const profileAvatarEl = document.getElementById('profileAvatar');
            const initial = (currentUser?.name ? (currentUser.name[0] || 'S') : 'S').toUpperCase();
            if (userAvatarEl) { userAvatarEl.textContent = initial; }
            if (profileAvatarEl) { profileAvatarEl.textContent = initial; }
            
            // Update page title with user name
            document.title = `${currentUser.name || 'Student'} - Student Dashboard - SIBA`;
        }

        // Setup event listeners
        function setupEventListeners() {
            // User menu dropdown (guard against missing elements so it doesn't throw on load)
            const userMenu = document.getElementById('userMenu');
            const dropdownMenu = document.getElementById('dropdownMenu');
            if (userMenu && dropdownMenu) {
                userMenu.addEventListener('click', function(e) {
                    e.stopPropagation();
                    dropdownMenu.classList.toggle('show');
                });

                // Close dropdown when clicking outside
                document.addEventListener('click', function() {
                    dropdownMenu.classList.remove('show');
                });
            }

            // Search functionality (guard if search bar not present on some views)
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.addEventListener('input', function(e) {
                    const searchTerm = e.target.value.toLowerCase();
                    filterInternships(searchTerm);
                });
            }

            // Profile form submission removed - profile is now read-only

            // Registration form submission
            const registrationForm = document.getElementById('registrationForm');
            if (registrationForm) {
                registrationForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Form submit event triggered');
                    submitRegistrationForm();
                    return false;
                });
            } else {
                console.error('Registration form not found');
            }

            // Mobile overlay click to close sidebar
            document.addEventListener('click', function(e) {
                const overlay = document.getElementById('mobileOverlay');
                const sidebar = document.getElementById('sidebar');
                if (overlay && sidebar && e.target === overlay) {
                    closeSidebar();
                }
            });

            // Close sidebar on window resize to desktop
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    closeSidebar();
                    // Hide mobile search bar on desktop
                    const searchBar = document.getElementById('searchBar');
                    if (searchBar) searchBar.classList.remove('active');
                }
            });

            // Close search bar when clicking outside on mobile
            document.addEventListener('click', function(e) {
                const searchBar = document.getElementById('searchBar');
                const searchToggle = document.querySelector('.search-toggle');
                
                if (
                    window.innerWidth <= 768 &&
                    searchBar &&
                    searchToggle &&
                    !searchBar.contains(e.target) &&
                    !searchToggle.contains(e.target) &&
                    searchBar.classList.contains('active')
                ) {
                    searchBar.classList.remove('active');
                }
            });
            
            // Initialize expandable sections
            initializeNavSections();
        }

        // Initialize expandable navigation sections
        function initializeNavSections() {
            // Wait a bit to ensure DOM is fully loaded
            setTimeout(function() {
                const sectionHeaders = document.querySelectorAll('.nav-section-header[data-section-toggle]');
                console.log(`Found ${sectionHeaders.length} expandable section headers`);
                
                if (sectionHeaders.length === 0) {
                    console.error('No expandable section headers found!');
                    console.error('Available elements:', document.querySelectorAll('.nav-section-header'));
                    return;
                }
                
                // Ensure all sections start closed and set up event listeners
                sectionHeaders.forEach((header, index) => {
                    const sectionId = header.getAttribute('data-section-toggle');
                    console.log(`Initializing header ${index + 1} for section: ${sectionId}`);
                    
                    if (sectionId) {
                        const items = document.getElementById(`${sectionId}-items`);
                        if (items) {
                            // Force remove expanded class to ensure sections start closed
                            items.classList.remove('expanded');
                            header.classList.remove('active');
                            console.log(`✓ Section ${sectionId} initialized as closed`);
                        }
                    }
                    
                    // Remove inline onclick to avoid conflicts
                    header.removeAttribute('onclick');
                    
                    // Remove any existing event listeners by cloning the element
                    const newHeader = header.cloneNode(true);
                    header.parentNode.replaceChild(newHeader, header);
                    
                    // Add click event listener to the new header
                    newHeader.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const sectionId = this.getAttribute('data-section-toggle');
                        console.log(`Click detected - Toggling section: ${sectionId}`);
                        if (sectionId) {
                            toggleNavSection(sectionId);
                        }
                    });
                    
                    console.log(`✓ Event listener added to header ${index + 1} (${sectionId})`);
                });

                // Keep sections closed by default - student will open them manually
            }, 100);
        }

        // Toggle expandable section - Make it globally accessible
        window.toggleNavSection = function(sectionId) {
            console.log('toggleNavSection called with:', sectionId);
            
            if (!sectionId) {
                console.error('No sectionId provided to toggleNavSection');
                return false;
            }
            
            const items = document.getElementById(`${sectionId}-items`);
            const header = document.querySelector(`[data-section-toggle="${sectionId}"]`);
            
            if (!items) {
                console.error(`Items not found for section: ${sectionId}`);
                return false;
            }
            
            if (!header) {
                console.error(`Header not found for section: ${sectionId}`);
                return false;
            }
            
            // Check current state
            const isExpanded = items.classList.contains('expanded');
            console.log(`Current state - isExpanded: ${isExpanded} for section: ${sectionId}`);
            
            if (isExpanded) {
                // Collapse - remove expanded class and active class
                items.classList.remove('expanded');
                header.classList.remove('active');
                console.log(`✓ Collapsed section: ${sectionId}`);
            } else {
                // Expand - add expanded class and active class
                items.classList.add('expanded');
                header.classList.add('active');
                console.log(`✓ Expanded section: ${sectionId}`);

                // When expanding a main internship section, also open its default form tab
                // Only do this if the form functions exist
                if (sectionId === 'social-internship' && typeof showRegistrationForm === 'function') {
                    setTimeout(() => {
                        if (typeof showRegistrationForm === 'function') {
                            showRegistrationForm();
                        }
                    }, 100);
                } else if (sectionId === 'corporate-internship' && typeof showCorporateRegistrationForm === 'function') {
                    setTimeout(() => {
                        if (typeof showCorporateRegistrationForm === 'function') {
                            showCorporateRegistrationForm();
                        }
                    }, 100);
                }
            }
            
            // Prevent any default behavior and stop propagation
            return false;
        };

        // Auto-expand parent section when sub-item is clicked
        function expandNavSectionFor(sectionKey) {
            const sectionMap = {
                'registrationForm': 'social-internship',
                'certificateUpload': 'social-internship',
                'completedInternships': 'social-internship',
                'corporateRegistration': 'corporate-internship',
                'corporateCertificateUpload': 'corporate-internship',
                'corporateCompletedInternships': 'corporate-internship'
            };
            
            const sectionId = sectionMap[sectionKey];
            if (!sectionId) {
                return;
            }
            
            const items = document.getElementById(`${sectionId}-items`);
            const header = document.querySelector(`[data-section-toggle="${sectionId}"]`);
            
            if (items && header) {
                items.classList.add('expanded');
                header.classList.add('active');
            }
        }

        // Mobile sidebar functions
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobileOverlay');
            
            if (sidebar.classList.contains('active')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        }

        function openSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobileOverlay');
            
            sidebar.classList.add('active');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobileOverlay');
            
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        // Initialize real-time notifications
        function initializeRealtimeNotifications() {
            console.log('Initializing real-time notifications...');
            
            if (typeof RealtimeNotifications === 'undefined') {
                console.warn('Real-time notifications not available, using fallback');
                // Fallback to regular notification loading
                loadNotifications();
                return;
            }

            // Wait for notifications to be initialized
            const checkInitialization = () => {
                console.log('Checking RealtimeNotifications initialization...', RealtimeNotifications.isInitialized);
                if (RealtimeNotifications.isInitialized) {
                    console.log('Setting up notification callbacks...');
                    setupNotificationCallbacks();
                } else {
                    setTimeout(checkInitialization, 100);
                }
            };
            
            // Start checking after a short delay
            setTimeout(checkInitialization, 500);
        }

        // Setup notification callbacks
        function setupNotificationCallbacks() {
            // Handle new notifications
            RealtimeNotifications.onNewNotification((notification) => {
                console.log('New notification received:', notification);
                
                // Show notification banner
                showNotificationBanner(notification);
                
                // Show in-app notification toast
                showInAppNotification(notification);
                
                // Update notification badge
                updateNotificationBadge();
            });

            // Handle unread count updates
            RealtimeNotifications.onUnreadCountUpdate((count) => {
                updateNotificationBadge(count);
            });

            // Don't auto-load notifications on page load - only load when notifications section is opened
            // This prevents showing old notifications when returning to the tab
        }

        // Show in-app notification toast
        function showInAppNotification(notification) {
            // Create notification toast
            const toast = document.createElement('div');
            toast.className = 'notification-toast';
            toast.innerHTML = `
                <div class="toast-header">
                    <i class="fas fa-bell"></i>
                    <span class="toast-title">${notification.title}</span>
                    <button class="toast-close" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="toast-body">
                    ${notification.message}
                </div>
                <div class="toast-footer">
                    <small>${formatNotificationTime(notification.created_at)}</small>
                    ${notification.priority === 'high' ? '<span class="priority-high">High Priority</span>' : ''}
                </div>
            `;

            // Add styles if not already added
            if (!document.getElementById('notification-toast-styles')) {
                const style = document.createElement('style');
                style.id = 'notification-toast-styles';
                style.textContent = `
                    .notification-toast {
                        position: fixed;
                        top: 80px;
                        right: 20px;
                        background: white;
                        border: 1px solid #ddd;
                        border-radius: 8px;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                        min-width: 300px;
                        max-width: 400px;
                        z-index: 10000;
                        animation: slideInRight 0.3s ease-out;
                    }
                    
                    .toast-header {
                        display: flex;
                        align-items: center;
                        padding: 12px 16px;
                        border-bottom: 1px solid #eee;
                        background: #f8f9fa;
                        border-radius: 8px 8px 0 0;
                    }
                    
                    .toast-header i {
                        color: #007bff;
                        margin-right: 8px;
                    }
                    
                    .toast-title {
                        font-weight: 600;
                        flex: 1;
                    }
                    
                    .toast-close {
                        background: none;
                        border: none;
                        color: #666;
                        cursor: pointer;
                        padding: 4px;
                        border-radius: 4px;
                    }
                    
                    .toast-close:hover {
                        background: #e9ecef;
                    }
                    
                    .toast-body {
                        padding: 12px 16px;
                        color: #333;
                        line-height: 1.4;
                    }
                    
                    .toast-footer {
                        padding: 8px 16px;
                        border-top: 1px solid #eee;
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        background: #f8f9fa;
                        border-radius: 0 0 8px 8px;
                        font-size: 12px;
                        color: #666;
                    }
                    
                    .priority-high {
                        background: #dc3545;
                        color: white;
                        padding: 2px 6px;
                        border-radius: 4px;
                        font-size: 10px;
                        font-weight: 600;
                    }
                    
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
                    
                    @media (max-width: 768px) {
                        .notification-toast {
                            right: 10px;
                            left: 10px;
                            min-width: auto;
                        }
                    }
                `;
                document.head.appendChild(style);
            }

            // Add to page
            document.body.appendChild(toast);

            // Auto-remove after 8 seconds (except high priority)
            if (notification.priority !== 'high') {
                setTimeout(() => {
                    if (toast.parentElement) {
                        toast.remove();
                    }
                }, 8000);
            }
        }

        // Update notification badge
        function updateNotificationBadge(count) {
            const badge = document.getElementById('notificationsBadge');
            if (!badge) return;

            if (count !== undefined) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            } else {
                // Fetch current count
                RealtimeNotifications.getUnreadCount().then(count => {
                    updateNotificationBadge(count);
                });
            }
        }

        // Load notifications using real-time system
        async function loadNotificationsRealtime(showOnlyUnread = true) {
            try {
                const allNotifications = await RealtimeNotifications.getAllNotifications(50);
                const container = document.getElementById('notificationsContainer');
                
                // Update filter buttons visibility
                const showAllBtn = document.getElementById('showAllNotificationsBtn');
                const showUnreadBtn = document.getElementById('showUnreadOnlyBtn');
                
                // Filter to show only unread notifications by default
                let notifications = allNotifications;
                if (showOnlyUnread) {
                    notifications = allNotifications.filter(n => !n.is_read);
                    if (showAllBtn) showAllBtn.style.display = 'inline-block';
                    if (showUnreadBtn) showUnreadBtn.style.display = 'none';
                } else {
                    if (showAllBtn) showAllBtn.style.display = 'none';
                    if (showUnreadBtn) showUnreadBtn.style.display = 'inline-block';
                }
                
                if (notifications && notifications.length > 0) {
                    container.innerHTML = '';
                    notifications.forEach(notification => {
                        const notificationElement = createNotificationElement(notification);
                        container.appendChild(notificationElement);
                    });
                } else {
                    if (showOnlyUnread && allNotifications && allNotifications.length > 0) {
                        // If filtering unread but there are read notifications, show message
                        container.innerHTML = '<div class="no-data"><i class="fas fa-check-circle"></i><p>No new notifications. All notifications have been read.</p><button class="btn btn-sm btn-outline-primary mt-2" onclick="loadNotificationsRealtime(false)">Show All Notifications</button></div>';
                    } else {
                        container.innerHTML = '<div class="no-data"><i class="fas fa-bell-slash"></i><p>No notifications yet</p></div>';
                    }
                }
            } catch (error) {
                console.error('Failed to load notifications with real-time system:', error);
                // Fallback to regular notification loading
                loadNotifications(showOnlyUnread);
            }
        }

        // Create notification element
        function createNotificationElement(notification) {
            const element = document.createElement('div');
            element.className = `notification-item ${notification.is_read ? 'read' : 'unread'}`;
            
            const priorityClass = notification.priority === 'high' ? 'priority-high' : 
                                notification.priority === 'low' ? 'priority-low' : '';
            
            element.innerHTML = `
                <div class="notification-header">
                    <h5 class="notification-title">${notification.title}</h5>
                    <span class="notification-time">${formatNotificationTime(notification.created_at)}</span>
                    ${notification.priority === 'high' ? '<span class="priority-indicator high">!</span>' : ''}
                </div>
                <p class="notification-message">${notification.message}</p>
                <div class="notification-actions">
                    ${!notification.is_read ? '<button class="btn btn-sm btn-outline-primary" onclick="markNotificationAsRead(' + notification.id + ')">Mark as Read</button>' : ''}
                </div>
            `;
            
            return element;
        }

        // Format notification time
        function formatNotificationTime(timestamp) {
            const date = new Date(timestamp);
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);
            const diffHours = Math.floor(diffMs / 3600000);
            const diffDays = Math.floor(diffMs / 86400000);

            if (diffMins < 1) return 'Just now';
            if (diffMins < 60) return `${diffMins}m ago`;
            if (diffHours < 24) return `${diffHours}h ago`;
            if (diffDays < 7) return `${diffDays}d ago`;
            
            return date.toLocaleDateString();
        }

        // Mark notification as read
        async function markNotificationAsRead(notificationId) {
            try {
                const success = await RealtimeNotifications.markAsRead(notificationId);
                if (success) {
                    // Update UI
                    const notificationElement = document.querySelector(`[onclick="markNotificationAsRead(${notificationId})"]`)?.closest('.notification-item');
                    if (notificationElement) {
                        notificationElement.classList.remove('unread');
                        notificationElement.classList.add('read');
                        notificationElement.querySelector('.notification-actions').innerHTML = '';
                    }
                    
                    // Update badge count
                    updateNotificationBadge();
                    
                    // Reload notifications to refresh the list (show only unread)
                    loadNotificationsRealtime(true);
                }
            } catch (error) {
                console.error('Failed to mark notification as read:', error);
            }
        }

        // Show notification banner
        function showNotificationBanner(notification) {
            const banner = document.getElementById('notificationBanner');
            const title = document.getElementById('bannerTitle');
            const message = document.getElementById('bannerMessage');
            
            if (banner && title && message) {
                title.textContent = notification.title;
                message.textContent = notification.message;
                
                // Set priority-based styling
                banner.className = 'notification-banner';
                if (notification.priority) {
                    banner.classList.add(notification.priority + '-priority');
                }
                
                banner.style.display = 'block';
                
                // Auto-hide after 8 seconds (except high priority)
                if (notification.priority !== 'high') {
                    setTimeout(() => {
                        closeNotificationBanner();
                    }, 8000);
                }
            }
        }

        // Close notification banner
        function closeNotificationBanner() {
            const banner = document.getElementById('notificationBanner');
            if (banner) {
                banner.style.display = 'none';
            }
        }

        // Test notification function (for debugging)
        function testNotification() {
            console.log('Testing notification display...');
            const testNotification = {
                id: 999,
                title: 'Test Notification',
                message: 'This is a test notification to verify the display is working.',
                priority: 'high',
                created_at: new Date().toISOString(),
                is_read: false
            };
            
            // Show banner
            showNotificationBanner(testNotification);
            
            // Show toast
            showInAppNotification(testNotification);
            
            // Update badge
            updateNotificationBadge(1);
            
            console.log('Test notification triggered');
        }

        // Search toggle functions
        function toggleSearch() {
            const searchBar = document.getElementById('searchBar');
            if (window.innerWidth <= 768) {
                searchBar.classList.toggle('active');
                if (searchBar.classList.contains('active')) {
                    document.getElementById('searchInput').focus();
                }
            }
        }

        // Navigation functions
        function showDashboard() {
            hideAllSections();
            document.getElementById('dashboardSection').style.display = 'block';
            currentSection = 'dashboard';
            updateNavigation();
            loadDashboardData();
        }

        function showInternships() {
            hideAllSections();
            document.getElementById('internshipsSection').style.display = 'block';
            currentSection = 'internships';
            updateNavigation();
            loadAllInternships();
        }

        function showApplications() {
            hideAllSections();
            document.getElementById('applicationsSection').style.display = 'block';
            currentSection = 'applications';
            updateNavigation();
            loadApplications();
        }

        function showProfile() {
            hideAllSections();
            document.getElementById('profileSection').style.display = 'block';
            currentSection = 'profile';
            updateNavigation();
            loadProfileData();
        }

        // function showReviews() {
        //     hideAllSections();
        //     document.getElementById('reviewsSection').style.display = 'block';
        //     currentSection = 'reviews';
        //     updateNavigation();
        //     loadCompletedInternships();
        //     loadMyReviews();
        // }

        function showCompletedInternships() {
            hideAllSections();
            document.getElementById('completedInternshipsSection').style.display = 'block';
            currentSection = 'completedInternships';
            updateNavigation();
            loadStudentCompletedInternships();
        }

        function showProblemReports() {
            hideAllSections();
            document.getElementById('problemReportsSection').style.display = 'block';
            currentSection = 'problemReports';
            updateNavigation();
            loadProblemReports();
        }

        function showResumeBuilder() {
            hideAllSections();
            document.getElementById('resumeBuilderSection').style.display = 'block';
            currentSection = 'resumeBuilder';
            updateNavigation();
            if (!resumeData) {
                loadResumeData();
            } else {
                renderResumePreview();
            }
        }

        function showNotifications() {
            hideAllSections();
            document.getElementById('notificationsSection').style.display = 'block';
            currentSection = 'notifications';
            updateNavigation();
            // Only show unread/new notifications by default
            loadNotificationsRealtime(true);
        }

        function showSettings() {
            showNotification('Settings feature coming soon!', 'info', 3000);
        }

        function showRegistrationForm() {
            hideAllSections();
            document.getElementById('registrationFormSection').style.display = 'block';
            currentSection = 'registrationForm';
            updateNavigation();
            loadRegistrationFormData();
        }

        function showCertificateUpload() {
            hideAllSections();
            document.getElementById('certificateUploadSection').style.display = 'block';
            currentSection = 'certificateUpload';
            updateNavigation();
            loadCertificateInternships();
        }

        function showCorporateRegistrationForm() {
            hideAllSections();
            const el = document.getElementById('registrationFormCorporateSection');
            if (el) el.style.display = 'block';
            currentSection = 'corporateRegistration';
            updateNavigation();
            loadCorporateRegistrationFormData();
        }

        function showCorporateCertificateUpload() {
            hideAllSections();
            const el = document.getElementById('certificateUploadCorporateSection');
            if (el) el.style.display = 'block';
            currentSection = 'corporateCertificateUpload';
            updateNavigation();
            loadCorporateCertificateInternships();
        }

        function showCorporateCompletedInternships() {
            hideAllSections();
            const el = document.getElementById('completedCorporateInternshipsSection');
            if (el) el.style.display = 'block';
            currentSection = 'corporateCompletedInternships';
            updateNavigation();
            loadStudentCompletedCorporateInternships();
        }

        function showReferenceLetters() {
            hideAllSections();
            document.getElementById('referenceLettersSection').style.display = 'block';
            currentSection = 'referenceLetters';
            updateNavigation();
            loadReferenceLetters();
        }

        function hideAllSections() {
            document.getElementById('dashboardSection').style.display = 'none';
            document.getElementById('internshipsSection').style.display = 'none';
            document.getElementById('applicationsSection').style.display = 'none';
            document.getElementById('profileSection').style.display = 'none';
            document.getElementById('registrationFormSection').style.display = 'none';
            const corpReg = document.getElementById('registrationFormCorporateSection'); if (corpReg) corpReg.style.display = 'none';
            document.getElementById('certificateUploadSection').style.display = 'none';
            const certCorp = document.getElementById('certificateUploadCorporateSection'); if (certCorp) certCorp.style.display = 'none';
            document.getElementById('problemReportsSection').style.display = 'none';
            document.getElementById('notificationsSection').style.display = 'none';
            document.getElementById('reviewsSection').style.display = 'none';
            document.getElementById('completedInternshipsSection').style.display = 'none';
            const completedCorp = document.getElementById('completedCorporateInternshipsSection'); if (completedCorp) completedCorp.style.display = 'none';
            const resumeSection = document.getElementById('resumeBuilderSection'); if (resumeSection) resumeSection.style.display = 'none';
            document.getElementById('referenceLettersSection').style.display = 'none';
            
            // Close sidebar on mobile when navigating
            if (window.innerWidth <= 768) {
                closeSidebar();
            }
        }

        function updateNavigation() {
            // Remove active class from all nav links
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            
            // Find and activate the current section's link
            let activeLink = null;
            
            // Map current section names to their onclick function names
            const sectionMap = {
                'dashboard': 'showDashboard',
                'profile': 'showProfile',
                'registrationForm': 'showRegistrationForm',
                'certificateUpload': 'showCertificateUpload',
                'completedInternships': 'showCompletedInternships',
                'corporateRegistration': 'showCorporateRegistrationForm',
                'corporateCertificateUpload': 'showCorporateCertificateUpload',
                'corporateCompletedInternships': 'showCorporateCompletedInternships',
                'problemReports': 'showProblemReports',
                'notifications': 'showNotifications',
                'resumeBuilder': 'showResumeBuilder',
                'referenceLetters': 'showReferenceLetters'
            };
            
            const functionName = sectionMap[currentSection];
            if (functionName) {
                activeLink = document.querySelector(`[onclick="${functionName}()"]`);
                if (activeLink) {
                    activeLink.classList.add('active');
                }
            }
            
            // Auto-expand parent section if it's a sub-item
            expandNavSectionFor(currentSection);
            
            // Close sidebar on mobile after navigation
            if (window.innerWidth <= 768) {
                setTimeout(() => closeSidebar(), 300);
            }
        }

        // Load status updates (registration + problem reports)
        async function loadStatusUpdates() {
            try {
                const token = localStorage.getItem('token');
                
                if (!token) {
                    console.warn('No token available for status updates');
                    return;
                }
                
                // Load registration status
                const regUrl = token
                    ? `backend/registration.php?token=${encodeURIComponent(token)}`
                    : 'backend/registration.php';
                const regResponse = await fetch(regUrl, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                if (regResponse.ok) {
                    const regData = await regResponse.json();
                    if (regData.success && regData.data) {
                        updateRegistrationStatus(regData.data);
                    }
                }
                
                // Load corporate registration status
                const corpRegUrl = token
                    ? `backend/registration_corporate.php?token=${encodeURIComponent(token)}`
                    : 'backend/registration_corporate.php';
                const corpRegResponse = await fetch(corpRegUrl, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                if (corpRegResponse.ok) {
                    const corpRegData = await corpRegResponse.json();
                    if (corpRegData.success && corpRegData.data) {
                        updateCorporateRegistrationStatus(corpRegData.data);
                    } else {
                        // No corporate registration
                        updateCorporateRegistrationStatus(null);
                    }
                }
                
                // Load problem reports status
                const prUrl = token
                    ? `backend/problem_reports.php?token=${encodeURIComponent(token)}`
                    : 'backend/problem_reports.php';
                const prResponse = await fetch(prUrl, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                if (prResponse.ok) {
                    const prData = await prResponse.json();
                    if (prData.success && prData.data) {
                        updateProblemReportsStatus(prData.data);
                    }
                }
                
            } catch (error) {
                console.error('Error loading status updates:', error);
            }
        }

        // Update registration status display
        function updateRegistrationStatus(data) {
            const status = data.status || 'not_submitted';
            const statusElement = document.getElementById('registrationStatus');
            const profileStatusElement = document.getElementById('profileRegistrationStatus');
            
            if (statusElement) {
                statusElement.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                statusElement.className = `status-badge status-${status}`;
            }
            
            if (profileStatusElement) {
                profileStatusElement.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                profileStatusElement.className = `status-badge status-${status}`;
            }
        }

        // Update problem reports status display
        function updateProblemReportsStatus(data) {
            const count = data.total || 0;
            const prElement = document.getElementById('problemReportsCount');
            const profilePrElement = document.getElementById('profileProblemReports');
            
            if (prElement) prElement.textContent = count;
            if (profilePrElement) profilePrElement.textContent = count;
        }
        
        // Update corporate registration status display
        function updateCorporateRegistrationStatus(data) {
            const corpStatusElement = document.getElementById('corporateRegistrationStatus');
            
            if (!corpStatusElement) return;
            
            if (data && data.registration) {
                const status = data.registration.status || 'pending';
                const statusText = status.charAt(0).toUpperCase() + status.slice(1);
                corpStatusElement.textContent = statusText;
                corpStatusElement.className = `stat-number status-${status}`;
            } else {
                corpStatusElement.textContent = 'Not Submitted';
                corpStatusElement.className = 'stat-number status-not-submitted';
            }
        }

        // Load dashboard data
        // UI Notification System
        function showNotification(message, type = 'info', duration = 5000) {
            const container = document.getElementById('notification-container');
            const notification = document.createElement('div');
            
            // Set notification styles based on type
            let bgColor, icon, textColor;
            switch(type) {
                case 'success':
                    bgColor = '#10b981';
                    icon = '✓';
                    textColor = 'white';
                    break;
                case 'error':
                    bgColor = '#ef4444';
                    icon = '✗';
                    textColor = 'white';
                    break;
                case 'warning':
                    bgColor = '#f59e0b';
                    icon = '⚠';
                    textColor = 'white';
                    break;
                default:
                    bgColor = '#3b82f6';
                    icon = 'ℹ';
                    textColor = 'white';
            }
            
            notification.style.cssText = `
                background: ${bgColor};
                color: ${textColor};
                padding: 15px 20px;
                border-radius: 8px;
                margin-bottom: 10px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.3);
                display: flex;
                align-items: center;
                gap: 10px;
                font-size: 14px;
                font-weight: 500;
                animation: slideIn 0.3s ease-out;
                cursor: pointer;
            `;
            
            notification.innerHTML = `
                <span style="font-size: 16px;">${icon}</span>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()" style="background: none; border: none; color: ${textColor}; font-size: 18px; margin-left: auto; cursor: pointer;">×</button>
            `;
            
            // Add CSS animation if not already added
            if (!document.getElementById('notification-styles')) {
                const style = document.createElement('style');
                style.id = 'notification-styles';
                style.textContent = `
                    @keyframes slideIn {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                `;
                document.head.appendChild(style);
            }
            
            container.appendChild(notification);
            
            // Auto-hide after duration
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.animation = 'slideIn 0.3s ease-out reverse';
                    setTimeout(() => notification.remove(), 300);
                }
            }, duration);
        }

        // Error display function (now uses notification system)
        function showError(message) {
            showNotification(message, 'error', 7000);
        }

        async function loadDashboardData() {
            try {
                const token = localStorage.getItem('token');
                console.log('Loading student dashboard data...');
                console.log('Token available:', !!token);
                
                // Load dashboard stats
                const dashboardUrl = token 
                    ? `backend/dashboard.php?token=${encodeURIComponent(token)}`
                    : 'backend/dashboard.php';
                const statsResponse = await fetch(dashboardUrl, {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                console.log('Response status:', statsResponse.status);
                if (statsResponse.ok) {
                    const statsData = await statsResponse.json();
                    console.log('Student API Response:', statsData);
                    if (statsData.success) {
                        updateDashboardStats(statsData.data);
                        // Update user data if available
                        if (statsData.data.user) {
                            currentUser = { ...currentUser, ...statsData.data.user };
                            updateUserInterface();
                        }
                        // Show success notification
                        showNotification('Dashboard data loaded successfully', 'success', 3000);
                    } else {
                        console.error('Student API returned error:', statsData.message);
                        showError('Failed to load dashboard data: ' + statsData.message);
                    }
                }

                // Load recent internships
                const internshipsResponse = await fetch('backend/internships.php?limit=6');
                if (internshipsResponse.ok) {
                    const internshipsData = await internshipsResponse.json();
                    if (internshipsData.success) {
                        updateRecentInternships(internshipsData.data.internships || []);
                    }
                }

                // Load recent applications
                const appsUrl = token 
                    ? `backend/applications.php?limit=5&token=${encodeURIComponent(token)}`
                    : 'backend/applications.php?limit=5';
                const applicationsResponse = await fetch(appsUrl, {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                if (applicationsResponse.ok) {
                    const applicationsData = await applicationsResponse.json();
                    if (applicationsData.success) {
                        updateRecentApplications(applicationsData.data.applications || []);
                    }
                }

                // Load status updates (registration + problem reports)
                loadStatusUpdates();
                
            } catch (error) {
                console.error('Error loading dashboard data:', error);
                showError('Error loading dashboard data: ' + error.message);
            }
        }

        // Update dashboard statistics
        function updateDashboardStats(data) {
            console.log('Updating student dashboard stats with data:', data);
            const stats = data.stats || {};
            console.log('Student stats object:', stats);
            
            const registrationStatus = stats.registrationStatus || 'Pending';
            const problemReportsCount = Number(stats.problemReportsCount || 0);

            const regEl = document.getElementById('registrationStatus');
            const prEl = document.getElementById('problemReportsCount');
            const profRegEl = document.getElementById('profileRegistrationStatus');
            const profPrEl = document.getElementById('profileProblemReports');

            if (regEl) regEl.textContent = registrationStatus;
            if (prEl) prEl.textContent = problemReportsCount;
            if (profRegEl) profRegEl.textContent = registrationStatus;
            if (profPrEl) profPrEl.textContent = problemReportsCount;
            
            console.log('Student dashboard stats updated successfully');
        }

        // Update recent internships
        function updateRecentInternships(internships) {
            const container = document.getElementById('recentInternships');
            if (!container) {
                console.warn('recentInternships container not found - skipping render');
                return;
            }
            
            if (internships.length === 0) {
                container.innerHTML = `
                    <div class="no-data">
                        <i class="fas fa-briefcase"></i>
                        <h4>No internships available</h4>
                        <p>Check back soon for new opportunities!</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = internships.map(internship => `
                <div class="internship-card" onclick="viewInternshipDetails(${internship.id})">
                    <div class="internship-header">
                        <div class="company-logo">${internship.company_name?.charAt(0) || 'C'}</div>
                        <div class="internship-info">
                            <h4>${internship.title || 'N/A'}</h4>
                            <p>${internship.company_name || 'N/A'}</p>
                        </div>
                    </div>
                    <div class="internship-meta">
                        <span class="meta-tag">${internship.type || 'N/A'}</span>
                        <span class="meta-tag">${internship.location || 'N/A'}</span>
                        <span class="meta-tag">${internship.stipend || 'N/A'}</span>
                    </div>
                    <div class="internship-details">
                        <p><strong>Duration:</strong> ${internship.duration || 'N/A'}</p>
                        <p><strong>Start Date:</strong> ${internship.start_date ? new Date(internship.start_date).toLocaleDateString() : 'N/A'}</p>
                    </div>
                    <button class="apply-btn">View Details</button>
                </div>
            `).join('');
        }

        // Update recent applications
        function updateRecentApplications(applications) {
            const container = document.getElementById('recentApplications');
            
            if (applications.length === 0) {
                container.innerHTML = `
                    <div class="no-data">
                        <i class="fas fa-file-alt"></i>
                        <p>No applications yet</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = applications.map(app => `
                <li class="application-item">
                    <div class="application-status status-${app.status || 'pending'}"></div>
                    <div class="application-info">
                        <h5>${app.internship_title || 'N/A'}</h5>
                        <p>${app.company_name || 'N/A'} • ${app.applied_at ? new Date(app.applied_at).toLocaleDateString() : 'N/A'}</p>
                        <small style="color: #666;">Status: ${app.status || 'pending'}</small>
                    </div>
                </li>
            `).join('');
        }

        // Load all internships
        async function loadAllInternships() {
            try {
                const response = await fetch('backend/internships.php');
                
                if (!response.ok) {
                    throw new Error('Failed to load internships');
                }
                
                const data = await response.json();
                const internships = data.data?.internships || [];
                
                const container = document.getElementById('allInternships');
                
                if (internships.length === 0) {
                    container.innerHTML = `
                        <div class="no-data">
                            <i class="fas fa-briefcase"></i>
                            <h4>No internships available</h4>
                            <p>Check back soon for new opportunities!</p>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = internships.map(internship => `
                    <div class="internship-card" onclick="viewInternshipDetails(${internship.id})">
                        <div class="internship-header">
                            <div class="company-logo">${internship.company_name?.charAt(0) || 'C'}</div>
                            <div class="internship-info">
                                <h4>${internship.title || 'N/A'}</h4>
                                <p>${internship.company_name || 'N/A'}</p>
                            </div>
                        </div>
                        <div class="internship-meta">
                            <span class="meta-tag">${internship.type || 'N/A'}</span>
                            <span class="meta-tag">${internship.location || 'N/A'}</span>
                            <span class="meta-tag">${internship.stipend || 'N/A'}</span>
                        </div>
                        <div class="internship-details">
                            <p><strong>Duration:</strong> ${internship.duration || 'N/A'}</p>
                            <p><strong>Start Date:</strong> ${internship.start_date ? new Date(internship.start_date).toLocaleDateString() : 'N/A'}</p>
                            <p><strong>Description:</strong> ${internship.description ? internship.description.substring(0, 100) + '...' : 'No description available'}</p>
                        </div>
                        <button class="apply-btn">View Details</button>
                    </div>
                `).join('');
                
            } catch (error) {
                console.error('Error loading internships:', error);
                document.getElementById('allInternships').innerHTML = `
                    <div class="no-data">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h4>Failed to load internships</h4>
                        <p>Please try again later.</p>
                        <button onclick="loadAllInternships()" class="btn btn-primary mt-2">Try Again</button>
                    </div>
                `;
            }
        }

        // Load applications
        async function loadApplications() {
            try {
                const token = localStorage.getItem('token');
                
                if (!token) {
                    throw new Error('No authentication token found');
                }
                
                const response = await fetch('backend/applications.php', {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                console.log('Applications response status:', response.status);

                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({}));
                    throw new Error(errorData.message || `HTTP ${response.status}: Failed to load applications`);
                }

                const data = await response.json();
                console.log('Applications data:', data);
                
                const applications = data.data?.applications || [];
                
                const container = document.getElementById('applicationsList');
                
                if (applications.length === 0) {
                    container.innerHTML = `
                        <div class="no-data">
                            <i class="fas fa-file-alt"></i>
                            <h4>No applications yet</h4>
                            <p>Start applying for internships to see your applications here.</p>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = applications.map(app => `
                    <div class="internship-card">
                        <div class="internship-header">
                            <div class="company-logo">${app.company_name?.charAt(0) || 'C'}</div>
                            <div class="internship-info">
                                <h4>${app.internship_title || 'N/A'}</h4>
                                <p>${app.company_name || 'N/A'}</p>
                            </div>
                        </div>
                        <div class="internship-meta">
                            <span class="meta-tag">${app.location || 'N/A'}</span>
                            <span class="meta-tag">${app.type || 'N/A'}</span>
                            <span class="meta-tag status-${app.status || 'pending'}">${app.status || 'pending'}</span>
                        </div>
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;">
                            <small style="color: #666;">Applied on: ${app.applied_at ? new Date(app.applied_at).toLocaleDateString() : 'N/A'}</small>
                        </div>
                    </div>
                `).join('');
                
            } catch (error) {
                console.error('Error loading applications:', error);
                document.getElementById('applicationsList').innerHTML = `
                    <div class="no-data">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h4>Failed to load applications</h4>
                        <p>${error.message}</p>
                        <button onclick="loadApplications()" class="btn btn-primary mt-2">Try Again</button>
                    </div>
                `;
            }
        }

        // Load profile data
        async function loadProfileData() {
            try {
                const token = localStorage.getItem('token');
                const profileUrl = token 
                    ? `backend/profile.php?token=${encodeURIComponent(token)}`
                    : 'backend/profile.php';
                const response = await fetch(profileUrl, {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to load profile');
                }

                const data = await response.json();
                const profile = data.data;
                
                // Update profile display elements
                const displayName = profile.name || 'Not Set';
                const displayEmail = profile.email || 'Not Set';
                const displayGender = profile.gender || 'Not Set';
                const displayContact = profile.contact_number || 'Not Set';
                const displayCmsId = profile.cms_id || 'Not Set';
                const displayDepartment = profile.department || 'Not Set';
                const displayDegreeProgram = profile.degree_program || 'Not Set';
                const displaySemester = profile.semester || 'Not Set';
                const displayCreatedAt = profile.created_at ? new Date(profile.created_at).toLocaleDateString() : 'Not Set';
                
                // Update all profile display elements
                const elements = {
                    'profileDisplayName': displayName,
                    'profileDisplayEmail': displayEmail,
                    'profileDisplayCmsId': displayCmsId,
                    'profileDisplayName2': displayName,
                    'profileDisplayEmail2': displayEmail,
                    'profileDisplayGender': displayGender,
                    'profileDisplayContact': displayContact,
                    'profileDisplayCmsId2': displayCmsId,
                    'profileDisplayDepartment': displayDepartment,
                    'profileDisplayDegreeProgram': displayDegreeProgram,
                    'profileDisplaySemester': displaySemester,
                    'profileDisplayCreatedAt': displayCreatedAt
                };
                
                // Update all elements
                Object.keys(elements).forEach(id => {
                    const element = document.getElementById(id);
                    if (element) {
                        element.textContent = elements[id];
                    }
                });
                
                // Update profile avatar with first letter of name
                const profileAvatarDisplay = document.getElementById('profileAvatarDisplay');
                if (profileAvatarDisplay && profile.name) {
                    profileAvatarDisplay.textContent = profile.name.charAt(0).toUpperCase();
                }
                
                // Update top corner profile avatar
                const profileAvatar = document.getElementById('profileAvatar');
                if (profileAvatar && profile.name) {
                    profileAvatar.textContent = profile.name.charAt(0).toUpperCase();
                }
                
                // Update user interface with latest profile data
                currentUser = { ...currentUser, ...profile };
                updateUserInterface();
                
            } catch (error) {
                console.error('Error loading profile:', error);
                showNotification('Failed to load profile data', 'error', 5000);
            }
        }

        // Update profile function removed - profile is now read-only

        // Filter internships
        function filterInternships(searchTerm) {
            const cards = document.querySelectorAll('.internship-card');
            cards.forEach(card => {
                const title = card.querySelector('h4').textContent.toLowerCase();
                const company = card.querySelector('p').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || company.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // View internship details
        function viewInternshipDetails(internshipId) {
            window.location.href = `../internship-details.php?id=${internshipId}`;
        }

        // Load student completed internships
        async function loadStudentCompletedInternships() {
            try {
                const token = localStorage.getItem('token');
                
                if (!token) {
                    throw new Error('No authentication token found');
                }
                
                const completedUrl = `backend/completed_internships.php?token=${encodeURIComponent(token)}`;
                const response = await fetch(completedUrl, {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                const container = document.getElementById('completedInternshipsList');
                const statsContainer = document.getElementById('completionStats');
                
                if (response.ok) {
                    const data = await response.json();
                    if (data.success) {
                        const completedInternships = data.data.completed_internships || [];
                        
                        // Check certificate eligibility
                        let eligibleData = null;
                        try {
                            const eligRes = await fetch('backend/certificates.php?action=eligible', {
                                headers: { 'Authorization': `Bearer ${token}` }
                            });
                            const eligJson = await eligRes.json();
                            if (eligJson.success && eligJson.data.eligible) {
                                eligibleData = eligJson.data.registration;
                            }
                        } catch (e) { /* ignore */ }
                        
                        if (completedInternships.length === 0) {
                            container.innerHTML = `
                                <div class="no-data">
                                    <i class="fas fa-graduation-cap"></i>
                                    <h4>No completed internships yet</h4>
                                    <p>Complete internships to see them listed here.</p>
                                </div>
                            `;
                        } else {
                            container.innerHTML = completedInternships.map(completed => `
                                <div class="internship-card">
                                    <div class="internship-header">
                                        <div class="company-logo">${completed.company_name?.charAt(0) || 'C'}</div>
                                        <div class="internship-info">
                                            <h4>${completed.internship_title || 'N/A'}</h4>
                                            <p>${completed.company_name || 'N/A'}</p>
                                        </div>
                                    </div>
                                    <div class="internship-meta">
                                        <span class="meta-tag">${completed.status || 'completed'}</span>
                                        <span class="meta-tag">${completed.start_date ? new Date(completed.start_date).toLocaleDateString() : 'N/A'} - ${completed.end_date ? new Date(completed.end_date).toLocaleDateString() : 'N/A'}</span>
                                        ${completed.number_of_internship ? `<span class="meta-tag">Internship #${completed.number_of_internship}</span>` : ''}
                                        ${completed.final_grade ? `<span class="meta-tag">Grade: ${completed.final_grade}</span>` : ''}
                                    </div>
                                    <div class="internship-details">
                                        ${completed.supervisor_name ? `<p><strong>Supervisor:</strong> ${completed.supervisor_name}</p>` : ''}
                                        <p><strong>Completed:</strong> ${completed.completion_date ? new Date(completed.completion_date).toLocaleDateString() : 'N/A'}</p>
                                    </div>
                                </div>
                            `).join('');
                        }
                        
                        // Update completion stats
                        statsContainer.innerHTML = `
                            <div class="profile-stat">
                                <div class="profile-stat-number">${completedInternships.length}</div>
                                <div class="profile-stat-label">Completed</div>
                            </div>
                            <div class="profile-stat">
                                <div class="profile-stat-number">${completedInternships.filter(ci => ci.final_grade).length}</div>
                                <div class="profile-stat-label">With Grades</div>
                            </div>
                        `;
                    } else {
                        throw new Error(data.message || 'Failed to load completed internships');
                    }
                } else {
                    throw new Error('Failed to load completed internships');
                }
            } catch (error) {
                console.error('Error loading completed internships:', error);
            }
        }

        // Load completed internships for review
        async function loadCompletedInternships() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch('/api/student/completed-internships', {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to load completed internships');
                }

                const data = await response.json();
                const internships = data.data.internships || [];
                
                const container = document.getElementById('completedInternships');
                
                if (internships.length === 0) {
                    container.innerHTML = `
                        <div class="no-data">
                            <i class="fas fa-briefcase"></i>
                            <h4>No completed internships</h4>
                            <p>You haven't completed any internships yet.</p>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = internships.map(internship => `
                    <div class="internship-card">
                        <div class="internship-header">
                            <div class="company-logo">${internship.company_name.charAt(0)}</div>
                            <div class="internship-info">
                                <h4>${internship.title}</h4>
                                <p>${internship.company_name}</p>
                            </div>
                        </div>
                        <div class="internship-meta">
                            <span class="meta-tag">Completed</span>
                            <span class="meta-tag">${new Date(internship.updated_at).toLocaleDateString()}</span>
                        </div>
                        <button class="apply-btn" onclick="openReviewModal(${internship.internship_id}, '${internship.title}', '${internship.company_name}')">
                            Write Review
                        </button>
                    </div>
                `).join('');
                
            } catch (error) {
                console.error('Error loading completed internships:', error);
                document.getElementById('completedInternships').innerHTML = `
                    <div class="no-data">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h4>Failed to load completed internships</h4>
                        <p>Please try again later.</p>
                    </div>
                `;
            }
        }

        // Load my reviews
        // async function loadMyReviews() {
        //     try {
        //         const token = localStorage.getItem('token');
        //         const response = await fetch('backend/reviews.php', {
        //             headers: {
        //                 'Authorization': `Bearer ${token}`
        //             }
        //         });

        //         if (!response.ok) {
        //             throw new Error('Failed to load reviews');
        //         }

        //         const data = await response.json();
        //         const reviews = data.data.reviews || [];
                
        //         const container = document.getElementById('myReviews');
                
        //         if (reviews.length === 0) {
        //             container.innerHTML = `
        //                 <div class="no-data">
        //                     <i class="fas fa-star"></i>
        //                     <p>No reviews yet</p>
        //                 </div>
        //             `;
        //             return;
        //         }

        //         container.innerHTML = reviews.map(review => `
        //             <div class="application-item">
        //                 <div class="application-status status-${review.is_approved ? 'accepted' : 'pending'}"></div>
        //                 <div class="application-info">
        //                     <h5>${review.internship_title}</h5>
        //                     <p>${review.company_name} • ${review.student_role}</p>
        //                     <div style="margin-top: 5px;">
        //                         ${generateStars(review.rating)}
        //                     </div>
        //                 </div>
        //             </div>
        //         `).join('');
                
        //     } catch (error) {
        //         console.error('Error loading reviews:', error);
        //         document.getElementById('myReviews').innerHTML = `
        //             <div class="no-data">
        //                 <i class="fas fa-exclamation-triangle"></i>
        //                 <p>Failed to load reviews</p>
        //             </div>
        //         `;
        //     }
        // }

        // Generate star rating HTML
        function generateStars(rating) {
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= rating) {
                    stars += '<i class="fas fa-star" style="color: #ffc107; font-size: 12px;"></i>';
                } else {
                    stars += '<i class="far fa-star" style="color: #ddd; font-size: 12px;"></i>';
                }
            }
            return stars;
        }

        // Open review modal
        function openReviewModal(internshipId, internshipTitle, companyName) {
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
            `;
            
            modal.innerHTML = `
                <div style="background: white; padding: 30px; border-radius: 15px; max-width: 500px; width: 90%; max-height: 80vh; overflow-y: auto;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="margin: 0; color: #333;">Write a Review</h3>
                        <button onclick="this.closest('div[style*=\"position: fixed\"]').remove()" style="background: none; border: none; font-size: 20px; cursor: pointer; color: #666;">&times;</button>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <h4 style="margin: 0 0 10px 0; color: #333;">${internshipTitle}</h4>
                        <p style="margin: 0; color: #666;">${companyName}</p>
                    </div>
                    
                    <form id="reviewForm">
                        <input type="hidden" name="internship_id" value="${internshipId}">
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: bold;">Your Role</label>
                            <input type="text" name="student_role" placeholder="e.g., Web Developer Intern" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: bold;">Rating</label>
                            <div id="starRating" style="font-size: 24px;">
                                <i class="far fa-star" data-rating="1" style="cursor: pointer; color: #ddd; margin-right: 5px;"></i>
                                <i class="far fa-star" data-rating="2" style="cursor: pointer; color: #ddd; margin-right: 5px;"></i>
                                <i class="far fa-star" data-rating="3" style="cursor: pointer; color: #ddd; margin-right: 5px;"></i>
                                <i class="far fa-star" data-rating="4" style="cursor: pointer; color: #ddd; margin-right: 5px;"></i>
                                <i class="far fa-star" data-rating="5" style="cursor: pointer; color: #ddd; margin-right: 5px;"></i>
                            </div>
                            <input type="hidden" name="rating" id="selectedRating" value="5" required>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: bold;">Review</label>
                            <textarea name="review_text" placeholder="Share your experience with this internship..." required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; min-height: 120px; resize: vertical;"></textarea>
                        </div>
                        
                        <button type="submit" class="view-all-btn" style="width: 100%; padding: 15px; font-size: 16px;">
                            <i class="fas fa-paper-plane"></i> Submit Review
                        </button>
                    </form>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Star rating functionality
            const stars = modal.querySelectorAll('#starRating i');
            const ratingInput = modal.querySelector('#selectedRating');
            
            stars.forEach(star => {
                star.addEventListener('click', function() {
                    const rating = parseInt(this.dataset.rating);
                    ratingInput.value = rating;
                    
                    stars.forEach((s, index) => {
                        if (index < rating) {
                            s.className = 'fas fa-star';
                            s.style.color = '#ffc107';
                        } else {
                            s.className = 'far fa-star';
                            s.style.color = '#ddd';
                        }
                    });
                });
            });
            
            // Form submission
            modal.querySelector('#reviewForm').addEventListener('submit', function(e) {
                e.preventDefault();
                submitReview(this, modal);
            });
        }

        // Submit review
        // async function submitReview(form, modal) {
        //     try {
        //         const formData = new FormData(form);
        //         const reviewData = Object.fromEntries(formData.entries());
                
        //         const token = localStorage.getItem('token');
        //         const response = await fetch('backend/reviews.php', {
        //             method: 'POST',
        //             headers: {
        //                 'Content-Type': 'application/json',
        //                 'Authorization': `Bearer ${token}`
        //             },
        //             body: JSON.stringify(reviewData)
        //         });

        //         const data = await response.json();

        //         if (data.success) {
        //             alert('Review submitted successfully!');
        //             modal.remove();
        //             loadCompletedInternships();
        //             loadMyReviews();
        //         } else {
        //             alert(data.message || 'Failed to submit review');
        //         }
                
        //     } catch (error) {
        //         console.error('Error submitting review:', error);
        //         alert('Failed to submit review. Please try again.');
        //     }
        // }

        // Load registration status
        async function loadRegistrationStatus() {
            try {
                const token = localStorage.getItem('token');
                
                if (!token) {
                    throw new Error('No authentication token found');
                }
                
                const regUrl = token
                    ? `backend/registration.php?token=${encodeURIComponent(token)}`
                    : 'backend/registration.php';
                const response = await fetch(regUrl, {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                const container = document.getElementById('registrationStatus');
                
                if (response.ok) {
                    const data = await response.json();
                    if (data.success) {
                        const registration = data.data.registration;
                        const status = data.data.status;
                        
                        if (registration) {
                            container.innerHTML = `
                                <div class="registration-card">
                                    <div class="registration-status-badge status-${status}">
                                        ${status.replace('_', ' ')}
                                    </div>
                                    <div class="registration-details">
                                        <p><strong>Organization:</strong> ${registration.organization_name || 'N/A'}</p>
                                        <p><strong>Program:</strong> ${registration.program || 'N/A'}</p>
                                        <p><strong>Submitted:</strong> ${registration.created_at ? new Date(registration.created_at).toLocaleDateString() : 'N/A'}</p>
                                        ${registration.updated_at ? `<p><strong>Last Updated:</strong> ${new Date(registration.updated_at).toLocaleDateString()}</p>` : ''}
                                    </div>
                                </div>
                            `;
                        } else {
                            container.innerHTML = `
                                <div class="registration-card">
                                    <div class="registration-status-badge status-not-submitted">
                                        Not Submitted
                                    </div>
                                    <p style="margin-top: 10px; color: #666;">Complete your social internship registration form to get started.</p>
                                    <button onclick="showRegistrationForm()" class="btn btn-primary" style="margin-top: 10px; width: 100%;">
                                        Submit Registration
                                    </button>
                                </div>
                            `;
                        }
                    } else {
                        throw new Error(data.message || 'Failed to load registration status');
                    }
                } else {
                    throw new Error('Failed to load registration status');
                }
            } catch (error) {
                console.error('Error loading registration status:', error);
                document.getElementById('registrationStatus').innerHTML = `
                    <div class="registration-card">
                        <div class="registration-status-badge status-not-submitted">
                            Error
                        </div>
                        <p style="margin-top: 10px; color: #666;">Failed to load registration status.</p>
                        <button onclick="loadRegistrationStatus()" class="btn btn-primary" style="margin-top: 10px; width: 100%;">
                            Try Again
                        </button>
                    </div>
                `;
            }
        }

        // Check if student can submit registration
        async function checkRegistrationEligibility() {
            try {
                const token = localStorage.getItem('token');
                
                if (!token) {
                    return { canSubmit: false, reason: 'not_logged_in' };
                }
                
                const response = await fetch('backend/registration.php', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                if (!response.ok) {
                    return { canSubmit: false, reason: 'server_error' };
                }
                
                const data = await response.json();
                
                if (data.success && data.data.registration) {
                    const registration = data.data.registration;
                    
                    // Check if registration is approved and feedback sent
                    if (registration.status === 'approved' && registration.feedback_sent) {
                        return { 
                            canSubmit: false, 
                            reason: 'feedback_sent',
                            message: 'Your registration has been approved and feedback has been sent to your supervisor. If you need to change your internship, please submit a problem report.'
                        };
                    }
                    
                    // Can resubmit if not approved or feedback not sent
                    return { 
                        canSubmit: true, 
                        reason: 'can_resubmit',
                        existingRegistration: registration
                    };
                }
                
                // No existing registration, can submit new one
                return { canSubmit: true, reason: 'new_submission' };
                
            } catch (error) {
                console.error('Error checking registration eligibility:', error);
                return { canSubmit: false, reason: 'error' };
            }
        }

        // Load registration form data
        async function loadRegistrationFormData() {
            try {
                const token = localStorage.getItem('token');
                
                if (!token) {
                    throw new Error('No authentication token found');
                }
                
                // Always fetch the current student's profile from backend (authoritative) - MUST LOAD FIRST
                let profileUser = {};
                try {
                    const profileUrl = `backend/profile.php?token=${encodeURIComponent(token)}`;
                    const profRes = await fetch(profileUrl, { headers: { 'Authorization': `Bearer ${token}` } });
                    if (profRes.ok) {
                        const profJson = await profRes.json();
                        if (profJson.success && profJson.data) {
                            profileUser = profJson.data;
                            console.log('Profile data loaded:', profileUser);
                        }
                    }
                } catch (e) {
                    console.error('Error loading profile:', e);
                }
                
                // Fallback to localStorage if profile API not available
                const fallbackUser = JSON.parse(localStorage.getItem('userData') || '{}');
                const currentUser = Object.keys(profileUser).length > 0 ? profileUser : fallbackUser;
                
                // ALWAYS populate personal information from student table FIRST (before loading registration)
                const programValue = currentUser.degree_program || '';
                const semesterValue = currentUser.semester || '';
                
                document.getElementById('regEmail').value = currentUser.email || '';
                document.getElementById('regName').value = currentUser.name || '';
                document.getElementById('regCmsId').value = currentUser.cms_id || '';
                document.getElementById('regContactNumber').value = currentUser.contact_number || '';
                document.getElementById('regProgram').value = programValue;
                document.getElementById('regSemester').value = semesterValue;
                document.getElementById('regMajors').value = currentUser.major || '';
                
                // Ensure hidden fields submit values while selects are disabled
                const progHidden = document.getElementById('regProgramHidden');
                const semHidden = document.getElementById('regSemesterHidden');
                if (progHidden) progHidden.value = programValue;
                if (semHidden) semHidden.value = semesterValue;
                
                // Load existing registration data (for organization info and other fields)
                try {
                    const regUrl = `backend/registration.php?token=${encodeURIComponent(token)}`;
                    const response = await fetch(regUrl, {
                        headers: {
                            'Authorization': `Bearer ${token}`
                        }
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        
                        if (data.success && data.data.registration) {
                            const reg = data.data.registration;
                            
                            // Set number of internship
                            if (reg.number_of_internship) {
                                document.getElementById('regNumberOfInternship').value = reg.number_of_internship;
                            }
                            
                            // Set campus
                            if (reg.campus) {
                                document.getElementById('regCampus').value = reg.campus;
                            }
                            
                            // Set enrolled course radio
                            const enrolledCourse = reg.enrolled_course;
                            if (enrolledCourse) {
                                const radio = document.querySelector(`input[name="enrolled_course"][value="${enrolledCourse}"]`);
                                if (radio) radio.checked = true;
                            }
                            
                            // Set reference type radio
                            const referenceType = reg.reference_type;
                            if (referenceType) {
                                const radio = document.querySelector(`input[name="reference_type"][value="${referenceType}"]`);
                                if (radio) radio.checked = true;
                            }
                            
                            document.getElementById('regOrganizationName').value = reg.organization_name || '';
                            document.getElementById('regOrganizationCity').value = reg.organization_city || '';
                            document.getElementById('regContactPersonName').value = reg.contact_person_name || '';
                            document.getElementById('regContactPersonDesignation').value = reg.contact_person_designation || '';
                            document.getElementById('regContactPersonNumber').value = reg.contact_person_number || '';
                            document.getElementById('regContactPersonEmail').value = reg.contact_person_email || '';
                            document.getElementById('regOfficeAddress').value = reg.office_address || '';
                            document.getElementById('regOfficeTelephone').value = reg.office_telephone || '';
                            
                            // Prefill dates if present
                            if (reg.start_date) {
                                document.getElementById('regStartDate').value = new Date(reg.start_date).toISOString().split('T')[0];
                            }
                            if (reg.end_date) {
                                document.getElementById('regEndDate').value = new Date(reg.end_date).toISOString().split('T')[0];
                            }
                            
                            // Show status message
                            const existingStatus = document.querySelector('#registrationForm .alert-info');
                            if (existingStatus) existingStatus.remove();
                            
                            const statusMessage = document.createElement('div');
                            statusMessage.className = 'alert alert-info mt-3';
                            statusMessage.innerHTML = `
                                <strong>Registration Status:</strong> ${reg.status || 'pending'}
                                ${reg.updated_at ? `<br><small>Last updated: ${new Date(reg.updated_at).toLocaleString()}</small>` : ''}
                            `;
                            document.getElementById('registrationForm').appendChild(statusMessage);
                        } else {
                            // No existing registration - set default dates
                            const today = new Date();
                            const iso = today.toISOString().split('T')[0];
                            document.getElementById('regStartDate').value = iso;
                            document.getElementById('regEndDate').value = '';
                            
                            console.log('Social Internship Registration form auto-filled from student profile (no existing registration)');
                        }
                    }
                } catch (regError) {
                    console.error('Error loading registration data:', regError);
                    // Personal info already loaded above, just set default dates
                    const today = new Date();
                    const iso = today.toISOString().split('T')[0];
                    document.getElementById('regStartDate').value = iso;
                    document.getElementById('regEndDate').value = '';
                }
            } catch (error) {
                console.error('Error loading registration form data:', error);
                // Fallback to basic user data - personal info already loaded above
                const fallbackUser = JSON.parse(localStorage.getItem('userData') || '{}');
                if (!document.getElementById('regEmail').value) {
                    const programValue = fallbackUser.degree_program || '';
                    const semesterValue = fallbackUser.semester || '';
                    
                    document.getElementById('regEmail').value = fallbackUser.email || '';
                    document.getElementById('regName').value = fallbackUser.name || '';
                    document.getElementById('regCmsId').value = fallbackUser.cms_id || '';
                    document.getElementById('regContactNumber').value = fallbackUser.contact_number || '';
                    document.getElementById('regProgram').value = programValue;
                    document.getElementById('regSemester').value = semesterValue;
                    document.getElementById('regMajors').value = fallbackUser.major || '';
                    
                    const progHidden4 = document.getElementById('regProgramHidden');
                    const semHidden4 = document.getElementById('regSemesterHidden');
                    if (progHidden4) progHidden4.value = programValue;
                    if (semHidden4) semHidden4.value = semesterValue;
                }
            }
        }

        // Corporate: Load registration form data
        async function loadCorporateRegistrationFormData() {
            try {
                const token = localStorage.getItem('token');
                if (!token) { throw new Error('No authentication token found'); }

                // Fetch student profile
                let profileUser = {};
                try {
                    const profileUrl = `backend/profile.php?token=${encodeURIComponent(token)}`;
                    const profRes = await fetch(profileUrl, { headers: { 'Authorization': `Bearer ${token}` } });
                    if (profRes.ok) {
                        const profJson = await profRes.json();
                        if (profJson.success && profJson.data) { profileUser = profJson.data; }
                    }
                } catch (e) {}

                // Load existing corporate registration
                const corpRegUrl = `backend/registration_corporate.php?token=${encodeURIComponent(token)}`;
                const response = await fetch(corpRegUrl, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });

                if (response.ok) {
                    const data = await response.json();
                    const fallbackUser = JSON.parse(localStorage.getItem('userData') || '{}');
                    const currentUserData = Object.keys(profileUser).length ? profileUser : fallbackUser;

                    if (data.success && data.data.registration) {
                        const reg = data.data.registration;
                        // Prioritize student table data for CMS, contact, program, semester
                        document.getElementById('corpEmail').value = currentUserData.email || reg.email || '';
                        document.getElementById('corpName').value = reg.name || currentUserData.name || '';
                        document.getElementById('corpCmsId').value = currentUserData.cms_id || reg.cms_id || '';
                        document.getElementById('corpContactNumber').value = currentUserData.contact_number || reg.contact_number || '';
                        document.getElementById('corpProgram').value = currentUserData.degree_program || reg.program || '';
                        const progHidden = document.getElementById('corpProgramHidden'); if (progHidden) progHidden.value = currentUserData.degree_program || reg.program || '';
                        document.getElementById('corpSemester').value = currentUserData.semester || reg.semester || '';
                        const semHidden = document.getElementById('corpSemesterHidden'); if (semHidden) semHidden.value = currentUserData.semester || reg.semester || '';
                        document.getElementById('corpMajors').value = reg.majors || currentUserData.major || '';
                        if (reg.number_of_internship) { document.getElementById('corpNumberOfInternship').value = reg.number_of_internship; }
                        if (reg.campus) { document.getElementById('corpCampus').value = reg.campus; }
                        
                        // Show corporate registration status
                        if (reg.status) {
                            const statusMessage = document.createElement('div');
                            statusMessage.className = 'alert alert-info mt-3';
                            statusMessage.innerHTML = `
                                <strong>Corporate Registration Status:</strong> <span class="status-badge status-${reg.status}">${reg.status}</span>
                                ${reg.updated_at ? `<br><small>Last updated: ${new Date(reg.updated_at).toLocaleString()}</small>` : ''}
                            `;
                            const form = document.getElementById('registrationFormCorporate');
                            if (form && !form.querySelector('.alert-info')) {
                                form.appendChild(statusMessage);
                            }
                        }
                        if (reg.enrolled_course) {
                            const radio = document.querySelector(`#registrationFormCorporate input[name="enrolled_course"][value="${reg.enrolled_course}"]`);
                            if (radio) radio.checked = true;
                        }
                        if (reg.reference_type) {
                            const radio = document.querySelector(`#registrationFormCorporate input[name="reference_type"][value="${reg.reference_type}"]`);
                            if (radio) radio.checked = true;
                        }
                        document.getElementById('corpOrganizationName').value = reg.organization_name || '';
                        document.getElementById('corpContactPersonName').value = reg.contact_person_name || '';
                        document.getElementById('corpContactPersonDesignation').value = reg.contact_person_designation || '';
                        document.getElementById('corpContactPersonNumber').value = reg.contact_person_number || '';
                        document.getElementById('corpContactPersonEmail').value = reg.contact_person_email || '';
                        document.getElementById('corpOfficeAddress').value = reg.office_address || '';
                        document.getElementById('corpOfficeTelephone').value = reg.office_telephone || '';
                        if (reg.start_date) { document.getElementById('corpStartDate').value = new Date(reg.start_date).toISOString().split('T')[0]; }
                        if (reg.end_date) { document.getElementById('corpEndDate').value = new Date(reg.end_date).toISOString().split('T')[0]; }
                    } else {
                        document.getElementById('corpEmail').value = currentUserData.email || '';
                        document.getElementById('corpName').value = currentUserData.name || '';
                        document.getElementById('corpCmsId').value = currentUserData.cms_id || '';
                        document.getElementById('corpContactNumber').value = currentUserData.contact_number || '';
                        document.getElementById('corpProgram').value = currentUserData.degree_program || '';
                        const progHidden2 = document.getElementById('corpProgramHidden'); if (progHidden2) progHidden2.value = currentUserData.degree_program || '';
                        document.getElementById('corpSemester').value = currentUserData.semester || '';
                        const semHidden2 = document.getElementById('corpSemesterHidden'); if (semHidden2) semHidden2.value = currentUserData.semester || '';
                        // Leave majors empty for user selection
                        document.getElementById('corpMajors').value = '';
                        const today = new Date(); const iso = today.toISOString().split('T')[0];
                        document.getElementById('corpStartDate').value = iso; document.getElementById('corpEndDate').value = '';
                    }
                }
            } catch (error) {
                console.error('Error loading corporate registration data:', error);
            }
        }

        async function submitCorporateRegistrationForm(event = null) {
            if (event) { event.preventDefault(); event.stopPropagation(); }
            try {
                const formData = new FormData(document.getElementById('registrationFormCorporate'));
                const registrationData = Object.fromEntries(formData.entries());
                
                // Ensure program and semester use hidden field values (not disabled selects)
                const progHidden = document.getElementById('corpProgramHidden');
                const semHidden = document.getElementById('corpSemesterHidden');
                if (progHidden && progHidden.value) {
                    registrationData.program = progHidden.value;
                }
                if (semHidden && semHidden.value) {
                    registrationData.semester = semHidden.value;
                }
                
                const token = localStorage.getItem('token');
                if (!token) { showNotification('Please login first.', 'error', 5000); return; }

                // Pass token in both header and query string for servers that strip Authorization
                const corpRegUrl = `backend/registration_corporate.php?token=${encodeURIComponent(token)}`;
                const response = await fetch(corpRegUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
                    body: JSON.stringify(registrationData)
                });
                const data = await response.json();
                if (data.success) {
                    showNotification('Corporate Internship Registration form submitted successfully!', 'success', 5000);
                    showDashboard();
                } else {
                    showNotification('Error: ' + (data.message || 'Failed to submit corporate registration form'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error submitting corporate registration form:', error);
                showNotification('Failed to submit corporate registration form. Please try again.', 'error', 5000);
            }
            return false;
        }

        async function loadCorporateCertificateInternships() {
            try {
                const token = localStorage.getItem('token');
                const corpCertUrl = `backend/certificate_upload_corporate.php?action=list&token=${encodeURIComponent(token)}`;
                const response = await fetch(corpCertUrl, { headers: { 'Authorization': `Bearer ${token}` } });
                const result = await response.json();
                const container = document.getElementById('certificateCorporateContent');
                if (result.success) {
                    const internships = result.data.internships || [];
                    if (internships.length === 0) {
                        container.innerHTML = `<div class="no-data-message"><i class="fas fa-info-circle"></i><h3>No Completed Corporate Internships</h3><p>You don't have any completed corporate internships yet. Certificates can be uploaded after your internship end date.</p></div>`;
                        return;
                    }
                    container.innerHTML = internships.map(internship => {
                        const hasCertificate = internship.certificate_id !== null;
                        const isRejected = internship.certificate_status === 'rejected';
                        const statusClass = hasCertificate
                            ? (internship.certificate_status === 'approved'
                                ? 'status-approved'
                                : isRejected
                                    ? 'status-rejected'
                                    : 'status-pending')
                            : '';
                        const statusText = hasCertificate
                            ? (internship.certificate_status === 'approved'
                                ? 'Approved'
                                : isRejected
                                    ? 'Rejected'
                                    : 'Pending Review')
                            : 'Not Uploaded';
                        const canReupload = isRejected;
                        return `
                            <div class="internship-card">
                                <div class="card-header">
                                    <h4><i class="fas fa-building"></i> ${internship.company_name}</h4>
                                    <span class="status-badge ${statusClass}">${statusText}</span>
                                </div>
                                <div class="card-body">
                                    ${internship.number_of_internship ? `<div class="info-row"><span class="label">Internship Number:</span><span class="value">${internship.number_of_internship}</span></div>` : ''}
                                    <div class="info-row"><span class="label">Student:</span><span class="value">${internship.student_name}</span></div>
                                    <div class="info-row"><span class="label">CMS ID:</span><span class="value">${internship.cms_id || 'N/A'}</span></div>
                                    <div class="info-row"><span class="label">Duration:</span><span class="value">${formatDate(internship.start_date)} - ${formatDate(internship.end_date)}</span></div>
                                    ${hasCertificate ? `
                                        <div class="info-row"><span class="label">Uploaded:</span><span class="value">${formatDate(internship.upload_date)}</span></div>
                                        <div class="info-row"><span class="label">File:</span><span class="value">${internship.file_name}</span></div>
                                        ${canReupload ? `<div class="info-row"><span class="label">Rejection Reason:</span><span class="value" style="color:#dc2626;">${internship.admin_notes || 'No reason provided'}</span></div>` : ''}
                                    ` : `
                                        <div class="upload-section">
                                            <button class="upload-btn" onclick="showCorporateUploadForm(${internship.registration_id})"><i class="fas fa-upload"></i> Upload Certificate of Corporate Internship</button>
                                        </div>
                                    `}
                                    ${canReupload ? `
                                        <div class="upload-section">
                                            <button class="upload-btn secondary" onclick="showCorporateUploadForm(${internship.registration_id})"><i class="fas fa-sync"></i> Re-Upload Certificate</button>
                                        </div>
                                    ` : ''}
                                </div>
                                ${(!hasCertificate || canReupload) ? `
                                <div id="uploadFormCorp_${internship.registration_id}" class="upload-form" style="display:${canReupload ? 'block' : 'none'};">
                                    <hr>
                                    <h5><i class="fas fa-upload"></i> Upload Certificate of Corporate Internship</h5>
                                    <div class="upload-area" onclick="document.getElementById('fileInputCorp_${internship.registration_id}').click()">
                                        <i class="fas fa-cloud-upload-alt fa-2x"></i>
                                        <p>Click to select certificate file</p>
                                        <small>Supported: PDF only (Max 5MB)</small>
                                    </div>
                                    <input type="file" id="fileInputCorp_${internship.registration_id}" accept="application/pdf,.pdf" style="display:none;" onchange="handleCorporateFileSelect(event, ${internship.registration_id})">
                                    <div id="fileInfoCorp_${internship.registration_id}" class="file-info" style="display:none;">
                                        <div class="file-details"><i class="fas fa-file"></i><span id="fileNameCorp_${internship.registration_id}"></span><small id="fileSizeCorp_${internship.registration_id}"></small><button class="remove-btn" onclick="removeCorporateFile(${internship.registration_id})"><i class="fas fa-times"></i></button></div>
                                    </div>
                                    <div class="form-group">
                                        <label>Certificate Type</label>
                                        <select id="certificateTypeCorp_${internship.registration_id}" class="form-control">
                                            <option value="completion">Completion Certificate</option>
                                            <option value="participation">Participation Certificate</option>
                                            <option value="achievement">Achievement Certificate</option>
                                        </select>
                                    </div>
                                    <div class="form-actions">
                                        <button class="submit-btn" id="uploadBtnCorp_${internship.registration_id}" onclick="uploadCorporateCertificate(${internship.registration_id})" disabled><i class="fas fa-upload"></i> Upload Certificate of Corporate Internship</button>
                                        <button class="cancel-btn" onclick="hideCorporateUploadForm(${internship.registration_id})">Cancel</button>
                                    </div>
                                </div>
                                ` : ''}
                            </div>`;
                    }).join('');
                }
            } catch (error) {
                console.error('Error loading corporate certificate internships:', error);
                document.getElementById('certificateCorporateContent').innerHTML = '<div class="error-message"><i class="fas fa-exclamation-triangle"></i><h3>Error</h3><p>Failed to load corporate internships.</p></div>';
            }
        }

        function showCorporateUploadForm(registrationId) { const el = document.getElementById(`uploadFormCorp_${registrationId}`); if (el) el.style.display = 'block'; }
        function hideCorporateUploadForm(registrationId) { const el = document.getElementById(`uploadFormCorp_${registrationId}`); if (el) el.style.display = 'none'; removeCorporateFile(registrationId); }
        function handleCorporateFileSelect(event, registrationId) {
            const file = event.target.files[0]; if (!file) return;
            if (file.type !== 'application/pdf') { alert('Only PDF allowed.'); return; }
            if (file.size > 5 * 1024 * 1024) { alert('Max 5MB.'); return; }
            document.getElementById(`fileNameCorp_${registrationId}`).textContent = file.name;
            document.getElementById(`fileSizeCorp_${registrationId}`).textContent = `(${(file.size/1024/1024).toFixed(2)} MB)`;
            document.getElementById(`fileInfoCorp_${registrationId}`).style.display = 'block';
            document.getElementById(`uploadBtnCorp_${registrationId}`).disabled = false;
            window.selectedCorpFile = file; window.selectedCorpRegistrationId = registrationId;
        }
        function removeCorporateFile(registrationId) {
            window.selectedCorpFile = null; window.selectedCorpRegistrationId = null;
            const input = document.getElementById(`fileInputCorp_${registrationId}`); if (input) input.value = '';
            const info = document.getElementById(`fileInfoCorp_${registrationId}`); if (info) info.style.display = 'none';
            const btn = document.getElementById(`uploadBtnCorp_${registrationId}`); if (btn) btn.disabled = true;
        }
        async function uploadCorporateCertificate(registrationId) {
            if (!window.selectedCorpFile) { alert('Please select a file first.'); return; }
            const uploadBtn = document.getElementById(`uploadBtnCorp_${registrationId}`);
            const originalText = uploadBtn.innerHTML;
            try {
                uploadBtn.disabled = true; uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
                const formData = new FormData();
                formData.append('certificate', window.selectedCorpFile);
                formData.append('registration_id', registrationId);
                formData.append('certificate_type', document.getElementById(`certificateTypeCorp_${registrationId}`).value);
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_upload_corporate.php?action=upload&token=${encodeURIComponent(token)}`, { method: 'POST', headers: { 'Authorization': `Bearer ${token}` }, body: formData });
                const result = await response.json();
                if (result.success) {
                    const message = result.data && result.data.number_of_internship 
                        ? `Corporate certificate uploaded successfully for internship number ${result.data.number_of_internship}!`
                        : 'Corporate certificate uploaded successfully!';
                    showNotification(message, 'success', 5000);
                    hideCorporateUploadForm(registrationId);
                    loadCorporateCertificateInternships();
                } else { throw new Error(result.message); }
            } catch (error) {
                console.error('Corporate upload error:', error); alert('Upload failed: ' + error.message);
            } finally { uploadBtn.disabled = false; uploadBtn.innerHTML = originalText; }
        }

        async function loadStudentCompletedCorporateInternships() {
            try {
                const token = localStorage.getItem('token');
                const corpCompletedUrl = `backend/completed_internships_corporate.php?token=${encodeURIComponent(token)}`;
                const response = await fetch(corpCompletedUrl, { headers: { 'Authorization': `Bearer ${token}` } });
                const container = document.getElementById('completedCorporateInternshipsList');
                const statsContainer = document.getElementById('completionCorporateStats');
                if (response.ok) {
                    const data = await response.json();
                    if (data.success) {
                        const completed = data.data.completed_internships || [];
                        if (completed.length === 0) {
                            container.innerHTML = `<div class="no-data"><i class=\"fas fa-graduation-cap\"></i><h4>No completed corporate internships yet</h4><p>Complete corporate internships to see them listed here.</p></div>`;
                        } else {
                            container.innerHTML = completed.map(ci => `
                                <div class="internship-card">
                                    <div class="internship-header">
                                        <div class="company-logo">${(ci.company_name || 'C').charAt(0)}</div>
                                        <div class="internship-info">
                                            <h4>${ci.internship_title || 'Corporate Internship'}</h4>
                                            <p>${ci.company_name || 'N/A'}</p>
                                        </div>
                                    </div>
                                    <div class="internship-meta">
                                        <span class="meta-tag">${ci.status || 'completed'}</span>
                                        <span class="meta-tag">${ci.start_date ? new Date(ci.start_date).toLocaleDateString() : 'N/A'} - ${ci.end_date ? new Date(ci.end_date).toLocaleDateString() : 'N/A'}</span>
                                        ${ci.number_of_internship ? `<span class="meta-tag">Internship #${ci.number_of_internship}</span>` : ''}
                                    </div>
                                    <div class="internship-details">
                                        ${ci.supervisor_name ? `<p><strong>Supervisor:</strong> ${ci.supervisor_name}</p>` : ''}
                                        <p><strong>Completed:</strong> ${ci.completion_date ? new Date(ci.completion_date).toLocaleDateString() : 'N/A'}</p>
                                    </div>
                                </div>`).join('');
                        }
                        statsContainer.innerHTML = `
                            <div class="profile-stat"><div class="profile-stat-number">${completed.length}</div><div class="profile-stat-label">Completed</div></div>
                            <div class="profile-stat"><div class="profile-stat-number">${completed.filter(ci => ci.final_grade).length}</div><div class="profile-stat-label">With Grades</div></div>`;
                    } else { throw new Error(data.message || 'Failed to load completed corporate internships'); }
                } else { throw new Error('Failed to load completed corporate internships'); }
            } catch (error) { console.error('Error loading completed corporate internships:', error); }
        }

        // Submit registration form
        async function submitRegistrationForm(event = null) {
            console.log('=== FORM SUBMISSION STARTED ===');
            console.log('Event:', event);
            
            // Prevent default form submission
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            try {
                const formData = new FormData(document.getElementById('registrationForm'));
                const registrationData = Object.fromEntries(formData.entries());
                
                // Ensure program and semester use hidden field values (not disabled selects)
                const progHidden = document.getElementById('regProgramHidden');
                const semHidden = document.getElementById('regSemesterHidden');
                if (progHidden && progHidden.value) {
                    registrationData.program = progHidden.value;
                }
                if (semHidden && semHidden.value) {
                    registrationData.semester = semHidden.value;
                }
                
                const token = localStorage.getItem('token');
                const userData = JSON.parse(localStorage.getItem('userData') || '{}');
                
                console.log('Token:', token);
                console.log('User Data:', userData);
                console.log('Registration Data:', registrationData);
                
                if (!token) {
                    showNotification('You must be logged in to submit the registration form. Please login first.', 'error', 5000);
                    return;
                }
                
                const regUrl = `backend/registration.php?token=${encodeURIComponent(token)}`;
                const response = await fetch(regUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify(registrationData)
                });

                console.log('Response status:', response.status);
                
                const data = await response.json();
                console.log('Response data:', data);

                if (data.success) {
                    showNotification('Social Internship Registration form submitted successfully!', 'success', 5000);
                    
                    // Show immediate notification to student
                    const studentNotification = {
                        id: Date.now(),
                        title: 'Registration Submitted',
                        message: 'Your social internship registration has been submitted successfully and is pending admin approval.',
                        priority: 'medium',
                        created_at: new Date().toISOString(),
                        is_read: false
                    };
                    
                    // Show notification banner
                    showNotificationBanner(studentNotification);
                    
                    // Update badge
                    updateNotificationBadge(1);
                    
                    console.log('Registration submitted notification shown');
                    
                    showDashboard();
                } else {
                    if (data.data && data.data.can_submit_problem_report) {
                        if (confirm(data.message + '\n\nDo you want to submit a problem report to request a change?')) {
                            showProblemReports();
                        }
                    } else {
                        showNotification('Error: ' + (data.message || 'Failed to submit registration form'), 'error', 5000);
                    }
                }
                
            } catch (error) {
                console.error('Error submitting registration form:', error);
                showNotification('Failed to submit registration form. Please check the console for details and try again.', 'error', 5000);
            }
            
            return false; // Prevent form submission
        }

        // Load problem reports
        async function loadProblemReports() {
            try {
                const token = localStorage.getItem('token');
                const prUrl = token
                    ? `backend/problem_reports.php?token=${encodeURIComponent(token)}`
                    : 'backend/problem_reports.php';
                const response = await fetch(prUrl, {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                const data = await response.json();
                const container = document.getElementById('problemReportsContainer');
                
                if (data.success && data.data.problem_reports.length > 0) {
                    container.innerHTML = data.data.problem_reports.map(query => `
                        <div class="query-item" style="border: 1px solid #e1e5e9; padding: 20px; margin-bottom: 20px; border-radius: 12px; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                <div style="flex: 1;">
                                    <h4 style="margin: 0 0 5px 0; color: #333; font-size: 18px; font-weight: 600;">
                                        <i class="fas fa-question-circle" style="color: #667eea; margin-right: 8px;"></i>
                                        ${query.problem_title}
                                    </h4>
                                    <p style="margin: 0; color: #666; font-size: 13px;">
                                        <i class="fas fa-clock" style="margin-right: 5px;"></i>
                                        ${new Date(query.created_at).toLocaleDateString()} at ${new Date(query.created_at).toLocaleTimeString()}
                                    </p>
                                </div>
                                <span class="status-badge status-${query.status}" style="padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; text-transform: uppercase; 
                                    ${query.status === 'pending' ? 'background: #fff3cd; color: #856404; border: 1px solid #ffeaa7;' : 
                                      query.status === 'approved' || query.status === 'replied' ? 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;' : 
                                      'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;'}">
                                    ${query.status === 'pending' ? 'Waiting for Response' : query.status === 'approved' || query.status === 'replied' ? 'Replied' : query.status}
                                </span>
                            </div>
                            
                            <div style="margin-bottom: 15px; background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #667eea;">
                                <h5 style="margin: 0 0 8px 0; color: #495057; font-size: 14px; font-weight: 600;">
                                    <i class="fas fa-user" style="margin-right: 5px; color: #667eea;"></i>Your Question:
                                </h5>
                                <p style="margin: 0; color: #333; line-height: 1.6; white-space: pre-wrap;">${query.problem_description}</p>
                            </div>
                            
                            ${query.admin_response ? `
                                <div style="background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%); color: white; padding: 15px; border-radius: 8px; margin-top: 15px;">
                                    <h5 style="margin: 0 0 10px 0; color: white; font-size: 14px; font-weight: 600;">
                                        <i class="fas fa-reply" style="margin-right: 5px;"></i>
                                        Admin Response ${query.admin_name ? `from ${query.admin_name}` : ''}:
                                    </h5>
                                    <p style="margin: 0; color: rgba(255,255,255,0.95); line-height: 1.6; white-space: pre-wrap;">${query.admin_response}</p>
                                    ${query.updated_at ? `<p style="margin: 10px 0 0 0; color: rgba(255,255,255,0.8); font-size: 12px;">
                                        <i class="fas fa-clock" style="margin-right: 5px;"></i>
                                        Replied on ${new Date(query.updated_at).toLocaleDateString()} at ${new Date(query.updated_at).toLocaleTimeString()}
                                    </p>` : ''}
                                </div>
                            ` : `
                                <div style="background: #fff3cd; color: #856404; padding: 12px; border-radius: 8px; margin-top: 15px; border-left: 4px solid #ffc107;">
                                    <i class="fas fa-hourglass-half" style="margin-right: 5px;"></i>
                                    Waiting for admin response...
                                </div>
                            `}
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = '<p style="text-align: center; color: #666; padding: 20px;">No questions submitted yet. Ask your first question above!</p>';
                }
            } catch (error) {
                console.error('Error loading queries:', error);
                document.getElementById('problemReportsContainer').innerHTML = '<p style="color: red; text-align: center; padding: 20px;">Failed to load queries. Please try again.</p>';
            }
        }

        // Submit problem report
        async function submitProblemReport() {
            try {
                const formData = new FormData(document.getElementById('problemReportForm'));
                const reportData = Object.fromEntries(formData.entries());
                
                const token = localStorage.getItem('token');
                const prUrl = token
                    ? `backend/problem_reports.php?token=${encodeURIComponent(token)}`
                    : 'backend/problem_reports.php';
                const response = await fetch(prUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify(reportData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Your question has been submitted successfully! Admin will respond soon.', 'success', 5000);
                    
                    // Show immediate notification to student
                    const queryNotification = {
                        id: Date.now(),
                        title: 'Question Submitted',
                        message: 'Your question has been submitted successfully. Admin will respond soon.',
                        priority: 'medium',
                        created_at: new Date().toISOString(),
                        is_read: false
                    };
                    
                    // Show notification banner
                    showNotificationBanner(queryNotification);
                    
                    // Update badge
                    updateNotificationBadge(1);
                    
                    console.log('Query submitted notification shown');
                    
                    document.getElementById('problemReportForm').reset();
                    loadProblemReports();
                    loadNotifications(); // Refresh notifications
                } else {
                    showNotification('Error: ' + (data.message || 'Failed to submit question'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error submitting query:', error);
                showNotification('Failed to submit question. Please try again.', 'error', 5000);
            }
        }

        // Load notifications (legacy function - now uses real-time system)
        async function loadNotifications(showOnlyUnread = false) {
            // Use real-time system if available
            if (typeof RealtimeNotifications !== 'undefined' && RealtimeNotifications.isInitialized) {
                await loadNotificationsRealtime(showOnlyUnread);
                return;
            }
            
            // Fallback to old system
            try {
                const token = localStorage.getItem('token');
                const response = await fetch('backend/notifications.php', {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                const data = await response.json();
                const container = document.getElementById('notificationsContainer');
                const badge = document.getElementById('notificationsBadge');
                
                if (data.success) {
                    let notifications = data.data.notifications;
                    const unreadCount = data.data.unread_count;
                    
                    // Filter to show only unread if requested
                    if (showOnlyUnread) {
                        notifications = notifications.filter(n => !n.is_read);
                    }
                    
                    // Update badge
                    updateNotificationBadge(unreadCount);
                    
                    // Show/hide mark all read button
                    const markAllBtn = document.getElementById('markAllReadBtn');
                    if (markAllBtn) {
                        if (unreadCount > 0) {
                            markAllBtn.style.display = 'inline-block';
                        } else {
                            markAllBtn.style.display = 'none';
                        }
                    }
                    
                    if (notifications.length > 0) {
                        container.innerHTML = notifications.map(notification => `
                            <div class="notification-item ${notification.is_read ? 'read' : 'unread'}" 
                                 style="border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 8px; ${notification.is_read ? 'opacity: 0.7;' : 'background: #f8f9fa;'}">
                                <div style="display: flex; justify-content: between; align-items: flex-start;">
                                    <div style="flex: 1;">
                                        <h4 style="margin: 0 0 5px 0; color: #333;">${notification.title}</h4>
                                        <p style="margin: 0; color: #666;">${notification.message}</p>
                                        <p style="margin: 5px 0 0 0; color: #999; font-size: 12px;">
                                            ${new Date(notification.created_at).toLocaleDateString()} at ${new Date(notification.created_at).toLocaleTimeString()}
                                        </p>
                                    </div>
                                    ${!notification.is_read ? `<button onclick="markNotificationRead(${notification.id})" style="background: #007bff; color: white; border: none; padding: 5px 10px; border-radius: 4px; font-size: 12px;">Mark Read</button>` : ''}
                                </div>
                            </div>
                        `).join('');
                    } else {
                        container.innerHTML = '<p style="text-align: center; color: #666; padding: 20px;">No notifications yet.</p>';
                    }
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
                document.getElementById('notificationsContainer').innerHTML = '<p style="color: red; text-align: center; padding: 20px;">Failed to load notifications.</p>';
            }
        }

        /* ===================== Resume Builder ====================== */
        async function loadResumeData() {
            const token = localStorage.getItem('token');
            if (!token) {
                return;
            }
            try {
                const resumeUrl = `backend/resume.php?token=${encodeURIComponent(token)}`;
                const response = await fetch(resumeUrl, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await response.json();
                if (data.success) {
                    resumeData = data.data;
                    renderResumePreview();
                } else {
                    console.warn('Failed to load resume:', data.message);
                    document.getElementById('resumePreview').innerHTML = `<p style="color:#dc2626;">${data.message || 'Unable to load resume data.'}</p>`;
                }
            } catch (error) {
                console.error('Resume load error', error);
                document.getElementById('resumePreview').innerHTML = '<p style="color:#dc2626;">Unable to load resume data at the moment.</p>';
            }
        }

        function renderResumePreview() {
            const previewEl = document.getElementById('resumePreview');
            if (!resumeData) {
                previewEl.innerHTML = '<p>Loading resume...</p>';
                return;
            }
            const formatDate = (dateStr) => {
                if (!dateStr) return '________';
                const d = new Date(dateStr);
                if (isNaN(d)) { return dateStr; }
                return d.toLocaleDateString();
            };

            const scholasticRows = (resumeData.scholastics || []).map(row => `
                <tr>
                    <td>${row.qualification || ''}</td>
                    <td>${row.year || ''}</td>
                    <td>${row.institution || ''}</td>
                    <td>${row.grade || ''}</td>
                </tr>
            `).join('') || '<tr><td colspan="4" style="text-align:center;">No scholastic records yet.</td></tr>';

            const buildList = (items) => (items && items.length)
                ? items.map(item => `<li>${item}</li>`).join('')
                : '<li>N/A</li>';

            const photoHtml = resumeData.photo_path
                ? `<img src="${resumeData.photo_path}" alt="Passport Photo" style="width:140px;height:180px;border:2px solid #333;object-fit:cover;border-radius:6px;">`
                : `<div style="width:140px;height:180px;border:2px dashed #999;display:flex;align-items:center;justify-content:center;font-size:12px;line-height:1.4;">
                        Passport Size Picture<br>(Formal)
                    </div>`;

            const safe = (value, fallback = 'N/A') => value ? value : fallback;
            previewEl.innerHTML = `
                <div style="display:flex; justify-content:space-between; margin-bottom:20px;">
                    <div>
                        <h2>${safe(resumeData.full_name, 'STUDENT NAME')}</h2>
                        <p><strong>Date of Birth:</strong> ${formatDate(resumeData.date_of_birth)}</p>
                        <p><strong>Contact #:</strong> ${safe(resumeData.contact_number, '03XX-XXXXXXX')}</p>
                        <p><strong>Email Address:</strong> ${safe(resumeData.email, 'student@example.com')}</p>
                        <p><strong>Home Town:</strong> ${safe(resumeData.home_town, '________')}</p>
                        <p><strong>Current Town:</strong> ${safe(resumeData.current_town, '________')}</p>
                        <p><strong>Specialization:</strong> ${safe(resumeData.specialization, '________')}</p>
                        ${(resumeData.cms_id && resumeData.cms_id !== 'CMS-ID') ? `<p><strong>CMS ID:</strong> ${resumeData.cms_id}</p>` : ''}
                    </div>
                    <div style="text-align:right;">
                        ${photoHtml}
                    </div>
                </div>

                <h3>Scholastics</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Qualification</th>
                            <th>Year</th>
                            <th>Institution</th>
                            <th>CGPA/Grade</th>
                        </tr>
                    </thead>
                    <tbody>${scholasticRows}</tbody>
                </table>

                <h3>Academic Achievements</h3>
                <ul>${buildList(resumeData.achievements)}</ul>

                <h3>Elective Courses</h3>
                <ul>${buildList(resumeData.elective_courses)}</ul>

                <h3>Work Experience</h3>
                <ul>${buildList(resumeData.work_experience)}</ul>

                <h3>Professional Certifications</h3>
                <ul>${buildList(resumeData.certifications)}</ul>

                <h3>Major Term Papers / Reports / Projects</h3>
                <ul>${buildList(resumeData.major_projects)}</ul>

                <h3>Extra-Curricular Activities</h3>
                <ul>${buildList(resumeData.extra_curricular)}</ul>

                <h3>Skills</h3>
                <ul>${buildList(resumeData.skills)}</ul>

                <h3>Interests</h3>
                <ul>${buildList(resumeData.interests)}</ul>
            `;
        }

        function openResumeModal() {
            if (!resumeData) {
                showNotification('Resume data is still loading. Please wait.', 'error', 4000);
                return;
            }
            populateResumeForm();
            document.getElementById('resumeModal').classList.add('show');
        }

        function closeResumeModal() {
            document.getElementById('resumeModal').classList.remove('show');
        }

        function populateResumeForm() {
            document.getElementById('resumeFullName').value = resumeData.full_name || currentUser?.name || '';
            document.getElementById('resumeEmail').value = resumeData.email || currentUser?.email || '';
            document.getElementById('resumeContact').value = resumeData.contact_number || '';
            document.getElementById('resumeDOB').value = resumeData.date_of_birth || '';
            document.getElementById('resumeHomeTown').value = resumeData.home_town || '';
            document.getElementById('resumeCurrentTown').value = resumeData.current_town || '';
            document.getElementById('resumeSpecialization').value = resumeData.specialization || '';

            document.getElementById('resumeAchievements').value = (resumeData.achievements || []).join('\n');
            document.getElementById('resumeElectives').value = (resumeData.elective_courses || []).join('\n');
            document.getElementById('resumeExperience').value = (resumeData.work_experience || []).join('\n');
            document.getElementById('resumeCertifications').value = (resumeData.certifications || []).join('\n');
            document.getElementById('resumeProjects').value = (resumeData.major_projects || []).join('\n');
            document.getElementById('resumeActivities').value = (resumeData.extra_curricular || []).join('\n');
            document.getElementById('resumeSkills').value = (resumeData.skills || []).join('\n');
            document.getElementById('resumeInterests').value = (resumeData.interests || []).join('\n');
            updateResumePhotoPreview(resumeData.photo_path || null);

            const scholasticsContainer = document.getElementById('scholasticsContainer');
            scholasticsContainer.innerHTML = '';
            const scholastics = resumeData.scholastics && resumeData.scholastics.length ? resumeData.scholastics : [{}];
            scholastics.forEach(entry => addScholasticRow(entry));
        }

        function addScholasticRow(entry = {}) {
            const container = document.getElementById('scholasticsContainer');
            const row = document.createElement('div');
            row.className = 'scholastic-row';
            row.innerHTML = `
                <input type="text" class="input-qualification" placeholder="Qualification" value="${entry.qualification || ''}">
                <input type="text" class="input-year" placeholder="Year" value="${entry.year || ''}">
                <input type="text" class="input-institution" placeholder="Institution" value="${entry.institution || ''}">
                <input type="text" class="input-grade" placeholder="CGPA/Grade" value="${entry.grade || ''}">
                <button type="button" style="border:none;background:#ef4444;color:#fff;border-radius:8px;padding:8px 12px;" onclick="removeScholasticRow(this)">
                    <i class="fas fa-trash"></i>
                </button>
            `;
            container.appendChild(row);
        }

        function removeScholasticRow(btn) {
            const container = document.getElementById('scholasticsContainer');
            if (container.children.length <= 1) return;
            btn.parentElement.remove();
        }

        function collectScholasticsData() {
            const rows = document.querySelectorAll('#scholasticsContainer .scholastic-row');
            return Array.from(rows).map(row => ({
                qualification: row.querySelector('.input-qualification').value.trim(),
                year: row.querySelector('.input-year').value.trim(),
                institution: row.querySelector('.input-institution').value.trim(),
                grade: row.querySelector('.input-grade').value.trim()
            })).filter(item => item.qualification || item.institution);
        }

        function getListFromTextarea(id) {
            return document.getElementById(id).value
                .split('\n')
                .map(item => item.trim())
                .filter(item => item.length);
        }

        function updateResumePhotoPreview(url) {
            const preview = document.getElementById('resumePhotoPreview');
            if (!preview) return;
            if (url) {
                preview.src = url;
                preview.style.objectFit = 'cover';
            } else {
                preview.src = '';
                preview.style.objectFit = 'contain';
                preview.style.background = '#f3f4f6';
            }
        }

        function handleResumePhotoChange(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            uploadResumePhoto(file);
        }

        async function uploadResumePhoto(file) {
            const token = localStorage.getItem('token');
            if (!token) {
                showNotification('Please login again to upload photo.', 'error', 4000);
                return;
            }
            const formData = new FormData();
            formData.append('passport_photo', file);
            try {
                const uploadUrl = `backend/resume_photo_upload.php?token=${encodeURIComponent(token)}`;
                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` },
                    body: formData
                });
                const data = await response.json();
                if (data.success) {
                    resumeData = resumeData || {};
                    resumeData.photo_path = data.photo_path;
                    updateResumePhotoPreview(resumeData.photo_path);
                    renderResumePreview();
                    showNotification('Passport photo uploaded successfully.', 'success', 4000);
                } else {
                    showNotification(data.message || 'Failed to upload photo.', 'error', 5000);
                }
            } catch (error) {
                console.error('Photo upload failed', error);
                showNotification('Failed to upload photo. Please try again.', 'error', 5000);
            }
        }

        async function saveResume(event) {
            event.preventDefault();
            const token = localStorage.getItem('token');
            if (!token) {
                showNotification('Please login again to save your resume.', 'error', 4000);
                return;
            }

            const payload = {
                full_name: document.getElementById('resumeFullName').value.trim(),
                email: document.getElementById('resumeEmail').value.trim(),
                contact_number: document.getElementById('resumeContact').value.trim(),
                date_of_birth: document.getElementById('resumeDOB').value || null,
                home_town: document.getElementById('resumeHomeTown').value.trim(),
                current_town: document.getElementById('resumeCurrentTown').value.trim(),
                specialization: document.getElementById('resumeSpecialization').value.trim(),
                scholastics: collectScholasticsData(),
                achievements: getListFromTextarea('resumeAchievements'),
                elective_courses: getListFromTextarea('resumeElectives'),
                work_experience: getListFromTextarea('resumeExperience'),
                certifications: getListFromTextarea('resumeCertifications'),
                major_projects: getListFromTextarea('resumeProjects'),
                extra_curricular: getListFromTextarea('resumeActivities'),
                skills: getListFromTextarea('resumeSkills'),
                interests: getListFromTextarea('resumeInterests'),
                photo_path: resumeData?.photo_path || null
            };

            if (!payload.full_name || !payload.email) {
                showNotification('Full name and email are required.', 'error', 4000);
                return;
            }

            try {
                const resumeUrl = `backend/resume.php?token=${encodeURIComponent(token)}`;
                const response = await fetch(resumeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                if (data.success) {
                    resumeData = data.data;
                    renderResumePreview();
                    closeResumeModal();
                    showNotification('Resume saved successfully!', 'success', 4000);
                } else {
                    showNotification(data.message || 'Failed to save resume.', 'error', 5000);
                }
            } catch (error) {
                console.error('Save resume error', error);
                showNotification('Failed to save resume. Please try again.', 'error', 5000);
            }
        }

        let html2PdfReady = typeof html2pdf !== 'undefined';
        function ensureHtml2Pdf() {
            if (typeof html2pdf !== 'undefined') {
                html2PdfReady = true;
                return Promise.resolve();
            }
            if (html2PdfReady === 'loading') {
                return new Promise(resolve => setTimeout(resolve, 300)).then(ensureHtml2Pdf);
            }
            html2PdfReady = 'loading';
            return new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
                script.onload = () => {
                    html2PdfReady = true;
                    resolve();
                };
                script.onerror = () => {
                    html2PdfReady = false;
                    reject(new Error('Failed to load PDF library.'));
                };
                document.head.appendChild(script);
            });
        }

        async function downloadResumePDF() {
            if (!resumeData) {
                showNotification('Resume data not loaded yet.', 'error', 4000);
                return;
            }
            const preview = document.getElementById('resumePreview');
            if (!preview) {
                showNotification('Resume preview not found.', 'error', 4000);
                return;
            }
            try {
                await ensureHtml2Pdf();
            } catch (err) {
                console.error(err);
                showNotification('Unable to load PDF exporter. Check your internet connection and try again.', 'error', 5000);
                return;
            }

            const clonedPreview = preview.cloneNode(true);
            clonedPreview.style.maxWidth = '7.5in';
            clonedPreview.style.margin = '0 auto';
            const wrapper = document.createElement('div');
            wrapper.style.padding = '0.5in';
            wrapper.appendChild(clonedPreview);

            wrapper.querySelectorAll('img').forEach(img => {
                const src = img.getAttribute('src');
                if (src && src.startsWith('/')) {
                    img.src = `${window.location.origin}${src}`;
                }
            });

            const opt = {
                margin: [0.25, 0.25, 0.25, 0.25],
                filename: `${resumeData.full_name ? resumeData.full_name.replace(/\s+/g, '_').toLowerCase() : 'resume'}.pdf`,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: {
                    scale: 2,
                    useCORS: true,
                    allowTaint: true,
                    logging: false
                },
                jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(wrapper).save().catch(err => {
                console.error('PDF export failed', err);
                showNotification('Failed to generate PDF. Please try again.', 'error', 5000);
            }).finally(() => {
                wrapper.remove();
            });
        }

        // Mark notification as read
        async function markNotificationRead(notificationId) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/notifications.php?id=${notificationId}&action=read`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                const data = await response.json();
                if (data.success) {
                    loadNotifications(); // Refresh notifications
                }
            } catch (error) {
                console.error('Error marking notification as read:', error);
            }
        }

        // Mark all notifications as read
        async function markAllNotificationsRead() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch('backend/notifications.php?action=read_all', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                const data = await response.json();
                if (data.success) {
                    loadNotifications(); // Refresh notifications
                }
            } catch (error) {
                console.error('Error marking all notifications as read:', error);
            }
        }

        // Setup event listeners for new features
        document.addEventListener('DOMContentLoaded', function() {
            // Problem report form
            const problemReportForm = document.getElementById('problemReportForm');
            if (problemReportForm) {
                problemReportForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    submitProblemReport();
                });
            }
            
            // Mark all read button
            const markAllBtn = document.getElementById('markAllReadBtn');
            if (markAllBtn) {
                markAllBtn.addEventListener('click', markAllNotificationsRead);
            }
            
            // Load notifications every 30 seconds
            setInterval(loadNotifications, 30000);
        });

        // Certificate Upload Functions
        async function loadCertificateInternships() {
            try {
                const token = localStorage.getItem('token');
                const certUrl = `backend/certificate_upload.php?action=list&token=${encodeURIComponent(token)}`;
                const response = await fetch(certUrl, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                const result = await response.json();
                const container = document.getElementById('certificateContent');
                
                if (result.success) {
                    const internships = result.data.internships;
                    
                    if (internships.length === 0) {
                        container.innerHTML = `
                            <div class="no-data-message">
                                <i class="fas fa-info-circle"></i>
                                <h3>No Completed Social Internships</h3>
                                <p>You don't have any completed social internships yet. Certificates can be uploaded after your internship end date.</p>
                            </div>
                        `;
                        return;
                    }
                    
                    container.innerHTML = internships.map(internship => {
            const hasCertificate = internship.certificate_id !== null;
            const statusClass = hasCertificate ? 
                (internship.certificate_status === 'approved' ? 'status-approved' : 
                 internship.certificate_status === 'rejected' ? 'status-rejected' : 'status-pending') : '';
            
            const statusText = hasCertificate ? 
                (internship.certificate_status === 'approved' ? 'Approved' : 
                 internship.certificate_status === 'rejected' ? 'Rejected' : 'Pending Review') : 'Not Uploaded';
            
            const canReupload = internship.certificate_status === 'rejected';
                        
                        return `
                            <div class="internship-card">
                                <div class="card-header">
                                    <h4><i class="fas fa-building"></i> ${internship.company_name}</h4>
                                    <span class="status-badge ${statusClass}">${statusText}</span>
                                </div>
                                <div class="card-body">
                                    ${internship.number_of_internship ? `
                                    <div class="info-row">
                                        <span class="label">Internship Number:</span>
                                        <span class="value">${internship.number_of_internship}</span>
                                    </div>
                                    ` : ''}
                                    <div class="info-row">
                                        <span class="label">Student:</span>
                                        <span class="value">${internship.student_name}</span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">CMS ID:</span>
                                        <span class="value">${internship.cms_id || 'N/A'}</span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Duration:</span>
                                        <span class="value">${formatDate(internship.start_date)} - ${formatDate(internship.end_date)}</span>
                                    </div>
                            ${hasCertificate ? `
                                <div class="info-row">
                                    <span class="label">Uploaded:</span>
                                    <span class="value">${formatDate(internship.upload_date)}</span>
                                </div>
                                <div class="info-row">
                                    <span class="label">File:</span>
                                    <span class="value">${internship.file_name}</span>
                                </div>
                                ${canReupload ? `
                                    <div class="info-row">
                                        <span class="label">Rejection Reason:</span>
                                        <span class="value" style="color: #dc2626;">${internship.admin_notes || 'No reason provided'}</span>
                                    </div>
                                ` : ''}
                            ` : `
                                <div class="upload-section">
                                    <button class="upload-btn" onclick="showUploadForm(${internship.registration_id})">
                                        <i class="fas fa-upload"></i> Upload Certificate of Social Internship
                                    </button>
                                </div>
                            `}
                            
                            ${canReupload ? `
                                <div class="upload-section">
                                    <button class="upload-btn" onclick="showUploadForm(${internship.registration_id})" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);">
                                        <i class="fas fa-redo"></i> Re-upload Certificate
                                    </button>
                                </div>
                            ` : ''}
                                </div>
                                
                                ${(!hasCertificate || canReupload) ? `
                                    <div id="uploadForm_${internship.registration_id}" class="upload-form" style="display: none;">
                                        <hr>
                                        <h5><i class="fas fa-upload"></i> Upload Certificate of Social Internship</h5>
                                        
                                        <div class="upload-area" onclick="document.getElementById('fileInput_${internship.registration_id}').click()">
                                            <i class="fas fa-cloud-upload-alt fa-2x"></i>
                                            <p>Click to select certificate file</p>
                                            <small>Supported: PDF only (Max 5MB)</small>
                                        </div>
                                        
                                        <input type="file" id="fileInput_${internship.registration_id}" 
                                               accept="application/pdf,.pdf" style="display: none;"
                                               onchange="handleFileSelect(event, ${internship.registration_id})">
                                        
                                        <div id="fileInfo_${internship.registration_id}" class="file-info" style="display: none;">
                                            <div class="file-details">
                                                <i class="fas fa-file"></i>
                                                <span id="fileName_${internship.registration_id}"></span>
                                                <small id="fileSize_${internship.registration_id}"></small>
                                                <button class="remove-btn" onclick="removeFile(${internship.registration_id})">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Certificate Type</label>
                                            <select id="certificateType_${internship.registration_id}" class="form-control">
                                                <option value="completion">Completion Certificate</option>
                                                <option value="participation">Participation Certificate</option>
                                                <option value="achievement">Achievement Certificate</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-actions">
                                            <button class="submit-btn" id="uploadBtn_${internship.registration_id}" 
                                                    onclick="uploadCertificate(${internship.registration_id})" disabled>
                                                <i class="fas fa-upload"></i> Upload Certificate of Social Internship
                                            </button>
                                            <button class="cancel-btn" onclick="hideUploadForm(${internship.registration_id})">
                                                Cancel
                                            </button>
                                        </div>
                                    </div>
                                ` : ''}
                            </div>
                        `;
                    }).join('');
                } else {
                    container.innerHTML = `
                        <div class="error-message">
                            <i class="fas fa-exclamation-triangle"></i>
                            <h3>Error Loading Data</h3>
                            <p>${result.message}</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading completed internships:', error);
                document.getElementById('certificateContent').innerHTML = `
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Error</h3>
                        <p>Failed to load completed internships. Please try again.</p>
                    </div>
                `;
            }
        }

        function showUploadForm(registrationId) {
            document.getElementById(`uploadForm_${registrationId}`).style.display = 'block';
        }

        function hideUploadForm(registrationId) {
            document.getElementById(`uploadForm_${registrationId}`).style.display = 'none';
            removeFile(registrationId);
        }

        function handleFileSelect(event, registrationId) {
            const file = event.target.files[0];
            if (!file) return;
            
            // Validate file type
            const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
            if (!allowedTypes.includes(file.type)) {
                alert('Invalid file type. Please select a PDF or image file.');
                return;
            }
            
            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size too large. Please select a file smaller than 5MB.');
                return;
            }
            
            // Show file info
            document.getElementById(`fileName_${registrationId}`).textContent = file.name;
            document.getElementById(`fileSize_${registrationId}`).textContent = `(${(file.size / 1024 / 1024).toFixed(2)} MB)`;
            document.getElementById(`fileInfo_${registrationId}`).style.display = 'block';
            document.getElementById(`uploadBtn_${registrationId}`).disabled = false;
            
            // Store file for upload
            window.selectedFile = file;
            window.selectedRegistrationId = registrationId;
        }

        function removeFile(registrationId) {
            window.selectedFile = null;
            window.selectedRegistrationId = null;
            document.getElementById(`fileInput_${registrationId}`).value = '';
            document.getElementById(`fileInfo_${registrationId}`).style.display = 'none';
            document.getElementById(`uploadBtn_${registrationId}`).disabled = true;
        }

        async function uploadCertificate(registrationId) {
            if (!window.selectedFile) {
                alert('Please select a file first.');
                return;
            }
            
            const uploadBtn = document.getElementById(`uploadBtn_${registrationId}`);
            const originalText = uploadBtn.innerHTML;
            
            try {
                uploadBtn.disabled = true;
                uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
                
                const formData = new FormData();
                formData.append('certificate', window.selectedFile);
                formData.append('registration_id', registrationId);
                formData.append('certificate_type', document.getElementById(`certificateType_${registrationId}`).value);
                
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_upload.php?action=upload&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` },
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    const internshipNum = result.data && result.data.number_of_internship 
                        ? ` for internship number ${result.data.number_of_internship}` 
                        : '';
                    const successMessage = document.createElement('div');
                    successMessage.className = 'success-message';
                    successMessage.innerHTML = `
                        <i class="fas fa-check-circle"></i>
                        <h3>Certificate Uploaded Successfully${internshipNum}!</h3>
                        <p>Your certificate has been uploaded and is pending admin review.</p>
                    `;
                    
                    // Insert success message at the top of the certificate content
                    const container = document.getElementById('certificateContent');
                    container.insertBefore(successMessage, container.firstChild);
                    
                    // Hide the success message after 5 seconds
                    setTimeout(() => {
                        successMessage.remove();
                    }, 5000);
                    
                    hideUploadForm(registrationId);
                    loadCertificateInternships(); // Reload the data to show updated status
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                console.error('Upload error:', error);
                alert('Upload failed: ' + error.message);
            } finally {
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = originalText;
            }
        }

        function formatDate(dateString) {
            if (!dateString) return 'N/A';
            return new Date(dateString).toLocaleDateString();
        }

        // Reference Letters Functions
        async function loadReferenceLetters() {
            try {
                const token = localStorage.getItem('token');
                if (!token) {
                    showNotification('Please login again', 'error', 4000);
                    return;
                }

                const response = await fetch(`backend/reference_letters.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });

                const result = await response.json();
                const container = document.getElementById('referenceLettersList');

                if (result.success && result.data.letters) {
                    const letters = result.data.letters;
                    
                    if (letters.length === 0) {
                        container.innerHTML = `
                            <div style="text-align: center; padding: 40px; background: white; border-radius: 12px;">
                                <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                                <p style="color: #666;">No reference letter requests yet. Submit a request above.</p>
                            </div>
                        `;
                        return;
                    }

                    container.innerHTML = letters.map(letter => {
                        const statusClass = {
                            'pending': 'warning',
                            'approved': 'success',
                            'rejected': 'error'
                        }[letter.status] || 'info';
                        
                        const statusText = letter.status.charAt(0).toUpperCase() + letter.status.slice(1);
                        
                        return `
                            <div class="internship-card" style="margin-bottom: 20px;">
                                <div class="card-header">
                                    <h4><i class="fas fa-envelope-open-text"></i> ${letter.organization_name}</h4>
                                    <span class="status-badge ${statusClass}">${statusText}</span>
                                </div>
                                <div class="card-body">
                                    <div class="info-row">
                                        <span class="label">Supervisor:</span>
                                        <span class="value">${letter.supervisor_name}</span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Title:</span>
                                        <span class="value">${letter.supervisor_title}</span>
                                    </div>
                                    ${letter.supervisor_email ? `
                                    <div class="info-row">
                                        <span class="label">Email:</span>
                                        <span class="value">${letter.supervisor_email}</span>
                                    </div>
                                    ` : ''}
                                    ${letter.supervisor_phone ? `
                                    <div class="info-row">
                                        <span class="label">Phone:</span>
                                        <span class="value">${letter.supervisor_phone}</span>
                                    </div>
                                    ` : ''}
                                    ${letter.internship_duration ? `
                                    <div class="info-row">
                                        <span class="label">Duration:</span>
                                        <span class="value">${letter.internship_duration}</span>
                                    </div>
                                    ` : ''}
                                    <div class="info-row">
                                        <span class="label">Submitted:</span>
                                        <span class="value">${formatDate(letter.created_at)}</span>
                                    </div>
                                    ${letter.reviewed_at ? `
                                    <div class="info-row">
                                        <span class="label">Reviewed:</span>
                                        <span class="value">${formatDate(letter.reviewed_at)}</span>
                                    </div>
                                    ` : ''}
                                    ${letter.admin_notes ? `
                                    <div class="info-row">
                                        <span class="label">Admin Notes:</span>
                                        <span class="value" style="color: #dc2626;">${letter.admin_notes}</span>
                                    </div>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    container.innerHTML = `
                        <div class="error-message">
                            <i class="fas fa-exclamation-triangle"></i>
                            <h3>Error Loading Data</h3>
                            <p>${result.message || 'Failed to load reference letters'}</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading reference letters:', error);
                document.getElementById('referenceLettersList').innerHTML = `
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Error</h3>
                        <p>Failed to load reference letters. Please try again.</p>
                    </div>
                `;
            }
        }

        // Handle letter type change to show/hide fields
        function handleLetterTypeChange() {
            const letterType = document.getElementById('refLetterType').value;
            const internshipTypeContainer = document.getElementById('refInternshipTypeContainer');
            const durationContainer = document.getElementById('refDurationContainer');
            const internshipTypeSelect = document.getElementById('refInternshipType');
            const durationSelect = document.getElementById('refInternshipDuration');
            
            // Reset fields
            internshipTypeSelect.value = '';
            durationSelect.value = '';
            
            if (letterType === 'corporate') {
                // Show internship type and duration for corporate
                // Internship type is optional - defaults to "Corporate Internship"
                internshipTypeContainer.style.display = 'block';
                internshipTypeSelect.required = false;
                if (!internshipTypeSelect.value) {
                    internshipTypeSelect.value = 'Corporate Internship';
                }
                durationContainer.style.display = 'block';
                durationSelect.required = true;
            } else if (letterType === 'accounting_finance') {
                // Show duration only for accounting & finance
                internshipTypeContainer.style.display = 'none';
                internshipTypeSelect.required = false;
                durationContainer.style.display = 'block';
                durationSelect.required = true;
                // Set default to 6 months
                durationSelect.value = '6 Months Internship';
            } else if (letterType === 'social') {
                // Hide duration for social internship
                internshipTypeContainer.style.display = 'none';
                internshipTypeSelect.required = false;
                durationContainer.style.display = 'none';
                durationSelect.required = false;
            } else {
                // Hide all optional fields
                internshipTypeContainer.style.display = 'none';
                internshipTypeSelect.required = false;
                durationContainer.style.display = 'block';
                durationSelect.required = false;
            }
        }

        async function submitReferenceLetter(event) {
            event.preventDefault();
            
            const token = localStorage.getItem('token');
            if (!token) {
                showNotification('Please login again', 'error', 4000);
                return;
            }

            const letterType = document.getElementById('refLetterType').value;
            const formData = {
                letter_type: letterType,
                department: document.getElementById('refDepartment').value.trim(),
                supervisor_name: document.getElementById('refSupervisorName').value.trim(),
                supervisor_title: document.getElementById('refSupervisorTitle').value.trim(),
                organization_name: document.getElementById('refOrganizationName').value.trim(),
                supervisor_email: document.getElementById('refSupervisorEmail').value.trim() || null,
                supervisor_phone: document.getElementById('refSupervisorPhone').value.trim() || null,
                internship_type: document.getElementById('refInternshipType').value.trim() || null,
                internship_duration: document.getElementById('refInternshipDuration').value.trim() || null
            };

            // Validation based on letter type
            if (!formData.letter_type || !formData.department || !formData.supervisor_name || !formData.supervisor_title || !formData.organization_name) {
                showNotification('Please fill in all required fields', 'error', 4000);
                return;
            }
            
            if (letterType === 'corporate') {
                // Set default internship type if not provided
                if (!formData.internship_type) {
                    formData.internship_type = 'Corporate Internship';
                }
                if (!formData.internship_duration) {
                    showNotification('Please select internship duration for corporate internship', 'error', 4000);
                    return;
                }
            } else if (letterType === 'accounting_finance') {
                if (!formData.internship_duration) {
                    showNotification('Please select internship duration', 'error', 4000);
                    return;
                }
            }
            // Social internship doesn't require duration

            try {
                const response = await fetch(`backend/reference_letters.php?token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify(formData)
                });

                const result = await response.json();

                if (result.success) {
                    showNotification('Reference letter request submitted successfully!', 'success', 5000);
                    document.getElementById('referenceLetterForm').reset();
                    loadReferenceLetters();
                } else {
                    showNotification('Error: ' + (result.message || 'Failed to submit request'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error submitting reference letter:', error);
                showNotification('Failed to submit reference letter request. Please try again.', 'error', 5000);
            }
        }

        // Logout function
        function logout() {
            localStorage.removeItem('token');
            localStorage.removeItem('userData');
            window.location.href = '../index.php';
        }
    </script>
</body>
</html> 