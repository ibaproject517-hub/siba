<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Roboto', sans-serif; 
        }
        body {
            background: #f3f4f6; 
        }
        .header, .sidebar, .table-container {
            background: white; 
        }
        .header {
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            padding: 16px; 
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .logo {
            display: flex; 
            align-items: center; 
            font-size: 20px; 
            font-weight: bold; 
        }
        .logo img { 
            height: 32px; 
            margin-right: 10px; 
        }
        .user-info { 
            display: flex; 
            align-items: center; 
            position: relative; 
        }
        .user-info img {
            border-radius: 50%; 
            height: 40px; 
            width: 40px; 
            margin: 0 8px;
        }
        .container { 
            display: flex; 
            height: calc(100vh - 64px); 
            flex-wrap: nowrap; 
        }
        .sidebar {
            width: 240px;
            box-shadow: 2px 0 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease; 
        }
        .sidebar nav a {
            display: flex; 
            align-items: center; 
            padding: 16px; 
            color: #4a5568;
            text-decoration: none; 
            transition: background 0.3s;
        }
        .sidebar nav a:hover, .sidebar nav a.active {
            background: #edf2f7;
        }
        .sidebar nav a i { 
            margin-right: 12px; 
        }
        .main-content {
            flex: 1; 
            padding: 24px;
            overflow-y: auto;
        }
        .search-bar {
           display: flex;
           align-items: center;
           gap: 8px;
           max-width: 400px;
           margin-left: auto;
           margin-bottom: 16px;
           padding: 12px 16px;
           border: 1px solid #cbd5e0;
           border-radius: 8px;
           background: white;
        }   
        .search-bar .fas {
           color: #a0aec0;
           font-size: 16px;
        }
        .search-bar input {
           flex: 1;
           border: none;
           outline: none;
           padding:0px;
        }       
        .table-container { 
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); 
            border-radius: 8px; 
            overflow: hidden; 
        }
        table { 
            width: 100%;
            border-collapse: collapse; 
        }
        thead { 
            background: #edf2f7; 
        }
        th, td {
            padding: 12px 16px; 
            text-align: center; 
        }
        tbody tr:nth-child(even) { 
            background: #f7fafc;
        }
        .status-approved { 
            color: #48bb78; 
        }
        .status-pending {
            color: #ecc94b; 
        }
        .status-rejected { 
            color: #f56565; 
        }
        .action-button {
            cursor: pointer; 
            font-weight: bold; 
            text-decoration: underline;
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            background: white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-radius: 4px;
            top: 100%; 
            left: 0; 
            margin-top: 8px; 
            z-index: 1000;
        }
        .dropdown-menu a {
            display: block;
            padding: 10px 16px;
            color: #4a5568;
            text-decoration: none;
        }
        .dropdown-menu a:hover {
            background: #edf2f7;
        }
        .sidebar-toggle {
            display: none; 
            position: absolute;
            top: 16px;
            left: 16px;
            background: white;
            color: black;
            border: none;
            border-radius: 4px;
            padding: 10px;
            cursor: pointer;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .fade-in {
            animation: fadeIn 1s ease-in;
        }                       
        @media (max-width: 768px) {
                    .container {
                flex-direction: column; 
                height: auto; 
            }            
       .logo { 
            margin-left: 35px;
            display: flex; 
            align-items: center; 
            font-size: 20px; 
            font-weight: bold; 
        }
       .sidebar {
                position: fixed; 
                top: 0; 
                left: -240px; 
                height: 100%; 
                transition: left 0.3s ease; 
            }
        .sidebar.active {
                left: 0; 
            }
        nav{
            margin-top: 65px;
        }          
        .main-content {
                padding: 16px; 
            }
            .search-bar {
                max-width: 100%; 
                margin: 16px 0; 
            }
            .table-container {
                overflow-x: auto; 
            }
            table {
                min-width: 600px; 
            }
            .sidebar-toggle {
                display: block; 
                position: fixed; 
                top: 16px;
                left: 16px;
                z-index: 1001; 
            }
        }
        @media (max-width: 480px) {
            .header { 
                flex-direction: column; 
                align-items: flex-start; 
            }
            .user-info { 
                margin-top: 8px;
            }
            .sidebar nav a {
                padding: 12px;
            }
            th, td { 
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <img style="width: 45px;height: 40px;" src="images/Logo.jpg" alt="SIBA Logo"> SIBA
        </div>
        <div class="user-info">
            <i class="fas fa-bell"></i>
            <img style="width: 35px;height: 35px;" src="images/Profile.jpg" alt="User  Avatar" id="dropdownToggle">

            <span>Naeem</span>
            <i class="fas fa-chevron-down" id="dropdownToggle"></i>
            <div class="dropdown-menu" id="dropdownMenu">
                <a href="#">Your Profile</a>
                <a href="#">Settings</a>
                <a href="#">Notifications</a>
                <a href="#">Help</a>
                <a href="#">Logout</a>
            </div>
        </div>
    </div>

    <button id="sidebarToggle" class="sidebar-toggle">
        <i class="fas fa-bars"></i>
    </button>

    <div class="container">
        <div class="sidebar">
            <nav>
                <a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a class="active" href="admin-dashboard.php#students"><i class="fas fa-user-graduate"></i> Manage Students</a>
                <a href="admin-dashboard.php#internships"><i class="fas fa-clipboard-list"></i> Internship Listings</a>
                <a href="admin-dashboard.php#companies"><i class="fas fa-building"></i> Companies</a>
                <a href="admin-dashboard.php#applications"><i class="fas fa-file-alt"></i> Applications</a>
                <a href="admin-dashboard.php#reviews"><i class="fas fa-star"></i> Reviews</a>
                <a href="admin-dashboard.php#reports"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="admin-dashboard.php#profile"><i class="fas fa-user"></i> Profile</a>
                <a href="admin-dashboard.php#notifications"><i class="fas fa-bell"></i> Notifications</a>
                <a href="#"><i class="fas fa-cog"></i> Settings</a>
            </nav>
        </div>

        <div class="main-content">
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search student">
            </div>

            <div class="table-container">
                <table id="studentTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td>Ali Raza</td>
                            <td>aliraza@123.com</td>
                            <td class="status-approved">Approved</td>
                            <td><span class="status-approved">Approve</span></td>
                        </ tr>
                        <tr>
                            <td>2</td>
                            <td>Faiza</td>
                            <td>faiza@123.com</td>
                            <td class="status-pending">Pending</td>
                            <td><span class="status-approved">Approve</span></td>
                        </tr>
                        <tr>
                            <td>3</td>
                            <td>John Doe</td>
                            <td>johndoe@123.com</td>
                            <td class="status-approved">Approved</td>
                            <td><span class="status-rejected">Reject</span></td>
                        </tr>
                        <tr>
                            <td>4</td>
                            <td>Jane Smith</td>
                            <td>janesmith@123.com</td>
                            <td class="status-rejected">Rejected</td>
                            <td><span class="status-rejected">Reject</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            let searchInput = document.getElementById("searchInput");
            searchInput.addEventListener("input", function () {
                filterTable(searchInput.value.trim().toLowerCase());
            });

            function filterTable(query) {
                let rows = document.querySelectorAll("#studentTable tbody tr");

                rows.forEach(row => {
                    let rowText = Array.from(row.cells)
                        .map(cell => cell.textContent.trim().toLowerCase())
                        .join(" ");

                    row.style.display = rowText.includes(query) ? "" : "none";
                });
            }

            document.getElementById("dropdownToggle").addEventListener("click", function() {
                const dropdownMenu = document.getElementById("dropdownMenu");
                dropdownMenu.style.display = dropdownMenu.style.display === "block" ? "none" : "block";
            });

            window.addEventListener("click", function(event) {
                if (!event.target.matches('#dropdownToggle')) {
                    const dropdowns = document.getElementsByClassName("dropdown-menu");
                    for (let i = 0; i < dropdowns.length; i++) {
                        dropdowns[i].style.display = "none";
                    }
                }
            });

            document.getElementById("sidebarToggle").addEventListener("click", function() {
                const sidebar = document.querySelector(".sidebar");
                sidebar.classList.toggle("active");
            });
        });
    </script>
</body>
</html>