<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internship Listings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- bootstrap -->
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    
    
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

       

/* css for header and footer */


.app-footer {
    display: flex;
    flex-direction: column;
    padding: 5%;
    height: fit-content;
    gap: 10px;
    color: #ffff;
    background-color: #011c38;
}
.app-footer .brand {
    font-size: 25px;
}
.app-footer .brand-slogan {
    font-size: 15px;
    font-weight: bold;
}

.footer-list {
    display: flex;
    flex-direction: column;
    list-style: none;
    margin-left: 0;
    padding: 0;
    
}
.footer-list li {
    transition: 0.3s ease-in-out;
}

.footer-list li:hover {
    opacity: calc(0.5);
    cursor: pointer;
}

.login-btn {
    text-decoration: none;
    color: #ffff;
}

.register-btn {
    text-decoration: none;
    color: #011c38;
    background-color: #0dcaf0;
    padding: 5px;
    border-radius: 5px;
    width: fit-content;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: 0.2s ease-in-out;
}

.register-btn:hover {
    background-color: #00aacc;
}

.navitem {
    padding: 2%;
    width: 100%;
    font-size: 20px;
    transition: 0.3s ease-in-out;
}
.navitem:hover {
    background-color: #dddddd;
    color: white !important;
    
}

.offcanvas-body {
    padding: 0 !important;
}
.navbar-toggler:focus{
    box-shadow: none !important;
}


        .header, .sidebar, .table-containerr { 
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
        .containerr { 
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
        .table-containerr { 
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
            text-align: left; 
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
        .details-button {
            background: #4299e1; 
            color: white;
            padding: 8px 16px; 
            border: none; 
            border-radius: 4px;
            cursor: pointer;
        }
        .details-button:hover { 
            background: #3182ce; 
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
            display: block; 
            position: absolute;
            left: 16px; 
            top: 16px; 
            background-color:white ;
            color: black;
            border: none;
            border-radius: 4px;
            padding: 10px;
            cursor: pointer;
            z-index: 1001; 
        }
        .close-sidebar {
            display: none; 
            position: absolute;
            top: 16px;
            right: 16px; 
            background: transparent;
            border: none;
            color: #4a5568;
            font-size: 24px;
            cursor: pointer;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .fade-in {
            animation: fadeIn 1s ease-in;
        }  
        @media (min-width: 769px) {
        .sidebar-toggle {
            display: none;
            }
        }                     
        @media (max-width: 768px) {
        .containerr {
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
                margin: 16px 0px;
            }
        .table-containerr {
                overflow-x: auto; 
            }
        table {
                min-width: 600px; 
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
        <button id="sidebarToggle" class="sidebar-toggle">
            <i class="fas fa-bars"></i>
        </button>
        <div class="logo">
            <img style="width: 45px;height: 40px;" src="images/Logo.jpg" alt="CareerBridge Logo"> SIBA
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

    <div class="containerr">
        <div class="sidebar">
            <button class="close-sidebar" id="closeSidebar">
                <i class="fas fa-times"></i>
            </button>
            <nav>
                <a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="admin-dashboard.php#students"><i class="fas fa-user-graduate"></i> Manage Students</a>
                <a class="active" href="admin-dashboard.php#internships"><i class="fas fa-clipboard-list"></i> Internship Listings</a>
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
                <input type="text" id="searchInput" placeholder="Search company">
            </div>

            <div class="table-containerr">
                <table id="internshipTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Name</th>
                            <th>Company Name</th>
                            <th>Internship Title</th>
                            <th>Job Type</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td>Ali Raza</td>
                            <td>Microsoft</td>
                            <td>Web Developer</td>
                            <td>Online</td>
                            <td>3 months</td>
                            <td class="status-approved">Approved</td>
                            <td><button class="details-button">Details</button></td>
                        </tr>
                        <tr>
                            <td>2</td>
                            <td>Faiza</td>
                            <td>Google</td>
                            <td>IT Support</td>
                            <td>On-site</td>
                            <td>2 months</td>
                            <td class="status-pending">Pending</td>
                            <td><button class="details-button">Details</button></td>
                        </tr>
                        <tr>
                            <td>3</td>
                            <td>Ali Raza</td>
                            <td>Microsoft</td>
                            <td>Web Developer</td>
                            <td>Hybrid</td>
                            <td>3 months</td>
                            <td class="status-rejected">Rejected</td>
                            <td><button class="details-button">Details</button></td>
                        </tr>
                        <tr>
                            <td>4</td>
                            <td>Ali Raza</td>
                            <td>Microsoft</td>
                            <td>Web Developer</td>
                            <td>Online</td>
                            <td>3 months</td>
                            <td class="status-pending">Pending</td>
                            <td><button class="details-button">Details</button></td>
                        </tr>
                        <tr>
                            <td>5</td>
                            <td>Ali Raza</td>
                            <td>Microsoft</td>
                            <td>Web Developer</td>
                            <td>Online</td>
                            <td>3 months</td>
                            <td class="status-approved">Approved</td>
                            <td><button class="details-button">Details</button></td>
                        </tr>
                        <tr>
                            <td>6</td>
                            <td>Ali Raza</td>
                            <td>Microsoft</td>
                            <td>Web Developer</td>
                            <td>Onsite</td>
                            <td>3 months</td>
                            <td class="status-rejected">Rejected</td>
                            <td><button class="details-button">Details</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            document.getElementById("searchInput").addEventListener("input", function () {
                let filter = this.value.trim().toLowerCase(); 
                let rows = document.querySelectorAll("#internshipTable tbody tr");

                rows.forEach(row => {
                    let text = "";
                    for (let i = 0; i < row.cells.length; i++) {
                        text += row.cells[i].textContent.trim().toLowerCase() + " ";
                    }
                    row.style.display = text.includes(filter) ? "" : "none";
                });
            });

            document.querySelectorAll(".details-button").forEach((button, index) => {
                button.addEventListener("click", function() {
                    viewInternshipDetails(index + 1);
                });
            });

            // Modal functionality for internship details
            async function viewInternshipDetails(internshipId) {
                try {
                    // Fetch internship details from backend
                    const response = await fetch('backend/internships.php', {
                        method: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + localStorage.getItem('token')
                        }
                    });
                    
                    const result = await response.json();
                    
                    if (result.success && result.data.internships) {
                        const internship = result.data.internships.find(i => i.id == internshipId) || result.data.internships[0];
                        showInternshipModal(internship);
                    } else {
                        // Fallback to static data
                        showInternshipModal();
                    }
                } catch (error) {
                    console.error('Error loading internship details:', error);
                    // Fallback to static data
                    showInternshipModal();
                }
            }

            function showInternshipModal(internshipData = null) {
                // Use real data if available, otherwise use fallback
                const internship = internshipData || {
                    title: 'Web Developer Intern',
                    company_name: 'Microsoft',
                    type: 'Online',
                    duration: '3 months',
                    status: 'active',
                    location: 'Remote',
                    stipend: '$500/month',
                    start_date: '2024-01-15',
                    end_date: '2024-04-15',
                    description: 'We are looking for a motivated web developer intern to join our team. You will work on real projects and gain hands-on experience with modern web technologies.',
                    requirements: 'Knowledge of HTML, CSS, JavaScript'
                };

                // Create modal content
                const modalContent = `
                    <div class="modal fade" id="internshipDetailsModal" tabindex="-1" aria-labelledby="internshipDetailsModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="internshipDetailsModalLabel">Internship Details</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Internship Information</h6>
                                            <p><strong>Title:</strong> ${internship.title}</p>
                                            <p><strong>Company:</strong> ${internship.company_name}</p>
                                            <p><strong>Type:</strong> ${internship.type || 'N/A'}</p>
                                            <p><strong>Duration:</strong> ${internship.duration || 'N/A'}</p>
                                            <p><strong>Status:</strong> <span class="badge ${internship.status === 'active' ? 'bg-success' : 'bg-warning'}">${internship.status === 'active' ? 'Active' : 'Pending'}</span></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Requirements</h6>
                                            <p><strong>Location:</strong> ${internship.location || 'N/A'}</p>
                                            <p><strong>Stipend:</strong> ${internship.stipend || 'N/A'}</p>
                                            <p><strong>Start Date:</strong> ${internship.start_date || 'N/A'}</p>
                                            <p><strong>End Date:</strong> ${internship.end_date || 'N/A'}</p>
                                        </div>
                                    </div>
                                    <hr>
                                    <h6>Description</h6>
                                    <p>${internship.description}</p>
                                    <hr>
                                    <h6>Requirements</h6>
                                    <p>${internship.requirements}</p>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-success">Approve</button>
                                    <button type="button" class="btn btn-danger">Reject</button>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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

                // Show modal using Bootstrap
                const modalElement = document.getElementById('internshipDetailsModal');
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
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