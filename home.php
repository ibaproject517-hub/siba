

// ===== Home internships state =====
let homeAllInternships = [];
let homeFilteredInternships = [];
let homeShowAll = false;
const HOME_INITIAL_LIMIT = 6;

document.addEventListener("DOMContentLoaded", function() {
    initHomeInternshipsControls();
    loadInternships();
    loadReviews();
    setActiveNav();
    enhanceInteractions();
});

async function loadInternships() {
    try {
    // Load a larger batch then trim on the client to support See All / Show Less and search
    const response = await fetch('api/internships.php?limit=100');
        
        if (!response.ok) {
            throw new Error('Failed to load internships');
        }
        
        const data = await response.json();
        homeAllInternships = data.data.internships || [];
        // default: filtered = all
        homeFilteredInternships = [...homeAllInternships];
        renderHomeInternships();
        
    } catch (error) {
        console.error('Error loading internships:', error);
        const jobListingsContainer = document.getElementById("jobListings");
        if (!jobListingsContainer) return;
        jobListingsContainer.innerHTML = `
            <div style="text-align: center; padding: 40px; color: #666;">
                <h3>Failed to load internships</h3>
                <p>Please try again later.</p>
            </div>
        `;
    }
}

// Build horizontal card UI and support See All / Show Less
function renderHomeInternships() {
  const container = document.getElementById('jobListings');
  if (!container) return;

  const list = homeShowAll ? homeFilteredInternships : homeFilteredInternships.slice(0, HOME_INITIAL_LIMIT);

  if (list.length === 0) {
    container.innerHTML = `
      <div style="text-align:center;padding:40px;color:#666">
        <h3>No internships match your search</h3>
        <p>Try different keywords or clear the search.</p>
      </div>`;
    updateSeeAllButtons();
    return;
  }

  container.innerHTML = '';

  list.forEach((internship) => {
    const jobBox = document.createElement('div');
    jobBox.className = 'job-box';
    jobBox.style.display = 'flex';
    jobBox.style.flexDirection = 'row';
    jobBox.style.alignItems = 'center';

    const createdAt = internship.created_at ? new Date(internship.created_at) : new Date();
    const daysAgo = Math.max(0, Math.floor((Date.now() - createdAt.getTime()) / (1000*60*60*24)));
    const timeAgo = daysAgo === 0 ? 'Today' : daysAgo === 1 ? '1 day ago' : `${daysAgo} days ago`;

    jobBox.innerHTML = `
      <div class="job-header">
        <span class="created-at">${timeAgo}</span>
        <span class="save">Save</span>
      </div>
      <div class="job-details">
        <div class="company-logo">
          <img src="./assets_home/logo1.jpg" alt="${internship.company_name || ''}">
        </div>
        <div class="job-info">
          <h1>${internship.title}</h1>
          <p>${internship.company_name || ''}</p>
        </div>
      </div>
      <div class="job-meta">
        <div class="ok">
          <div class="meta-item"><i class="fa-solid fa-briefcase"></i> ${internship.industry || 'General'}</div>
          <div class="meta-item"><i class="fa-solid fa-clock"></i> ${internship.type || ''}</div>
          <div class="meta-item"><i class="fa-solid fa-wallet"></i> ${internship.stipend || ''}</div>
          <div class="meta-item"><i class="fa-solid fa-location-dot"></i> ${internship.location || ''}</div>
        </div>
        <a class="jobdetailsahref job-details-btn" href="/internship-details.php?id=${internship.id}">Internship Details</a>
      </div>`;

    container.appendChild(jobBox);
  });

  updateSeeAllButtons();
}

function initHomeInternshipsControls() {
  // Ensure controls exist; if not, create them above the jobListings container
  let searchInput = document.getElementById('homeSearch');
  let seeAllBtn = document.getElementById('homeSeeAll');
  let showLessBtn = document.getElementById('homeShowLess');
  const listings = document.getElementById('jobListings');
  if (listings && (!searchInput || !seeAllBtn || !showLessBtn)) {
    const wrapper = document.createElement('div');
    wrapper.className = 'container';
    wrapper.style.display = 'flex';
    wrapper.style.justifyContent = 'space-between';
    wrapper.style.alignItems = 'center';
    wrapper.style.gap = '12px';
    wrapper.style.margin = '12px 0 16px 0';

    const search = document.createElement('div');
    search.style.flex = '1';
    search.innerHTML = `
      <div style="display:flex;align-items:center;border:1px solid #e5e7eb;border-radius:999px;padding:10px 14px;box-shadow:0 2px 6px rgba(0,0,0,.06)">
        <i class="fa fa-search" style="margin-right:8px;color:#6b7280"></i>
        <input id="homeSearch" type="text" placeholder="Search internships by title, company, location" style="border:none;outline:none;width:100%" />
      </div>`;

    const actions = document.createElement('div');
    actions.innerHTML = `
      <button id="homeShowLess" style="display:none" class="btn btn-outline-primary">Show Less</button>
      <button id="homeSeeAll" class="btn btn-primary">See All</button>`;

    wrapper.appendChild(search);
    wrapper.appendChild(actions);
    listings.parentNode.insertBefore(wrapper, listings);

    // refresh refs
    searchInput = document.getElementById('homeSearch');
    seeAllBtn = document.getElementById('homeSeeAll');
    showLessBtn = document.getElementById('homeShowLess');
  }

  if (searchInput) {
    searchInput.addEventListener('input', function() {
      const q = (this.value || '').toLowerCase().trim();
      if (!q) {
        homeFilteredInternships = [...homeAllInternships];
      } else {
        homeFilteredInternships = homeAllInternships.filter(i =>
          (i.title||'').toLowerCase().includes(q) ||
          (i.company_name||'').toLowerCase().includes(q) ||
          (i.industry||'').toLowerCase().includes(q) ||
          (i.location||'').toLowerCase().includes(q)
        );
      }
      // When searching, default back to collapsed view
      homeShowAll = false;
      renderHomeInternships();
    });
  }

  if (seeAllBtn) {
    seeAllBtn.addEventListener('click', function() {
      homeShowAll = true;
      renderHomeInternships();
    });
  }

  if (showLessBtn) {
    showLessBtn.addEventListener('click', function() {
      homeShowAll = false;
      renderHomeInternships();
    });
  }
}

function updateSeeAllButtons() {
  const seeAllBtn = document.getElementById('homeSeeAll');
  const showLessBtn = document.getElementById('homeShowLess');
  const total = homeFilteredInternships.length;
  const isOverflowing = total > HOME_INITIAL_LIMIT;

  if (seeAllBtn) seeAllBtn.style.display = (!homeShowAll && isOverflowing) ? 'inline-block' : 'none';
  if (showLessBtn) showLessBtn.style.display = (homeShowAll && isOverflowing) ? 'inline-block' : 'none';
}

// student file js 


document.addEventListener("DOMContentLoaded", function() {

  //  Chart.js Line Chart Import by data
    const chart = document.getElementById("lineChart").getContext("2d")
    const lineChart = new Chart(chart, {
        type: 'line',
        data: {
          labels: ["2023", "2024", "2025", "2026"],
          datasets: [{
            label: 'Materials',
            data: [12, 19, 7, 4],
            fill: false,
            borderColor: 'blue',
            backgroundColor: '#ffffff',
            tension: 0.5, // this makes the line curved
            pointBackgroundColor: 'blue',
            pointBorderColor: '#ffffff',
            pointRadius: 5,
            pointHoverRadius: 7,
          },
          {
            label: 'Exams',
            data: [12, 14, 17, 13],
            fill: false,
            borderColor: 'cyan',
            backgroundColor: '#ffffff',
            tension: 0.5, // this makes the line curved
            pointBackgroundColor: '#00aacc',
            pointBorderColor: '#ffffff',
            pointRadius: 5,
            pointHoverRadius: 7,
          },
        ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: true,
          scales: {
            x: {
              ticks: {
                color: 'black'
              }
            },
            y: {
              beginAtZero: true,
              ticks: {
                color: 'black'
              }
            }
          },
          plugins: {
            legend: {
              labels: {
                color: 'black'
              }
            }
          }
        }
      });
})

// conatcus page script 
document.getElementById("contactForm").addEventListener("submit", function (e) {
    e.preventDefault();
    alert("Your message has been sent!");
    this.reset();
  });
 
  const toggleBtn = document.getElementById("menuToggle");
  const navLinks = document.getElementById("navLinks");

  toggleBtn.addEventListener("click", () => {
    navLinks.classList.toggle("show");
  });

  //job listing js

  
document.addEventListener("DOMContentLoaded", function () {
    const toggleBtn = document.getElementById("sidebarToggle");
    const sidebar = document.querySelector(".sidebar");
    const closeBtn = document.querySelector(".close-button");

    
  
    toggleBtn.addEventListener("click", function () {
      sidebar.classList.toggle("active");
    });
    closeBtn.addEventListener("click", function () {
        sidebar.classList.toggle("active");
      });
  });
  

document.getElementById('filterForm').addEventListener('submit', function(event) {
    event.preventDefault();
    const filters = {
        jobTitle: document.getElementById('jobTitle').value,
        location: document.getElementById('location').value,
        category: document.querySelector('input[name="category"]:checked')?.value,
        jobType: document.querySelector('input[name="jobType"]:checked')?.value,
        experienceLevel: document.querySelector('input[name="experienceLevel"]:checked')?.value,
        datePosted: document.querySelector('input[name="datePosted"]:checked')?.value,
        salaryRange: [
            document.getElementById('salaryMin').value,
            document.getElementById('salaryMax').value
        ]
    };
    console.log("Selected Filters:", filters);
});

document.getElementById('salaryMin').addEventListener('input', updateSalaryDisplay);
document.getElementById('salaryMax').addEventListener('input', updateSalaryDisplay);

function updateSalaryDisplay() {
    const min = document.getElementById('salaryMin').value;
    const max = document.getElementById('salaryMax').value;
    document.getElementById('salaryDisplay').textContent = `${min} - ${max}`;
}


//


document.addEventListener("DOMContentLoaded", function() {
    const jobListings = [
        {
            jobTitle: "Frontend Developer",
            companyName: "Tech Corp",
            companyLogo: "assets/company-logo/logo1.jpg",
            createdAt: "2 days ago",
            category: "Software Development",
            jobType: "Full-time",
            salary: "$80,000/year",
            location: "New York, USA"
        },
        {
            jobTitle: "Backend Developer",
            companyName: "CodeLabs",
            companyLogo: "assets/company-logo/logo1.jpg",
            createdAt: "5 days ago",
            category: "Software Engineering",
            jobType: "Part-time",
            salary: "$60,000/year",
            location: "San Francisco, USA"
        },
        {
            jobTitle: "UI/UX Designer",
            companyName: "Design Hub",
            companyLogo: "assets/company-logo/logo1.jpg",
            createdAt: "1 week ago",
            category: "Design",
            jobType: "Remote",
            salary: "$70,000/year",
            location: "Los Angeles, USA"
        },
        {
            jobTitle: "Data Scientist",
            companyName: "Data Analytics Co.",
            companyLogo: "assets/company-logo/logo1.jpg",
            createdAt: "3 days ago",
            category: "Data Science",
            jobType: "Contract",
            salary: "$90,000/year",
            location: "Boston, USA"
        },
        {
            jobTitle: "Cybersecurity Analyst",
            companyName: "SecureTech",
            companyLogo: "assets/company-logo/logo1.jpg",
            createdAt: "6 days ago",
            category: "Security",
            jobType: "Full-time",
            salary: "$85,000/year",
            location: "Washington, USA"
        }
    ];

    const jobListingsContainer = document.getElementById("jobListings");

    jobListings.forEach(job => {
        const jobBox = document.createElement("div");
        jobBox.classList.add("job-box");

        jobBox.innerHTML = `
            <div class="job-header">
                <span class="created-at">${job.createdAt}</span>
                <span class="save">Save</span>
            </div>
            <div class="job-details">
                <div class="company-logo">
                    <img src="${job.companyLogo}" alt="${job.companyName}">
                </div>
                <div class="job-info">
                    <h1>${job.jobTitle}</h1>
                    <p>${job.companyName}</p>
                </div>
            </div>
            <div class="job-meta">
            <div class="ok" >
                <div class="meta-item">
                    <i class="fa-solid fa-briefcase"></i> ${job.category}
                </div>
                <div class="meta-item">
                    <i class="fa-solid fa-clock"></i> ${job.jobType}
                </div>
                <div class="meta-item">
                    <i class="fa-solid fa-wallet"></i> ${job.salary}
                </div>
                <div class="meta-item">
                    <i class="fa-solid fa-location-dot"></i> ${job.location}
                </div>
                </div>

                 <button class="job-details-btn">Job Details</button>
            </div>
           
        `;

        jobListingsContainer.appendChild(jobBox);
    });
});

// Load reviews for home page
async function loadReviews() {
    try {
        const response = await fetch('/api/reviews?limit=3');
        
        if (!response.ok) {
            throw new Error('Failed to load reviews');
        }
        
        const data = await response.json();
        const reviews = data.data.reviews || [];
        
        const container = document.querySelector('.review-cont');
        
        if (!container) {
            console.log('Reviews container not found');
            return;
        }
        
        if (reviews.length === 0) {
            // Show default reviews if no reviews available
            container.innerHTML = `
                <div class="review-box">
                    <div class="stars">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <p>This internship was my launchpad. I gained hands-on experience that set me apart in the job market!</p>
                    <div class="quote-symbol"></div>
                    <div class="divider"></div>
                    <div class="profile">
                        <img src="images/logo1.jpg" alt="Student Avatar">
                        <div class="data">
                            <h5>Jane Cooper</h5>
                            <p>Web Developer</p>
                        </div>
                    </div>
                </div>
                <div class="review-box">
                    <div class="stars">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <p>Thanks to this program, I'm not just more skilled but more confident in my abilities!</p>
                    <div class="quote-symbol"></div>
                    <div class="divider"></div>
                    <div class="profile">
                        <img src="images/logo1.jpg" alt="Student Avatar">
                        <div class="data">
                            <h5>Theresa Webb</h5>
                            <p>Web Designer</p>
                        </div>
                    </div>
                </div>
                <div class="review-box">
                    <div class="stars">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <p>The platform connected me with amazing opportunities. I've learned more in three months here than in years of study.</p>
                    <div class="quote-symbol"></div>
                    <div class="divider"></div>
                    <div class="profile">
                        <img src="images/logo1.jpg" alt="Student Avatar">
                        <div class="data">
                            <h5>Wade Waren</h5>
                            <p>QA Engineer</p>
                        </div>
                    </div>
                </div>
            `;
            return;
        }

        container.innerHTML = reviews.map(review => `
            <div class="review-box">
                <div class="stars">
                    ${generateStars(review.rating)}
                </div>
                <p>${review.review_text}</p>
                <div class="quote-symbol"></div>
                <div class="divider"></div>
                <div class="profile">
                    <img src="images/logo1.jpg" alt="Student Avatar">
                    <div class="data">
                        <h5>${review.student_name}</h5>
                        <p>${review.student_role}</p>
                    </div>
                </div>
            </div>
        `).join('');
        
    } catch (error) {
        console.error('Error loading reviews:', error);
        // Keep default reviews on error
    }
}

// Generate star rating HTML
function generateStars(rating) {
    let stars = '';
    for (let i = 1; i <= 5; i++) {
        if (i <= rating) {
            stars += '<i class="fa-solid fa-star"></i>';
        } else {
            stars += '<i class="fa-regular fa-star"></i>';
        }
    }
    return stars;
}

// ===== UI helpers =====
function setActiveNav() {
  try {
    const path = location.pathname;
    const links = document.querySelectorAll('.navbar .nav-link');
    links.forEach(link => {
      const href = link.getAttribute('href') || '';
      // match by ending to handle relative paths
      if (href && path.endsWith(href.replace('../','').replace('./',''))) {
        link.classList.add('active');
        // set a body class for CSS helpers
        if (href.includes('student')) document.body.classList.add('nav-student');
        else if (href.includes('company')) document.body.classList.add('nav-company');
        else if (href.includes('Admin')) document.body.classList.add('nav-admin');
        else if (href.includes('contactus')) document.body.classList.add('nav-contact');
        else document.body.classList.add('nav-home');
      }
    });
  } catch (e) { /* no-op */ }
}

function enhanceInteractions() {
  // ripple-like hover for buttons
  document.querySelectorAll('.btn, .job-details-btn, .apply-btn, #see-all-btn').forEach(el => {
    el.addEventListener('mousedown', () => el.style.transform = 'translateY(0) scale(.98)');
    el.addEventListener('mouseup', () => el.style.transform = '');
    el.addEventListener('mouseleave', () => el.style.transform = '');
  });

  // animate elements on scroll (simple fade-up)
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.transition = 'opacity .5s ease, transform .5s ease';
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08 });

  document.querySelectorAll('.job-box, .review-box, .stat-box, .contact-form-box, .job-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(8px)';
    observer.observe(el);
  });
}