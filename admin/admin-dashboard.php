<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SIBA Internship Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/realtime-notifications.js"></script>
    <script>
        // Define notification functions IMMEDIATELY at top level to prevent ReferenceError
        // These must be available before any HTML onclick handlers try to call them
        window.markNotificationRead = function(notificationId) {
            if (typeof markNotificationAsRead === 'function') {
                return markNotificationAsRead(notificationId);
            }
            console.warn('markNotificationAsRead not available');
        };

        window.markAllNotificationsRead = async function() {
            try {
                if (typeof RealtimeNotifications !== 'undefined' && 
                    typeof RealtimeNotifications.markAllAsRead === 'function') {
                    const success = await RealtimeNotifications.markAllAsRead();
                    if (success) {
                        if (typeof updateAdminNotificationBadge === 'function') {
                            updateAdminNotificationBadge(0);
                        }
                        document.querySelectorAll('#notificationDropdown .notification-item.unread')
                            .forEach(item => item.classList.remove('unread'));
                    }
                } else {
                    try {
                        const token = localStorage.getItem('token');
                        if (token) {
                            const resp = await fetch(`backend/notifications.php?action=read_all&token=${encodeURIComponent(token)}`, {
                                method: 'POST',
                                headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                            });
                            if (resp.ok && typeof updateAdminNotificationBadge === 'function') {
                                updateAdminNotificationBadge(0);
                            }
                        }
                    } catch (e) {
                        console.error('Fallback markAllNotificationsRead failed:', e);
                    }
                }
            } catch (error) {
                console.error('Error marking all notifications as read:', error);
            }
        };

        // Debug: Check if real-time notifications script loaded
        window.addEventListener('load', function() {
            console.log('Admin page loaded, checking RealtimeNotifications...');
            if (typeof RealtimeNotifications !== 'undefined') {
                console.log('RealtimeNotifications is available in admin');
            } else {
                console.error('RealtimeNotifications is NOT available in admin - script may not have loaded');
            }
        });
        /* -----------------------------------------------------------
           Admin Talent Directory (Find Students) Feature
        ----------------------------------------------------------- */
        function initAdminTalentFeature() {
            const degreeSelect = document.getElementById('adminFilterDegree');
            if (!degreeSelect) return;

            const majorSelect = document.getElementById('adminFilterMajor');
            const genderSelect = document.getElementById('adminFilterGender');
            const citySelect = document.getElementById('adminFilterCity');
            const cgpaInput = document.getElementById('adminFilterCgpa');

            // Debounce timer for CGPA input
            let cgpaDebounceTimer = null;

            degreeSelect.addEventListener('change', e => {
                adminTalentFilters.degree_program = e.target.value || '';
                updateAdminFilterSummaryLabel();
                loadAdminTalentStudents(true);
            });

            majorSelect.addEventListener('change', e => {
                adminTalentFilters.major = e.target.value || '';
                updateAdminFilterSummaryLabel();
                loadAdminTalentStudents(true);
            });

            genderSelect.addEventListener('change', e => {
                adminTalentFilters.gender = e.target.value || '';
                updateAdminFilterSummaryLabel();
                loadAdminTalentStudents(true);
            });

            citySelect.addEventListener('change', e => {
                adminTalentFilters.city = e.target.value || '';
                updateAdminFilterSummaryLabel();
                loadAdminTalentStudents(true);
            });

            // Debounced CGPA input - filters without refresh on change
            cgpaInput.addEventListener('input', e => {
                adminTalentFilters.cgpa = e.target.value || '';
                updateAdminFilterSummaryLabel();
                
                // Clear existing timer
                if (cgpaDebounceTimer) {
                    clearTimeout(cgpaDebounceTimer);
                }
                
                // Set new timer to load after user stops typing (500ms)
                cgpaDebounceTimer = setTimeout(() => {
                    loadAdminTalentStudents(true);
                }, 500);
            });

            bindAdminTalentButtons();
            console.log('Admin talent feature initialized');

            updateAdminFilterSummaryLabel();
        }
        
        // Debug function to test filters
        window.testAdminFilters = function() {
            console.log('=== ADMIN FILTER TEST ===');
            const degreeSelect = document.getElementById('adminFilterDegree');
            const majorSelect = document.getElementById('adminFilterMajor');
            const genderSelect = document.getElementById('adminFilterGender');
            const citySelect = document.getElementById('adminFilterCity');
            const cgpaInput = document.getElementById('adminFilterCgpa');
            
            console.log('Form Element Values:');
            console.log('  Degree:', degreeSelect?.value || 'N/A');
            console.log('  Major:', majorSelect?.value || 'N/A');
            console.log('  Gender:', genderSelect?.value || 'N/A');
            console.log('  City:', citySelect?.value || 'N/A');
            console.log('  CGPA:', cgpaInput?.value || 'N/A');
            
            console.log('adminTalentFilters Object:');
            console.log('  degree_program:', adminTalentFilters.degree_program);
            console.log('  major:', adminTalentFilters.major);
            console.log('  gender:', adminTalentFilters.gender);
            console.log('  city:', adminTalentFilters.city);
            console.log('  cgpa:', adminTalentFilters.cgpa);
            
            // Test the filter sync
            if (degreeSelect) adminTalentFilters.degree_program = degreeSelect.value || '';
            if (majorSelect) adminTalentFilters.major = majorSelect.value || '';
            if (genderSelect) adminTalentFilters.gender = genderSelect.value || '';
            if (citySelect) adminTalentFilters.city = citySelect.value || '';
            if (cgpaInput) adminTalentFilters.cgpa = cgpaInput.value || '';
            
            console.log('After Sync - adminTalentFilters Object:');
            console.log('  degree_program:', adminTalentFilters.degree_program);
            console.log('  major:', adminTalentFilters.major);
            console.log('  gender:', adminTalentFilters.gender);
            console.log('  city:', adminTalentFilters.city);
            console.log('  cgpa:', adminTalentFilters.cgpa);
            
            // Build params
            const params = new URLSearchParams();
            Object.entries(adminTalentFilters).forEach(([key, value]) => {
                const normalized = typeof value === 'string' ? value.trim() : String(value).trim();
                if (normalized && normalized !== '') {
                    params.append(key, normalized);
                    console.log(`  ✓ Adding filter: ${key} = "${normalized}"`);
                } else {
                    console.log(`  ✗ Skipping empty filter: ${key}`);
                }
            });
            
            console.log('Final URL Params:', Object.fromEntries(params));
            console.log('URL String:', params.toString());
            console.log('=== END TEST ===');
            
            // Trigger a reload to see what happens
            console.log('Triggering loadAdminTalentStudents(true)...');
            loadAdminTalentStudents(true);
        };

        function bindAdminTalentButtons() {
            const downloadBtn = document.getElementById('adminDownloadTalentBtn');
            const refreshBtn = document.getElementById('adminTalentRefreshBtn');
            const resetBtn = document.getElementById('adminTalentResetBtn');

            if (downloadBtn && downloadBtn.dataset.bound !== 'true') {
                downloadBtn.addEventListener('click', handleAdminTalentDownloadClick);
                downloadBtn.dataset.bound = 'true';
                console.log('Download button handler bound');
            } else if (!downloadBtn) {
                console.warn('Download button not found in DOM');
            }

            if (refreshBtn && refreshBtn.dataset.bound !== 'true') {
                refreshBtn.addEventListener('click', handleAdminTalentRefreshClick);
                refreshBtn.dataset.bound = 'true';
                console.log('Refresh button handler bound');
            } else if (!refreshBtn) {
                console.warn('Refresh button not found in DOM');
            }

            if (resetBtn && resetBtn.dataset.bound !== 'true') {
                resetBtn.addEventListener('click', handleAdminTalentResetClick);
                resetBtn.dataset.bound = 'true';
                console.log('Reset button handler bound');
            } else if (!resetBtn) {
                console.warn('Reset button not found in DOM');
            }
        }

        function handleAdminTalentDownloadClick(event) {
            event.preventDefault();
            event.stopPropagation();
            console.log('Download button clicked');

            if (adminTalentLoading) {
                showNotification('Please wait, students are still loading...', 'warning', 2500);
                return;
            }

            if (!adminCurrentFilteredStudents.length) {
                showError('No students available to download. Apply filters and refresh first.');
                return;
            }

            showAdminDownloadFormatModal();
        }

        function handleAdminTalentRefreshClick(event) {
            event.preventDefault();
            event.stopPropagation();
            console.log('Refresh button clicked');

            if (adminTalentLoading) {
                showNotification('A refresh is already running...', 'info', 2000);
                return;
            }

            showNotification('Refreshing student list...', 'info', 2000);
            loadAdminTalentStudents(true);
        }

        function handleAdminTalentResetClick(event) {
            event.preventDefault();
            event.stopPropagation();
            console.log('Reset button clicked');

            if (adminTalentLoading) {
                showNotification('Please wait for the current load to finish.', 'warning', 2500);
                return;
            }

            resetAdminTalentFilters();
            showNotification('Filters reset. Reloading students...', 'success', 2000);
        }

        function adminFormatTalentList(rawValue) {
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

        function adminFormatResumeText(text) {
            if (!text) return '';
            if (Array.isArray(text)) {
                return text.map(item => {
                    if (Array.isArray(item)) return item.join(', ');
                    if (typeof item === 'object' && item !== null) {
                        return Object.entries(item).map(([k, v]) => `${k}: ${v}`).join(', ');
                    }
                    return item;
                }).join(' | ');
            }
            if (typeof text === 'string') {
                try {
                    const parsed = JSON.parse(text);
                    if (Array.isArray(parsed)) {
                        return parsed.map(item => {
                            if (Array.isArray(item)) return item.join(', ');
                            if (typeof item === 'object' && item !== null) {
                                return Object.entries(item).map(([k, v]) => `${k}: ${v}`).join(', ');
                            }
                            return item;
                        }).join(' | ');
                    }
                    if (parsed && typeof parsed === 'object') {
                        return Object.entries(parsed).map(([k, v]) => `${k}: ${v}`).join(', ');
                    }
                } catch (e) {
                    return text;
                }
                return text;
            }
            if (typeof text === 'object') {
                return Object.entries(text).map(([k, v]) => `${k}: ${v}`).join(', ');
            }
            return String(text);
        }

        function adminParseScholasticsData(rawValue) {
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

        function adminExtractCgpaFromScholasticsData(student, scholasticsData) {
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

        function adminSlugifyFileName(text, fallback = 'student') {
            const base = (text || fallback).toString().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
            return base || fallback.toLowerCase();
        }

        function adminLoadExternalScript(url) {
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

        function adminEnsureHtml2PdfLoaded() {
            if (window.html2pdf) return Promise.resolve();
            if (!adminHtml2PdfLoader) {
                adminHtml2PdfLoader = adminLoadExternalScript('https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js');
            }
            return adminHtml2PdfLoader;
        }

        function adminEnsureJSZipLoaded() {
            if (window.JSZip) return Promise.resolve();
            if (!adminJsZipLoader) {
                adminJsZipLoader = adminLoadExternalScript('https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js');
            }
            return adminJsZipLoader;
        }

        function updateAdminTalentSummary(count) {
            const summaryEl = document.getElementById('adminTalentResultCount');
            const filtersEl = document.getElementById('adminTalentActiveFilters');
            if (summaryEl) {
                summaryEl.textContent = `Showing ${count} student${count === 1 ? '' : 's'}`;
            }
            updateAdminFilterSummaryLabel();
        }

        function updateAdminFilterSummaryLabel() {
            const filtersEl = document.getElementById('adminTalentActiveFilters');
            if (!filtersEl) return;

            // Read directly from form elements to ensure accuracy
            const degreeSelect = document.getElementById('adminFilterDegree');
            const majorSelect = document.getElementById('adminFilterMajor');
            const genderSelect = document.getElementById('adminFilterGender');
            const citySelect = document.getElementById('adminFilterCity');
            const cgpaInput = document.getElementById('adminFilterCgpa');
            
            const descriptions = [];
            
            if (degreeSelect && degreeSelect.value) {
                const label = degreeSelect.selectedOptions[0]?.text || degreeSelect.value;
                descriptions.push(`Degree: ${label}`);
            }
            if (majorSelect && majorSelect.value) {
                const label = majorSelect.selectedOptions[0]?.text || majorSelect.value;
                descriptions.push(`Major: ${label}`);
            }
            if (genderSelect && genderSelect.value) {
                const label = genderSelect.selectedOptions[0]?.text || genderSelect.value;
                descriptions.push(`Gender: ${label}`);
            }
            if (citySelect && citySelect.value) {
                const label = citySelect.selectedOptions[0]?.text || citySelect.value;
                descriptions.push(`City: ${label}`);
            }
            if (cgpaInput && cgpaInput.value) {
                descriptions.push(`Min CGPA: ${cgpaInput.value}`);
            }

            filtersEl.textContent = descriptions.length > 0 ? descriptions.join(' • ') : 'No filters applied';
            console.log('Filter summary updated:', filtersEl.textContent);
        }

        function populateAdminTalentFilterOptions(filters) {
            const degreeSelect = document.getElementById('adminFilterDegree');
            const majorSelect = document.getElementById('adminFilterMajor');
            const citySelect = document.getElementById('adminFilterCity');

            if (filters.degree_programs && degreeSelect) {
                const current = degreeSelect.value;
                degreeSelect.innerHTML = '<option value="">All Programs</option>';
                [...new Set(filters.degree_programs)].sort((a, b) => a.localeCompare(b)).forEach(value => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = value;
                    degreeSelect.appendChild(option);
                });
                degreeSelect.value = current;
            }

            if (filters.majors && majorSelect) {
                const current = majorSelect.value;
                majorSelect.innerHTML = '<option value="">All Majors</option>';
                [...new Set(filters.majors)].sort((a, b) => a.localeCompare(b)).forEach(value => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = value;
                    majorSelect.appendChild(option);
                });
                majorSelect.value = current;
            }

            if (filters.cities && citySelect) {
                const current = citySelect.value;
                citySelect.innerHTML = '<option value="">All Cities</option>';
                [...new Set(filters.cities)].sort((a, b) => a.localeCompare(b)).forEach(value => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = value;
                    citySelect.appendChild(option);
                });
                citySelect.value = current;
            }
        }

        function resetAdminTalentFilters() {
            adminTalentFilters.degree_program = '';
            adminTalentFilters.major = '';
            adminTalentFilters.gender = '';
            adminTalentFilters.city = '';
            adminTalentFilters.cgpa = '';
            adminCurrentFilteredStudents = [];

            ['adminFilterDegree', 'adminFilterMajor', 'adminFilterGender', 'adminFilterCity', 'adminFilterCgpa'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });

            loadAdminTalentStudents(true);
            updateAdminFilterSummaryLabel();
        }

        async function fetchAdminStudentDetails(studentId) {
            const numericId = Number(studentId);
            if (!numericId) throw new Error('Invalid student identifier');

            if (adminStudentDetailsCache.has(numericId)) {
                return adminStudentDetailsCache.get(numericId);
            }

            const token = localStorage.getItem('token');
            if (!token) {
                throw new Error('Authentication required');
            }

            const response = await fetch(`backend/find_students.php?student_id=${numericId}&token=${encodeURIComponent(token)}`, {
                headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
            });

            if (!response.ok) {
                throw new Error('Failed to load student resume');
            }

            const data = await response.json();
            if (!data.success || !data.data.student) {
                throw new Error('Student resume not found');
            }

            const student = data.data.student;
            adminStudentDetailsCache.set(numericId, student);
            return student;
        }

        async function loadAdminTalentStudents(forceRefresh = false) {
            const container = document.getElementById('adminTalentStudentsContainer');
            const emptyState = document.getElementById('adminTalentEmptyState');
            const downloadBtn = document.getElementById('adminDownloadTalentBtn');
            const refreshBtn = document.getElementById('adminTalentRefreshBtn');
            const resetBtn = document.getElementById('adminTalentResetBtn');
            if (!container || !emptyState) {
                console.error('Required elements not found');
                return;
            }
            
            if (adminTalentLoading) {
                adminTalentPendingReload = true;
                console.log('Load already in progress, will reload after');
                return;
            }

            adminTalentLoading = true;
            adminCurrentFilteredStudents = [];
            emptyState.style.display = 'none';
            container.innerHTML = '<div class="admin-talent-empty">Loading students...</div>';
            if (downloadBtn) {
                downloadBtn.style.display = 'none';
                downloadBtn.disabled = true;
            }
            if (refreshBtn) refreshBtn.disabled = true;
            if (resetBtn) resetBtn.disabled = true;

            const token = localStorage.getItem('token');
            if (!token) {
                showError('Authentication required');
                adminTalentLoading = false;
                return;
            }

            // Read current filter values from form elements (in case adminTalentFilters is out of sync)
            const degreeSelect = document.getElementById('adminFilterDegree');
            const majorSelect = document.getElementById('adminFilterMajor');
            const genderSelect = document.getElementById('adminFilterGender');
            const citySelect = document.getElementById('adminFilterCity');
            const cgpaInput = document.getElementById('adminFilterCgpa');
            
            // Sync adminTalentFilters with actual form values
            if (degreeSelect) adminTalentFilters.degree_program = degreeSelect.value || '';
            if (majorSelect) adminTalentFilters.major = majorSelect.value || '';
            if (genderSelect) adminTalentFilters.gender = genderSelect.value || '';
            if (citySelect) adminTalentFilters.city = citySelect.value || '';
            if (cgpaInput) adminTalentFilters.cgpa = cgpaInput.value || '';
            
            console.log('=== FILTER DEBUG START ===');
            console.log('adminTalentFilters object:', adminTalentFilters);
            console.log('Form element values:', {
                degree: degreeSelect?.value || 'N/A',
                major: majorSelect?.value || 'N/A',
                gender: genderSelect?.value || 'N/A',
                city: citySelect?.value || 'N/A',
                cgpa: cgpaInput?.value || 'N/A'
            });
            
            const params = new URLSearchParams();
            Object.entries(adminTalentFilters).forEach(([key, value]) => {
                const normalized = typeof value === 'string' ? value.trim() : String(value).trim();
                if (normalized && normalized !== '') {
                    params.append(key, normalized);
                    console.log(`Adding filter: ${key} = "${normalized}"`);
                } else {
                    console.log(`Skipping empty filter: ${key}`);
                }
            });
            if (forceRefresh) params.append('ts', Date.now());

            // Always add token to query string
            if (!params.has('token')) {
                params.append('token', token);
            }
            const url = `backend/find_students.php?${params.toString()}`;
            console.log('Final filter params:', Object.fromEntries(params));
            console.log('Request URL:', url);
            console.log('=== FILTER DEBUG END ===');

            try {
                const response = await fetch(url, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });

                const text = await response.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    console.error('Response text:', text);
                    throw new Error(text || 'Server returned an invalid response.');
                }

                if (!response.ok || !data.success) {
                    console.error('API error:', data);
                    throw new Error(data.message || 'Failed to load students');
                }

                const students = (data.data.students || []).map(student => {
                    const studentId = Number(student.student_id || student.id);
                    const normalized = { ...student, student_id: studentId };
                    if (studentId) {
                        adminStudentDetailsCache.set(studentId, normalized);
                    }
                    return normalized;
                });

                console.log(`Loaded ${students.length} students`);

                // Update filtered students array for download functionality
                adminCurrentFilteredStudents = students;
                renderAdminTalentStudents(students);
                updateAdminTalentSummary(students.length);

                if (!adminTalentOptionsLoaded || forceRefresh) {
                    populateAdminTalentFilterOptions(data.data.filters || {});
                    adminTalentOptionsLoaded = true;
                }

                // Show/hide download button based on filtered results
                if (downloadBtn) {
                    downloadBtn.style.display = students.length > 0 ? 'inline-flex' : 'none';
                    downloadBtn.disabled = students.length === 0;
                    console.log('Download button updated:', students.length > 0 ? 'visible' : 'hidden');
                }
            } catch (error) {
                console.error('Admin talent load error', error);
                container.innerHTML = '';
                emptyState.className = 'admin-talent-error';
                emptyState.textContent = error.message || 'Unable to load students. Please try again.';
                emptyState.style.display = 'block';
                if (downloadBtn) {
                    downloadBtn.style.display = 'none';
                }
                showError('Failed to load students: ' + error.message);
            } finally {
                adminTalentLoading = false;
                if (adminTalentPendingReload) {
                    adminTalentPendingReload = false;
                    console.log('Reloading after pending request');
                    loadAdminTalentStudents();
                }

                if (refreshBtn) refreshBtn.disabled = false;
                if (resetBtn) resetBtn.disabled = false;
                if (downloadBtn) downloadBtn.disabled = adminCurrentFilteredStudents.length === 0;
            }
        }

        function renderAdminTalentStudents(students) {
            const container = document.getElementById('adminTalentStudentsContainer');
            const emptyState = document.getElementById('adminTalentEmptyState');
            if (!container || !emptyState) return;

            container.innerHTML = '';

            if (!students.length) {
                emptyState.className = 'admin-talent-empty';
                emptyState.innerHTML = '<i class="fas fa-user-slash mb-2"></i><p>No students found for the selected filters.</p>';
                emptyState.style.display = 'block';
                return;
            }

            emptyState.style.display = 'none';

            students.forEach(student => {
                const studentId = student.student_id;
                if (!studentId) return;
                const card = document.createElement('div');
                card.className = 'admin-talent-card';
                const initialsFallback = encodeURIComponent((student.name || 'Student').split(' ').map(word => word.charAt(0)).join('').substring(0, 2));
                const photo = student.photo_path || `https://ui-avatars.com/api/?background=0D8ABC&color=fff&name=${initialsFallback || 'ST'}`;
                const skills = adminFormatTalentList(student.skills || student.skill_set);
                const specialization = student.specialization || 'Specialization not provided';
                const city = student.city || student.current_town || student.home_town || 'Not specified';
                const cgpa = student.cgpa ? parseFloat(student.cgpa).toFixed(2) : 'N/A';
                const safeStudentName = (student.name || student.full_name || 'Student').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

                card.innerHTML = `
                    <div class="profile">
                        <img src="${photo}" alt="${student.name || 'Student'}">
                        <div>
                            <h4>${student.name || student.full_name || 'Student'}</h4>
                            <p style="margin:0;color:#64748b;">${student.degree_program || 'Degree Program'} • ${student.major || 'Major'}</p>
                        </div>
                    </div>
                    <div class="admin-talent-meta">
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
                        <div class="admin-badge-list">
                            ${skills.length ? skills.slice(0, 4).map(skill => `<span>${skill}</span>`).join('') : '<span>Skills Not Added</span>'}
                        </div>
                    </div>
                    <div class="admin-talent-actions">
                        <button class="btn btn-outline-primary btn-sm" type="button" onclick="openAdminStudentResume(${studentId})">
                            <i class="fas fa-eye"></i> View Details
                        </button>
                        <button class="btn btn-outline-success btn-sm" type="button" onclick="downloadAdminStudentProfile(${studentId}, '${safeStudentName}')">
                            <i class="fas fa-download"></i> Download
                        </button>
                    </div>
                `;
                container.appendChild(card);
            });
        }

        async function openAdminStudentResume(studentId) {
            try {
                const student = await fetchAdminStudentDetails(studentId);
                showAdminStudentResumeModal(student);
            } catch (error) {
                console.error('Error loading student resume:', error);
                showError('Failed to load student resume: ' + error.message);
            }
        }

        function buildAdminResumeHTML(student) {
            const photo = student.photo_path || `https://ui-avatars.com/api/?background=0D8ABC&color=fff&name=${encodeURIComponent(student.name || 'Student')}`;
            const skills = adminFormatTalentList(student.skills);
            const scholasticsData = adminParseScholasticsData(student.scholastics);
            const cgpaValue = adminExtractCgpaFromScholasticsData(student, scholasticsData);
            const cgpaDisplay = cgpaValue ? parseFloat(cgpaValue).toFixed(2) : 'N/A';

            const formatSection = (title, value) => {
                // Always show section, use N/A if value is empty
                const displayValue = value && String(value).trim() ? value : 'N/A';
                // Escape HTML but preserve line breaks
                const escapedValue = String(displayValue).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '<br>');
                return `
                <div style="margin-bottom: 25px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; background: #fff; page-break-inside: avoid; overflow: visible;">
                    <h2 style="color: #011c38; font-size: 16px; font-weight: bold; border-bottom: 2px solid #0dcaf0; padding-bottom: 8px; margin: 0 0 12px 0;">
                        <span style="color: #0dcaf0;">●</span> ${title}
                    </h2>
                    <div style="margin: 0; color: #475569; line-height: 1.6; overflow: visible; word-wrap: break-word;">${escapedValue}</div>
                </div>
            `;
            };

            const scholasticsTable = scholasticsData.length ? `
                <div style="margin-bottom: 25px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; background: #fff;">
                    <h2 style="color: #011c38; font-size: 18px; font-weight: bold; border-bottom: 2px solid #0dcaf0; padding-bottom: 8px; margin: 0 0 12px 0;">
                        <span style="color: #0dcaf0;">●</span> Scholastics
                    </h2>
                    <table style="width: 100%; border-collapse: collapse; margin: 0;">
                        <thead>
                            <tr style="background: #011c38; color: white;">
                                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Qualification</th>
                                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Year</th>
                                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Institution</th>
                                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">CGPA/Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${scholasticsData.map(item => `
                                <tr>
                                    <td style="padding: 10px; border: 1px solid #ddd;">${item.qualification || 'N/A'}</td>
                                    <td style="padding: 10px; border: 1px solid #ddd;">${item.year || 'N/A'}</td>
                                    <td style="padding: 10px; border: 1px solid #ddd;">${item.institution || 'N/A'}</td>
                                    <td style="padding: 10px; border: 1px solid #ddd;">${item.grade || 'N/A'}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            ` : (student.scholastics ? formatSection('Scholastics', adminFormatResumeText(student.scholastics)) : '');

            const escapeHtml = (text) => {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            };
            
            const skillsSection = skills.length ? `
                <div style="margin-bottom: 25px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; background: #fff; page-break-inside: avoid;">
                    <h2 style="color: #011c38; font-size: 16px; font-weight: bold; border-bottom: 2px solid #0dcaf0; padding-bottom: 8px; margin: 0 0 12px 0;">
                        <span style="color: #0dcaf0;">●</span> Skills
                    </h2>
                    <p style="margin: 0; color: #475569; line-height: 1.6;">${skills.map(s => escapeHtml(s)).join(', ')}</p>
                </div>
            ` : '';


            // Always show sections even if empty (with N/A) to ensure full information display
            const dateOfBirth = student.date_of_birth ? new Date(student.date_of_birth).toLocaleDateString() : 'N/A';

            return `
                <div style="font-family: Arial, sans-serif; color: #333; width: 1000px; padding: 20px; box-sizing: border-box; background: #ffffff; overflow: visible;">
                    <div style="background: linear-gradient(135deg, #011c38, #012b59); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; page-break-inside: avoid;">
                        <h1 style="color: white; margin: 0 0 10px 0; font-size: 24px; font-weight: bold;">${escapeHtml(student.name || student.full_name || 'Student')}</h1>
                        <p style="margin: 5px 0; color: rgba(255,255,255,0.9); font-size: 14px;">${escapeHtml(student.degree_program || 'Degree Program')} - ${escapeHtml(student.major || 'Major')}</p>
                    </div>
                    
                    <div style="width: 100%; margin-bottom: 30px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; background: #f8fafc; overflow: visible; page-break-inside: avoid;">
                        <div style="display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start;">
                            <div style="flex: 0 0 auto;">
                                <img src="${photo}" alt="${escapeHtml(student.name || 'Student')}" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #0dcaf0; display: block; max-width: 120px;">
                            </div>
                            <div style="flex: 1 1 200px; min-width: 200px;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr><td style="padding: 8px 0; font-weight: bold; color: #011c38; width: 120px; vertical-align: top;">Email:</td><td style="padding: 8px 0; color: #475569; word-break: break-word;">${escapeHtml(student.email || 'N/A')}</td></tr>
                                    <tr><td style="padding: 8px 0; font-weight: bold; color: #011c38; vertical-align: top;">CMS ID:</td><td style="padding: 8px 0; color: #475569;">${escapeHtml(student.cms_id || 'N/A')}</td></tr>
                                    <tr><td style="padding: 8px 0; font-weight: bold; color: #011c38; vertical-align: top;">Contact:</td><td style="padding: 8px 0; color: #475569;">${escapeHtml(student.contact_number || 'N/A')}</td></tr>
                                    <tr><td style="padding: 8px 0; font-weight: bold; color: #011c38; vertical-align: top;">City:</td><td style="padding: 8px 0; color: #475569;">${escapeHtml(student.city || student.current_town || student.home_town || 'N/A')}</td></tr>
                                    <tr><td style="padding: 8px 0; font-weight: bold; color: #011c38; vertical-align: top;">Gender:</td><td style="padding: 8px 0; color: #475569;">${escapeHtml(student.gender || 'N/A')}</td></tr>
                                    <tr><td style="padding: 8px 0; font-weight: bold; color: #011c38; vertical-align: top;">CGPA:</td><td style="padding: 8px 0; color: #475569;">${cgpaDisplay}</td></tr>
                                    ${student.date_of_birth ? `<tr><td style="padding: 8px 0; font-weight: bold; color: #011c38; vertical-align: top;">Date of Birth:</td><td style="padding: 8px 0; color: #475569;">${dateOfBirth}</td></tr>` : ''}
                                </table>
                            </div>
                        </div>
                    </div>

                    ${formatSection('Specialization', escapeHtml(student.specialization || 'N/A'))}
                    ${skillsSection || formatSection('Skills', 'N/A')}
                    ${scholasticsTable || formatSection('Scholastics', adminFormatResumeText(student.scholastics) || 'N/A')}
                    ${formatSection('Work Experience', adminFormatResumeText(student.work_experience) || 'N/A')}
                    ${formatSection('Major Projects', adminFormatResumeText(student.major_projects) || 'N/A')}
                    ${formatSection('Achievements', adminFormatResumeText(student.achievements) || 'N/A')}
                    ${formatSection('Certifications', adminFormatResumeText(student.certifications) || 'N/A')}
                    ${formatSection('Extra Curricular', adminFormatResumeText(student.extra_curricular) || 'N/A')}
                    ${formatSection('Interests', adminFormatResumeText(student.interests) || 'N/A')}
                </div>
            `;
        }

        function buildAdminResumeModalHTML(student) {
            // Compact version for modal display (smaller, horizontal layout)
            const photo = student.photo_path || `https://ui-avatars.com/api/?background=0D8ABC&color=fff&name=${encodeURIComponent(student.name || 'Student')}`;
            const skills = adminFormatTalentList(student.skills);
            const scholasticsData = adminParseScholasticsData(student.scholastics);
            const cgpaValue = adminExtractCgpaFromScholasticsData(student, scholasticsData);
            const cgpaDisplay = cgpaValue ? parseFloat(cgpaValue).toFixed(2) : 'N/A';

            const escapeHtml = (text) => {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            };

            const formatCompactSection = (title, value) => {
                const displayValue = value && String(value).trim() ? value : 'N/A';
                const escapedValue = String(displayValue).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '<br>');
                return `
                <div style="margin-bottom: 15px; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; background: #fff;">
                    <h4 style="color: #011c38; font-size: 14px; font-weight: bold; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin: 0 0 8px 0;">
                        <span style="color: #0dcaf0;">●</span> ${title}
                    </h4>
                    <div style="margin: 0; color: #475569; line-height: 1.5; font-size: 13px; word-wrap: break-word;">${escapedValue}</div>
                </div>
            `;
            };

            const skillsDisplay = skills.length ? skills.map(s => escapeHtml(s)).join(', ') : 'N/A';
            const dateOfBirth = student.date_of_birth ? new Date(student.date_of_birth).toLocaleDateString() : 'N/A';

            return `
                <div style="font-family: Arial, sans-serif; color: #333; max-width: 100%; padding: 0; box-sizing: border-box;">
                    <div style="background: linear-gradient(135deg, #011c38, #012b59); color: white; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <img src="${photo}" alt="${escapeHtml(student.name || 'Student')}" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid #0dcaf0; flex-shrink: 0;">
                            <div style="flex: 1;">
                                <h2 style="color: white; margin: 0 0 5px 0; font-size: 18px; font-weight: bold;">${escapeHtml(student.name || student.full_name || 'Student')}</h2>
                                <p style="margin: 0; color: rgba(255,255,255,0.9); font-size: 13px;">${escapeHtml(student.degree_program || 'Degree Program')} - ${escapeHtml(student.major || 'Major')}</p>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 15px;">
                        <div style="padding: 10px; background: #f8fafc; border-radius: 6px; border-left: 3px solid #0dcaf0;">
                            <strong style="color: #011c38; font-size: 12px;">Email:</strong>
                            <div style="color: #475569; font-size: 13px; word-break: break-word;">${escapeHtml(student.email || 'N/A')}</div>
                        </div>
                        <div style="padding: 10px; background: #f8fafc; border-radius: 6px; border-left: 3px solid #0dcaf0;">
                            <strong style="color: #011c38; font-size: 12px;">CMS ID:</strong>
                            <div style="color: #475569; font-size: 13px;">${escapeHtml(student.cms_id || 'N/A')}</div>
                        </div>
                        <div style="padding: 10px; background: #f8fafc; border-radius: 6px; border-left: 3px solid #0dcaf0;">
                            <strong style="color: #011c38; font-size: 12px;">Contact:</strong>
                            <div style="color: #475569; font-size: 13px;">${escapeHtml(student.contact_number || 'N/A')}</div>
                        </div>
                        <div style="padding: 10px; background: #f8fafc; border-radius: 6px; border-left: 3px solid #0dcaf0;">
                            <strong style="color: #011c38; font-size: 12px;">City:</strong>
                            <div style="color: #475569; font-size: 13px;">${escapeHtml(student.city || student.current_town || student.home_town || 'N/A')}</div>
                        </div>
                        <div style="padding: 10px; background: #f8fafc; border-radius: 6px; border-left: 3px solid #0dcaf0;">
                            <strong style="color: #011c38; font-size: 12px;">Gender:</strong>
                            <div style="color: #475569; font-size: 13px;">${escapeHtml(student.gender || 'N/A')}</div>
                        </div>
                        <div style="padding: 10px; background: #f8fafc; border-radius: 6px; border-left: 3px solid #0dcaf0;">
                            <strong style="color: #011c38; font-size: 12px;">CGPA:</strong>
                            <div style="color: #475569; font-size: 13px;">${cgpaDisplay}</div>
                        </div>
                    </div>

                    ${formatCompactSection('Specialization', escapeHtml(student.specialization || 'N/A'))}
                    ${formatCompactSection('Skills', skillsDisplay)}
                    ${scholasticsData.length ? `
                        <div style="margin-bottom: 15px; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; background: #fff;">
                            <h4 style="color: #011c38; font-size: 14px; font-weight: bold; border-bottom: 2px solid #0dcaf0; padding-bottom: 6px; margin: 0 0 8px 0;">
                                <span style="color: #0dcaf0;">●</span> Scholastics
                            </h4>
                            <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                                <thead>
                                    <tr style="background: #011c38; color: white;">
                                        <th style="padding: 8px; text-align: left; border: 1px solid #ddd; font-size: 11px;">Qualification</th>
                                        <th style="padding: 8px; text-align: left; border: 1px solid #ddd; font-size: 11px;">Year</th>
                                        <th style="padding: 8px; text-align: left; border: 1px solid #ddd; font-size: 11px;">Institution</th>
                                        <th style="padding: 8px; text-align: left; border: 1px solid #ddd; font-size: 11px;">CGPA/Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${scholasticsData.map(item => `
                                        <tr>
                                            <td style="padding: 8px; border: 1px solid #ddd;">${item.qualification || 'N/A'}</td>
                                            <td style="padding: 8px; border: 1px solid #ddd;">${item.year || 'N/A'}</td>
                                            <td style="padding: 8px; border: 1px solid #ddd;">${item.institution || 'N/A'}</td>
                                            <td style="padding: 8px; border: 1px solid #ddd;">${item.grade || 'N/A'}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    ` : formatCompactSection('Scholastics', adminFormatResumeText(student.scholastics) || 'N/A')}
                    ${formatCompactSection('Work Experience', adminFormatResumeText(student.work_experience) || 'N/A')}
                    ${formatCompactSection('Major Projects', adminFormatResumeText(student.major_projects) || 'N/A')}
                    ${formatCompactSection('Achievements', adminFormatResumeText(student.achievements) || 'N/A')}
                    ${formatCompactSection('Certifications', adminFormatResumeText(student.certifications) || 'N/A')}
                    ${formatCompactSection('Extra Curricular', adminFormatResumeText(student.extra_curricular) || 'N/A')}
                    ${formatCompactSection('Interests', adminFormatResumeText(student.interests) || 'N/A')}
                </div>
            `;
        }

        function showAdminStudentResumeModal(student) {
            try {
                console.log('Showing student resume modal for:', student.student_id || student.id);
                const resumeHtml = buildAdminResumeModalHTML(student);
                const safeName = (student.name || student.full_name || 'Student').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                const studentId = student.student_id || student.id;
                
                const modalHtml = `
                    <div class="modal fade" id="adminStudentResumeModal" tabindex="-1" style="z-index: 1055;">
                        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered" style="max-width: 800px; max-height: 90vh;">
                            <div class="modal-content" style="max-height: 90vh; display: flex; flex-direction: column; overflow: hidden; margin: auto;">
                                <div class="modal-header" style="background: linear-gradient(135deg, #011c38, #012b59); color: white; flex-shrink: 0; border-bottom: 2px solid #0dcaf0;">
                                    <h5 class="modal-title" style="font-size: 1.1rem; font-weight: 600;">
                                        <i class="fas fa-id-badge me-2"></i>${safeName} - Resume Details
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="opacity: 1;"></button>
                                </div>
                                <div class="modal-body" style="padding: 15px; overflow-y: auto; overflow-x: hidden; flex: 1 1 auto; min-height: 0; background: #f8fafc;">
                                    ${resumeHtml}
                                </div>
                                <div class="modal-footer" style="flex-shrink: 0; border-top: 1px solid #e2e8f0; background: #fff;">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="fas fa-times me-2"></i>Close
                                    </button>
                                    <button type="button" class="btn btn-primary" onclick="window.downloadAdminStudentProfile(${studentId}, '${safeName}')">
                                        <i class="fas fa-download me-2"></i>Download Profile
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                const existingModal = document.getElementById('adminStudentResumeModal');
                if (existingModal) {
                    const existingModalInstance = bootstrap.Modal.getInstance(existingModal);
                    if (existingModalInstance) {
                        existingModalInstance.dispose();
                    }
                    existingModal.remove();
                }
                
                // Remove any existing backdrop
                const existingBackdrop = document.querySelector('.modal-backdrop');
                if (existingBackdrop) {
                    existingBackdrop.remove();
                }
                
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                const modalElement = document.getElementById('adminStudentResumeModal');
                
                if (!modalElement) {
                    throw new Error('Failed to create modal element');
                }
                
                const modal = new bootstrap.Modal(modalElement, {
                    backdrop: true,
                    keyboard: true,
                    focus: true
                });
                
                // Ensure modal is clickable and interactive
                modalElement.style.pointerEvents = 'auto';
                modalElement.style.zIndex = '1055';
                
                // Handle backdrop after modal is shown
                modalElement.addEventListener('shown.bs.modal', function() {
                    const backdrop = document.querySelector('.modal-backdrop');
                    if (backdrop) {
                        backdrop.style.zIndex = '1050';
                        backdrop.style.pointerEvents = 'auto';
                    }
                });
                
                modal.show();
                console.log('Modal shown successfully');
            } catch (error) {
                console.error('Error showing student resume modal:', error);
                showError('Failed to display student resume: ' + error.message);
            }
        }

        async function generateAdminPDFFromStudent(student, options = { save: true }) {
            await adminEnsureHtml2PdfLoaded();
            const htmlContent = buildAdminResumeHTML(student);
            
            // Validate HTML content
            if (!htmlContent || htmlContent.trim().length < 100) {
                console.error('Generated HTML is too short or empty:', htmlContent.length);
                throw new Error('Failed to generate PDF content. Student data may be incomplete.');
            }
            
            console.log('HTML content generated, length:', htmlContent.length);
            
            // Create a container that will be visible to html2canvas
            const element = document.createElement('div');
            element.innerHTML = htmlContent;
            
            // Style the element properly for PDF generation
            element.style.width = '1000px';
            element.style.maxWidth = '1000px';
            element.style.minWidth = '1000px';
            element.style.background = '#ffffff';
            element.style.padding = '20px';
            element.style.color = '#000000';
            element.style.fontSize = '12px';
            element.style.lineHeight = '1.5';
            element.style.visibility = 'visible';
            element.style.opacity = '1';
            element.style.overflow = 'visible';
            element.style.boxSizing = 'border-box';
            element.style.fontFamily = 'Arial, sans-serif';
            
            // Create a wrapper positioned off-screen but still renderable by html2canvas
            // This ensures it's completely hidden from view but html2canvas can still capture it
            const wrapper = document.createElement('div');
            wrapper.style.position = 'absolute';
            wrapper.style.left = '-20000px';
            wrapper.style.top = '0';
            wrapper.style.width = '1000px';
            wrapper.style.height = 'auto';
            wrapper.style.overflow = 'visible';
            wrapper.style.zIndex = '-99999';
            wrapper.style.pointerEvents = 'none';
            wrapper.style.visibility = 'hidden';
            wrapper.style.opacity = '0';
            wrapper.style.clip = 'rect(0, 0, 0, 0)';
            wrapper.appendChild(element);
            document.body.appendChild(wrapper);
            
            // Ensure element is properly styled and in document flow
            element.style.position = 'relative';
            element.style.display = 'block';
            element.style.margin = '0';
            element.style.border = 'none';
            element.style.overflow = 'visible';
            element.style.height = 'auto';
            element.style.minHeight = 'auto';

            // Wait for DOM to be ready
            await new Promise(resolve => setTimeout(resolve, 100));

            // Wait for images to load with proper error handling
            const images = element.querySelectorAll('img');
            if (images.length > 0) {
                await Promise.all(Array.from(images).map(img => {
                    return new Promise(resolve => {
                        if (img.complete && img.naturalWidth > 0) {
                            resolve();
                            return;
                        }
                        
                        // Set a timeout to prevent hanging
                        const timeout = setTimeout(() => {
                            console.warn('Image load timeout:', img.src);
                            resolve(); // Continue even if image fails
                        }, 5000);
                        
                        img.onload = () => {
                            clearTimeout(timeout);
                            resolve();
                        };
                        img.onerror = () => {
                            clearTimeout(timeout);
                            console.warn('Image load error:', img.src);
                            resolve(); // Continue even if image fails
                        };
                    });
                }));
            }

            // Wait for rendering - ensure content is fully rendered
            await new Promise(resolve => {
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        setTimeout(() => {
                            // Force multiple reflows to ensure rendering
                            const height1 = element.offsetHeight;
                            const height2 = element.scrollHeight;
                            const width1 = element.offsetWidth;
                            console.log('Element dimensions:', { height1, height2, width1 });
                            resolve();
                        }, 800); // Increased wait time
                    });
                });
            });

            const fileBase = adminSlugifyFileName(student.name || student.full_name || 'student');
            const opt = {
                margin: [0.5, 0.5, 0.5, 0.5],
                filename: `${fileBase}_Resume.pdf`,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { 
                    scale: 2, 
                    useCORS: true,
                    logging: false,
                    letterRendering: true,
                    allowTaint: true,
                    windowWidth: 1000,
                    width: 1000,
                    height: Math.max(element.scrollHeight, element.offsetHeight, 1000),
                    x: 0,
                    y: 0,
                    scrollX: 0,
                    scrollY: 0,
                    backgroundColor: '#ffffff',
                    removeContainer: false,
                    imageTimeout: 15000,
                    onclone: function(clonedDoc) {
                        // Ensure cloned element is visible for capture
                        const clonedElement = clonedDoc.querySelector('div[style*="width: 1000px"]');
                        if (clonedElement) {
                            clonedElement.style.visibility = 'visible';
                            clonedElement.style.opacity = '1';
                            clonedElement.style.position = 'relative';
                            clonedElement.style.left = '0';
                            clonedElement.style.top = '0';
                        }
                    }
                },
                jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' },
                pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
            };

            return new Promise((resolve, reject) => {
                try {
                    console.log('Starting PDF generation for:', student.name || student.full_name);
                    const worker = html2pdf().set(opt).from(element);
                    
                    if (options.save) {
                        worker.save().then(() => {
                            console.log('PDF saved successfully');
                            if (wrapper.parentNode) {
                                document.body.removeChild(wrapper);
                            }
                            resolve();
                        }).catch(err => {
                            console.error('PDF save error:', err);
                            if (wrapper.parentNode) {
                                document.body.removeChild(wrapper);
                            }
                            reject(err);
                        });
                    } else {
                        // Generate PDF as blob for ZIP download
                        // Use outputPdf('blob') which directly returns a blob
                        worker.outputPdf('blob').then(blob => {
                            console.log('PDF generated as blob, size:', blob.size);
                            if (wrapper.parentNode) {
                                document.body.removeChild(wrapper);
                            }
                            resolve(blob);
                        }).catch(err => {
                            console.error('PDF generation error:', err);
                            // Fallback: try toPdf().get('pdf') method
                            try {
                        worker.toPdf().get('pdf').then(pdf => {
                                    if (pdf && typeof pdf.output === 'function') {
                            const blob = pdf.output('blob');
                                        console.log('PDF generated via fallback, blob size:', blob.size);
                                        if (wrapper.parentNode) {
                                            document.body.removeChild(wrapper);
                            }
                            resolve(blob);
                                    } else {
                                        throw new Error('PDF object is invalid');
                                    }
                                }).catch(err2 => {
                                    console.error('Fallback PDF generation error:', err2);
                                    if (wrapper.parentNode) {
                                        document.body.removeChild(wrapper);
                                    }
                                    reject(new Error('PDF generation failed: ' + err2.message));
                                });
                            } catch (err3) {
                                console.error('PDF generation exception:', err3);
                                if (wrapper.parentNode) {
                                    document.body.removeChild(wrapper);
                                }
                                reject(new Error('PDF generation failed: ' + err3.message));
                            }
                        });
                    }
                } catch (err) {
                    console.error('PDF generation exception:', err);
                    if (wrapper.parentNode) {
                        document.body.removeChild(wrapper);
                    }
                    reject(new Error('PDF generation error: ' + err.message));
                }
            });
        }

        async function downloadAdminStudentProfile(studentId, fallbackName) {
            console.log('Downloading student profile:', studentId);
            showNotification('Generating PDF... Please wait.', 'info', 3000);
            try {
                const student = await fetchAdminStudentDetails(studentId);
                console.log('Student data loaded:', student ? 'Yes' : 'No');
                console.log('Student data keys:', student ? Object.keys(student) : 'No student');
                
                if (!student) {
                    throw new Error('Student data not found');
                }
                
                // Verify critical fields exist
                console.log('Student name:', student.name || student.full_name);
                console.log('Student email:', student.email);
                console.log('Student skills:', student.skills);
                console.log('Student work_experience:', student.work_experience);
                console.log('Student specialization:', student.specialization);
                
                const displayName = student.name || student.full_name || fallbackName || 'Student';
                console.log('Generating PDF for:', displayName);
                
                // Build HTML to verify content
                const testHtml = buildAdminResumeHTML(student);
                console.log('Generated HTML length:', testHtml.length);
                console.log('HTML contains name:', testHtml.includes(displayName));
                console.log('HTML contains email:', testHtml.includes(student.email || ''));
                
                await generateAdminPDFFromStudent(student, { save: true });
                console.log('PDF generated successfully');
                showNotification('PDF downloaded successfully!', 'success');
            } catch (error) {
                console.error('Download error:', error);
                console.error('Error stack:', error.stack);
                showError('Failed to download PDF: ' + error.message);
            }
        }

        function showAdminDownloadFormatModal() {
            if (!adminCurrentFilteredStudents.length) {
                showError('Please load students before downloading.');
                return;
            }

            // Directly download PDF ZIP without showing modal
            downloadAdminFilteredAsPDF();
        }

        function handleAdminDownloadOptionClick(event) {
            event.preventDefault();
            event.stopPropagation();
            const action = event.currentTarget.getAttribute('data-download-action');
            if (action === 'pdf') {
                downloadAdminFilteredAsPDF();
            } else if (action === 'excel') {
                downloadAdminFilteredAsExcel();
            }
        }

        async function downloadAdminFilteredAsPDF() {
            // Remove any existing modal if present
            const existingModal = document.getElementById('adminDownloadFormatModal');
            if (existingModal) {
                const modal = bootstrap.Modal.getInstance(existingModal);
            if (modal) modal.hide();
            }

            if (!adminCurrentFilteredStudents.length) {
                showError('No students to download');
                return;
            }

            showNotification('Generating PDFs... This may take a moment.', 'info', 4000);

            try {
                await adminEnsureHtml2PdfLoaded();
                await adminEnsureJSZipLoaded();

                const zip = new JSZip();
                for (const student of adminCurrentFilteredStudents) {
                    const studentId = student.student_id || student.id;
                    if (!studentId) continue;
                    const studentDetails = await fetchAdminStudentDetails(studentId);
                    const studentName = studentDetails.name || studentDetails.full_name || 'Student';
                    const blob = await generateAdminPDFFromStudent(studentDetails, { save: false });
                    const filename = `${adminSlugifyFileName(studentName)}_Resume.pdf`;
                    zip.file(filename, blob);
                }

                const zipBlob = await zip.generateAsync({ type: 'blob' });
                const url = window.URL.createObjectURL(zipBlob);
                const link = document.createElement('a');
                link.href = url;
                link.download = `Filtered_Students_${Date.now()}.zip`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                window.URL.revokeObjectURL(url);
                showNotification(`Downloaded ${adminCurrentFilteredStudents.length} student profiles as PDF (ZIP)!`, 'success', 4000);
            } catch (error) {
                console.error('PDF ZIP error:', error);
                showError('Failed to download PDFs: ' + error.message);
            }
        }

        function downloadAdminFilteredAsExcel() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('adminDownloadFormatModal'));
            if (modal) modal.hide();

            if (!adminCurrentFilteredStudents.length) {
                showError('No students to download');
                return;
            }

            const headers = [
                'Name', 'Email', 'CMS ID', 'Degree Program', 'Major', 'Gender',
                'CGPA', 'City', 'Contact', 'Date of Birth', 'Specialization',
                'Skills', 'Scholastics', 'Work Experience', 'Projects',
                'Achievements', 'Certifications', 'Extra Curricular', 'Interests'
            ];

            const rows = [headers.join(',')];
            adminCurrentFilteredStudents.forEach(student => {
                const skills = adminFormatTalentList(student.skills).join('; ');
                const scholastics = adminFormatResumeText(student.scholastics);
                const workExp = adminFormatResumeText(student.work_experience);
                const projects = adminFormatResumeText(student.major_projects);
                const achievements = adminFormatResumeText(student.achievements);
                const certifications = adminFormatResumeText(student.certifications);
                const extra = adminFormatResumeText(student.extra_curricular);
                const interests = adminFormatResumeText(student.interests);
                const dob = student.date_of_birth ? new Date(student.date_of_birth).toISOString().split('T')[0] : 'N/A';
                const row = [
                    student.name || student.full_name || 'N/A',
                    student.email || 'N/A',
                    student.cms_id || 'N/A',
                    student.degree_program || 'N/A',
                    student.major || 'N/A',
                    student.gender || 'N/A',
                    student.cgpa ? Number(student.cgpa).toFixed(2) : 'N/A',
                    student.city || student.current_town || student.home_town || 'N/A',
                    student.contact_number || 'N/A',
                    dob,
                    student.specialization || 'N/A',
                    skills || 'N/A',
                    scholastics || 'N/A',
                    workExp || 'N/A',
                    projects || 'N/A',
                    achievements || 'N/A',
                    certifications || 'N/A',
                    extra || 'N/A',
                    interests || 'N/A'
                ].map(value => `"${String(value ?? '').replace(/"/g, '""')}"`);
                rows.push(row.join(','));
            });

            const csvContent = rows.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `Filtered_Students_${Date.now()}.csv`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
            showNotification('Excel (CSV) downloaded successfully!', 'success');
        }

        // Expose functions for inline handlers
        window.loadAdminTalentStudents = loadAdminTalentStudents;
        window.resetAdminTalentFilters = resetAdminTalentFilters;
        window.openAdminStudentResume = openAdminStudentResume;
        window.downloadAdminStudentProfile = downloadAdminStudentProfile;
        window.showAdminDownloadFormatModal = showAdminDownloadFormatModal;
        window.downloadAdminFilteredAsPDF = downloadAdminFilteredAsPDF;
        window.downloadAdminFilteredAsExcel = downloadAdminFilteredAsExcel;
    </script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
            --success-color: #059669;
            --warning-color: #d97706;
            --danger-color: #dc2626;
            --info-color: #0891b2;
            --dark-color: #111827;
            --light-color: #f9fafb;
            --border-color: #e5e7eb;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --text-light: #9ca3af;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-success: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            --gradient-warning: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            --gradient-danger: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            --gradient-info: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
        }

        body {
            background: #f8fafc;
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%);
            color: var(--text-primary);
            min-height: 100vh;
            font-weight: 400;
            line-height: 1.6;
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow-lg);
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logo:hover {
            transform: translateY(-2px);
            color: var(--secondary-color);
        }

        .logo img {
            width: 50px;
            height: 50px;
            border-radius: 16px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .logo:hover img {
            transform: scale(1.05);
            box-shadow: var(--shadow-lg);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: background 0.3s;
        }

        .notification-bell:hover {
            background: var(--light-color);
        }

        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 999px;
            transition: background 0.3s;
            position: relative;
            z-index: 1001;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-menu:focus-visible {
            outline: 2px solid rgba(255, 255, 255, 0.4);
            outline-offset: 2px;
        }

        .user-menu:hover {
            background: var(--light-color);
        }
        
        .user-menu .dropdown-menu {
            z-index: 10001 !important;
            display: none;
        }

        .user-menu .dropdown-menu.show {
            display: block !important;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
            color: white;
            font-weight: 600;
            font-size: 16px;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .user-name {
            font-weight: 500;
            color: var(--text-primary);
            white-space: nowrap;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 100px;
            bottom: 0;
            width: 280px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow-xl);
            overflow-y: auto;
            z-index: 999;
            border-right: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 0 24px 24px 0;
            margin: 1rem 0;
        }

        .nav-menu {
            padding: 2rem 0;
        }

        /* Expandable Section Styles */
        .nav-section {
            margin: 0.5rem 0;
        }

        .nav-section-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 2rem;
            margin: 0.5rem 1rem;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 16px;
            font-weight: 600;
            position: relative;
            background: rgba(37, 99, 235, 0.05);
            border: 1px solid rgba(37, 99, 235, 0.1);
        }

        .nav-section-header:hover {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary-color);
            transform: translateX(5px);
        }

        .nav-section-header.active {
            background: rgba(37, 99, 235, 0.15);
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .nav-section-arrow {
            margin-left: auto;
            transition: transform 0.3s ease;
            font-size: 0.875rem;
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
        }

        .nav-section-items.expanded {
            max-height: 1000px;
            opacity: 1;
            padding: 0.5rem 0;
        }

        .nav-sub-item {
            padding-left: 3.5rem !important;
            margin: 0.25rem 1rem !important;
            font-weight: 400;
            font-size: 0.95rem;
            background: rgba(0, 0, 0, 0.02);
        }

        .nav-sub-item:hover {
            background: rgba(37, 99, 235, 0.08);
            transform: translateX(3px);
        }

        .nav-sub-item.active {
            background: rgba(37, 99, 235, 0.12);
            color: var(--primary-color);
            font-weight: 500;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 2rem;
            margin: 0.5rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 16px;
            position: relative;
            font-weight: 500;
            border: 1px solid transparent;
        }

        .nav-item:hover {
            background: rgba(37, 99, 235, 0.08);
            color: var(--primary-color);
            transform: translateX(8px);
            border-color: rgba(37, 99, 235, 0.1);
            box-shadow: var(--shadow);
        }

        .nav-item.active {
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.1) 0%, rgba(37, 99, 235, 0.05) 100%);
            color: var(--primary-color);
            font-weight: 600;
            border-color: rgba(37, 99, 235, 0.2);
            box-shadow: var(--shadow);
            transform: translateX(8px);
        }

        .nav-item i {
            width: 24px;
            text-align: center;
            font-size: 1.2rem;
            transition: all 0.3s ease;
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
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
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

        .nav-item:hover i {
            transform: scale(1.1);
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            margin-top: 120px;
            padding: 2rem;
            min-height: calc(100vh - 120px);
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 2rem;
            font-weight: bold;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: var(--text-secondary);
            font-size: 1rem;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 2rem;
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: var(--gradient-primary);
            border-radius: 24px 24px 0 0;
        }

        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: var(--shadow-xl);
            border-color: rgba(37, 99, 235, 0.1);
        }

        .stat-card.success::before {
            background: var(--gradient-success);
        }

        .stat-card.warning::before {
            background: var(--gradient-warning);
        }

        .stat-card.danger::before {
            background: var(--gradient-danger);
        }

        .stat-card.success {
            border-left-color: var(--success-color);
        }

        .stat-card.warning {
            border-left-color: var(--warning-color);
        }

        .stat-card.danger {
            border-left-color: var(--danger-color);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-title {
            font-size: 0.875rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.75rem;
            box-shadow: var(--shadow-lg);
            transition: all 0.3s ease;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .stat-icon.primary {
            background: var(--gradient-primary);
        }

        .stat-icon.success {
            background: var(--gradient-success);
        }

        .stat-icon.warning {
            background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);
        }

        .stat-icon.danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        /* Completed Internships Stat Cards */
        .stat-content {
            flex: 1;
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-change {
            font-size: 0.875rem;
            color: var(--success-color);
        }

        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .chart-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 2rem;
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.4s ease;
        }

        .chart-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
            border-color: rgba(37, 99, 235, 0.1);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .chart-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        /* Tables */
        .table-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: all 0.4s ease;
        }

        .table-section:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
            border-color: rgba(37, 99, 235, 0.1);
        }

        .table-header {
            padding: 2rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.02) 0%, rgba(37, 99, 235, 0.01) 100%);
        }

        .table-controls {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .status-filter {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: white;
            color: var(--text-primary);
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .status-filter:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
        }

        .table-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--light-color);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .search-box input {
            border: none;
            background: none;
            outline: none;
            width: 200px;
        }
        
        .search-controls {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .filter-select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: white;
            font-size: 14px;
            color: #333;
            min-width: 120px;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.2);
        }
        
        /* Badge Styles */
        .department-badge, .program-badge, .semester-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            background: #f0f4ff;
            color: #667eea;
            border: 1px solid #e0e7ff;
        }
        
        .reference-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .reference-badge.cdc {
            background: #e8f5e8;
            color: #28a745;
            border: 1px solid #c3e6c3;
        }
        .reference-badge.own {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .status-badge.approved {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-badge.rejected {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .table-container {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            background: white;
        }

        table {
            width: 100%;
            min-width: 800px;
            border-collapse: collapse;
            background: white;
        }

        th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 10;
            white-space: nowrap;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-secondary);
            white-space: nowrap;
        }

        tr:hover {
            background: var(--light-color);
        }
        
        /* Enhanced Search Controls */
        .search-controls {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }
        
        .filter-controls {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: white;
            font-size: 14px;
            color: #333;
            min-width: 120px;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.2);
        }
        
        /* Action Buttons Enhancement */
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            min-height: 32px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .btn-view {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .btn-view:hover {
            background: #bbdefb;
        }
        
        .btn-approve {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .btn-approve:hover {
            background: #c8e6c9;
        }
        
        .btn-reject {
            background: #ffebee;
            color: #c62828;
        }
        .btn-reject:hover {
            background: #ffcdd2;
        }
        .btn-download {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .btn-download:hover {
            background: #c8e6c9;
        }
        
        /* Download Controls */
        .download-controls {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #e9ecef;
        }
        
        .download-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .download-buttons .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* Performance Badges */
        .performance-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .performance-badge.excellent {
            background: #d4edda;
            color: #155724;
        }
        
        .performance-badge.very-good {
            background: #cce7ff;
            color: #004085;
        }
        
        .performance-badge.good {
            background: #fff3cd;
            color: #856404;
        }
        
        .performance-badge.average {
            background: #f8d7da;
            color: #721c24;
        }
        
        .performance-badge.poor {
            background: #f5c6cb;
            color: #721c24;
        }
        
        .performance-badge.outstanding {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .performance-badge.above-average {
            background: #d4edda;
            color: #155724;
        }
        
        .performance-badge.satisfactory {
            background: #fff3cd;
            color: #856404;
        }
        
        .performance-badge.below-average {
            background: #f8d7da;
            color: #721c24;
        }
        
        .performance-badge.unsatisfactory {
            background: #f5c6cb;
            color: #721c24;
        }
        
        .performance-badge.unknown {
            background: #e2e3e5;
            color: #6c757d;
        }
        
        .btn-send {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .btn-send:hover {
            background: #ffe0b2;
        }
        
        .btn-sent {
            background: #f3e5f5;
            color: #7b1fa2;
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

         .performance-badge {
             padding: 0.25rem 0.75rem;
             border-radius: 20px;
             font-size: 0.75rem;
             font-weight: 500;
             text-transform: capitalize;
         }

         .performance-outstanding {
             background: #dcfce7;
             color: #166534;
         }

         .performance-above-average {
             background: #dbeafe;
             color: #1e40af;
         }

         .performance-satisfactory {
             background: #fef3c7;
             color: #92400e;
         }

         .performance-below-average {
             background: #fed7aa;
             color: #ea580c;
         }

         .performance-unsatisfactory {
             background: #fee2e2;
             color: #dc2626;
         }

         .performance-unknown {
             background: #f3f4f6;
             color: #6b7280;
         }

         /* Completed Internship Modal Styles */
         .large-modal {
             max-width: 900px;
             width: 90%;
         }

         .internship-details-grid {
             display: grid;
             gap: 1.5rem;
         }

         .detail-section {
             background: #f8f9fa;
             border-radius: 8px;
             padding: 1.5rem;
             border-left: 4px solid var(--primary-color);
         }

         .detail-section h3 {
             margin: 0 0 1rem 0;
             color: var(--primary-color);
             font-size: 1.1rem;
             display: flex;
             align-items: center;
             gap: 0.5rem;
         }

         .detail-grid {
             display: grid;
             grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
             gap: 1rem;
         }

         .detail-item {
             display: flex;
             flex-direction: column;
             gap: 0.25rem;
         }

         .detail-item label {
             font-weight: 600;
             color: #374151;
             font-size: 0.875rem;
         }

         .detail-item span {
             color: #1f2937;
             font-size: 0.95rem;
         }

         .completion-summary {
             background: #f0f9ff;
             border-left-color: #0ea5e9;
         }

         .completion-checklist {
             display: flex;
             flex-direction: column;
             gap: 0.75rem;
         }

         .completion-item {
             display: flex;
             align-items: center;
             gap: 0.75rem;
             padding: 0.75rem;
             background: white;
             border-radius: 6px;
             border: 1px solid #e5e7eb;
         }

         .completion-item.completed {
             border-color: #10b981;
             background: #f0fdf4;
         }

         .completion-item.completed i {
             color: #10b981;
         }

         .completion-item span {
             font-weight: 500;
         }

         /* Page title icon styling */
         .page-title i {
             margin-right: 0.5rem;
             color: var(--primary-color);
         }

         .status-expired {
             background: #fef2f2;
             color: #dc2626;
         }

        .action-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .action-btn:hover::before {
            left: 100%;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background: var(--gradient-secondary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-success {
            background: var(--gradient-success);
            color: white;
            border: none;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            filter: brightness(1.1);
        }

        .btn-danger {
            background: var(--gradient-danger);
            color: white;
            border: none;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            filter: brightness(1.1);
        }

        .btn-info {
            background: #0dcaf0;
            color: white;
        }

        .btn-warning {
            background: var(--warning-color);
            color: white;
        }

        .rating {
            color: #fbbf24;
            font-size: 0.875rem;
        }

        .filter-buttons {
            display: flex;
            gap: 0.5rem;
            margin-left: 1rem;
        }

        .filter-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
            transition: all 0.3s;
        }

        .filter-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .filter-btn:hover {
            background: var(--light-color);
        }

        /* Content Sections */
        .content-section {
            display: none;
        }
        
        .content-section.active {
            display: block;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 0.875rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        /* Text Colors */
        .text-primary { color: var(--primary-color); }
        .text-success { color: var(--success-color); }
        .text-warning { color: var(--warning-color); }
        .text-danger { color: var(--danger-color); }
        
        /* Responsive Sidebar Toggle */
        .sidebar-toggle {
            display: none;
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 1rem;
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
            display: none;
        }
        
        @media (max-width: 1024px) {
            .sidebar-toggle {
                display: block;
            }
            
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
 
            .sidebar.open {
                transform: translateX(0);
            }
 
            .main-content {
                margin-left: 0;
            }
 
            .charts-section {
                grid-template-columns: 1fr;
            }
            
            .notification-dropdown {
                right: -50px;
                min-width: 250px;
            }
            
            .user-menu .dropdown-menu {
                right: -20px;
                min-width: 150px;
            }
        }
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .header {
                padding: 1rem;
                flex-wrap: wrap;
            }

            .main-content {
                padding: 1rem;
                margin-top: 80px;
            }
            
            .table-container {
                margin: 0 -1rem;
                border-radius: 0;
                box-shadow: none;
            }
            
            table {
                min-width: 600px;
                font-size: 0.875rem;
            }
            
            th, td {
                padding: 0.75rem 0.5rem;
                white-space: nowrap;
            }
            
            .search-controls {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            
            .filter-controls {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            
            .filter-select {
                width: 100%;
                min-width: auto;
            }
            
            .search-box {
                width: 100%;
            }
            
            .search-box input {
                width: 100%;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 4px;
                align-items: stretch;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
                padding: 8px 12px;
                font-size: 13px;
                min-height: 36px;
            }
            
            .header-right {
                gap: 0.5rem;
                flex-wrap: wrap;
            }
            
            .user-menu .user-name {
                display: none;
            }
            
            .notification-dropdown {
                right: -100px;
                min-width: 200px;
                max-width: 90vw;
            }
            
            .modal-dialog {
                margin: 0.5rem;
                max-width: calc(100% - 1rem);
            }
            
            .col-md-6 {
                flex: 0 0 100%;
                max-width: 100%;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .page-subtitle {
                font-size: 0.875rem;
            }

            .sidebar {
                width: 100%;
                border-radius: 0;
                margin: 0;
                top: 60px;
            }
        }
        @media (max-width: 480px) {
            .main-content {
                padding: 0.5rem;
            }

            .header {
                padding: 0.5rem;
            }

            .header-left h1 {
                font-size: 1.25rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-number {
                font-size: 1.5rem;
            }

            .stat-label {
                font-size: 0.75rem;
            }

            table {
                min-width: 500px;
                font-size: 0.75rem;
            }

            th, td {
                padding: 0.5rem 0.25rem;
            }
            
            .search-controls {
                gap: 8px;
            }
            
            .filter-controls {
                gap: 6px;
            }
            
            .action-btn {
                padding: 6px 10px;
                font-size: 12px;
                min-height: 32px;
            }

            .status-badge {
                padding: 0.125rem 0.375rem;
                font-size: 0.625rem;
            }

            .table-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .table-controls {
                flex-direction: column;
                gap: 0.5rem;
            }

            .status-filter {
                width: 100%;
            }

            .search-box {
                width: 100%;
            }

            .modal-dialog {
                margin: 0.25rem;
                max-width: calc(100% - 0.5rem);
            }

            .modal-content {
                padding: 1rem;
            }
        }

        /* Loading */
        .loading {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            color: var(--text-secondary);
        }

        .spinner {
            border: 2px solid var(--border-color);
            border-top: 2px solid var(--primary-color);
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
            margin-right: 0.5rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal.show {
            display: block;
        }

        .modal-dialog {
            position: relative;
            width: auto;
            max-width: 800px;
            margin: 1.75rem auto;
        }

        .modal-content {
            position: relative;
            display: flex;
            flex-direction: column;
            width: 100%;
            background-color: #fff;
            border-radius: 0.375rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
        }

        .modal-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 500;
        }

        .btn-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6c757d;
        }

        .btn-close:hover {
            color: #000;
        }

        .modal-body {
            position: relative;
            flex: 1 1 auto;
            padding: 1rem;
        }

        .modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 1rem;
            border-top: 1px solid #dee2e6;
            gap: 0.5rem;
        }
        /* Registration Form Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        }
        .modal-overlay .modal-content {
            background: white;
            border-radius: 15px;
            max-width: 800px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .modal-overlay .modal-header {
            padding: 20px 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-overlay .modal-header h3 {
            margin: 0;
            color: #333;
            font-size: 1.5rem;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: #f5f5f5;
            color: #333;
        }

        .modal-overlay .modal-body {
            padding: 30px;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section h4 {
            color: #1a569a;
            margin-bottom: 15px;
            font-size: 1.2rem;
            border-bottom: 2px solid #1a569a;
            padding-bottom: 5px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
        }

        .form-grid div {
            padding: 10px;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid #1a569a;
        }

        .form-grid .full-width {
            grid-column: 1 / -1;
        }

        .form-grid strong {
            color: #333;
            margin-right: 8px;
        }

        .modal-overlay .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #eee;
            background: #f8fafc;
            border-radius: 0 0 15px 15px;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }

        .btn {
            display: inline-block;
            padding: 0.375rem 0.75rem;
            margin-bottom: 0;
            font-size: 1rem;
            font-weight: 400;
            line-height: 1.5;
            text-align: center;
            text-decoration: none;
            vertical-align: middle;
            cursor: pointer;
            border: 1px solid transparent;
            border-radius: 0.375rem;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .btn-success {
            color: #fff;
            background-color: #198754;
            border-color: #198754;
        }

        .btn-success:hover {
            background-color: #157347;
            border-color: #146c43;
        }

        .btn-danger {
            color: #fff;
            background-color: #dc3545;
            border-color: #dc3545;
        }

        .btn-danger:hover {
            background-color: #bb2d3b;
            border-color: #b02a37;
        }

        .btn-secondary {
            color: #fff;
            background-color: #6c757d;
            border-color: #6c757d;
        }

        .btn-secondary:hover {
            background-color: #5c636a;
            border-color: #565e64;
        }
        
        .btn-send {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
        }
        
        .btn-sent {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: not-allowed;
            opacity: 0.7;
        }
        
        .btn-resend {
            background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .btn-resend:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(217, 119, 6, 0.3);
        }
        
        .feedback-scores {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .score-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid #2563eb;
        }
        
        .score-label {
            font-weight: 500;
            color: #374151;
        }
        
        .score-value {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .score-value.excellent, .score-value.outstanding, .score-value.superior {
            background: #d1fae5;
            color: #065f46;
        }
        
        .score-value.very-good, .score-value.above-average {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .score-value.good, .score-value.acceptable, .score-value.satisfactory {
            background: #fef3c7;
            color: #92400e;
        }
        
        .score-value.average, .score-value.below-average {
            background: #fed7aa;
            color: #ea580c;
        }
        
        .score-value.poor, .score-value.unsatisfactory, .score-value.below-expectations {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .score-value.needs-more-attention {
            background: #f3f4f6;
            color: #6b7280;
        }
        
        .score-value.not-observed {
            background: #e5e7eb;
            color: #9ca3af;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            margin-right: -0.75rem;
            margin-left: -0.75rem;
        }

        .col-md-6 {
            flex: 0 0 50%;
            max-width: 50%;
            padding-right: 0.75rem;
            padding-left: 0.75rem;
        }

        .hr {
            margin: 1rem 0;
            border: 0;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        /* Notification Dropdown */
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: var(--shadow-lg);
            min-width: 300px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            transition: background 0.3s;
        }

        .notification-item:hover {
            background: var(--light-color);
        }

        .notification-item.unread {
            background: #f0f9ff;
            border-left: 3px solid var(--primary-color);
        }

        .notification-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .notification-message {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }

        .notification-time {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        /* Notifications Container - Prevent Overflow */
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
            background: #f1f1f1;
            border-radius: 10px;
        }

        #notificationsContainer::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }

        #notificationsContainer::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        /* Preview Modal Styles */
        .modal-dialog {
            max-height: 90vh;
            z-index: 1060;
        }

        .modal-content {
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            z-index: 1060;
        }

        .modal-body {
            overflow-y: auto;
            max-height: calc(90vh - 120px);
            padding: 1.5rem;
        }

        .modal-footer {
            flex-shrink: 0;
            border-top: 1px solid #dee2e6;
            padding: 1rem 1.5rem;
        }

        .modal-backdrop {
            z-index: 1055;
        }

        /* Alert Notification Styles */
        .alert-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            max-width: 500px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            animation: slideInRight 0.3s ease-out;
        }

        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .alert-error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        .alert-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .alert-content {
            display: flex;
            align-items: center;
            padding: 16px 20px;
            gap: 12px;
        }

        .alert-content i:first-child {
            font-size: 20px;
            flex-shrink: 0;
        }

        .alert-content span {
            flex: 1;
            font-weight: 500;
        }

        .alert-close {
            background: none;
            border: none;
            color: inherit;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: background-color 0.2s;
            flex-shrink: 0;
        }

        .alert-close:hover {
            background-color: rgba(255, 255, 255, 0.2);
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

        .internship-preview h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .internship-preview p {
            margin-bottom: 0.75rem;
            color: var(--text-secondary);
        }

        .internship-preview .company-name {
            font-size: 1.1rem;
            color: var(--text-primary);
        }

        .internship-preview .description,
        .internship-preview .requirements {
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }

        .internship-preview .description h5,
        .internship-preview .requirements h5 {
            color: var(--primary-color);
            margin-bottom: 0.75rem;
        }

        .internship-preview .description p,
        .internship-preview .requirements p {
            white-space: pre-wrap;
            line-height: 1.6;
        }

        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.5);
        }
        /* Admin Talent Directory */
        .admin-talent-wrapper {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 28px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(1, 28, 56, 0.1);
            border: 1px solid rgba(1, 28, 56, 0.08);
        }

        .admin-talent-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
        }

        .admin-talent-filters .filter-control {
            flex: 1 1 200px;
            display: flex;
            flex-direction: column;
            font-size: 0.9rem;
        }

        .admin-talent-filters label {
            font-weight: 600;
            margin-bottom: 6px;
            color: #0f172a;
        }

        .admin-talent-filters select,
        .admin-talent-filters input {
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #0f172a;
        }

        .admin-talent-summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
            color: #475569;
            font-size: 0.95rem;
        }

        .admin-talent-summary button {
            margin-left: auto;
        }

        .admin-talent-results {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
        }

        .internship-tab-panel {
            display: none;
            animation: fadeIn 0.2s ease;
        }

        .internship-tab-panel.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .admin-talent-card {
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 16px;
            padding: 20px;
            background: #fff;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .admin-talent-card .profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-talent-card img {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e2e8f0;
        }

        .admin-talent-card h4 {
            margin: 0;
            font-size: 1.1rem;
            color: #0f172a;
        }

        .admin-talent-meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            font-size: 0.85rem;
            color: #475569;
        }

        .admin-talent-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .admin-badge-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .admin-badge-list span {
            background: rgba(13, 202, 240, 0.15);
            color: #0369a1;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 0.8rem;
        }

        .admin-talent-actions {
            margin-top: auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .admin-talent-empty,
        .admin-talent-error {
            padding: 40px;
            text-align: center;
            color: #475569;
            border: 1px dashed #cbd5f5;
            border-radius: 16px;
            background: #f8fafc;
        }

        /* Admin Student Resume Modal - Ensure scrollable and clickable */
        #adminStudentResumeModal {
            z-index: 1055 !important;
        }

        #adminStudentResumeModal .modal-dialog {
            margin: 1.75rem auto !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-height: calc(100% - 3.5rem);
        }

        #adminStudentResumeModal .modal-dialog-scrollable {
            max-height: 90vh;
            display: flex;
            flex-direction: column;
        }

        #adminStudentResumeModal .modal-dialog-scrollable .modal-content {
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            margin: auto;
        }

        #adminStudentResumeModal .modal-body {
            overflow-y: auto !important;
            overflow-x: hidden !important;
            -webkit-overflow-scrolling: touch;
            max-height: calc(90vh - 120px);
            padding: 15px !important;
            pointer-events: auto !important;
        }

        #adminStudentResumeModal .modal-header,
        #adminStudentResumeModal .modal-footer {
            pointer-events: auto !important;
            flex-shrink: 0;
        }

        #adminStudentResumeModal .btn-close,
        #adminStudentResumeModal .btn {
            pointer-events: auto !important;
            cursor: pointer !important;
        }

        /* Ensure modal backdrop doesn't block interactions */
        .modal-backdrop.show {
            z-index: 1050 !important;
            pointer-events: auto !important;
        }

        /* Responsive grid for modal content */
        @media (max-width: 768px) {
            #adminStudentResumeModal .modal-body div[style*="grid-template-columns: repeat(2, 1fr)"] {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <!-- <img src="/assets/images/sukkur-iba-logo.png" alt="Sukkur IBA University" style="height:40px;border-radius:8px;"> -->
            <span>Admin Dashboard</span>
        </div>
        <div class="header-right">
            <div class="notification-bell" id="notificationBell">
                <i class="fas fa-bell"></i>
                <span class="notification-badge" id="notificationCount">0</span>
                <div class="notification-dropdown" id="notificationDropdown">
                    <div class="notification-item">
                        <div class="notification-title">Loading notifications...</div>
                    </div>
                </div>
            </div>
            <div class="user-menu" id="userMenu" tabindex="0" aria-haspopup="true" aria-expanded="false" onclick="event.stopPropagation(); toggleUserDropdown();" onkeydown="handleUserMenuKey(event)">
                <div class="user-avatar" id="adminAvatar">A</div>
                <span class="user-name" id="adminNameDisplay">Admin</span>
                <i class="fas fa-chevron-down" style="margin-left: 6px; font-size: 12px;"></i>
                <div class="dropdown-menu" id="userDropdown" style="display: none; position: absolute; top: 50px; right: 0; background-color: white; border: 1px solid #ddd; border-radius: 8px; box-shadow: 0px 4px 12px rgba(0,0,0,0.15); min-width: 180px; z-index: 10001; overflow: hidden;" onclick="event.stopPropagation();">
                    <a href="#profile" onclick="showSection('profile'); toggleUserDropdown(false);" style="display: flex; align-items: center; gap: 8px; padding: 12px 16px; text-decoration: none; color: #333; font-size: 14px;">
                        <i class="fas fa-user"></i> Profile
                    </a>
                    <hr style="margin: 0; border: none; border-top: 1px solid #eee;">
                    <button type="button" onclick="toggleUserDropdown(false); logout();" style="display: flex; align-items: center; gap: 8px; width: 100%; padding: 12px 16px; background: none; border: none; text-align: left; font-size: 14px; color: #e74c3c; cursor: pointer;">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Notification Banner -->
    <div id="adminNotificationBanner" class="notification-banner admin-banner" style="display: none;">
        <div class="banner-content">
            <i class="fas fa-bell banner-icon"></i>
            <div class="banner-text">
                <strong id="adminBannerTitle">New Notification</strong>
                <span id="adminBannerMessage">You have a new notification</span>
            </div>
            <button class="banner-close" onclick="closeAdminNotificationBanner()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="nav-menu">
            <a href="#dashboard" class="nav-item active" data-section="dashboard">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="#find-students" class="nav-item" data-section="find-students">
                <i class="fas fa-user-graduate"></i>
                <span>Find Students</span>
            </a>
            <a href="#reference-letters" class="nav-item" data-section="reference-letters">
                <i class="fas fa-envelope-open-text"></i>
                <span>Reference Letters</span>
            </a>
            
            <!-- Social Internship Section -->
            <div class="nav-section">
                <div class="nav-section-header" data-section-toggle="social-internship">
                    <i class="fas fa-hands-helping"></i>
                    <span>Social Internship</span>
                    <i class="fas fa-chevron-down nav-section-arrow"></i>
                </div>
                <div class="nav-section-items" id="social-internship-items">
                    <a href="#registration-forms" class="nav-item nav-sub-item" data-section="registration-forms">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Registration Forms</span>
                    </a>
                    <a href="#feedback-management" class="nav-item nav-sub-item" data-section="feedback-management">
                        <i class="fas fa-comments"></i>
                        <span>Supervisor Feedback</span>
                    </a>
                    <a href="#certificates" class="nav-item nav-sub-item" data-section="certificates">
                        <i class="fas fa-certificate"></i>
                        <span>Student Certificates</span>
                    </a>
                    <a href="#completedInternships" class="nav-item nav-sub-item" data-section="completedInternships">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Completed Internships</span>
                    </a>
                </div>
            </div>

            <!-- Corporate Internship Section -->
            <div class="nav-section">
                <div class="nav-section-header" data-section-toggle="corporate-internship">
                    <i class="fas fa-building"></i>
                    <span>Corporate Internship</span>
                    <i class="fas fa-chevron-down nav-section-arrow"></i>
                </div>
                <div class="nav-section-items" id="corporate-internship-items">
                    <a href="#registration-forms-corporate" class="nav-item nav-sub-item" data-section="registration-forms-corporate">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Registration Forms</span>
                    </a>
                    <a href="#feedback-management-corporate" class="nav-item nav-sub-item" data-section="feedback-management-corporate">
                        <i class="fas fa-user-tie"></i>
                        <span>Supervisor Feedback</span>
                    </a>
                    <a href="#certificates-corporate" class="nav-item nav-sub-item" data-section="certificates-corporate">
                        <i class="fas fa-certificate"></i>
                        <span>Student Certificates</span>
                    </a>
                    <a href="#completedInternshipsCorporate" class="nav-item nav-sub-item" data-section="completedInternshipsCorporate">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Completed Internships</span>
                    </a>
                </div>
            </div>

            <!-- Management Sections -->
            <a href="#companies" class="nav-item" data-section="companies">
                <i class="fas fa-building"></i>
                <span>Companies</span>
            </a>
            <div class="nav-section">
                <div class="nav-section-header" data-section-toggle="internships-section">
                <i class="fas fa-briefcase"></i>
                <span>Internships</span>
                    <i class="fas fa-chevron-down nav-section-arrow"></i>
                </div>
                <div class="nav-section-items" id="internships-section-items">
                    <a href="#internships" class="nav-item nav-sub-item" data-section="internships" data-internship-tab="activeInternshipsPanel">
                        <i class="fas fa-play-circle"></i>
                        <span>Active Internships</span>
                    </a>
                    <a href="#internships" class="nav-item nav-sub-item" data-section="internships" data-internship-tab="postInternshipPanel">
                        <i class="fas fa-plus-circle"></i>
                        <span>Post Internship</span>
                    </a>
                    <a href="#internships" class="nav-item nav-sub-item" data-section="internships" data-internship-tab="companyInternshipPanel">
                        <i class="fas fa-building"></i>
                        <span>Manage Company Internships</span>
                    </a>
                </div>
            </div>
            
            <!-- Other Sections -->
            <a href="#problem-reports" class="nav-item" data-section="problem-reports">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Problem Reports</span>
                <span id="problemReportsBadge" class="notification-badge" style="display: none;">0</span>
            </a>
            <a href="#notifications" class="nav-item" data-section="notifications">
                <i class="fas fa-bell"></i>
                <span>Notifications</span>
                <span id="notificationsBadge" class="notification-badge" style="display: none;">0</span>
            </a>
            <a href="#profile" class="nav-item" data-section="profile">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </div>
    </nav>
    <!-- Main Content -->
    <main class="main-content">
        <!-- Dashboard Section -->
        <section id="dashboard" class="content-section active">
            <div class="page-header">
                <h1 class="page-title">Dashboard Overview</h1>
                <p class="page-subtitle">Monitor and manage the entire internship platform</p>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Students</span>
                        <div class="stat-icon primary">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="totalStudents">0</div>
                    <div class="stat-change"></div>
                </div>

                <div class="stat-card success">
                    <div class="stat-header">
                        <span class="stat-title">Active Internships</span>
                        <div class="stat-icon success">
                            <i class="fas fa-briefcase"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="activeInternships">0</div>
                    <div class="stat-change"></div>
                </div>

                <!-- Pending Registration of Social -->
                <div class="stat-card warning">
                    <div class="stat-header">
                        <span class="stat-title">Pending Registration of Social</span>
                        <div class="stat-icon warning">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="pendingRegistrationsSocial">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>

                <!-- Pending Registration of Corporate -->
                <div class="stat-card primary">
                    <div class="stat-header">
                        <span class="stat-title">Pending Registration of Corporate</span>
                        <div class="stat-icon primary">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="pendingRegistrationsCorporate">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>

                <!-- Pending Certificate Approval of Social -->
                <div class="stat-card warning">
                    <div class="stat-header">
                        <span class="stat-title">Pending Certificate Approval of Social</span>
                        <div class="stat-icon warning">
                            <i class="fas fa-certificate"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="pendingCertificatesSocial">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>

                <!-- Pending Certificate Approval of Corporate -->
                <div class="stat-card warning">
                    <div class="stat-header">
                        <span class="stat-title">Pending Certificate Approval of Corporate</span>
                        <div class="stat-icon warning">
                            <i class="fas fa-certificate"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="pendingCertificatesCorporate">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>

                <!-- Complete Corporate Internship -->
                <div class="stat-card success">
                    <div class="stat-header">
                        <span class="stat-title">Complete Corporate Internship</span>
                        <div class="stat-icon success">
                            <i class="fas fa-check-double"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="completedCorporateInternships">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>

                <!-- Complete Social Internships -->
                <div class="stat-card primary">
                    <div class="stat-header">
                        <span class="stat-title">Complete Social Internships</span>
                        <div class="stat-icon primary">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="completedSocialInternships">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>

                <!-- Pending Problem Report Reply -->
                <div class="stat-card danger">
                    <div class="stat-header">
                        <span class="stat-title">Pending Problem Report Reply</span>
                        <div class="stat-icon danger">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="pendingProblems">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>

                <!-- Total Companies Registered -->
                <div class="stat-card primary">
                    <div class="stat-header">
                        <span class="stat-title">Total Companies Registered</span>
                        <div class="stat-icon primary">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="totalCompanies">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>

                <!-- Pending Approval of Company Internships -->
                <div class="stat-card warning">
                    <div class="stat-header">
                        <span class="stat-title">Pending Approval of Company Internships</span>
                        <div class="stat-icon warning">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="pendingCompanyInternships">0</div>
                    <div class="stat-change">&nbsp;</div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Internship Trends</h3>
                    </div>
                    <canvas id="internshipChart" width="400" height="200"></canvas>
                </div> 
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Quick Stats</h3>
                    </div>
                    <div id="quickStats">
                        <div class="loading">
                            <div class="spinner"></div>
                            Loading stats...
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Recent Activity</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search activity...">
                    </div>
                </div>
                <div class="table-container">
                    <table id="recentActivityTable">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Description</th>
                                <th>User</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="recentActivityBody">
                            <tr>
                                <td colspan="5" class="loading">
                                    <div class="spinner"></div>
                                    Loading recent activity...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Students Section -->
        <section id="students" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Manage Students</h1>
                <p class="page-subtitle">View and manage all registered students</p>
            </div>

            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">All Students</h3>
                    <div class="search-controls">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="studentSearch" placeholder="Search by name, email, CMS ID, department...">
                        </div>
                        <div class="filter-controls">
                            <select id="studentStatusFilter" class="filter-select">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                            <select id="studentDepartmentFilter" class="filter-select">
                                <option value="">All Majors</option>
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
                    </div>
                </div>
                <div class="table-container">
                    <table id="studentsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>CMS ID</th>
                                <th>Department</th>
                                <th>Program</th>
                                <th>Semester</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Applications</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="studentsTableBody">
                            <tr>
                                <td colspan="11" class="loading">
                                    <div class="spinner"></div>
                                    Loading students...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Find Students Section -->
        <section id="find-students" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Find Students for Internships</h1>
                <p class="page-subtitle">Discover resume-ready students, preview complete profiles, and export filtered lists.</p>
            </div>

            <div class="admin-talent-wrapper">
                <div class="admin-talent-filters">
                    <div class="filter-control">
                        <label for="adminFilterDegree">Degree Program</label>
                        <select id="adminFilterDegree">
                          <option value="">All Programs</option>
                        </select>
                    </div>
                    <div class="filter-control">
                        <label for="adminFilterMajor">Major</label>
                        <select id="adminFilterMajor">
                            <option value="">All Majors</option>
                        </select>
                    </div>
                    <div class="filter-control">
                        <label for="adminFilterGender">Gender</label>
                        <select id="adminFilterGender">
                            <option value="">All</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="filter-control">
                        <label for="adminFilterCity">City</label>
                        <select id="adminFilterCity">
                            <option value="">All Cities</option>
                        </select>
                    </div>
                    <div class="filter-control">
                        <label for="adminFilterCgpa">Minimum CGPA</label>
                        <input type="number" step="0.1" min="0" max="4" id="adminFilterCgpa" placeholder="e.g., 3.0">
                    </div>
                </div>

                <div class="admin-talent-summary">
                    <div>
                        <strong id="adminTalentResultCount">Showing 0 students</strong>
                        <div id="adminTalentActiveFilters">No filters applied</div>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button class="btn btn-outline-secondary btn-sm" id="adminTalentResetBtn" type="button">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                        <button class="btn btn-outline-primary btn-sm" id="adminTalentRefreshBtn" type="button">
                            <i class="fas fa-sync"></i> Refresh
                        </button>
                        <button class="btn btn-success btn-sm" id="adminDownloadTalentBtn" type="button" style="display: none;">
                            <i class="fas fa-file-export"></i> Download Filtered Students
                        </button>
                    </div>
                </div>

                <div class="admin-talent-results" id="adminTalentStudentsContainer"></div>
                <p class="admin-talent-empty" id="adminTalentEmptyState">
                    Apply filters and click refresh to load students who have submitted their resumes.
                </p>
            </div>
        </section>

        <!-- Social Internship Registration Forms Section -->
        <section id="registration-forms" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Social Internship Registration Forms</h1>
                <p class="page-subtitle">Review and manage student social internship registration forms</p>
            </div>

            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">All Social Internship Registration Forms</h3>
                    <div class="search-controls">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="registrationSearch" placeholder="Search by name, organization, CMS ID, department...">
                        </div>
                        <div class="filter-controls">
                            <select id="registrationStatusFilter" class="filter-select">
                                <option value="">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                            <select id="registrationDepartmentFilter" class="filter-select">
                                <option value="">All Majors</option>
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
                    </div>
                </div>
                <div class="table-container">
                    <table id="registrationTable">
                        <thead>
                            <tr>
                                <th>CMS ID</th>
                                <th>Student Name</th>
                                <th>Company Name</th>
                                <th>Email</th>
                                <th>Major</th>
                                <th>Number of Internship</th>
                                <th>Semester</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="registrationTableBody">
                            <tr>
                                <td colspan="10" class="loading">
                                    <div class="spinner"></div>
                                    Loading social internship registration forms...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Corporate Internship Registration Forms Section -->
        <section id="registration-forms-corporate" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Corporate Internship Registration Forms</h1>
                <p class="page-subtitle">Review and manage corporate internship registration forms</p>
            </div>

            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">All Corporate Internship Registration Forms</h3>
                    <div class="search-controls">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="corporateRegistrationSearch" placeholder="Search by CMS ID, name, company, email...">
                        </div>
                        <div class="filter-controls">
                            <select id="corporateRegistrationStatusFilter" class="filter-select">
                                <option value="">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                            <select id="corporateRegistrationMajorFilter" class="filter-select">
                                <option value="">All Majors</option>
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
                    </div>
                </div>
                <div class="table-container">
                    <table id="corporateRegistrationTable">
                        <thead>
                            <tr>
                                <th>CMS ID</th>
                                <th>Student Name</th>
                                <th>Company Name</th>
                                <th>Email</th>
                                <th>Major</th>
                                <th>Number of Internship</th>
                                <th>Semester</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="corporateRegistrationTableBody">
                            <tr>
                                <td colspan="10" class="loading">
                                    <div class="spinner"></div>
                                    Loading corporate internship registration forms...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Corporate Internship Supervisor Feedback Section -->
        <section id="feedback-management-corporate" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Corporate Internship Supervisor Feedback</h1>
                <p class="page-subtitle">Send and manage supervisor feedback forms for approved corporate internships</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock text-warning"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="corporatePendingFeedbackCount">0</h3>
                        <p class="stat-label">Pending Feedback</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope text-info"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="corporateSentFeedbackCount">0</h3>
                        <p class="stat-label">Feedback Sent</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle text-success"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="corporateCompletedFeedbackCount">0</h3>
                        <p class="stat-label">Completed</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle text-danger"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="corporateExpiredFeedbackCount">0</h3>
                        <p class="stat-label">Expired</p>
                    </div>
                </div>
            </div>

            <!-- Supervisor Feedback Tabs -->
            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Corporate Internship Supervisor Feedback</h3>
                    <div class="table-controls">
                        <button class="btn btn-primary" onclick="testEmailSystem()" title="Test Email System">
                            <i class="fas fa-envelope"></i> Test Email
                        </button>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="corporateFeedbackSearch" placeholder="Search...">
                        </div>
                    </div>
                </div>
                <div class="tab-header" id="corporateFeedbackTabs" style="display:flex; gap:8px; margin:10px 0;">
                    <button class="filter-btn active" data-tab="corporatePendingTab">To Send</button>
                    <button class="filter-btn" data-tab="corporateSentTab">Sent - No Response</button>
                    <button class="filter-btn" data-tab="corporateRespondedTab">Responded</button>
                </div>
                <div class="table-container">
                    <!-- To Send -->
                    <div id="corporatePendingTab" class="feedback-tab active">
                        <table class="feedback-table">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>CMS ID</th>
                                    <th>Program</th>
                                    <th>Company</th>
                                    <th>Supervisor Email</th>
                                    <th>Form Type</th>
                                    <th>Approved Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="corporatePendingFeedbackTableBody">
                                <tr>
                                    <td colspan="8" class="loading">
                                        <div class="spinner"></div>
                                        Loading pending corporate registrations...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Sent - No Response -->
                    <div id="corporateSentTab" class="feedback-tab" style="display:none;">
                        <table class="feedback-table">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>CMS ID</th>
                                    <th>Company</th>
                                    <th>Supervisor Email</th>
                                    <th>Form Type</th>
                                    <th>Sent Date</th>
                                    <th>Expires</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="corporateSentNoResponseTableBody">
                                <tr>
                                    <td colspan="8" class="loading">
                                        <div class="spinner"></div>
                                        Loading sent (no response) corporate requests...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Responded -->
                    <div id="corporateRespondedTab" class="feedback-tab" style="display:none;">
                        <!-- Download Controls -->
                        <div class="download-controls" style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                            <div class="row align-items-center">
                                <div class="col-md-3">
                                    <label for="corporateFeedbackMajorFilter" class="form-label">Filter by Major:</label>
                                    <select id="corporateFeedbackMajorFilter" class="form-select">
                                        <option value="">All Majors</option>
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
                                    <div class="col-md-3">
                                        <label class="form-label">Filter by Date Range:</label>
                                        <div class="d-flex gap-2">
                                            <input type="date" id="corporateFeedbackDateFrom" class="form-control" />
                                            <input type="date" id="corporateFeedbackDateTo" class="form-control" />
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label" for="corporateFeedbackInternshipNumberFilter">Internship #</label>
                                        <input 
                                            type="number" 
                                            id="corporateFeedbackInternshipNumberFilter" 
                                            class="form-control" 
                                            min="1" 
                                            placeholder="e.g. 1" 
                                        />
                                    </div>
                                    <div class="col-md-4">
                                        <div class="download-buttons">
                                            <button class="btn btn-success" onclick="downloadCorporateFeedbackResponses()" title="Download Filtered Corporate Responses">
                                                <i class="fas fa-download"></i> Download Excel
                                            </button>
                                            <button class="btn btn-info" onclick="downloadAllCorporateFeedbackResponses()" title="Download All Corporate Responses">
                                                <i class="fas fa-file-excel"></i> Download All
                                            </button>
                                        </div>
                                    </div>
                            </div>
                        </div>
                        
                        <table class="feedback-table">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>CMS ID</th>
                                    <th>Major</th>
                                    <th>Company</th>
                                    <th>Internship #</th>
                                    <th>Supervisor</th>
                                    <th>Form Type</th>
                                    <th>Overall Performance</th>
                                    <th>Completed</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="corporateRespondedTableBody">
                                <tr>
                                    <td colspan="9" class="loading">
                                        <div class="spinner"></div>
                                        Loading responded corporate requests...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
        <!-- Social Internship Supervisor Feedback Management Section -->
        <section id="feedback-management" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Social Internship Supervisor Feedback Management</h1>
                <p class="page-subtitle">Send and manage supervisor feedback forms for approved social internships</p>
            </div>

            <!-- Feedback Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock text-warning"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="pendingFeedbackCount">0</h3>
                        <p class="stat-label">Pending Feedback</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope text-info"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="sentFeedbackCount">0</h3>
                        <p class="stat-label">Feedback Sent</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle text-success"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="completedFeedbackCount">0</h3>
                        <p class="stat-label">Completed</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle text-danger"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="expiredFeedbackCount">0</h3>
                        <p class="stat-label">Expired</p>
                    </div>
                </div>
            </div>

            <!-- Supervisor Feedback Tabs -->
            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Social Internship Supervisor Feedback</h3>
                    <div class="table-controls">
                        <button class="btn btn-primary" onclick="testEmailSystem()" title="Test Email System">
                            <i class="fas fa-envelope"></i> Test Email
                        </button>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="feedbackSearch" placeholder="Search...">
                        </div>
                    </div>
                </div>
                <div class="tab-header" id="feedbackTabs" style="display:flex; gap:8px; margin:10px 0;">
                    <button class="filter-btn active" data-tab="toSendTab">To Send</button>
                    <button class="filter-btn" data-tab="sentNoResponseTab">Sent - No Response</button>
                    <button class="filter-btn" data-tab="respondedTab">Responded</button>
                </div>
                <div class="table-container">
                    <!-- To Send -->
                    <div id="toSendTab" class="feedback-tab active">
                        <table id="pendingFeedbackTable">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>CMS ID</th>
                                    <th>Program</th>
                                    <th>Organization</th>
                                    <th>Supervisor Email</th>
                                    <th>Form Type</th>
                                    <th>Number of Internship</th>
                                    <th>Approved Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="pendingFeedbackTableBody">
                                <tr>
                                    <td colspan="8" class="loading">
                                        <div class="spinner"></div>
                                        Loading pending feedback requests...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Sent - No Response -->
                    <div id="sentNoResponseTab" class="feedback-tab" style="display:none;">
                        <table id="sentNoResponseTable">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>CMS ID</th>
                                    <th>Organization</th>
                                    <th>Supervisor Email</th>
                                    <th>Form Type</th>
                                    <th>Number of Internship</th>
                                    <th>Sent Date</th>
                                    <th>Expires</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="sentNoResponseTableBody">
                                <tr>
                                    <td colspan="8" class="loading">
                                        <div class="spinner"></div>
                                        Loading sent (no response) requests...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Responded -->
                    <div id="respondedTab" class="feedback-tab" style="display:none;">
                        <!-- Download Controls -->
                        <div class="download-controls" style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                            <div class="row align-items-center">
                                <div class="col-md-2">
                                    <label for="feedbackMajorFilter" class="form-label">Filter by Major:</label>
                                    <select id="feedbackMajorFilter" class="form-select">
                                        <option value="">All Majors</option>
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
                                <div class="col-md-2">
                                    <label for="feedbackInternshipNumberFilter" class="form-label">Number of Internship:</label>
                                    <select id="feedbackInternshipNumberFilter" class="form-select">
                                        <option value="">All</option>
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                        <option value="4">4</option>
                                        <option value="5">5</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Filter by Date Range:</label>
                                    <div class="d-flex gap-2">
                                        <input type="date" id="feedbackDateFrom" class="form-control" />
                                        <input type="date" id="feedbackDateTo" class="form-control" />
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="download-buttons">
                                        <button class="btn btn-success" onclick="downloadFeedbackResponses()" title="Download Filtered Responses">
                                            <i class="fas fa-download"></i> Download Excel
                                        </button>
                                        <button class="btn btn-info" onclick="downloadAllFeedbackResponses()" title="Download All Responses">
                                            <i class="fas fa-file-excel"></i> Download All
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <table id="respondedTable">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>CMS ID</th>
                                    <th>Major</th>
                                    <th>Organization</th>
                                    <th>Supervisor</th>
                                    <th>Form Type</th>
                                    <th>Number of Internship</th>
                                    <th>Overall Performance</th>
                                    <th>Completed</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="respondedTableBody">
                                <tr>
                                    <td colspan="9" class="loading">
                                        <div class="spinner"></div>
                                        Loading responded requests...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
        <!-- Certificates Management Section -->
        <section id="certificates" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Social Internship Student Certificates Management</h1>
                <p class="page-subtitle">Review and manage student social internship certificates</p>
            </div>

            <!-- Certificate Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock text-warning"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="pendingCertificatesCount">0</h3>
                        <p>Pending Review</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle text-success"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="approvedCertificatesCount">0</h3>
                        <p>Approved</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle text-danger"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="rejectedCertificatesCount">0</h3>
                        <p>Rejected</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-certificate text-info"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="totalCertificatesCount">0</h3>
                        <p>Total Certificates</p>
                    </div>
                </div>
            </div>

            <!-- Certificates Table -->
            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Social Internship Student Certificates</h3>
                    <div class="table-controls">
                        <select id="certificateStatusFilter" class="status-filter">
                            <option value="all">All Social Internship Certificates</option>
                            <option value="pending">Pending Review</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="certificateSearch" placeholder="Search social internship certificates...">
                        </div>
                    </div>
                </div>
                <div class="table-container">
                    <!-- Certificate Download Controls -->
                    <div class="download-controls" style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div class="row align-items-center">
                            <div class="col-md-2">
                                <label for="certificateMajorFilter" class="form-label">Filter by Major:</label>
                                <select id="certificateMajorFilter" class="form-select">
                                    <option value="">All Majors</option>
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
                            <div class="col-md-2">
                                <label for="certificateInternshipNumberFilter" class="form-label">Number of Internship:</label>
                                <select id="certificateInternshipNumberFilter" class="form-select">
                                    <option value="">All</option>
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                    <option value="5">5</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Filter by Date Range:</label>
                                <div class="d-flex gap-2">
                                    <input type="date" id="certificateDateFrom" class="form-control" />
                                    <input type="date" id="certificateDateTo" class="form-control" />
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="download-buttons">
                                    <button class="btn btn-success" onclick="downloadCertificates()" title="Download Filtered Certificates">
                                        <i class="fas fa-download"></i> Download ZIP
                                    </button>
                                    <button class="btn btn-info" onclick="downloadAllCertificates()" title="Download All Social Internship Certificates">
                                        <i class="fas fa-file-archive"></i> Download All
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <table id="certificatesTable">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>CMS ID</th>
                                <th>Major</th>
                                <th>Company</th>
                                <th>Number of Internship</th>
                                <th>Certificate Type</th>
                                <th>File Name</th>
                                <th>Upload Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="certificatesTableBody">
                            <tr>
                                <td colspan="10" class="loading">
                                    <div class="spinner"></div>
                                    Loading social internship certificates...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Corporate Internship Student Certificates Management Section -->
        <section id="certificates-corporate" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Corporate Internship Student Certificates Management</h1>
                <p class="page-subtitle">Review and manage student corporate internship certificates</p>
            </div>

            <!-- Certificate Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock text-warning"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="pendingCertificatesCorporateCount">0</h3>
                        <p>Pending Review</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle text-success"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="approvedCertificatesCorporateCount">0</h3>
                        <p>Approved</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle text-danger"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="rejectedCertificatesCorporateCount">0</h3>
                        <p>Rejected</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-certificate text-info"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="totalCertificatesCorporateCount">0</h3>
                        <p>Total Certificates</p>
                    </div>
                </div>
            </div>

            <!-- Certificates Table -->
            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Corporate Internship Student Certificates</h3>
                    <div class="table-controls">
                        <select id="certificateCorporateStatusFilter" class="status-filter">
                            <option value="all">All Corporate Internship Certificates</option>
                            <option value="pending">Pending Review</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="certificateCorporateSearch" placeholder="Search corporate internship certificates...">
                        </div>
                    </div>
                </div>
                <div class="table-container">
                    <div class="download-controls" style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <label for="certificateCorporateMajorFilter" class="form-label">Filter by Major:</label>
                                <select id="certificateCorporateMajorFilter" class="form-select">
                                    <option value="">All Majors</option>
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
                            <div class="col-md-3">
                                <label class="form-label">Filter by Date Range:</label>
                                <div class="d-flex gap-2">
                                    <input type="date" id="certificateCorporateDateFrom" class="form-control" />
                                    <input type="date" id="certificateCorporateDateTo" class="form-control" />
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="certificateCorporateInternshipNumberFilter">Internship #</label>
                                <input 
                                    type="number" 
                                    id="certificateCorporateInternshipNumberFilter" 
                                    class="form-control" 
                                    min="1" 
                                    placeholder="e.g. 1" 
                                />
                            </div>
                            <div class="col-md-4">
                                <div class="download-buttons">
                                    <button class="btn btn-success" onclick="downloadCorporateCertificates()" title="Download Filtered Corporate Certificates">
                                        <i class="fas fa-download"></i> Download ZIP
                                    </button>
                                    <button class="btn btn-info" onclick="downloadAllCorporateCertificates()" title="Download All Corporate Certificates">
                                        <i class="fas fa-file-archive"></i> Download All
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <table id="certificatesCorporateTable">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>CMS ID</th>
                                <th>Major</th>
                                <th>Company</th>
                                <th>Number of Internship</th>
                                <th>Certificate Type</th>
                                <th>File Name</th>
                                <th>Upload Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="certificatesCorporateTableBody">
                            <tr>
                                <td colspan="10" class="loading">
                                    <div class="spinner"></div>
                                    Loading corporate internship certificates...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Completed Social Internships Section -->
        <section id="completedInternships" class="content-section">
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-graduation-cap"></i>
                    Completed Social Internships
                </h1>
                <p class="page-subtitle">View social internships that have been completed with certificates and supervisor feedback</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-graduation-cap" style="color: #007bff;"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number" id="totalCompletedInternships">0</div>
            <div class="stat-label">Total Completed</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-alt" style="color: #28a745;"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number" id="completedThisMonth">0</div>
            <div class="stat-label">This Month</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-check" style="color: #ffc107;"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number" id="completedThisYear">0</div>
            <div class="stat-label">This Year</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-trophy" style="color: #dc3545;"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number" id="outstandingPerformance">0</div>
            <div class="stat-label">Outstanding Performance</div>
        </div>
    </div>
</div>

            <!-- Performance Chart -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Performance Distribution</h3>
                </div>
                <div class="chart-container">
                    <canvas id="performanceChart"></canvas>
                </div>
            </div>

            <!-- Completed Social Internships Table -->
            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Completed Social Internships</h3>
                    <div class="table-controls">
                        <!-- <select id="completedProgramFilter" class="status-filter">
                            <option value="all">All Programs</option>
                            <option value="BBA">BBA</option>
                            <option value="CS">CS</option>
                            <option value="CSE">CSE</option>
                            <option value="EE">EE</option>
                        </select>
                        <select id="completedPerformanceFilter" class="status-filter">
                            <option value="all">All Performance</option>
                            <option value="Outstanding">Outstanding</option>
                            <option value="Above Average">Above Average</option>
                            <option value="Satisfactory">Satisfactory</option>
                            <option value="Below Average">Below Average</option>
                            <option value="Unsatisfactory">Unsatisfactory</option>
                        </select> -->
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="completedInternshipSearch" placeholder="Search completed social internships...">
                        </div>
                    </div>
                </div>
                <div class="table-container">
                    <table id="completedInternshipsTable">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>CMS ID</th>
                                <th>Company</th>
                                <th>Number of Internship</th>
                                <th>Program</th>
                                <th>Duration</th>
                                <th>Certificate</th>
                                <th>Performance</th>
                                <th>Completion Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="completedInternshipsTableBody">
                            <tr>
                                <td colspan="10" class="loading">
                                    <div class="spinner"></div>
                                    Loading completed social internships...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Reference Letters Section -->
        <section id="reference-letters" class="content-section">
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-envelope-open-text"></i>
                    Reference Letters Management
                </h1>
                <p class="page-subtitle">View, generate, print, and email reference letters to students</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock" style="color: #ffc107;"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number" id="pendingReferenceLettersCount">0</div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle" style="color: #28a745;"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number" id="approvedReferenceLettersCount">0</div>
                        <div class="stat-label">Approved</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle" style="color: #dc3545;"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number" id="rejectedReferenceLettersCount">0</div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope-open-text" style="color: #007bff;"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number" id="totalReferenceLettersCount">0</div>
                        <div class="stat-label">Total</div>
                    </div>
                </div>
            </div>

            <!-- Reference Letters Table -->
            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Reference Letter Requests</h3>
                    <div class="table-controls">
                        <select id="referenceLetterStatusFilter" class="status-filter">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="referenceLetterSearch" placeholder="Search reference letters...">
                        </div>
                    </div>
                </div>
                <div class="table-container">
                    <table id="referenceLettersTable">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>CMS ID</th>
                                <th>Organization</th>
                                <th>Supervisor</th>
                                <th>Title</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="referenceLettersTableBody">
                            <tr>
                                <td colspan="8" class="loading">
                                    <div class="spinner"></div>
                                    Loading reference letters...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Internships Section -->
        <section id="internships" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Manage Internships</h1>
                <p class="page-subtitle">Review, publish, and track internship postings</p>
            </div>

            <div id="activeInternshipsPanel" class="internship-tab-panel active">
            <div class="table-section">
                <div class="table-header">
                        <h3 class="table-title">Current Internships</h3>
                    <div class="table-controls">
                        <select id="internshipStatusFilter" class="status-filter">
                            <option value="all">All Internships</option>
                            <option value="active">Active Only</option>
                            <option value="expired">Expired Only</option>
                        </select>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="internshipSearch" placeholder="Search internships...">
                        </div>
                    </div>
                </div>
                <div class="table-container">
                    <table id="internshipsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Company</th>
                                <th>Industry</th>
                                <th>Term</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Deadline</th>
                                <th>Posted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="internshipsTableBody">
                            <tr>
                                <td colspan="10" class="loading">
                                    <div class="spinner"></div>
                                    Loading internships...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            </div>

            <div id="postInternshipPanel" class="internship-tab-panel">
                <div class="page-subtitle" style="margin-bottom: 16px;">Create and publish new internship opportunities</div>
            <div class="form-section">
                <form id="postInternshipForm" class="modern-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="internshipTitle">Internship Title *</label>
                            <input type="text" id="internshipTitle" name="title" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="companyName">Company Name *</label>
                            <input type="text" id="companyName" name="company_name" required>
                        </div>
                        <div class="form-group">
                            <label for="industryName">Industry Name *</label>
                            <input type="text" id="industryName" name="industry" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="department">Department / Degree Program *</label>
                            <select id="department" name="department" required>
                                <option value="">Select Department / Program</option>
                                <option value="Marketing">Marketing</option>
                                <option value="Human Resource">Human Resource</option>
                                <option value="Finance">Finance</option>
                                <option value="Agri-Business">Agri-Business</option>
                                <option value="Power">Power</option>
                                <option value="Electronics">Electronics</option>
                                <option value="Telecommunication">Telecommunication</option>
                                <option value="Computer Systems Engineering">Computer Systems Engineering</option>
                                <option value="Electrical">Electrical</option>
                                <option value="Accounting and Finance">Accounting and Finance</option>
                                <option value="Media & Communication">Media & Communication</option>
                                <option value="CS">CS</option>
                                <option value="SE">SE</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="term">Term / Season *</label>
                            <select id="term" name="term" required>
                                <option value="">Select Term</option>
                                <option value="Spring">Spring</option>
                                <option value="Summer">Summer</option>
                                <option value="Fall">Fall</option>
                                <option value="Winter">Winter</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="location">Location *</label>
                            <input type="text" id="location" name="location" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="duration">Duration *</label>
                            <select id="duration" name="duration" required>
                                <option value="">Select Duration</option>
                                <option value="6 weeks">6 Weeks</option>
                                <option value="8 weeks">8 Weeks</option>
                                <option value="1 month">1 Month</option>
                                <option value="2 months">2 Months</option>
                                <option value="3 months">3 Months</option>
                                <option value="4 months">4 Months</option>
                                <option value="5 months">5 Months</option>
                                <option value="6 months">6 Months</option>
                                <option value="1 year">1 Year</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="applicationDeadline">Application Deadline *</label>
                            <input type="date" id="applicationDeadline" name="application_deadline" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="applicationUrl">Application URL</label>
                            <input type="url" id="applicationUrl" name="application_url" placeholder="https://example.com/apply" style="width: 100%;">
                            <small class="form-text text-muted">External URL where students can apply for this internship</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="maxApplications">Max Applications</label>
                            <input type="number" id="maxApplications" name="max_applications" min="1" value="50">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Internship Description *</label>
                        <textarea id="description" name="description" rows="6" required placeholder="Describe the internship role, responsibilities, and what the intern will learn..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="requirements">Requirements *</label>
                        <textarea id="requirements" name="requirements" rows="4" required placeholder="List the required skills, qualifications, and experience..."></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" id="previewInternship" class="btn btn-secondary">
                            <i class="fas fa-eye"></i> Preview
                        </button>
                        <button type="submit" id="postInternshipBtn" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Post Internship
                        </button>
                    </div>
                </form>
                </div>
            </div>

            <div id="companyInternshipPanel" class="internship-tab-panel">
                <div class="page-subtitle" style="margin-bottom: 16px;">Review and manage internships posted by companies</div>
                <div class="table-section">
                    <div class="table-header">
                        <h3 class="table-title">Company Posted Internships</h3>
                        <div class="table-controls">
                            <select id="companyInternshipStatusFilter" class="status-filter">
                                <option value="all">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="active">Active</option>
                                <option value="rejected">Rejected</option>
                            </select>
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="companyInternshipSearch" placeholder="Search internships...">
                            </div>
                        </div>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Title</th>
                                    <th>Company</th>
                                    <th>Industry</th>
                                    <th>Department</th>
                                    <th>Location</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Posted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="companyInternshipTableBody">
                                <tr>
                                    <td colspan="10" class="loading">
                                        <div class="spinner"></div>
                                        Loading company internships...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Companies Section -->
        <section id="companies" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Manage Companies</h1>
                <p class="page-subtitle">View all registered companies</p>
            </div>

            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">All Companies</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="companySearch" placeholder="Search companies...">
                    </div>
                </div>
                <div class="table-container">
                    <table id="companiesTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Company</th>
                                <th>Contact Person</th>
                                <th>Email</th>
                                <th>City</th>
                                <th>Industry</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="companiesTableBody">
                            <tr>
                                <td colspan="9" class="loading">
                                    <div class="spinner"></div>
                                    Loading companies...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Applications Section removed intentionally -->

        <!-- Completed Social Internships Section -->
        <section id="completed" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Completed Social Internships</h1>
                <p class="page-subtitle">View all completed social internship experiences</p>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="search-container">
                        <div class="search-bar">
                            <i class="fas fa-search"></i>
                            <input type="text" id="completedSearch" placeholder="Search completed social internships...">
                        </div>
                        <div class="filter-buttons">
                            <button class="filter-btn active" data-filter="all">All</button>
                            <button class="filter-btn" data-filter="completed">Completed</button>
                            <button class="filter-btn" data-filter="terminated">Terminated</button>
                            <button class="filter-btn" data-filter="extended">Extended</button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student Information</th>
                                    <th>Internship Details</th>
                                    <th>Duration</th>
                                    <th>Certificate Information</th>
                                    <th>Status</th>
                                    <th>Completed Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="completedTableBody">
                                <tr>
                                    <td colspan="8" class="text-center">Loading completed internships...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Completed Corporate Internships Section -->
        <section id="completedInternshipsCorporate" class="content-section">
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-graduation-cap"></i>
                    Completed Corporate Internships
                </h1>
                <p class="page-subtitle">View corporate internships that have been completed with certificates and supervisor feedback</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-graduation-cap" style="color: #007bff;"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number" id="totalCompletedCorporateInternships">0</div>
                        <div class="stat-label">Total Completed</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt" style="color: #28a745;"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number" id="completedCorporateThisMonth">0</div>
                        <div class="stat-label">This Month</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check" style="color: #ffc107;"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number" id="completedCorporateThisYear">0</div>
                        <div class="stat-label">This Year</div>
                    </div>
                </div>
            </div>

            <!-- Completed Corporate Internships Table -->
            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Completed Corporate Internships</h3>
                    <div class="table-controls">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="completedCorporateInternshipSearch" placeholder="Search completed corporate internships...">
                        </div>
                    </div>
                </div>
                <div class="table-container">
                    <table id="completedCorporateInternshipsTable">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>CMS ID</th>
                                <th>Department</th>
                                <th>Company</th>
                                <th>Number of Internship</th>
                                <th>Supervisor</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Certificate Status</th>
                                <th>Feedback Status</th>
                                <th>Completion Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="completedCorporateInternshipsTableBody">
                            <tr>
                                <td colspan="12" class="loading">
                                    <div class="spinner"></div>
                                    Loading completed corporate internships...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Reviews Section -->
        <section id="reviews" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Manage Reviews</h1>
                <p class="page-subtitle">Approve or reject student reviews</p>
            </div>

            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">All Reviews</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="reviewSearch" placeholder="Search reviews...">
                    </div>
                    <div class="filter-buttons">
                        <button class="filter-btn active" data-filter="all">All</button>
                        <button class="filter-btn" data-filter="pending">Pending</button>
                        <button class="filter-btn" data-filter="approved">Approved</button>
                    </div>
                </div>
                <div class="table-container">
                    <table id="reviewsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Internship</th>
                                <th>Company</th>
                                <th>Rating</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="reviewsTableBody">
                            <tr>
                                <td colspan="8" class="loading">
                                    <div class="spinner"></div>
                                    Loading reviews...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Problem Reports / Queries Section -->
        <section id="problem-reports" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Student Queries</h1>
                <p class="page-subtitle">View and reply to student questions</p>
            </div>

            <div class="table-section">
                <div class="table-header">
                    <h3 class="table-title">Student Problem Reports</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="problemReportsSearch" placeholder="Search problem reports...">
                    </div>
                    <div class="filter-buttons">
                        <button class="filter-btn active" data-filter="all">All</button>
                        <button class="filter-btn" data-filter="pending">Pending</button>
                        <button class="filter-btn" data-filter="replied">Replied</button>
                        <!-- <button class="filter-btn" data-filter="approved">Approved</button> -->
                        <!-- <button class="filter-btn" data-filter="rejected">Rejected</button> -->
                    </div>
                </div>
                <div class="table-container">
                    <table id="problemReportsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Problem Title</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="problemReportsTableBody">
                            <tr>
                                <td colspan="7" class="loading">
                                    <div class="spinner"></div>
                                    Loading problem reports...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Notifications Section -->
        <section id="notifications" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Notifications</h1>
                <p class="page-subtitle">Stay updated with system activities</p>
            </div>

            <div class="content-card">
                <div class="card-header">
                    <h3>Recent Notifications</h3>
                    <div style="display: flex; gap: 10px;">
                        <button id="markAllReadBtn" class="btn btn-secondary" style="display: none;">
                            <i class="fas fa-check"></i> Mark All as Read
                        </button>
                        <button class="btn btn-primary" onclick="testAdminNotification()">
                            <i class="fas fa-bell"></i> Test Notification
                        </button>
                    </div>
                </div>
                
                <div id="notificationsContainer">
                    <!-- Notifications will be loaded here -->
                </div>
            </div>
        </section>

        <!-- Reports Section -->
        <section id="reports" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Reports & Analytics</h1>
                <p class="page-subtitle">Detailed insights and analytics</p>
            </div>

            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Monthly Statistics</h3>
                    </div>
                    <canvas id="monthlyChart" width="400" height="200"></canvas>
                </div>
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Application Status</h3>
                    </div>
                    <canvas id="applicationChart" width="400" height="200"></canvas>
                </div>
            </div>
        </section>
        <!-- Profile Section -->
        <section id="profile" class="content-section">
            <div class="page-header">
                <h1 class="page-title">Admin Profile</h1>
                <p class="page-subtitle">Manage your admin account</p>
            </div>

            <div class="chart-card">
                <h3>Profile Information</h3>
                <form id="profileForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="adminName">Name</label>
                        <input type="text" id="adminName" placeholder="Enter your name">
                    </div>
                    <div class="form-group">
                        <label for="adminEmail">Email</label>
                        <input type="email" id="adminEmail" placeholder="Enter your email">
                    </div>
                    <div class="form-group">
                        <label>Profile Image</label>
                        <input type="file" id="adminProfileImage" name="profile_image" accept="image/*">
                        <small style="color:#666;">PNG/JPG up to 2MB.</small>
                    </div>
                    <button type="submit" class="action-btn btn-primary">Update Profile</button>
                </form>
            </div>
        </section>
    </main>
    <!-- Notification Container -->
    <div id="notification-container" style="position: fixed; top: 20px; right: 20px; z-index: 10000; max-width: 400px;"></div>
    <script>
        // Global variables
        let currentSection = 'dashboard';
        let companiesData = [];
        const token = localStorage.getItem('token');
        let charts = {}; // Store chart instances
        let dashboardAutoRefreshInterval = null;
        let dashboardInitialLoadComplete = false;
        let allCorporateRespondedFeedback = [];
        let allCorporateRegistrations = []; // Store all corporate registrations for filtering
        let completedCorporateInternships = []; // Cache completed corporate internships for detail view
        let allCorporateCertificates = []; // Cache corporate certificates for filtering
        let corporateFeedbackSearchTerm = '';
        let completedCorporateSearchTerm = '';

        // Admin talent directory state
        const adminStudentDetailsCache = new Map();
        const adminTalentFilters = {
            degree_program: '',
            major: '',
            gender: '',
            city: '',
            cgpa: ''
        };
        let adminTalentLoading = false;
        let adminTalentPendingReload = false;
        let adminTalentOptionsLoaded = false;
        let adminCurrentFilteredStudents = [];
        let adminHtml2PdfLoader = null;
        let adminJsZipLoader = null;
        let currentInternshipTab = 'activeInternshipsPanel';

        function setAdminDisplayName(name) {
            const safeName = (name && name.trim()) ? name.trim() : 'Admin';
            const nameEl = document.getElementById('adminNameDisplay');
            if (nameEl) {
                nameEl.textContent = safeName;
            }
            const avatarEl = document.getElementById('adminAvatar');
            if (avatarEl) {
                const initial = safeName.charAt(0).toUpperCase() || 'A';
                avatarEl.textContent = initial;
            }
        }

        function toggleUserDropdown(forceState = null) {
            const dropdown = document.getElementById('userDropdown');
            const userMenu = document.getElementById('userMenu');
            if (!dropdown || !userMenu) return;
            const isCurrentlyOpen = dropdown.classList.contains('show');
            const shouldOpen = forceState !== null ? forceState : !isCurrentlyOpen;
            dropdown.classList.toggle('show', shouldOpen);
            dropdown.style.display = shouldOpen ? 'block' : 'none';
            userMenu.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        }

        function handleUserMenuKey(event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggleUserDropdown();
            }
        }

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            checkAuth();
            
            // Ensure dashboard section is visible first
            const dashboardSection = document.getElementById('dashboard');
            if (dashboardSection) {
                dashboardSection.classList.add('active');
                // Hide all other sections
                document.querySelectorAll('.content-section').forEach(section => {
                    if (section.id !== 'dashboard') {
                        section.classList.remove('active');
                    }
                });
            }
            
            // Show loading notification
            showNotification('Loading dashboard data...', 'info', 3000);
            
            // Set current section to dashboard immediately
            currentSection = 'dashboard';
            
            // Update active nav item
            document.querySelectorAll('.nav-item[data-section]').forEach(item => {
                item.classList.remove('active');
                if (item.getAttribute('data-section') === 'dashboard') {
                    item.classList.add('active');
                }
            });
            
            // Functions are already defined at top level - no need to redefine here
            
            initializeNavigation();
            initializeInternshipPosting();
            initInternshipTabs();
            setupEventListeners();
            initializeRealtimeNotifications();
            // Safely update avatar in header (no-op if elements not present)
            if (typeof updateAdminAvatar === 'function') {
                updateAdminAvatar();
            }
            loadFilterOptions(); // Load filter options for downloads
            initAdminTalentFeature();
            if (window.location.hash.replace('#', '') === 'find-students') {
                showSection('find-students');
            }
            
            // Load dashboard data immediately - prioritize this
            // Use setTimeout to ensure DOM is fully ready
            setTimeout(() => {
                loadDashboardData(true, true);
            }, 100);
            
            // Auto-load notification count and other essential data
            setTimeout(() => {
                // Update notification badge count
                if (typeof updateAdminNotificationBadge === 'function') {
                    updateAdminNotificationBadge();
                } else if (typeof loadAdminNotificationCount === 'function') {
                    loadAdminNotificationCount();
                }
                
                if (typeof startNotificationPolling === 'function') {
                    startNotificationPolling(); // Begin lightweight real-time notifications
                }
                
                // Auto-load problem reports count (for badge) if helper exists
                if (typeof loadProblemReportsCount === 'function') {
                    loadProblemReportsCount();
                }
            }, 600);
        });
        
        function startDashboardAutoRefresh() {
            if (dashboardAutoRefreshInterval) return;
            dashboardAutoRefreshInterval = setInterval(() => {
                if (currentSection === 'dashboard') {
                    loadDashboardData(false, false);
                }
            }, 60000); // refresh every 60s
        }
        
        // Also handle page load event (for redirects/reloads)
        window.addEventListener('load', function() {
            // If dashboard section should be shown, ensure data loads
            const hash = window.location.hash.replace('#', '');
            if (!hash || hash === 'dashboard') {
                // Only load if not already loaded or if page was reloaded
                if (currentSection === 'dashboard' && document.getElementById('dashboard').classList.contains('active')) {
                    // Check if stats are still at 0 (not loaded yet)
                    const totalStudentsEl = document.getElementById('totalStudents');
                    if (totalStudentsEl && totalStudentsEl.textContent === '0') {
                        setTimeout(() => {
                            loadDashboardData(true, false);
                        }, 200);
                    }
                }
            }
        });

        // Update admin avatar in header (fallback implementation)
        function updateAdminAvatar() {
            try {
                const userData = JSON.parse(localStorage.getItem('userData') || '{}');
                const name = userData.name || userData.adminName || 'Admin';
                const initial = name ? (name[0] || 'A').toUpperCase() : 'A';
                
                const headerAvatar = document.getElementById('adminAvatar');
                const sidebarAvatar = document.getElementById('sidebarAdminAvatar');
                
                if (headerAvatar) headerAvatar.textContent = initial;
                if (sidebarAvatar) sidebarAvatar.textContent = initial;
            } catch (e) {
                console.warn('updateAdminAvatar failed:', e);
            }
        }

        // Load admin notification count if updateAdminNotificationBadge doesn't work
        async function loadAdminNotificationCount() {
            try {
                const response = await fetch(`backend/notifications.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (response.ok) {
                    const result = await response.json();
                    if (result.success && result.data) {
                        const unreadCount = result.data.unread_count || 0;
                        const badge = document.getElementById('notificationsBadge');
                        if (badge) {
                            if (unreadCount > 0) {
                                badge.textContent = unreadCount;
                                badge.style.display = 'flex';
                            } else {
                                badge.style.display = 'none';
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading notification count:', error);
            }
        }

        // Load problem reports count for badge
        async function loadProblemReportsCount() {
            try {
                const response = await fetch(`backend/problem_reports.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (response.ok) {
                    const result = await response.json();
                    if (result.success && result.data && result.data.stats) {
                        const pendingCount = result.data.stats.pending || 0;
                        const badge = document.getElementById('problemReportsBadge');
                        if (badge) {
                            if (pendingCount > 0) {
                                badge.textContent = pendingCount;
                                badge.style.display = 'flex';
                            } else {
                                badge.style.display = 'none';
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading problem reports count:', error);
            }
        }

        // Authentication check
        function checkAuth() {
            const token = localStorage.getItem('token');
            const userData = JSON.parse(localStorage.getItem('userData') || '{}');
            
            if (!token || userData.userType !== 'admin') {
                window.location.href = 'login.php';
                return;
            }
            
            // Update admin name in header
            setAdminDisplayName(userData.name || 'Admin');
            document.title = `${userData.name || 'Admin'} - Admin Dashboard - SIBA`;
        }

        // Navigation
        function initializeNavigation() {
            // Handle regular nav items
            const navItems = document.querySelectorAll('.nav-item[data-section]');
            navItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const section = this.getAttribute('data-section');
                    const internshipTabTarget = this.getAttribute('data-internship-tab');
                    showSection(section);
                    
                    // Update active state
                    navItems.forEach(nav => nav.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Auto-expand parent section if it's a sub-item
                    if (this.classList.contains('nav-sub-item')) {
                        autoExpandParentSection(section);
                    }

                    if (section === 'internships' && internshipTabTarget) {
                        setInternshipTab(internshipTabTarget);
                        document.getElementById('internships')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });

            // Handle expandable section headers
            const sectionHeaders = document.querySelectorAll('.nav-section-header[data-section-toggle]');
            sectionHeaders.forEach(header => {
                header.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const sectionId = this.getAttribute('data-section-toggle');
                    toggleSection(sectionId);
                });
            });

            // Auto-expand sections based on current section
            autoExpandSectionsForCurrentSection();

            // Handle hash changes (back/forward browser buttons)
            window.addEventListener('hashchange', function() {
                const hash = window.location.hash.replace('#', '');
                if (hash) {
                    showSection(hash);
                    autoExpandParentSection(hash);
                } else {
                    // If no hash, show dashboard
                    showSection('dashboard');
                }
            });
        }

        // Toggle expandable section
        function toggleSection(sectionId) {
            const itemsContainer = document.getElementById(sectionId + '-items');
            const header = document.querySelector(`[data-section-toggle="${sectionId}"]`);
            
            if (!itemsContainer || !header) return;

            const isExpanded = itemsContainer.classList.contains('expanded');
            
            if (isExpanded) {
                itemsContainer.classList.remove('expanded');
                header.classList.remove('active');
            } else {
                itemsContainer.classList.add('expanded');
                header.classList.add('active');
            }
        }

        // Auto-expand parent section when sub-item is clicked
        function autoExpandParentSection(section) {
            let parentSectionId = null;
            
            // Social Internship sections
            if (['registration-forms', 'feedback-management', 'certificates', 'completedInternships'].includes(section)) {
                parentSectionId = 'social-internship';
            }
            // Corporate Internship sections
            else if (['registration-forms-corporate', 'feedback-management-corporate', 'certificates-corporate', 'completedInternshipsCorporate'].includes(section)) {
                parentSectionId = 'corporate-internship';
            }
            else if (section === 'internships') {
                parentSectionId = 'internships-section';
            }

            if (parentSectionId) {
                const itemsContainer = document.getElementById(parentSectionId + '-items');
                const header = document.querySelector(`[data-section-toggle="${parentSectionId}"]`);
                
                if (itemsContainer && header) {
                    itemsContainer.classList.add('expanded');
                    header.classList.add('active');
                }
            }
        }

        // Auto-expand sections based on current section in URL hash
        function autoExpandSectionsForCurrentSection() {
            const hash = window.location.hash.replace('#', '');
            if (hash) {
                setTimeout(() => {
                    autoExpandParentSection(hash);
                }, 100);
            }
        }

        function showSection(sectionName) {
            // Hide all sections
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Show selected section
            const targetSection = document.getElementById(sectionName);
            if (targetSection) {
                targetSection.classList.add('active');
            }
            currentSection = sectionName;
            if (sectionName === 'internships') {
                setInternshipTab(currentInternshipTab);
            }
            
            // Update active nav items
            document.querySelectorAll('.nav-item[data-section]').forEach(item => {
                if (sectionName === 'internships' && item.hasAttribute('data-internship-tab')) {
                    item.classList.toggle('active', item.getAttribute('data-internship-tab') === currentInternshipTab);
                    if (item.classList.contains('active')) {
                        autoExpandParentSection('internships');
                    }
                } else if (!item.hasAttribute('data-internship-tab')) {
                    item.classList.toggle('active', item.getAttribute('data-section') === sectionName);
                    if (item.classList.contains('active')) {
                    autoExpandParentSection(sectionName);
                    }
                } else {
                    item.classList.remove('active');
                }
            });
            
            // Always load section data when showing section (including dashboard)
            loadSectionData(sectionName);
        }

        // Load section-specific data
        function loadSectionData(section) {
            switch(section) {
                case 'dashboard':
                    loadDashboardData(true, true);
                    break;
                case 'students':
                    loadStudents();
                    break;
                case 'registration-forms':
                    loadRegistrationForms();
                    break;
                case 'registration-forms-corporate':
                    loadCorporateRegistrationForms();
                    break;
                case 'feedback-management-corporate':
                    loadCorporateFeedbackManagement();
                    break;
                case 'feedback-management':
                    loadFeedbackManagement();
                    break;
                case 'certificates':
                    loadCertificates();
                    break;
                case 'certificates-corporate':
                    loadCorporateCertificates();
                    break;
                case 'completedInternships':
                    loadCompletedInternships();
                    break;
                case 'reference-letters':
                    loadReferenceLetters();
                    break;
                case 'completedInternshipsCorporate':
                    loadCompletedCorporateInternships();
                    break;
                case 'internships':
                    loadInternships();
                    break;
                case 'companies':
                    loadCompanies();
                    break;
                // applications removed
            case 'reviews':
                loadReviews();
                break;
            case 'problem-reports':
                loadProblemReports();
                break;
            case 'notifications':
                // Only load notifications when notifications section is opened
                // Close any banners/toasts when entering notifications section
                closeAdminNotificationBanner();
                // Remove any notification toasts
                document.querySelectorAll('.notification-toast.admin-toast').forEach(toast => toast.remove());
                
                if (typeof loadAdminNotificationsRealtime === 'function') {
                    loadAdminNotificationsRealtime();
                } else if (typeof loadAdminNotifications === 'function') {
                    loadAdminNotifications();
                } else {
                    console.warn('loadAdminNotifications function not found');
                }
                break;
            case 'completed':
                loadCompletedInternships();
                break;
            case 'reports':
                loadReports();
                break;
                case 'profile':
                    loadProfile();
                    break;
                case 'find-students':
                    bindAdminTalentButtons();
                    loadAdminTalentStudents(!adminTalentOptionsLoaded);
                    break;
            }
        }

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

        // Dashboard data
        async function loadDashboardData(showSuccessNotification = false, activateDashboardSection = false) {
            try {
                console.log('Loading dashboard data...');
                console.log('Token available:', !!token);
                
                if (activateDashboardSection) {
                const dashboardSection = document.getElementById('dashboard');
                if (dashboardSection) {
                    dashboardSection.classList.add('active');
                    }
                    currentSection = 'dashboard';
                }
                
                if (!token) {
                    console.error('No token available for API call');
                    showNotification('Authentication required. Please login again.', 'error', 5000);
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 2000);
                    return;
                }
                
                // Show loading state on dashboard
                const statsContainer = document.querySelector('#dashboard .stats-grid');
                if (statsContainer) {
                    statsContainer.style.opacity = '0.6';
                }
                
                const response = await fetch(`backend/statistics.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                let result;
                try {
                    const text = await response.text();
                    console.log('Raw response:', text);
                    result = JSON.parse(text);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    console.error('Response text:', await response.clone().text());
                    throw new Error('Invalid JSON response from server');
                }
                console.log('API Response:', result);
                
                if (result.success) {
                    console.log('Dashboard data loaded successfully');
                    updateDashboardStats(result.data);
                    updateRecentActivity(result.data);
                    createCharts(result.data);
                    
                    if (statsContainer) {
                        statsContainer.style.opacity = '1';
                    }
                    
                    if (result.data.user && result.data.user.name) {
                        setAdminDisplayName(result.data.user.name);
                        document.title = `${result.data.user.name} - Admin Dashboard - SIBA`;
                    }
                    
                    const stats = result.data.stats || {};
                    const totalPending = (stats.registrations?.pending || 0) + (stats.problems?.pending || 0);
                    
                    const shouldNotify = showSuccessNotification || !dashboardInitialLoadComplete;
                    if (shouldNotify) {
                        const message = totalPending > 0
                            ? `Dashboard loaded! ${totalPending} pending item(s) require attention.`
                            : (dashboardInitialLoadComplete ? 'Dashboard stats refreshed successfully.' : 'Dashboard data loaded successfully!');
                        showNotification(message, 'success', 3500);
                    }
                    
                    dashboardInitialLoadComplete = true;
                    startDashboardAutoRefresh();
                } else {
                    console.error('API returned error:', result.message);
                    if (statsContainer) {
                        statsContainer.style.opacity = '1';
                    }
                    showError('Failed to load dashboard data: ' + result.message);
                    showNotification('Failed to load dashboard data: ' + result.message, 'error', 5000);
                }
            } catch (error) {
                console.error('Error loading dashboard data:', error);
                const statsContainer = document.querySelector('#dashboard .stats-grid');
                if (statsContainer) {
                    statsContainer.style.opacity = '1';
                }
                showError('Error loading dashboard data: ' + error.message);
                showNotification('Error loading dashboard data: ' + error.message, 'error', 5000);
            }
        }

        function updateDashboardStats(data) {
            console.log('Updating dashboard stats with data:', data);
            const stats = data.stats;
            console.log('Stats object:', stats);
            
            // 1. Total Students
            const totalStudentsEl = document.getElementById('totalStudents');
            if (totalStudentsEl) {
                totalStudentsEl.textContent = stats.totalStudents || 0;
            }
            
            // 2. Pending Registration of Social
            const pendingRegSocialEl = document.getElementById('pendingRegistrationsSocial');
            if (pendingRegSocialEl) {
                pendingRegSocialEl.textContent = stats.pendingRegistrationsSocial || stats.registrations?.pending || 0;
            }
            
            // 3. Pending Registration of Corporate
            const pendingRegCorporateEl = document.getElementById('pendingRegistrationsCorporate');
            if (pendingRegCorporateEl) {
                pendingRegCorporateEl.textContent = stats.pendingRegistrationsCorporate || stats.corporateRegistrations?.pending || 0;
            }
            
            // 4. Pending Certificate Approval of Social
            const pendingCertSocialEl = document.getElementById('pendingCertificatesSocial');
            if (pendingCertSocialEl) {
                pendingCertSocialEl.textContent = stats.pendingCertificatesSocial || 0;
            }
            
            // 5. Pending Certificate Approval of Corporate
            const pendingCertCorporateEl = document.getElementById('pendingCertificatesCorporate');
            if (pendingCertCorporateEl) {
                pendingCertCorporateEl.textContent = stats.pendingCertificatesCorporate || 0;
            }
            
            // 6. Complete Corporate Internship
            const completedCorporateEl = document.getElementById('completedCorporateInternships');
            if (completedCorporateEl) {
                completedCorporateEl.textContent = stats.completedCorporateInternships || 0;
            }
            
            // 7. Complete Social Internships
            const completedSocialEl = document.getElementById('completedSocialInternships');
            if (completedSocialEl) {
                completedSocialEl.textContent = stats.completedSocialInternships || stats.internships?.fully_completed || 0;
            }
            
            // 8. Pending Problem Report Reply
            const pendingProblemsEl = document.getElementById('pendingProblems');
            if (pendingProblemsEl) {
                pendingProblemsEl.textContent = stats.problems?.pending || 0;
            }
            
            // 9. Total Companies Registered
            const totalCompaniesEl = document.getElementById('totalCompanies');
            if (totalCompaniesEl) {
                totalCompaniesEl.textContent = stats.totalCompanies || 0;
            }
            
            // 10. Pending Approval of Company Internships
            const pendingCompanyInternshipsEl = document.getElementById('pendingCompanyInternships');
            if (pendingCompanyInternshipsEl) {
                pendingCompanyInternshipsEl.textContent = stats.pendingCompanyInternships || stats.internships?.pending || 0;
            }
            
            // Fix Active Internships display
            const activeInternshipsEl = document.getElementById('activeInternships');
            if (activeInternshipsEl) {
                activeInternshipsEl.textContent = stats.internships?.approved || 0;
            }
            
            console.log('Dashboard stats updated successfully');
        }

        function updateRecentActivity(data) {
            const tbody = document.getElementById('recentActivityBody');
            const recentInternships = data.recentInternships || [];
            const recentRegistrations = (data.recentRegistrations || data.recentRegistrationForms || []);
            const recentProblemReports = (data.recentProblemReports || []);
            
            let html = '';
            
            // Add recent internships
            recentInternships.forEach(internship => {
                html += `
                    <tr>
                        <td><i class="fas fa-briefcase text-primary"></i> Internship</td>
                        <td>${internship.title} posted by ${internship.company_name}</td>
                        <td>${internship.company_name}</td>
                        <td><span class="status-badge status-${internship.status}">${internship.status}</span></td>
                        <td>${new Date(internship.created_at).toLocaleDateString()}</td>
                    </tr>
                `;
            });
            
            // Add recent registration forms
            recentRegistrations.forEach(reg => {
                html += `
                    <tr>
                        <td><i class="fas fa-clipboard-list text-purple"></i> Registration</td>
                        <td>${reg.name || reg.student_name} submitted internship registration (${reg.organization_name || 'N/A'})</td>
                        <td>${reg.name || reg.student_name}</td>
                        <td><span class="status-badge status-${reg.status}">${reg.status}</span></td>
                        <td>${new Date(reg.created_at).toLocaleDateString()}</td>
                    </tr>
                `;
            });

            // Add recent problem reports
            recentProblemReports.forEach(pr => {
                html += `
                    <tr>
                        <td><i class="fas fa-exclamation-triangle text-warning"></i> Problem</td>
                        <td>${pr.student_name}: ${pr.problem_title}</td>
                        <td>${pr.student_name}</td>
                        <td><span class="status-badge status-${pr.status}">${pr.status}</span></td>
                        <td>${new Date(pr.created_at).toLocaleDateString()}</td>
                    </tr>
                `;
            });
            
            if (html === '') {
                html = '<tr><td colspan="5" class="loading">No recent activity</td></tr>';
            }
            
            tbody.innerHTML = html;
        }

        // Destroy existing charts
        function destroyCharts() {
            Object.keys(charts).forEach(key => {
                if (charts[key]) {
                    charts[key].destroy();
                    charts[key] = null;
                }
            });
            charts = {};
        }

        function createCharts(data) {
            // Destroy existing charts first
            destroyCharts();
            
            // Internship trends chart
            const ctx1 = document.getElementById('internshipChart');
            if (ctx1 && data.monthlyStats) {
                charts.internshipChart = new Chart(ctx1, {
                    type: 'line',
                    data: {
                        labels: data.monthlyStats.map(item => item.month),
                        datasets: [{
                            label: 'Internships',
                            data: data.monthlyStats.map(item => item.total),
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37, 99, 235, 0.1)',
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }

            // Quick stats
            const quickStats = document.getElementById('quickStats');
            if (quickStats && data.stats) {
                const stats = data.stats;
                const depts = (data.departmentCounts || []).map(row => `
                    <div style="display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px dashed #e5e7eb;">
                        <span style="color: var(--text-secondary);">${row.department || 'Unspecified'}</span>
                        <span style="font-weight:bold;">${row.total}</span>
                    </div>
                `).join('');

                quickStats.innerHTML = `
                    <div style="margin-bottom:1rem;">
                        <div style="font-size:0.875rem; color: var(--text-secondary);">Pending Registration Approvals</div>
                        <div style="font-size:1.5rem; font-weight:bold; color: var(--warning-color);">${(stats.registrations && stats.registrations.pending) || 0}</div>
                    </div>
                    <div style="margin-bottom:1rem;">
                        <div style="font-size:0.875rem; color: var(--text-secondary);">Pending Problem Reports</div>
                        <div style="font-size:1.5rem; font-weight:bold; color: var(--warning-color);">${(stats.problems && stats.problems.pending) || 0}</div>
                    </div>
                    <div style="margin-bottom:1rem;">
                        <div style="font-size:0.875rem; color: var(--text-secondary);">Active Internships</div>
                        <div style="font-size:1.5rem; font-weight:bold; color: var(--primary-color);">${(stats.internships && stats.internships.approved) || 0}</div>
                    </div>
                    <div style="margin-top:1rem;">
                        <div style="font-size:0.95rem; font-weight:600; margin-bottom:6px;">Departments - Total Posted Internships</div>
                        ${depts || '<div style="color:#9ca3af;">No department data</div>'}
                    </div>
                `;
            }
        }

        // Load students
        async function loadStudents() {
            try {
                const response = await fetch('backend/students.php', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    renderStudentsTable(result.data.students);
                }
            } catch (error) {
                console.error('Error loading students:', error);
            }
        }

        async function loadRegistrationForms() {
            try {
                console.log('Loading social internship registration forms with token:', token);
                
                const response = await fetch(`backend/registration_forms.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                let result;
                try {
                    const text = await response.text();
                    console.log('Raw registration forms response:', text);
                    result = JSON.parse(text);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    throw new Error('Invalid JSON response from server');
                }
                console.log('Registration forms result:', result);
                
                if (result.success) {
                    // Store all registrations for filtering
                    allRegistrations = result.data.registrations || [];
                    // Apply existing filters after loading data
                    const searchTerm = document.getElementById('registrationSearch')?.value || '';
                    const statusFilter = document.getElementById('registrationStatusFilter')?.value || '';
                    const departmentFilter = document.getElementById('registrationDepartmentFilter')?.value || '';
                    filterRegistrationForms(searchTerm, statusFilter, departmentFilter);
                } else {
                    console.error('Failed to load registration forms:', result.message);
                    document.getElementById('registrationTableBody').innerHTML = 
                        '<tr><td colspan="12">Error loading registration forms: ' + result.message + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading registration forms:', error);
                document.getElementById('registrationTableBody').innerHTML = 
                    '<tr><td colspan="12">Error loading registration forms. Please check console for details.</td></tr>';
            }
        }
        async function loadCorporateRegistrationForms() {
            try {
                console.log('Loading corporate internship registration forms with token:', token);

                const response = await fetch(`backend/registration_forms_corporate.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });

                console.log('Corporate response status:', response.status);

                const rawText = await response.text();

                if (!response.ok) {
                    console.error('Corporate registration forms raw response (error):', rawText);
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                let result;
                try {
                    result = JSON.parse(rawText);
                } catch (parseError) {
                    console.error('Failed to parse corporate registrations response as JSON:', parseError, rawText);
                    document.getElementById('corporateRegistrationTableBody').innerHTML =
                        '<tr><td colspan="10">Error loading corporate registration forms: Invalid server response</td></tr>';
                    return;
                }
 
                console.log('Corporate registration forms result:', result);

                if (result.success) {
                    // Store all registrations for filtering
                    allCorporateRegistrations = result.data.registrations || [];
                    renderCorporateRegistrationFormsTable(allCorporateRegistrations);
                    setupCorporateRegistrationFilters();
                } else {
                    console.error('Failed to load corporate registration forms:', result.message);
                    document.getElementById('corporateRegistrationTableBody').innerHTML =
                        '<tr><td colspan="10">Error loading corporate registration forms: ' + result.message + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading corporate registration forms:', error);
                document.getElementById('corporateRegistrationTableBody').innerHTML =
                    '<tr><td colspan="10">Error loading corporate registration forms. Please check console for details.</td></tr>';
            }
        }

        function renderRegistrationFormsTable(registrations) {
            const tbody = document.getElementById('registrationTableBody');
            
            if (!registrations.length) {
                tbody.innerHTML = '<tr><td colspan="10">No registration forms found</td></tr>';
                return;
            }

            tbody.innerHTML = registrations.map(reg => `
                <tr>
                    <td>
                        <div>
                            <strong>${reg.cms_id || 'N/A'}</strong>
                        </div>
                    </td>
                    <td>
                        <div>
                            <strong>${reg.name || 'N/A'}</strong>
                        </div>
                    </td>
                    <td>
                        <div>
                            <strong>${reg.organization_name || 'N/A'}</strong>
                        </div>
                    </td>
                    <td>
                        <div>
                            <small>${reg.student_email || reg.email || 'N/A'}</small>
                        </div>
                    </td>
                    <td>
                        <div>
                            <span class="department-badge">${reg.majors || reg.department || 'N/A'}</span>
                        </div>
                    </td>
                    <td>
                        <div>
                            <span class="semester-badge">${reg.number_of_internship || 'N/A'}</span>
                        </div>
                    </td>
                    <td>
                        <div>
                            <span class="semester-badge">${reg.semester || 'N/A'}</span>
                        </div>
                    </td>
                    <td>
                        <span class="status-badge ${reg.status}">${reg.status}</span>
                    </td>
                    <td>${new Date(reg.created_at).toLocaleDateString()}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-view" onclick="viewRegistrationForm(${reg.id})" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn-approve" onclick="approveRegistration(${reg.id})" title="Approve" ${reg.status === 'approved' ? 'disabled' : ''}>
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn-reject" onclick="rejectRegistration(${reg.id})" title="Reject" ${reg.status === 'rejected' ? 'disabled' : ''}>
                                <i class="fas fa-times"></i>
                            </button>
                            ${reg.status === 'approved' && !reg.feedback_sent ? `
                                <button class="btn-send" onclick="sendFeedbackRequest(${reg.id})" title="Send Feedback Form">
                                    <i class="fas fa-comments"></i>
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        // Filter registration forms by search term, status, and department
        function filterRegistrationForms(searchTerm, statusFilter, departmentFilter) {
            // If no data loaded yet, return early
            if (!allRegistrations || allRegistrations.length === 0) {
                console.log('No registration data to filter');
                return;
            }
            
            let filtered = [...allRegistrations];
            
            // Apply search filter (by name or CMS ID)
            if (searchTerm && searchTerm.trim()) {
                const term = searchTerm.trim().toLowerCase();
                filtered = filtered.filter(reg => {
                    const name = (reg.name || '').toLowerCase();
                    const cmsId = (reg.cms_id || '').toLowerCase();
                    return name.includes(term) || cmsId.includes(term);
                });
            }
            
            // Apply status filter
            if (statusFilter && statusFilter.trim()) {
                filtered = filtered.filter(reg => {
                    return (reg.status || '').toLowerCase() === statusFilter.toLowerCase();
                });
            }
            
            // Apply department/major filter
            if (departmentFilter && departmentFilter.trim()) {
                const deptFilter = departmentFilter.trim().toLowerCase();
                filtered = filtered.filter(reg => {
                    const dept = (reg.department || reg.majors || '').toLowerCase();
                    // Match exactly or if the major contains the filter value
                    return dept === deptFilter || dept.includes(deptFilter);
                });
            }
            
            renderRegistrationFormsTable(filtered);
        }

        function renderCorporateRegistrationFormsTable(registrations) {
            const tbody = document.getElementById('corporateRegistrationTableBody');

            if (!registrations.length) {
                tbody.innerHTML = '<tr><td colspan="10">No corporate registration forms found</td></tr>';
                return;
            }

            tbody.innerHTML = registrations.map(reg => `
                <tr>
                    <td><strong>${reg.cms_id || 'N/A'}</strong></td>
                    <td>
                        <div><strong>${reg.name || 'N/A'}</strong></div>
                    </td>
                    <td>
                        <div><strong>${reg.organization_name || 'N/A'}</strong></div>
                    </td>
                    <td>
                        <div><small>${reg.student_email || reg.email || 'N/A'}</small></div>
                    </td>
                    <td>
                        <div><span class="department-badge">${reg.department || reg.majors || 'N/A'}</span></div>
                    </td>
                    <td>${reg.number_of_internship ?? 'N/A'}</td>
                    <td>
                        <div><span class="semester-badge">${reg.semester || 'N/A'}</span></div>
                    </td>
                    <td>
                        <span class="status-badge status-${reg.status}">${reg.status ? reg.status.charAt(0).toUpperCase() + reg.status.slice(1) : 'N/A'}</span>
                    </td>
                    <td>${new Date(reg.created_at).toLocaleDateString()}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-view" onclick="viewCorporateRegistrationForm(${reg.id})" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn-approve" onclick="approveCorporateRegistration(${reg.id})" title="Approve" ${reg.status === 'approved' ? 'disabled' : ''}>
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn-reject" onclick="rejectCorporateRegistration(${reg.id})" title="Reject" ${reg.status === 'rejected' ? 'disabled' : ''}>
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        // Setup search and filter functionality for corporate registrations
        function setupCorporateRegistrationFilters() {
            const searchInput = document.getElementById('corporateRegistrationSearch');
            const statusFilter = document.getElementById('corporateRegistrationStatusFilter');
            const majorFilter = document.getElementById('corporateRegistrationMajorFilter');

            function filterTable() {
                const searchTerm = (searchInput?.value || '').toLowerCase();
                const statusValue = statusFilter?.value || '';
                const majorValue = majorFilter?.value || '';

                const filtered = allCorporateRegistrations.filter(reg => {
                    // Search filter
                    const matchesSearch = !searchTerm || 
                        (reg.cms_id && reg.cms_id.toLowerCase().includes(searchTerm)) ||
                        (reg.name && reg.name.toLowerCase().includes(searchTerm)) ||
                        (reg.organization_name && reg.organization_name.toLowerCase().includes(searchTerm)) ||
                        (reg.student_email && reg.student_email.toLowerCase().includes(searchTerm)) ||
                        (reg.email && reg.email.toLowerCase().includes(searchTerm)) ||
                        (reg.majors && reg.majors.toLowerCase().includes(searchTerm)) ||
                        (reg.department && reg.department.toLowerCase().includes(searchTerm));

                    // Status filter
                    const matchesStatus = !statusValue || (reg.status && reg.status.toLowerCase() === statusValue.toLowerCase());

                    // Major filter
                    const matchesMajor = !majorValue || 
                        (reg.majors && reg.majors === majorValue) ||
                        (reg.department && reg.department === majorValue);

                    return matchesSearch && matchesStatus && matchesMajor;
                });

                renderCorporateRegistrationFormsTable(filtered);
            }

            if (searchInput) {
                searchInput.addEventListener('input', filterTable);
            }
            if (statusFilter) {
                statusFilter.addEventListener('change', filterTable);
            }
            if (majorFilter) {
                majorFilter.addEventListener('change', filterTable);
            }
        }

        function renderStudentsTable(students) {
            const tbody = document.getElementById('studentsTableBody');
            
            if (!students.length) {
                tbody.innerHTML = '<tr><td colspan="11">No students found</td></tr>';
                return;
            }
            
            const html = students.map((student, index) => `
                <tr>
                    <td>${student.id || index + 1}</td>
                    <td>
                        <div>
                            <strong>${student.name}</strong>
                        </div>
                    </td>
                    <td>
                        <div>
                            <small>${student.email}</small>
                        </div>
                    </td>
                    <td>
                        <div>
                            <strong>${student.cms_id || 'N/A'}</strong>
                        </div>
                    </td>
                    <td>
                        <div>
                            <span class="department-badge">${student.department || 'N/A'}</span>
                        </div>
                    </td>
                    <td>
                        <div>
                            <span class="program-badge">${student.degree_program || 'N/A'}</span>
                        </div>
                    </td>
                    <td>
                        <div>
                            <span class="semester-badge">${student.semester || 'N/A'}</span>
                        </div>
                    </td>
                    <td><span class="status-badge status-${student.status === 'active' || student.status === 'approved' ? 'approved' : (student.status || 'pending')}">${student.status === 'active' || student.status === 'approved' ? 'Approved' : (student.status || 'Pending')}</span></td>
                    <td>${new Date(student.created_at).toLocaleDateString()}</td>
                    <td><span class="badge bg-info">${student.application_count || 0} Applications</span></td>
                    <td>
                        <button class="action-btn btn-info" onclick="viewStudentDetails(${student.id})">View Details</button>
                        ${student.status === 'pending' || !student.status ? 
                            `<button class="action-btn btn-success" onclick="approveStudent(${student.id})">Approve</button>` :
                            `<button class="action-btn btn-primary" onclick="approveStudent(${student.id})">Approve</button>`
                        }
                        <button class="action-btn btn-danger" onclick="rejectStudent(${student.id})">Reject</button>
                    </td>
                </tr>
            `).join('');
            
            tbody.innerHTML = html;
        }

        // Load internships
        async function loadInternships() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    const errorText = await response.text();
                    console.error('Internships API error:', response.status, errorText);
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                let result;
                try {
                    const text = await response.text();
                    console.log('Raw internships response:', text);
                    result = JSON.parse(text);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    throw new Error('Invalid JSON response from server');
                }
                
                if (result.success) {
                    // Store internships globally for access in other functions
                    window.currentInternships = result.data.internships;
                    renderInternshipsTable(result.data.internships);
                }
            } catch (error) {
                console.error('Error loading internships:', error);
            }
        }
        function renderInternshipsTable(internships) {
            const tbody = document.getElementById('internshipsTableBody');
            
            if (!internships.length) {
                tbody.innerHTML = '<tr><td colspan="10">No internships found</td></tr>';
                return;
            }
            
            const html = internships.map((internship, index) => {
                // Determine status based on both admin status and application deadline
                let statusClass = '';
                let statusText = internship.status;
                let applicationStatus = internship.application_status || 'active';
                
                // Override status if application deadline has passed
                if (applicationStatus === 'expired') {
                    statusClass = 'status-expired';
                    statusText = 'Expired';
                } else {
                    switch(internship.status) {
                        case 'active':
                            statusClass = 'status-approved';
                            statusText = 'Active';
                            break;
                        case 'pending':
                            statusClass = 'status-pending';
                            statusText = 'Pending';
                            break;
                        case 'rejected':
                            statusClass = 'status-rejected';
                            statusText = 'Rejected';
                            break;
                        case 'inactive':
                            statusClass = 'status-inactive';
                            statusText = 'Inactive';
                            break;
                        default:
                            statusClass = 'status-pending';
                            statusText = 'Pending';
                    }
                }
                
                let actionBtns = '';
                if (internship.status === 'pending') {
                    actionBtns = `
                        <button class="action-btn btn-info" onclick="viewInternshipDetails(${internship.id})">View Details</button>
                        <button class="action-btn btn-success" onclick="approveInternship(${internship.id})">Approve</button>
                        <button class="action-btn btn-danger" onclick="rejectInternship(${internship.id})">Reject</button>
                    `;
                } else if (internship.status === 'active') {
                    actionBtns = `
                        <button class="action-btn btn-info" onclick="viewInternshipDetails(${internship.id})">View Details</button>
                        <span class="status-badge status-approved">Approved</span>
                    `;
                } else if (internship.status === 'rejected') {
                    actionBtns = `
                        <button class="action-btn btn-info" onclick="viewInternshipDetails(${internship.id})">View Details</button>
                        <span class="status-badge status-rejected">Rejected</span>
                    `;
                } else {
                    actionBtns = `
                        <button class="action-btn btn-info" onclick="viewInternshipDetails(${internship.id})">View Details</button>
                        <button class="action-btn btn-primary" onclick="approveInternship(${internship.id})">Approve</button>
                    `;
                }
                
                // Format deadline with expiry indicator
                const deadline = new Date(internship.application_deadline);
                const now = new Date();
                const isExpired = deadline < now;
                const deadlineFormatted = deadline.toLocaleDateString();
                const deadlineDisplay = isExpired ? 
                    `<span class="text-danger">${deadlineFormatted} <i class="fas fa-exclamation-triangle" title="Deadline passed"></i></span>` :
                    deadlineFormatted;

                return `
                    <tr>
                        <td>${index + 1}</td>
                        <td>${internship.title}</td>
                        <td>${internship.company_name}</td>
                        <td>${internship.industry || 'N/A'}</td>
                        <td>${internship.term || 'N/A'}</td>
                        <td>${internship.type || 'N/A'}</td>
                        <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                        <td>${deadlineDisplay}</td>
                        <td>${new Date(internship.created_at).toLocaleDateString()}</td>
                        <td>${actionBtns}</td>
                    </tr>
                `;
            }).join('');
            
            tbody.innerHTML = html;
            renderCompanyInternshipSummary(internships);
        }

        function renderCompanyInternshipSummary(internships) {
            const tbody = document.getElementById('companyInternshipTableBody');
            if (!tbody) return;

            // Filter to show only company-posted internships (those with company_id and no posted_by_admin_id)
            // Exclude rejected internships from admin view (they remain visible to company)
            const companyInternships = internships.filter(i => 
                i.company_id && 
                !i.posted_by_admin_id && 
                (i.status || 'pending').toLowerCase() !== 'rejected'
            );
            
            if (!companyInternships || !companyInternships.length) {
                tbody.innerHTML = '<tr><td colspan="10" class="text-center">No company internships found</td></tr>';
                return;
            }

            const html = companyInternships.map((internship, index) => {
                const status = (internship.status || 'pending').toLowerCase();
                let statusClass = 'status-pending';
                let statusText = 'Pending';
                if (status === 'active') {
                    statusClass = 'status-approved';
                    statusText = 'Active';
                } else if (status === 'rejected') {
                    statusClass = 'status-rejected';
                    statusText = 'Rejected';
                }
                
                const deadline = internship.application_deadline ? new Date(internship.application_deadline).toLocaleDateString() : 'N/A';
                const posted = internship.created_at ? new Date(internship.created_at).toLocaleDateString() : 'N/A';
                
                let actionBtns = '';
                if (status === 'pending') {
                    actionBtns = `
                        <div class="action-buttons">
                            <button class="btn-action btn-approve" onclick="approveCompanyInternship(${internship.id})" title="Approve">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn-action btn-reject" onclick="rejectCompanyInternship(${internship.id})" title="Reject">
                                <i class="fas fa-times"></i>
                            </button>
                            <button class="btn-action btn-view" onclick="viewCompanyInternship(${internship.id})" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    `;
                } else if (status === 'rejected') {
                    actionBtns = `
                        <div class="action-buttons">
                            <button class="btn-action btn-approve" onclick="approveCompanyInternship(${internship.id})" title="Approve">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn-action btn-view" onclick="viewCompanyInternship(${internship.id})" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    `;
                } else {
                    actionBtns = `
                        <div class="action-buttons">
                            <button class="btn-action btn-view" onclick="viewCompanyInternship(${internship.id})" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    `;
                }
                
                return `
                    <tr>
                        <td>${index + 1}</td>
                        <td><strong>${internship.title || 'N/A'}</strong></td>
                        <td>${internship.company_name || 'N/A'}</td>
                        <td>${internship.industry || 'N/A'}</td>
                        <td>${internship.department || 'N/A'}</td>
                        <td>${internship.location || 'N/A'}</td>
                        <td>${deadline}</td>
                        <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                        <td>${posted}</td>
                        <td>${actionBtns}</td>
                    </tr>
                `;
            }).join('');

            tbody.innerHTML = html;
        }
        
        async function approveCompanyInternship(internshipId) {
            if (!confirm('Are you sure you want to approve this internship? It will be visible on the home page.')) {
                return;
            }
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?action=approve&id=${internshipId}&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Internship approved successfully!', 'success', 3000);
                    loadInternships();
                } else {
                    showNotification('Failed to approve internship: ' + (result.message || 'Unknown error'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error approving internship:', error);
                showNotification('Network error. Please try again.', 'error', 5000);
            }
        }
        
        async function rejectCompanyInternship(internshipId) {
            const reason = prompt('Please provide a reason for rejection:');
            if (reason === null) return; // User cancelled
            
            if (!reason.trim()) {
                showNotification('Please provide a reason for rejection', 'warning', 3000);
                return;
            }
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?action=reject&id=${internshipId}&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ reason: reason.trim() })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Internship rejected successfully. It has been removed from your view and the company will see the rejection reason.', 'success', 4000);
                    loadInternships();
                } else {
                    showNotification('Failed to reject internship: ' + (result.message || 'Unknown error'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error rejecting internship:', error);
                showNotification('Network error. Please try again.', 'error', 5000);
            }
        }
        
        function viewCompanyInternship(internshipId) {
            // Find the internship in the loaded data
            const internships = window.currentInternships || [];
            const internship = internships.find(i => i.id == internshipId);
            
            if (!internship) {
                showNotification('Internship not found', 'error', 3000);
                return;
            }
            
            // Create and show modal with internship details (centered)
            const modalHtml = `
                <div class="modal-overlay" id="viewCompanyInternshipModal" onclick="if(event.target === this) closeModal('viewCompanyInternshipModal')">
                    <div class="modal-content" style="max-width: 800px; margin: auto;">
                        <div class="modal-header">
                            <h2>Internship Details</h2>
                            <button class="modal-close" onclick="closeModal('viewCompanyInternshipModal')">&times;</button>
                        </div>
                        <div class="modal-body">
                            <div class="detail-section">
                                <h3>${internship.title || 'N/A'}</h3>
                                <div class="detail-grid">
                                    <div class="detail-item"><label>Company:</label><span>${internship.company_name || 'N/A'}</span></div>
                                    <div class="detail-item"><label>Industry:</label><span>${internship.industry || 'N/A'}</span></div>
                                    <div class="detail-item"><label>Department:</label><span>${internship.department || 'N/A'}</span></div>
                                    <div class="detail-item"><label>Term:</label><span>${internship.term || 'N/A'}</span></div>
                                    <div class="detail-item"><label>Location:</label><span>${internship.location || 'N/A'}</span></div>
                                    <div class="detail-item"><label>Duration:</label><span>${internship.duration || 'N/A'}</span></div>
                                    <div class="detail-item"><label>Application Deadline:</label><span>${internship.application_deadline ? new Date(internship.application_deadline).toLocaleDateString() : 'N/A'}</span></div>
                                    <div class="detail-item"><label>Max Applications:</label><span>${internship.max_applications || 'N/A'}</span></div>
                                    ${internship.application_url ? `<div class="detail-item"><label>Application URL:</label><span><a href="${internship.application_url}" target="_blank">${internship.application_url}</a></span></div>` : ''}
                                    <div class="detail-item"><label>Status:</label><span class="status-badge status-${(internship.status || 'pending').toLowerCase()}">${(internship.status || 'pending').charAt(0).toUpperCase() + (internship.status || 'pending').slice(1)}</span></div>
                                </div>
                            </div>
                            <div class="detail-section">
                                <h4>Description</h4>
                                <p>${internship.description || 'N/A'}</p>
                            </div>
                                    <div class="detail-section">
                                <h4>Requirements</h4>
                                <p>${internship.requirements || 'N/A'}</p>
                            </div>
                            ${internship.status === 'rejected' && internship.rejection_reason ? `
                            <div class="detail-section" style="margin-top: 20px; padding: 16px; background: #fef2f2; border-left: 4px solid #ef4444; border-radius: 6px;">
                                <h4 style="color: #991b1b; margin-bottom: 12px;"><i class="fas fa-exclamation-circle"></i> Rejection Reason</h4>
                                <p style="color: #7f1d1d; margin: 0;">${internship.rejection_reason}</p>
                            </div>
                            ` : ''}
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-secondary" onclick="closeModal('viewCompanyInternshipModal')">Close</button>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal if any
            const existing = document.getElementById('viewCompanyInternshipModal');
            if (existing) existing.remove();
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
        }

        function initInternshipTabs() {
            const buttons = document.querySelectorAll('.internship-tab-btn');
            if (buttons.length) {
                buttons.forEach(button => {
                    button.addEventListener('click', () => {
                        const targetId = button.getAttribute('data-target');
                        setInternshipTab(targetId);
                    });
                });
            }
            setInternshipTab(currentInternshipTab);
        }

        function setInternshipTab(panelId = 'activeInternshipsPanel') {
            const buttons = document.querySelectorAll('.internship-tab-btn');
            const panels = document.querySelectorAll('.internship-tab-panel');
            currentInternshipTab = panelId || 'activeInternshipsPanel';

            if (buttons.length) {
                buttons.forEach(button => {
                    const matches = button.getAttribute('data-target') === currentInternshipTab;
                    button.classList.toggle('active', matches);
                });
            }

            panels.forEach(panel => {
                panel.classList.toggle('active', panel.id === currentInternshipTab);
            });

            // Sync sidebar nav highlighting for internship sub-items
            document.querySelectorAll('.nav-item[data-internship-tab]').forEach(item => {
                item.classList.toggle('active', item.getAttribute('data-internship-tab') === currentInternshipTab);
            });
        }
        // Load companies
        async function loadCompanies() {
            try {
                const token = localStorage.getItem('token');
                if (!token) {
                    document.getElementById('companiesTableBody').innerHTML = '<tr><td colspan="9">Admin token missing. Please log in again.</td></tr>';
                    return;
                }

                const response = await fetch(`backend/companies.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    const rawCompanies = result.data?.companies || [];
            companiesData = rawCompanies.map(c => {
                const normalizedId = Number(c.id ?? c.company_id ?? c.companyId ?? c.ID ?? 0);
                return {
                    ...c,
                    id: normalizedId
                };
            });
                    renderCompaniesTable(companiesData);
                } else {
                    document.getElementById('companiesTableBody').innerHTML = `<tr><td colspan="9">${result.message || 'Failed to load companies'}</td></tr>`;
                }
            } catch (error) {
                console.error('Error loading companies:', error);
                document.getElementById('companiesTableBody').innerHTML = '<tr><td colspan="9">Unable to load companies. Please try again.</td></tr>';
            }
        }

        function renderCompaniesTable(companies) {
            const tbody = document.getElementById('companiesTableBody');
            
            if (!companies.length) {
                tbody.innerHTML = '<tr><td colspan="9">No companies found</td></tr>';
                return;
            }
            
            const html = companies.map((company, index) => {
                const status = company.approval_status || 'pending';
                const statusClass = status === 'approved' ? 'status-approved' : 
                                   status === 'rejected' ? 'status-rejected' : 'status-pending';
                const statusText = status.charAt(0).toUpperCase() + status.slice(1);
                
                return `
                <tr>
                    <td>${index + 1}</td>
                    <td>${company.company_name || 'N/A'}</td>
                    <td>${company.name || 'N/A'}</td>
                    <td>${company.email}</td>
                    <td>${company.city || 'N/A'}</td>
                    <td>${company.industry || 'N/A'}</td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                    <td>${new Date(company.created_at).toLocaleDateString()}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-view" onclick="viewCompanyDetailsByIndex(${index})" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${status === 'pending' ? `
                                <button class="btn-approve" onclick="approveCompanyByIndex(${index})" title="Approve">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn-reject" onclick="rejectCompanyByIndex(${index})" title="Reject & Remove">
                                    <i class="fas fa-times"></i>
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `;
            }).join('');
            
            tbody.innerHTML = html;
        }
        
        function resolveCompanyId(company) {
            return Number(company?.id ?? company?.company_id ?? company?.companyId ?? company?.ID ?? 0);
        }

        function getCompanyByIndex(index) {
            const idx = Number(index);
            if (Number.isNaN(idx) || idx < 0 || idx >= companiesData.length) {
                showNotification('Company data not found', 'error', 4000);
                return null;
            }
            return companiesData[idx];
        }

        async function approveCompany(companyId) {
            companyId = Number(companyId);
            if (!companyId || Number.isNaN(companyId)) {
                showNotification('Invalid company ID', 'error', 4000);
                return;
            }
            if (!confirm('Approve this company registration?')) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/companies.php?company_id=${companyId}&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'approve',
                        company_id: companyId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Company approved successfully!', 'success', 3000);
                    await loadCompanies();
                    if (currentSection === 'dashboard') {
                        await loadDashboardData();
                    }
                } else {
                    showNotification('Failed to approve company: ' + (result.message || 'Unknown error'), 'error', 5000);
                }
            } catch (error) {
                showNotification('Network error. Please try again.', 'error', 5000);
            }
        }
        
        async function rejectCompany(companyId) {
            companyId = Number(companyId);
            if (!companyId || Number.isNaN(companyId)) {
                showNotification('Invalid company ID', 'error', 4000);
                return;
            }
            if (!confirm('Reject this company registration?')) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/companies.php?company_id=${companyId}&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'reject',
                        company_id: companyId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Company rejected successfully!', 'success', 3000);
                    await loadCompanies();
                    if (currentSection === 'dashboard') {
                        await loadDashboardData();
                    }
                } else {
                    showNotification('Failed to reject company: ' + (result.message || 'Unknown error'), 'error', 5000);
                }
            } catch (error) {
                showNotification('Network error. Please try again.', 'error', 5000);
            }
        }
        
        function approveCompanyByIndex(index) {
            const company = getCompanyByIndex(index);
            if (!company) return;
            const companyId = resolveCompanyId(company);
            if (!companyId) {
                showNotification('Invalid company ID', 'error', 4000);
                return;
            }
            approveCompany(companyId);
        }

        function rejectCompanyByIndex(index) {
            const company = getCompanyByIndex(index);
            if (!company) return;
            const companyId = resolveCompanyId(company);
            if (!companyId) {
                showNotification('Invalid company ID', 'error', 4000);
                return;
            }
            rejectCompany(companyId);
        }

        function viewCompanyDetailsByIndex(index) {
            const company = getCompanyByIndex(index);
            if (!company) return;
            
            document.querySelector('.modal-overlay.company-details')?.remove();
            
            const modal = document.createElement('div');
            modal.className = 'modal-overlay company-details';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Company Details - ${company.company_name || 'N/A'}</h3>
                        <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-section">
                            <h4>Contact Person</h4>
                            <div class="form-grid">
                                <div><strong>Name:</strong> ${company.name || 'N/A'}</div>
                                <div><strong>Email:</strong> ${company.email || 'N/A'}</div>
                                <div><strong>Designation:</strong> ${company.designation || 'N/A'}</div>
                                <div><strong>Gender:</strong> ${company.gender ? company.gender.charAt(0).toUpperCase() + company.gender.slice(1) : 'N/A'}</div>
                            </div>
                        </div>
                        <div class="form-section">
                            <h4>Company Information</h4>
                            <div class="form-grid">
                                <div><strong>Industry:</strong> ${company.industry || 'N/A'}</div>
                                <div><strong>City:</strong> ${company.city || 'N/A'}</div>
                                <div style="grid-column: span 2;"><strong>Address:</strong> ${company.address || 'N/A'}</div>
                                <div><strong>Website:</strong> ${company.website ? `<a href="${company.website}" target="_blank">${company.website}</a>` : 'N/A'}</div>
                                <div><strong>Status:</strong> ${company.approval_status ? company.approval_status.charAt(0).toUpperCase() + company.approval_status.slice(1) : 'Pending'}</div>
                                <div><strong>Registered On:</strong> ${company.created_at ? new Date(company.created_at).toLocaleString() : 'N/A'}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" onclick="this.closest('.modal-overlay').remove()">Close</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        // Applications section removed: related functions deleted intentionally

        // Load completed internships
        async function loadCompletedInternships() {
            try {
                const response = await fetch(`backend/completed_internships.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    updateCompletedInternshipsTable(result.data.completed_internships || []);
                } else {
                    document.getElementById('completedTableBody').innerHTML = `
                        <tr><td colspan="9" class="text-center text-danger">Failed to load completed internships</td></tr>
                    `;
                }
            } catch (error) {
                console.error('Error loading completed internships:', error);
                document.getElementById('completedTableBody').innerHTML = `
                    <tr><td colspan="9" class="text-center text-danger">Error loading completed internships</td></tr>
                `;
            }
        }
        // Update completed internships table
        function updateCompletedInternshipsTable(completedInternships) {
            const tbody = document.getElementById('completedTableBody');
            
            if (completedInternships.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center">No completed internships found</td></tr>';
                return;
            }
            
            const html = completedInternships.map(completed => `
                <tr>
                    <td>${completed.id}</td>
                    <td>
                        <div class="student-info">
                            <strong>${completed.student_name || 'N/A'}</strong>
                            <br><small class="text-muted">${completed.cms_id || 'N/A'}</small>
                            <br><small class="text-muted">${completed.student_email || 'N/A'}</small>
                        </div>
                    </td>
                    <td>
                        <div class="internship-info">
                            <strong>${completed.internship_title || 'N/A'}</strong>
                            <br><small class="text-muted">${completed.company_name || 'N/A'}</small>
                        </div>
                    </td>
                    <td>${completed.start_date ? new Date(completed.start_date).toLocaleDateString() : 'N/A'} - ${completed.end_date ? new Date(completed.end_date).toLocaleDateString() : 'N/A'}</td>
                    <td>
                        <div class="certificate-info">
                            <strong>${completed.certificate_type || 'N/A'}</strong>
                            <br><small class="text-muted">${completed.certificate_file || 'N/A'}</small>
                            <br><small class="text-muted">Reviewed by: ${completed.reviewed_by_admin || 'N/A'}</small>
                        </div>
                    </td>
                    <td><span class="badge ${completed.status === 'completed' ? 'bg-success' : completed.status === 'terminated' ? 'bg-danger' : 'bg-warning'}">${completed.status || 'completed'}</span></td>
                    <td>${completed.completion_date ? new Date(completed.completion_date).toLocaleDateString() : 'N/A'}</td>
                    <td>
                        <button class="action-btn btn-info" onclick="viewCompletedInternshipDetails(${completed.id})">
                            <i class="fas fa-eye"></i> View Details
                        </button>
                    </td>
                </tr>
            `).join('');
            
            tbody.innerHTML = html;
        }

        // View completed internship details
        async function viewCompletedInternshipDetails(completedId) {
            try {
                const response = await fetch(`backend/completed_internships.php?id=${completedId}&action=details&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                const result = await response.json();
                
                if (result.success) {
                    showCompletedInternshipModal(result.data.completed_internship);
                } else {
                    alert('Failed to load completed internship details: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading completed internship details:', error);
                alert('Failed to load completed internship details: ' + error.message);
            }
        }
        // Show completed internship modal
        function showCompletedInternshipModal(completed) {
            const modalHtml = `
                <div class="modal fade" id="completedInternshipModal" tabindex="-1" aria-labelledby="completedInternshipModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-xl">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="completedInternshipModalLabel">Completed Internship Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="fw-bold mb-3">Student Information</h6>
                                        <p><strong>Name:</strong> ${completed.student_name || 'N/A'}</p>
                                        <p><strong>Email:</strong> ${completed.student_email || 'N/A'}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-bold mb-3">Internship Information</h6>
                                        <p><strong>Title:</strong> ${completed.internship_title || 'N/A'}</p>
                                        <p><strong>Company:</strong> ${completed.company_name || 'N/A'}</p>
                                        <p><strong>Status:</strong> 
                                            <span class="badge ${completed.status === 'completed' ? 'bg-success' : completed.status === 'terminated' ? 'bg-danger' : 'bg-warning'}">
                                                ${completed.status || 'completed'}
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="fw-bold mb-3">Duration & Grade</h6>
                                        <p><strong>Start Date:</strong> ${completed.start_date ? new Date(completed.start_date).toLocaleDateString() : 'N/A'}</p>
                                        <p><strong>End Date:</strong> ${completed.end_date ? new Date(completed.end_date).toLocaleDateString() : 'N/A'}</p>
                                        <p><strong>Final Grade:</strong> ${completed.final_grade || 'N/A'}</p>
                                        <p><strong>Completion Date:</strong> ${completed.completion_date ? new Date(completed.completion_date).toLocaleDateString() : 'N/A'}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-bold mb-3">Supervisor Information</h6>
                                        <p><strong>Name:</strong> ${completed.supervisor_name || 'N/A'}</p>
                                        <p><strong>Email:</strong> ${completed.supervisor_email || 'N/A'}</p>
                                        <p><strong>Phone:</strong> ${completed.supervisor_phone || 'N/A'}</p>
                                    </div>
                                </div>
                                ${completed.final_report ? `
                                <hr>
                                <div class="row">
                                    <div class="col-12">
                                        <h6 class="fw-bold mb-3">Final Report</h6>
                                        <div class="border p-3 rounded">
                                            <p>${completed.final_report}</p>
                                        </div>
                                    </div>
                                </div>
                                ` : ''}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    <i class="fas fa-times"></i> Close
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal if any
            const existingModal = document.getElementById('completedInternshipModal');
            if (existingModal) {
                existingModal.remove();
            }
            
            // Add modal to body
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            
            // Show modal using Bootstrap
            const modalElement = document.getElementById('completedInternshipModal');
            const modal = new bootstrap.Modal(modalElement);
            modal.show();
        }

        // Load reviews
        async function loadReviews() {
            await loadReviewsWithFilter('all');
        }

        async function loadReviewsWithFilter(filter) {
            try {
                const response = await fetch(`backend/reviews.php?status=${filter}`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    renderReviewsTable(result.data.reviews);
                }
            } catch (error) {
                console.error('Error loading reviews:', error);
            }
        }

        function renderReviewsTable(reviews) {
            const tbody = document.getElementById('reviewsTableBody');
            
            if (!reviews.length) {
                tbody.innerHTML = '<tr><td colspan="8">No reviews found</td></tr>';
                return;
            }
            
            const html = reviews.map((review, index) => `
                <tr>
                    <td>${index + 1}</td>
                    <td>${review.student_name}</td>
                    <td>${review.internship_title}</td>
                    <td>${review.company_name}</td>
                    <td>
                        <div class="rating">
                            ${'★'.repeat(review.rating)}${'☆'.repeat(5-review.rating)}
                        </div>
                    </td>
                    <td><span class="status-badge status-${review.is_approved ? 'approved' : 'pending'}">${review.is_approved ? 'Approved' : 'Pending'}</span></td>
                    <td>${new Date(review.created_at).toLocaleDateString()}</td>
                    <td>
                        ${!review.is_approved ? `
                            <button class="action-btn btn-success" onclick="approveReview(${review.id})">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            <button class="action-btn btn-danger" onclick="rejectReview(${review.id})">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        ` : `
                            <button class="action-btn btn-info" onclick="viewReviewDetails(${review.id})">
                                <i class="fas fa-eye"></i> View
                            </button>
                        `}
                    </td>
                </tr>
            `).join('');
            
            tbody.innerHTML = html;
        }

        // Approve review
        async function approveReview(reviewId) {
            if (!confirm('Are you sure you want to approve this review?')) {
                return;
            }

            try {
                const response = await fetch(`backend/reviews.php?id=${reviewId}&action=approve`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    alert('Review approved successfully!');
                    loadReviews();
                } else {
                    alert('Failed to approve review');
                }
            } catch (error) {
                console.error('Error approving review:', error);
                alert('Failed to approve review');
            }
        }

        // Reject review
        async function rejectReview(reviewId) {
            if (!confirm('Are you sure you want to reject this review? This action cannot be undone.')) {
                return;
            }

            try {
                const response = await fetch(`backend/reviews.php?id=${reviewId}&action=reject`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    alert('Review rejected successfully!');
                    loadReviews();
                } else {
                    alert('Failed to reject review');
                }
            } catch (error) {
                console.error('Error rejecting review:', error);
                alert('Failed to reject review');
            }
        }

        // View review details
        async function viewReviewDetails(reviewId) {
            try {
                const response = await fetch(`backend/reviews.php?id=${reviewId}&action=details`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    showReviewModal(result.data.review);
                } else {
                    alert('Failed to load review details: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading review details:', error);
                alert('Failed to load review details: ' + error.message);
            }
        }

        // Show student modal


        // Close modal function
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                modal.classList.remove('show');
                modal.remove();
            }
            // Also remove backdrop if exists
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.remove();
            }
        }

        // Show review modal
        function showReviewModal(review) {
            const modalContent = `
                <div class="modal fade" id="reviewModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Review Details</h5>
                                <button type="button" class="btn-close" onclick="closeModal('reviewModal')"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Student Information</h6>
                                        <p><strong>Name:</strong> ${review.student_name}</p>
                                        <p><strong>Email:</strong> ${review.student_email}</p>
                                        <p><strong>Role:</strong> ${review.student_role}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Internship Information</h6>
                                        <p><strong>Title:</strong> ${review.internship_title}</p>
                                        <p><strong>Company:</strong> ${review.company_name}</p>
                                        <p><strong>Rating:</strong> 
                                            <span class="rating">${'★'.repeat(review.rating)}${'☆'.repeat(5-review.rating)}</span>
                                        </p>
                                    </div>
                                </div>
                                <hr>
                                <h6>Review Text</h6>
                                <p>${review.review_text}</p>
                                <hr>
                                <p><strong>Submitted:</strong> ${new Date(review.created_at).toLocaleString()}</p>
                                <p><strong>Status:</strong> <span class="status-badge status-${review.is_approved ? 'approved' : 'pending'}">${review.is_approved ? 'Approved' : 'Pending'}</span></p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" onclick="closeModal('reviewModal')">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Remove existing modal if any
            const existingModal = document.getElementById('reviewModal');
            if (existingModal) {
                existingModal.remove();
            }

            // Add modal to body
            document.body.insertAdjacentHTML('beforeend', modalContent);

            // Show modal
            const modal = document.getElementById('reviewModal');
            modal.style.display = 'block';
            modal.classList.add('show');
        }

        // Load problem reports (queries)
        async function loadProblemReports() {
            await loadProblemReportsWithFilter('all');
        }

        async function loadProblemReportsWithFilter(filter = 'all') {
            try {
                const response = await fetch(`backend/problem_reports.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    const errorText = await response.text();
                    console.error('Problem reports API error:', response.status, errorText);
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                let result;
                try {
                    const text = await response.text();
                    console.log('Raw problem reports response:', text);
                    result = JSON.parse(text);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    throw new Error('Invalid JSON response from server');
                }
                
                if (result.success) {
                    let reports = result.data.problem_reports || [];
                    
                    // Filter by status
                    if (filter !== 'all') {
                        reports = reports.filter(r => {
                            if (filter === 'pending') return r.status === 'pending';
                            if (filter === 'replied') return r.status === 'replied' || r.admin_response;
                            if (filter === 'approved') return r.status === 'approved';
                            if (filter === 'rejected') return r.status === 'rejected';
                            return true;
                        });
                    }
                    
                    renderProblemReportsTable(reports);
                } else {
                    document.getElementById('problemReportsTableBody').innerHTML = 
                        '<tr><td colspan="7" class="text-center">Error loading queries: ' + (result.message || 'Unknown error') + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading problem reports:', error);
                document.getElementById('problemReportsTableBody').innerHTML = 
                    '<tr><td colspan="7" class="text-center">Error loading queries. Please try again.</td></tr>';
            }
        }

        function renderProblemReportsTable(reports) {
            const tbody = document.getElementById('problemReportsTableBody');
            
            if (!reports || reports.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center">No queries found</td></tr>';
                return;
            }
            
            const html = reports.map(report => {
                const statusClass = report.status === 'pending' ? 'pending' : 
                                  report.status === 'replied' ? 'approved' : 
                                  report.status === 'approved' ? 'approved' : 'rejected';
                const statusText = report.status === 'pending' ? 'Pending' : 
                                  report.status === 'replied' ? 'Replied' : 
                                  report.status === 'approved' ? 'Approved' : 'Rejected';
                
                return `
                    <tr>
                        <td>${report.id}</td>
                        <td>
                            <div class="student-info">
                                <strong>${report.student_name || 'N/A'}</strong>
                                <br><small class="text-muted">${report.student_email || 'N/A'}</small>
                            </div>
                        </td>
                        <td>${report.problem_title || 'N/A'}</td>
                        <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            ${(report.problem_description || '').substring(0, 100)}${(report.problem_description || '').length > 100 ? '...' : ''}
                        </td>
                        <td><span class="status-badge status-${statusClass}">${statusText}</span></td>
                        <td>${new Date(report.created_at).toLocaleDateString()}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="action-btn btn-info" onclick="viewProblemReport(${report.id})" title="View & Reply">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                ${report.status === 'pending' ? `
                                    <button class="action-btn btn-success" onclick="replyToQuery(${report.id})" title="Reply">
                                        <i class="fas fa-reply"></i> Reply
                                    </button>
                                ` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
            
            tbody.innerHTML = html;
        }

        function filterProblemReportsByStatus(status) {
            loadProblemReportsWithFilter(status);
        }

        // View problem report/query details
        async function viewProblemReport(reportId) {
            try {
                const response = await fetch(`backend/problem_reports.php?id=${reportId}&action=details&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                const result = await response.json();
                
                if (result.success) {
                    showProblemReportModal(result.data.problem_report);
                } else {
                    alert('Failed to load query details: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading query details:', error);
                alert('Failed to load query details');
            }
        }

        // Show problem report modal with reply option
        function showProblemReportModal(report) {
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                <div class="modal-content" style="max-width: 800px;">
                    <div class="modal-header">
                        <h3>Student Query Details</h3>
                        <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-section">
                            <h4>Student Information</h4>
                            <div class="form-grid">
                                <div><strong>Name:</strong> ${report.student_name || 'N/A'}</div>
                                <div><strong>Email:</strong> ${report.student_email || 'N/A'}</div>
                                <div><strong>Date:</strong> ${new Date(report.created_at).toLocaleString()}</div>
                                <div><strong>Status:</strong> <span class="status-badge status-${report.status === 'pending' ? 'pending' : report.status === 'replied' ? 'approved' : report.status}">${report.status === 'pending' ? 'Pending' : report.status === 'replied' ? 'Replied' : report.status}</span></div>
                            </div>
                        </div>
                        <div class="form-section">
                            <h4>Question</h4>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #667eea;">
                                <h5 style="margin: 0 0 10px 0; color: #333;">${report.problem_title || 'N/A'}</h5>
                                <p style="margin: 0; color: #666; white-space: pre-wrap;">${report.problem_description || 'N/A'}</p>
                            </div>
                        </div>
                        ${report.admin_response ? `
                            <div class="form-section">
                                <h4>Your Response</h4>
                                <div style="background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%); color: white; padding: 15px; border-radius: 8px;">
                                    <p style="margin: 0; white-space: pre-wrap;">${report.admin_response}</p>
                                    <p style="margin: 10px 0 0 0; font-size: 12px; opacity: 0.9;">Replied on: ${new Date(report.updated_at).toLocaleString()}</p>
                                </div>
                            </div>
                        ` : `
                            <div class="form-section">
                                <h4>Reply to Query</h4>
                                <textarea id="adminReplyText" rows="5" placeholder="Type your response here..." style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; resize: vertical;"></textarea>
                            </div>
                        `}
                    </div>
                    <div class="modal-footer">
                        ${!report.admin_response ? `
                            <button class="btn btn-success" onclick="submitReply(${report.id})">
                                <i class="fas fa-paper-plane"></i> Send Reply
                            </button>
                        ` : ''}
                        <button class="btn btn-secondary" onclick="this.closest('.modal-overlay').remove()">Close</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        // Reply to query
        async function replyToQuery(reportId) {
            viewProblemReport(reportId);
        }

        // Submit reply
        async function submitReply(reportId) {
            const replyText = document.getElementById('adminReplyText')?.value?.trim();
            
            if (!replyText) {
                alert('Please enter a response');
                return;
            }
            
            try {
                const response = await fetch(`backend/problem_reports.php?id=${reportId}&action=reply&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    },
                    body: JSON.stringify({ admin_response: replyText })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Reply sent successfully!', 'success', 3000);
                    document.querySelector('.modal-overlay')?.remove();
                    loadProblemReports();
                } else {
                    alert('Failed to send reply: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error sending reply:', error);
                alert('Failed to send reply');
            }
        }

        // Approve problem report (legacy - for registration change requests)
        async function approveProblemReport(reportId) {
            const adminResponse = prompt('Enter your response (optional):') || '';
            
            try {
                const response = await fetch(`backend/problem_reports.php?id=${reportId}&action=approve&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    },
                    body: JSON.stringify({ admin_response: adminResponse })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Query approved successfully!', 'success', 3000);
                    loadProblemReports();
                    loadDashboardData();
                } else {
                    alert('Failed to approve: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error approving query:', error);
                alert('Failed to approve query');
            }
        }

        // Reject problem report (legacy)
        async function rejectProblemReport(reportId) {
            const adminResponse = prompt('Enter your response (optional):') || '';
            
            try {
                const response = await fetch(`backend/problem_reports.php?id=${reportId}&action=reject&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    },
                    body: JSON.stringify({ admin_response: adminResponse })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Query rejected successfully!', 'success', 3000);
                    loadProblemReports();
                    loadDashboardData();
                } else {
                    alert('Failed to reject: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error rejecting query:', error);
                alert('Failed to reject query');
            }
        }

        // Load reports
        async function loadReports() {
            try {
                const response = await fetch('backend/dashboard.php?action=get_dashboard_stats', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                if (!result?.success) return;

                const monthly = result.data.monthlyStats || [];
                const appStats = result.data.stats || {};

                const ctx1 = document.getElementById('monthlyChart');
                const ctx2 = document.getElementById('applicationChart');

                if (ctx1) {
                    // Destroy existing chart if it exists
                    if (charts.monthlyChart) {
                        charts.monthlyChart.destroy();
                    }
                    charts.monthlyChart = new Chart(ctx1, {
                        type: 'bar',
                        data: {
                            labels: monthly.map(m => m.month),
                            datasets: [{
                                label: 'Internships Posted',
                                data: monthly.map(m => Number(m.total) || 0),
                                backgroundColor: '#2563eb'
                            }]
                        },
                        options: { responsive: true }
                    });
                }

                if (ctx2) {
                    const pending = Number(appStats?.problems?.pending || 0);
                    const approved = Number(appStats?.problems?.approved || 0);
                    const rejected = Number(appStats?.problems?.rejected || 0);
                    
                    // Destroy existing chart if it exists
                    if (charts.applicationChart) {
                        charts.applicationChart.destroy();
                    }
                    charts.applicationChart = new Chart(ctx2, {
                        type: 'doughnut',
                        data: {
                            labels: ['Pending Reports', 'Approved Reports', 'Rejected Reports'],
                            datasets: [{
                                data: [pending, approved, rejected],
                                backgroundColor: ['#f59e0b', '#10b981', '#ef4444']
                            }]
                        },
                        options: { responsive: true }
                    });
                }
            } catch (e) {
                console.error('Error loading reports:', e);
            }
        }

        // Load profile
        async function loadProfile() {
            try {
                const response = await fetch('backend/profile.php', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    document.getElementById('adminName').value = result.data.admin.name || '';
                    document.getElementById('adminEmail').value = result.data.admin.email || '';
                }
            } catch (error) {
                console.error('Error loading profile:', error);
            }
        }

        // Action functions
        async function approveStudent(id) {
            if (!confirm('Approve this student?')) return;
            
            try {
                const response = await fetch(`backend/students.php?id=${id}&action=approve`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    alert('Student approved successfully!');
                    loadStudents();
                    loadDashboardData();
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                } else {
                    alert('Failed to approve student: ' + result.message);
                }
            } catch (error) {
                console.error('Error approving student:', error);
                alert('Failed to approve student');
            }
        }

        async function rejectStudent(id) {
            if (!confirm('Reject this student? This will remove them from the database.')) return;
            
            try {
                const response = await fetch(`backend/students.php?id=${id}&action=reject`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    alert('Student rejected and removed from database!');
                    loadStudents();
                    loadDashboardData();
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                } else {
                    alert('Failed to reject student: ' + result.message);
                }
            } catch (error) {
                console.error('Error rejecting student:', error);
                alert('Failed to reject student');
            }
        }
        // Registration Form Actions
        async function viewRegistrationForm(id) {
            try {
                console.log('Loading registration form details for ID:', id);
                const token = localStorage.getItem('token');
                
                const response = await fetch(`backend/registration_forms.php?id=${id}&action=view&token=${encodeURIComponent(token)}`, {
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });
                
                console.log('View registration form response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                console.log('View registration form result:', result);
                
                if (result.success) {
                    showRegistrationFormModal(result.data);
                } else {
                    alert('Failed to load registration form: ' + result.message);
                }
            } catch (error) {
                console.error('Error loading registration form:', error);
                alert('Failed to load registration form. Please check console for details.');
            }
        }

        async function approveRegistration(id) {
            if (!confirm('Approve this registration form?')) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/registration_forms.php?id=${id}&action=approve&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    }
                });
                
                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`HTTP error! status: ${response.status}, body: ${errorText}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    // Show alert only once
                    alert('Approved');
                    // Reload registration forms (stay on same tab)
                    await loadRegistrationForms();
                    // Reload dashboard to update sticky cards with new values
                    if (currentSection === 'dashboard') {
                        await loadDashboardData();
                    }
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                } else {
                    showNotification('Failed to approve registration form: ' + (result.message || 'Unknown error'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error approving registration form:', error);
                showNotification('Failed to approve registration form: ' + error.message, 'error', 5000);
            }
        }

        async function rejectRegistration(id) {
            if (!confirm('Reject this registration form? It will be removed from the table.')) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/registration_forms.php?id=${id}&action=reject&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    }
                });
                
                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`HTTP error! status: ${response.status}, body: ${errorText}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    // Show alert only once
                    alert('Rejected');
                    // Reload registration forms (stay on same tab)
                    await loadRegistrationForms();
                    // Reload dashboard to update sticky cards with new values
                    if (currentSection === 'dashboard') {
                        await loadDashboardData();
                    }
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                } else {
                    showNotification('Failed to reject registration form: ' + (result.message || 'Unknown error'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error rejecting registration form:', error);
                showNotification('Failed to reject registration form: ' + error.message, 'error', 5000);
            }
        }
        async function viewCorporateRegistrationForm(id) {
            try {
                console.log('Loading corporate registration form details for ID:', id);
                const token = localStorage.getItem('token');

                const response = await fetch(`backend/registration_forms_corporate.php?id=${id}&action=view&token=${encodeURIComponent(token)}`, {
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });

                console.log('Corporate view response status:', response.status);

                const rawText = await response.text();
                let result;
                try {
                    result = JSON.parse(rawText);
                } catch (parseError) {
                    console.error('Failed to parse corporate registration form response:', parseError, rawText);
                    alert('Failed to load corporate registration form: Invalid server response');
                    return;
                }

                if (result.success) {
                    showRegistrationFormModal(result.data, 'corporate');
                } else {
                    alert('Failed to load corporate registration form: ' + result.message);
                }
            } catch (error) {
                console.error('Error loading corporate registration form:', error);
                alert('Failed to load corporate registration form. Please check console for details.');
            }
        }

        async function approveCorporateRegistration(id) {
            if (!confirm('Approve this corporate registration form?')) return;

            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/registration_forms_corporate.php?id=${id}&action=approve&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    }
                });

                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`HTTP error! status: ${response.status}, body: ${errorText}`);
                }

                const result = await response.json();

                if (result.success) {
                    showNotification('Corporate registration form approved successfully!', 'success', 3000);
                    await loadCorporateRegistrationForms();
                    // Reload dashboard to update sticky cards with new values
                    if (currentSection === 'dashboard') {
                        await loadDashboardData();
                    }
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                    await loadCorporateFeedbackManagement();
                } else {
                    console.error('Approval failed:', result);
                    showNotification('Failed to approve: ' + (result.message || 'Unknown error'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error approving corporate registration form:', error);
                showNotification('Failed to approve corporate registration form: ' + error.message, 'error', 5000);
            }
        }

        async function rejectCorporateRegistration(id) {
            if (!confirm('Reject this corporate registration form? This will delete the registration.')) return;

            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/registration_forms_corporate.php?id=${id}&action=reject&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    }
                });

                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`HTTP error! status: ${response.status}, body: ${errorText}`);
                }

                const result = await response.json();

                if (result.success) {
                    showNotification('Corporate registration form rejected successfully!', 'success', 3000);
                    await loadCorporateRegistrationForms();
                    // Reload dashboard to update sticky cards with new values
                    if (currentSection === 'dashboard') {
                        await loadDashboardData();
                    }
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                } else {
                    console.error('Rejection failed:', result);
                    showNotification('Failed to reject: ' + (result.message || 'Unknown error'), 'error', 5000);
                }
            } catch (error) {
                console.error('Error rejecting corporate registration form:', error);
                showNotification('Failed to reject corporate registration form: ' + error.message, 'error', 5000);
            }
        }
        function showRegistrationFormModal(registration, type = 'social') {
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            const formTypeLabel = type === 'corporate' ? 'Corporate' : 'Social';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>${formTypeLabel} Registration Form Details - ID: ${registration.id}</h3>
                        <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-section">
                            <h4>Student Information</h4>
                            <div class="form-grid">
                                <div><strong>Name:</strong> ${registration.name}</div>
                                <div><strong>Email:</strong> ${registration.student_email || registration.email || 'N/A'}</div>
                                <div><strong>CMS ID:</strong> ${registration.cms_id}</div>
                                <div><strong>Contact Number:</strong> ${registration.contact_number || registration.student_contact || 'N/A'}</div>
                                <div><strong>Department:</strong> ${registration.department || registration.majors || 'N/A'}</div>
                                <div><strong>Program:</strong> ${registration.degree_program || registration.program || 'N/A'}</div>
                                <div><strong>Semester:</strong> ${registration.semester || 'N/A'}</div>
                                <div><strong>Enrolled in Course:</strong> ${registration.enrolled_course || 'N/A'}</div>
                            </div>
                        </div>
                        <div class="form-section">
                            <h4>Internship Information</h4>
                            <div class="form-grid">
                                <div><strong>Organization:</strong> ${registration.organization_name}</div>
                                <div><strong>Reference Type:</strong> ${registration.reference_type === 'cdc' ? 'CDC Reference' : (registration.reference_type === 'own_reference' || registration.reference_type === 'own' ? 'Own Reference' : (registration.reference_type || 'N/A'))}</div>
                                <div><strong>Start Date:</strong> ${registration.start_date ? new Date(registration.start_date).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>End Date:</strong> ${registration.end_date ? new Date(registration.end_date).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>Number of Internship:</strong> ${registration.number_of_internship || 'N/A'}</div>
                                <div><strong>Campus:</strong> ${registration.campus || 'N/A'}</div>
                            </div>
                        </div>
                        <div class="form-section">
                            <h4>Supervisor / Organization Contact</h4>
                            <div class="form-grid">
                                <div><strong>Contact Person:</strong> ${registration.contact_person_name || 'N/A'}</div>
                                <div><strong>Designation:</strong> ${registration.contact_person_designation || 'N/A'}</div>
                                <div><strong>Contact Number:</strong> ${registration.contact_person_number || 'N/A'}</div>
                                <div><strong>Email Address:</strong> ${registration.contact_person_email || 'N/A'}</div>
                                <div style="grid-column: span 2;"><strong>Office Address:</strong> ${registration.office_address || 'N/A'}</div>
                                <div><strong>Office Telephone:</strong> ${registration.office_telephone || 'N/A'}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" onclick="this.closest('.modal-overlay').remove()">Close</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        async function approveInternship(id) {
            if (!confirm('Approve this internship?')) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?id=${id}&action=approve&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    }
                });
                const result = await response.json();
                
                if (result.success) {
                    alert('Internship approved successfully!');
                    loadInternships();
                    loadDashboardData();
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                } else {
                    alert('Failed to approve internship: ' + result.message);
                }
            } catch (error) {
                console.error('Error approving internship:', error);
                alert('Failed to approve internship');
            }
        }
        async function rejectInternship(id) {
            if (!confirm('Reject this internship? This will remove it from the database.')) return;
            
            try {
                const response = await fetch(`backend/internships.php?id=${id}&action=reject`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    alert('Internship rejected and removed from database!');
                    loadInternships();
                    loadDashboardData();
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                } else {
                    alert('Failed to reject internship: ' + result.message);
                }
            } catch (error) {
                console.error('Error rejecting internship:', error);
                alert('Failed to reject internship');
            }
        }
        // View student details
        async function viewStudentDetails(studentId) {
            try {
                const response = await fetch(`backend/students.php?id=${studentId}&action=details`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    showStudentModal(result.data.student);
                } else {
                    alert('Failed to load student details: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading student details:', error);
                alert('Failed to load student details: ' + error.message);
            }
        }
        // Show student modal with complete details
        function showStudentModal(student) {
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                        <div class="modal-content">
                            <div class="modal-header">
                        <h3>Student Details</h3>
                        <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">&times;</button>
                            </div>
                            <div class="modal-body">
                        <div class="form-section">
                            <h4>Personal Information</h4>
                            <div class="form-grid">
                                <div><strong>Name:</strong> ${student.name || 'N/A'}</div>
                                <div><strong>Email:</strong> ${student.email || 'N/A'}</div>
                                <div><strong>Phone:</strong> ${student.phone || 'N/A'}</div>
                                <div><strong>Contact Number:</strong> ${student.contact_number || 'N/A'}</div>
                                <div><strong>Status:</strong> <span class="status-badge ${student.status === 'active' || student.status === 'approved' ? 'approved' : 'pending'}">${student.status === 'active' || student.status === 'approved' ? 'Approved' : 'Pending'}</span></div>
                                <div><strong>Registration Status:</strong> <span class="status-badge ${student.registration_status === 'approved' ? 'approved' : student.registration_status === 'pending' ? 'pending' : 'rejected'}">${student.registration_status || 'Not Submitted'}</span></div>
                                    </div>
                                    </div>
                        
                        <div class="form-section">
                            <h4>Academic Information</h4>
                            <div class="form-grid">
                                <div><strong>CMS ID:</strong> ${student.cms_id || 'N/A'}</div>
                                <div><strong>Program:</strong> ${student.program || 'N/A'}</div>
                                <div><strong>Semester:</strong> ${student.semester || 'N/A'}</div>
                                <div><strong>Major:</strong> ${student.majors || student.major || 'N/A'}</div>
                                <div><strong>University:</strong> ${student.university || 'N/A'}</div>
                                <div><strong>Year:</strong> ${student.year || 'N/A'}</div>
                                <div><strong>GPA:</strong> ${student.gpa || 'N/A'}</div>
                                <div><strong>Organization:</strong> ${student.organization_name || 'N/A'}</div>
                                </div>
                                    </div>
                        
                        <div class="form-section">
                            <h4>Application Statistics</h4>
                            <div class="form-grid">
                                <div><strong>Total Applications:</strong> ${student.application_count || 0}</div>
                                <div><strong>Accepted:</strong> ${student.accepted_applications || 0}</div>
                                <div><strong>Pending:</strong> ${student.pending_applications || 0}</div>
                                <div><strong>Rejected:</strong> ${student.rejected_applications || 0}</div>
                                    </div>
                                </div>
                        
                        <div class="form-section">
                            <h4>Account Information</h4>
                            <div class="form-grid">
                                <div><strong>Registered:</strong> ${student.created_at ? new Date(student.created_at).toLocaleString() : 'N/A'}</div>
                                <div><strong>Last Login:</strong> ${student.last_login ? new Date(student.last_login).toLocaleString() : 'N/A'}</div>
                            </div>
                            </div>
                        
                        ${student.skills || student.experience ? `
                        <div class="form-section">
                            <h4>Additional Information</h4>
                            <div class="form-grid">
                                ${student.skills ? `<div class="full-width"><strong>Skills:</strong> ${student.skills}</div>` : ''}
                                ${student.experience ? `<div class="full-width"><strong>Experience:</strong> ${student.experience}</div>` : ''}
                                ${student.resume ? `<div class="full-width"><strong>Resume:</strong> <a href="${student.resume}" target="_blank">View Resume</a></div>` : ''}
                        </div>
                        </div>
                        ` : ''}
                    </div>
                    <div class="modal-footer">
                        <button class="btn-success" onclick="approveStudent(${student.id}); this.closest('.modal-overlay').remove();">Approve</button>
                        <button class="btn-danger" onclick="rejectStudent(${student.id}); this.closest('.modal-overlay').remove();">Reject</button>
                        <button class="btn-secondary" onclick="this.closest('.modal-overlay').remove()">Close</button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
        }

        // View internship details
        async function viewInternshipDetails(internshipId) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?id=${internshipId}&action=details&token=${encodeURIComponent(token)}`, {
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });
                const result = await response.json();
                
                if (result.success && result.data && result.data.internship) {
                    showInternshipModal(result.data.internship);
                } else {
                    alert('Failed to load internship details: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading internship details:', error);
                alert('Failed to load internship details: ' + error.message);
            }
        }
        // Show internship modal with complete details
        function showInternshipModal(internship) {
            if (!internship) {
                alert('Internship record is missing or was removed.');
                return;
            }
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                        <div class="modal-content">
                            <div class="modal-header">
                        <h3>Internship Details</h3>
                        <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">&times;</button>
                            </div>
                            <div class="modal-body">
                        <div class="form-section">
                            <h4>Basic Information</h4>
                            <div class="form-grid">
                                <div><strong>Title:</strong> ${internship.title || 'N/A'}</div>
                                <div><strong>Company:</strong> ${internship.company_name || 'N/A'}</div>
                                <div><strong>Type:</strong> ${internship.type || 'N/A'}</div>
                                <div><strong>Location:</strong> ${internship.location || 'N/A'}</div>
                                <div><strong>Status:</strong> <span class="status-badge ${internship.status === 'active' || internship.status === 'approved' ? 'approved' : 'pending'}">${internship.status === 'active' || internship.status === 'approved' ? 'Active' : 'Pending'}</span></div>
                                <div><strong>Posted By:</strong> ${internship.posted_by_admin || 'N/A'}</div>
                                    </div>
                                    </div>
                        
                        <div class="form-section">
                            <h4>Duration & Timeline</h4>
                            <div class="form-grid">
                                <div><strong>Duration:</strong> ${internship.duration || 'N/A'}</div>
                                <div><strong>Start Date:</strong> ${internship.start_date ? new Date(internship.start_date).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>End Date:</strong> ${internship.end_date ? new Date(internship.end_date).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>Application Deadline:</strong> ${internship.application_deadline ? new Date(internship.application_deadline).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>Posted:</strong> ${internship.created_at ? new Date(internship.created_at).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>Last Updated:</strong> ${internship.updated_at ? new Date(internship.updated_at).toLocaleDateString() : 'N/A'}</div>
                                </div>
                                    </div>
                        
                        <div class="form-section">
                            <h4>Compensation & Applications</h4>
                            <div class="form-grid">
                                <div><strong>Stipend:</strong> ${internship.stipend ? 'PKR ' + parseFloat(internship.stipend).toLocaleString() : 'Not specified'}</div>
                                <div><strong>Max Applications:</strong> ${internship.max_applications || 'Not specified'}</div>
                                <div><strong>Current Applications:</strong> ${internship.current_applications || 0}</div>
                                </div>
                                    </div>
                        
                        <div class="form-section">
                            <h4>Description</h4>
                            <div class="form-grid">
                                <div class="full-width">${internship.description || 'No description available.'}</div>
                                </div>
                                    </div>
                        
                        <div class="form-section">
                            <h4>Requirements</h4>
                            <div class="form-grid">
                                <div class="full-width">${internship.requirements || 'No requirements specified.'}</div>
                                </div>
                            </div>
                        
                        ${internship.company_email || internship.company_phone ? `
                        <div class="form-section">
                            <h4>Company Contact</h4>
                            <div class="form-grid">
                                ${internship.company_email ? `<div><strong>Email:</strong> ${internship.company_email}</div>` : ''}
                                ${internship.company_phone ? `<div><strong>Phone:</strong> ${internship.company_phone}</div>` : ''}
                            </div>
                        </div>
                        ` : ''}
                    </div>
                    <div class="modal-footer">
                         <button class="btn-success" onclick="approveInternship(${internship.id}); this.closest('.modal-overlay').remove();">Approve</button>
                        <button class="btn-danger" onclick="rejectInternship(${internship.id}); this.closest('.modal-overlay').remove();">Delete</button>
                        <button class="btn-secondary" onclick="this.closest('.modal-overlay').remove()">Close</button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
        }

        // Filter internships by status
        function filterInternshipsByStatus(status) {
            const tbody = document.getElementById('internshipsTableBody');
            const rows = tbody.querySelectorAll('tr');
            
            rows.forEach(row => {
                if (row.classList.contains('loading')) return;
                
                const statusCell = row.querySelector('.status-badge');
                if (!statusCell) return;
                
                const statusText = statusCell.textContent.toLowerCase();
                let showRow = true;
                
                switch(status) {
                    case 'active':
                        showRow = statusText === 'active' || statusText === 'approved';
                        break;
                    case 'expired':
                        showRow = statusText === 'expired';
                        break;
                    case 'all':
                    default:
                        showRow = true;
                        break;
                }
                
                row.style.display = showRow ? '' : 'none';
            });
        }

        // Sidebar toggle functionality
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('open');
            
            // Add overlay for mobile
            if (sidebar.classList.contains('open')) {
                const overlay = document.createElement('div');
                overlay.className = 'sidebar-overlay';
                overlay.onclick = () => {
                    sidebar.classList.remove('open');
                    overlay.remove();
                };
                document.body.appendChild(overlay);
            } else {
                const overlay = document.querySelector('.sidebar-overlay');
                if (overlay) overlay.remove();
            }
        }
        // Event listeners
        function setupEventListeners() {
            // Search functionality
            document.getElementById('studentSearch')?.addEventListener('input', function() {
                const searchTerm = this.value;
                const statusFilter = document.getElementById('studentStatusFilter')?.value || '';
                const departmentFilter = document.getElementById('studentDepartmentFilter')?.value || '';
                filterStudents(searchTerm, statusFilter, departmentFilter);
            });
            
            document.getElementById('studentStatusFilter')?.addEventListener('change', function() {
                const searchTerm = document.getElementById('studentSearch')?.value || '';
                const statusFilter = this.value;
                const departmentFilter = document.getElementById('studentDepartmentFilter')?.value || '';
                filterStudents(searchTerm, statusFilter, departmentFilter);
            });
            
            document.getElementById('studentDepartmentFilter')?.addEventListener('change', function() {
                const searchTerm = document.getElementById('studentSearch')?.value || '';
                const statusFilter = document.getElementById('studentStatusFilter')?.value || '';
                const departmentFilter = this.value;
                filterStudents(searchTerm, statusFilter, departmentFilter);
            });
            
            // Registration filters - ensure they trigger immediately
            const registrationStatusFilter = document.getElementById('registrationStatusFilter');
            if (registrationStatusFilter) {
                registrationStatusFilter.addEventListener('change', function() {
                    const searchTerm = document.getElementById('registrationSearch')?.value || '';
                    const statusFilter = this.value;
                    const departmentFilter = document.getElementById('registrationDepartmentFilter')?.value || '';
                    filterRegistrationForms(searchTerm, statusFilter, departmentFilter);
                });
            }
            
            const registrationDepartmentFilter = document.getElementById('registrationDepartmentFilter');
            if (registrationDepartmentFilter) {
                registrationDepartmentFilter.addEventListener('change', function() {
                    const searchTerm = document.getElementById('registrationSearch')?.value || '';
                    const statusFilter = document.getElementById('registrationStatusFilter')?.value || '';
                    const departmentFilter = this.value;
                    filterRegistrationForms(searchTerm, statusFilter, departmentFilter);
                });
            }
            
            // Feedback search - attach listener with immediate trigger
            const feedbackSearchInput = document.getElementById('feedbackSearch');
            if (feedbackSearchInput) {
                feedbackSearchInput.addEventListener('input', function() {
                    feedbackSearchTerm = (this.value || '').trim().toLowerCase();
                    // Apply search filter to all tabs
                    applyFeedbackSearchFilter();
                });
                // Also trigger on keyup for better responsiveness
                feedbackSearchInput.addEventListener('keyup', function() {
                    feedbackSearchTerm = (this.value || '').trim().toLowerCase();
                    applyFeedbackSearchFilter();
                });
            }
            
            // Certificate search - attach listener with immediate trigger
            const certificateSearchInput = document.getElementById('certificateSearch');
            if (certificateSearchInput) {
                certificateSearchInput.addEventListener('input', function() {
                    applyCertificateFilters();
                });
                certificateSearchInput.addEventListener('keyup', function() {
                    applyCertificateFilters();
                });
            }
            
            // Registration search - ensure it triggers filter
            const registrationSearchInput = document.getElementById('registrationSearch');
            if (registrationSearchInput) {
                registrationSearchInput.addEventListener('input', function() {
                    const searchTerm = this.value;
                    const statusFilter = document.getElementById('registrationStatusFilter')?.value || '';
                    const departmentFilter = document.getElementById('registrationDepartmentFilter')?.value || '';
                    filterRegistrationForms(searchTerm, statusFilter, departmentFilter);
                });
                registrationSearchInput.addEventListener('keyup', function() {
                    const searchTerm = this.value;
                    const statusFilter = document.getElementById('registrationStatusFilter')?.value || '';
                    const departmentFilter = document.getElementById('registrationDepartmentFilter')?.value || '';
                    filterRegistrationForms(searchTerm, statusFilter, departmentFilter);
                });
            }
            
            document.getElementById('completedInternshipSearch')?.addEventListener('input', function() {
                const searchTerm = (this.value || '').trim().toLowerCase();
                if (!allCompletedInternships || allCompletedInternships.length === 0) {
                    return;
                }
                if (!searchTerm) {
                    renderCompletedInternshipsTable(allCompletedInternships);
                    return;
                }
                const filtered = allCompletedInternships.filter(internship => {
                    const name = (internship.student_name || '').toLowerCase();
                    const cms = (internship.cms_id || '').toLowerCase();
                    return name.includes(searchTerm) || cms.includes(searchTerm);
                });
                renderCompletedInternshipsTable(filtered);
            });
            
            document.getElementById('completedCorporateInternshipSearch')?.addEventListener('input', function() {
                completedCorporateSearchTerm = (this.value || '').trim().toLowerCase();
                applyCompletedCorporateInternshipFilters();
            });
            
            document.getElementById('internshipSearch')?.addEventListener('input', function() {
                filterTable('internshipsTable', this.value);
            });

            // Internship status filter
            document.getElementById('internshipStatusFilter')?.addEventListener('change', function() {
                filterInternshipsByStatus(this.value);
            });
            
            document.getElementById('companySearch')?.addEventListener('input', function() {
                filterTable('companiesTable', this.value);
            });
            
            // Applications removed; no search binding

            document.getElementById('reviewSearch')?.addEventListener('input', function() {
                filterTable('reviewsTable', this.value);
            });

            document.getElementById('problemReportsSearch')?.addEventListener('input', function() {
                filterTable('problemReportsTable', this.value);
            });

            // Filter functionality
            document.getElementById('studentStatusFilter')?.addEventListener('change', function() {
                filterStudentsByStatus(this.value);
            });
            
            document.getElementById('registrationStatusFilter')?.addEventListener('change', function() {
                filterRegistrationsByStatus(this.value);
            });
            
            document.getElementById('certificateStatusFilter')?.addEventListener('change', function() {
                filterCertificatesByStatus(this.value);
            });
            // Certificate filters - ensure they trigger immediately
            const certificateMajorFilter = document.getElementById('certificateMajorFilter');
            if (certificateMajorFilter) {
                certificateMajorFilter.addEventListener('change', function() {
                    applyCertificateFilters();
                });
                certificateMajorFilter.addEventListener('input', function() {
                    applyCertificateFilters();
                });
            }
            
            const certificateDateFrom = document.getElementById('certificateDateFrom');
            if (certificateDateFrom) {
                certificateDateFrom.addEventListener('change', function() {
                    applyCertificateFilters();
                });
                certificateDateFrom.addEventListener('input', function() {
                    applyCertificateFilters();
                });
            }
            
            const certificateDateTo = document.getElementById('certificateDateTo');
            if (certificateDateTo) {
                certificateDateTo.addEventListener('change', function() {
                    applyCertificateFilters();
                });
                certificateDateTo.addEventListener('input', function() {
                    applyCertificateFilters();
                });
            }
            
            const certificateInternshipNumberFilter = document.getElementById('certificateInternshipNumberFilter');
            if (certificateInternshipNumberFilter) {
                certificateInternshipNumberFilter.addEventListener('change', function() {
                    applyCertificateFilters();
                });
            }
            
            // Corporate certificate filters
            document.getElementById('certificateCorporateStatusFilter')?.addEventListener('change', () => applyCorporateCertificateFilters());
            
            const certificateCorporateSearchInput = document.getElementById('certificateCorporateSearch');
            if (certificateCorporateSearchInput) {
                certificateCorporateSearchInput.addEventListener('input', () => applyCorporateCertificateFilters());
                certificateCorporateSearchInput.addEventListener('keyup', () => applyCorporateCertificateFilters());
            }
            
            const certificateCorporateMajorFilter = document.getElementById('certificateCorporateMajorFilter');
            if (certificateCorporateMajorFilter) {
                certificateCorporateMajorFilter.addEventListener('change', () => applyCorporateCertificateFilters());
                certificateCorporateMajorFilter.addEventListener('input', () => applyCorporateCertificateFilters());
            }
            
            const certificateCorporateDateFrom = document.getElementById('certificateCorporateDateFrom');
            if (certificateCorporateDateFrom) {
                certificateCorporateDateFrom.addEventListener('change', () => applyCorporateCertificateFilters());
                certificateCorporateDateFrom.addEventListener('input', () => applyCorporateCertificateFilters());
            }
            
            const certificateCorporateDateTo = document.getElementById('certificateCorporateDateTo');
            if (certificateCorporateDateTo) {
                certificateCorporateDateTo.addEventListener('change', () => applyCorporateCertificateFilters());
                certificateCorporateDateTo.addEventListener('input', () => applyCorporateCertificateFilters());
            }

            // Corporate Certificate Internship Number Filter - Add event listener for auto-filtering
            const certificateCorporateInternshipNumberFilter = document.getElementById('certificateCorporateInternshipNumberFilter');
            if (certificateCorporateInternshipNumberFilter) {
                certificateCorporateInternshipNumberFilter.addEventListener('change', () => applyCorporateCertificateFilters());
                certificateCorporateInternshipNumberFilter.addEventListener('input', () => applyCorporateCertificateFilters());
            }
            
            // Feedback filters - ensure they trigger immediately
            const feedbackMajorFilter = document.getElementById('feedbackMajorFilter');
            if (feedbackMajorFilter) {
                feedbackMajorFilter.addEventListener('change', function() {
                    // Try to apply filters immediately, load data if needed
                    if (allRespondedFeedback.length > 0) {
                        applyFeedbackFilters();
                    } else {
                        loadRespondedFeedback().then(() => {
                            applyFeedbackFilters();
                        });
                    }
                });
            }
            
            const feedbackDateFrom = document.getElementById('feedbackDateFrom');
            if (feedbackDateFrom) {
                feedbackDateFrom.addEventListener('change', function() {
                    if (allRespondedFeedback.length > 0) {
                        applyFeedbackFilters();
                    } else {
                        loadRespondedFeedback().then(() => {
                            applyFeedbackFilters();
                        });
                    }
                });
            }
            
            const feedbackDateTo = document.getElementById('feedbackDateTo');
            if (feedbackDateTo) {
                feedbackDateTo.addEventListener('change', function() {
                    if (allRespondedFeedback.length > 0) {
                        applyFeedbackFilters();
                    } else {
                        loadRespondedFeedback().then(() => {
                            applyFeedbackFilters();
                        });
                    }
                });
            }
            
            const feedbackInternshipNumberFilter = document.getElementById('feedbackInternshipNumberFilter');
            if (feedbackInternshipNumberFilter) {
                feedbackInternshipNumberFilter.addEventListener('change', function() {
                    if (allRespondedFeedback.length > 0) {
                        applyFeedbackFilters();
                    } else {
                        loadRespondedFeedback().then(() => {
                            applyFeedbackFilters();
                        });
                    }
                });
            }
            const corporateMajorFilter = document.getElementById('corporateFeedbackMajorFilter');
            if (corporateMajorFilter) {
                const handleCorporateFilterChange = () => {
                    if (allCorporateRespondedFeedback.length > 0) {
                        applyCorporateFeedbackFilters();
                    } else {
                        loadCorporateRespondedFeedbackRequests();
                    }
                };
                corporateMajorFilter.addEventListener('change', handleCorporateFilterChange);
                corporateMajorFilter.addEventListener('input', handleCorporateFilterChange);
            }

            const corporateDateFrom = document.getElementById('corporateFeedbackDateFrom');
            if (corporateDateFrom) {
                const handleCorporateDateFromChange = () => {
                    if (allCorporateRespondedFeedback.length > 0) {
                        applyCorporateFeedbackFilters();
                    } else {
                        loadCorporateRespondedFeedbackRequests();
                    }
                };
                corporateDateFrom.addEventListener('change', handleCorporateDateFromChange);
                corporateDateFrom.addEventListener('input', handleCorporateDateFromChange);
            }

            const corporateDateTo = document.getElementById('corporateFeedbackDateTo');
            if (corporateDateTo) {
                const handleCorporateDateToChange = () => {
                    if (allCorporateRespondedFeedback.length > 0) {
                        applyCorporateFeedbackFilters();
                    } else {
                        loadCorporateRespondedFeedbackRequests();
                    }
                };
                corporateDateTo.addEventListener('change', handleCorporateDateToChange);
                corporateDateTo.addEventListener('input', handleCorporateDateToChange);
            }

            // Corporate Feedback Internship Number Filter - Add event listener for auto-filtering
            const corporateFeedbackInternshipNumberFilter = document.getElementById('corporateFeedbackInternshipNumberFilter');
            if (corporateFeedbackInternshipNumberFilter) {
                const handleCorporateInternshipNumberChange = () => {
                    if (allCorporateRespondedFeedback.length > 0) {
                        applyCorporateFeedbackFilters();
                    } else {
                        loadCorporateRespondedFeedbackRequests();
                    }
                };
                corporateFeedbackInternshipNumberFilter.addEventListener('change', handleCorporateInternshipNumberChange);
                corporateFeedbackInternshipNumberFilter.addEventListener('input', handleCorporateInternshipNumberChange);
            }
            
            document.getElementById('completedProgramFilter')?.addEventListener('change', function() {
                filterCompletedInternshipsByProgram(this.value);
            });
            
            document.getElementById('completedPerformanceFilter')?.addEventListener('change', function() {
                filterCompletedInternshipsByPerformance(this.value);
            });
            
            document.getElementById('problemReportsStatusFilter')?.addEventListener('change', function() {
                filterProblemReportsByStatus(this.value);
            });

            function filterFeedbackTablesByTerm(query) {
                const q = (query || '').trim().toLowerCase();
                const pendingBody = document.getElementById('pendingFeedbackTableBody');
                const sentBody = document.getElementById('sentNoResponseTableBody');
                const respondedBody = document.getElementById('respondedTableBody');
                [pendingBody, sentBody, respondedBody].forEach(tbody => {
                    if (!tbody) return;
                    [...tbody.querySelectorAll('tr')].forEach(tr => {
                        if (tr.classList.contains('loading')) return;
                        const text = (tr.textContent || '').toLowerCase();
                        tr.style.display = text.includes(q) ? '' : 'none';
                    });
                });
            }

            // Review filter buttons (scope only inside their section)
            document.querySelectorAll('#reviews .filter-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const filter = this.getAttribute('data-filter');
                    
                    // Update active button
                    document.querySelectorAll('#reviews .filter-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Load reviews with filter
                    loadReviewsWithFilter(filter);
                });
            });

            // Problem reports filter buttons
            document.querySelectorAll('#problem-reports .filter-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const filter = this.getAttribute('data-filter');
                    document.querySelectorAll('#problem-reports .filter-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    loadProblemReportsWithFilter(filter);
                });
            });

            // Profile form
            document.getElementById('profileForm')?.addEventListener('submit', async function(e) {
                e.preventDefault();
                const formData = new FormData();
                formData.append('name', document.getElementById('adminName').value);
                formData.append('email', document.getElementById('adminEmail').value);
                const file = document.getElementById('adminProfileImage').files[0];
                if (file) formData.append('profile_image', file);

                try {
                    const res = await fetch('backend/profile.php', {
                        method: 'POST',
                        headers: { 'Authorization': `Bearer ${token}` },
                        body: formData
                    });
                    const data = await res.json();
                    if (data?.data?.admin?.name) {
                        setAdminDisplayName(data.data.admin.name);
                    } else {
                        setAdminDisplayName(document.getElementById('adminName').value);
                    }
                    alert('Profile updated successfully!');
                } catch (error) {
                    console.error('Error updating profile:', error);
                    alert('Error updating profile');
                }
            });

            // Notifications
            document.getElementById('notificationBell')?.addEventListener('click', async function(e) {
                e.stopPropagation();
                try {
                    const response = await fetch('backend/notifications.php', {
                        headers: { 'Authorization': `Bearer ${token}` }
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        showNotifications(result.data.notifications);
                    }
                } catch (error) {
                    console.error('Error loading notifications:', error);
                }
            });

            // Mark all notifications as read button
            document.getElementById('markAllReadBtn')?.addEventListener('click', function () {
                // Safely call global helper if available
                if (typeof markAllNotificationsRead === 'function') {
                    markAllNotificationsRead();
                }
            });

            // Close notifications and user dropdown when clicking outside
            document.addEventListener('click', function(e) {
                const notificationBell = document.getElementById('notificationBell');
                const notificationDropdown = document.getElementById('notificationDropdown');
                const userMenu = document.getElementById('userMenu');
                const userDropdown = document.getElementById('userDropdown');
                
                if (notificationBell && !notificationBell.contains(e.target) && notificationDropdown) {
                    notificationDropdown.style.display = 'none';
                }
                
                if (userMenu && userDropdown) {
                    if (!userMenu.contains(e.target) && !userDropdown.contains(e.target)) {
                        toggleUserDropdown(false);
                    }
                }
            });

            // Sidebar toggle
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.querySelector('.main-content');

            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('open');
                mainContent.classList.toggle('open'); // Add a class to main content to adjust padding
            });
        }

        // Initialize real-time notifications for admin
        function initializeRealtimeNotifications() {
            console.log('Initializing admin real-time notifications...');
            
            if (typeof RealtimeNotifications === 'undefined') {
                console.warn('Real-time notifications not available, using fallback');
                // Fallback to regular notification loading
                updateNotificationCount();
                return;
            }

            // Wait for notifications to be initialized
            const checkInitialization = () => {
                console.log('Checking admin RealtimeNotifications initialization...', RealtimeNotifications.isInitialized);
                if (RealtimeNotifications.isInitialized) {
                    console.log('Setting up admin notification callbacks...');
                    setupAdminNotificationCallbacks();
                } else {
                    setTimeout(checkInitialization, 100);
                }
            };
            
            // Start checking after a short delay
            setTimeout(checkInitialization, 500);
        }

        // Setup admin notification callbacks
        function setupAdminNotificationCallbacks() {
            // Handle new notifications
            RealtimeNotifications.onNewNotification((notification) => {
                console.log('New admin notification received:', notification);
                
                // Only show banner and toast if NOT in notifications section
                const notificationsSection = document.getElementById('notifications');
                const isInNotificationsSection = notificationsSection && 
                    notificationsSection.classList.contains('active') &&
                    window.getComputedStyle(notificationsSection).display !== 'none';
                
                if (!isInNotificationsSection) {
                    // Show notification banner only when not in notifications section
                    showAdminNotificationBanner(notification);
                    
                    // Show in-app notification toast only when not in notifications section
                    showAdminInAppNotification(notification);
                }
                
                // Always update notification badge
                updateAdminNotificationBadge();
            });

            // Handle unread count updates
            RealtimeNotifications.onUnreadCountUpdate((count) => {
                updateAdminNotificationBadge(count);
            });

            // Don't auto-load notifications on page load - only load when notifications section is opened
        }

        // Show in-app notification toast for admin
        function showAdminInAppNotification(notification) {
            // Check if we're in the notifications section - don't show toast there
            const notificationsSection = document.getElementById('notifications');
            const isInNotificationsSection = notificationsSection && 
                notificationsSection.classList.contains('active') &&
                window.getComputedStyle(notificationsSection).display !== 'none';
            
            if (isInNotificationsSection) {
                return; // Don't show toast when in notifications section
            }
            
            // Create notification toast
            const toast = document.createElement('div');
            toast.className = 'notification-toast admin-toast';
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

            // Add admin-specific styles if not already added
            if (!document.getElementById('admin-notification-toast-styles')) {
                const style = document.createElement('style');
                style.id = 'admin-notification-toast-styles';
                style.textContent = `
                    .admin-toast {
                        border-left: 4px solid #dc2626;
                    }
                    
                    .admin-toast .toast-header i {
                        color: #dc2626;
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

        // Update admin notification badge
        function updateAdminNotificationBadge(count) {
            // Try to find the badge by ID first, then by class
            const badge = document.getElementById('notificationsBadge') || 
                         document.querySelector('.notification-badge');
            if (!badge) return;

            if (count !== undefined) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.style.display = 'flex';
                } else {
                    badge.style.display = 'none';
                }
            } else {
                // Fetch current count
                if (typeof RealtimeNotifications !== 'undefined' && 
                    typeof RealtimeNotifications.getUnreadCount === 'function') {
                    RealtimeNotifications.getUnreadCount().then(count => {
                        updateAdminNotificationBadge(count);
                    });
                } else {
                    // Fallback to backend API
                    loadAdminNotificationCount();
                }
            }
        }

        // Load admin notifications (wrapper function)
        async function loadAdminNotifications() {
            if (typeof RealtimeNotifications !== 'undefined' && typeof RealtimeNotifications.getAllNotifications === 'function') {
                return loadAdminNotificationsRealtime();
            }
            // Fallback to backend API
            try {
                const response = await fetch(`backend/notifications.php?token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                if (response.ok) {
                    const result = await response.json();
                    if (result.success && result.data) {
                        const container = document.getElementById('notificationsContainer');
                        if (container) {
                            const notifications = result.data.notifications || [];
                            if (notifications.length > 0) {
                                container.innerHTML = '';
                                notifications.forEach(notification => {
                                    const notificationElement = createAdminNotificationElement(notification);
                                    container.appendChild(notificationElement);
                                });
                            } else {
                                container.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-bell-slash fa-2x mb-2"></i><p>No notifications yet</p></div>';
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Failed to load admin notifications:', error);
            }
        }

        // Load admin notifications using real-time system
        async function loadAdminNotificationsRealtime() {
            try {
                const notifications = await RealtimeNotifications.getAllNotifications(50);
                const container = document.getElementById('notificationsContainer');
                
                if (container) {
                    if (notifications.length > 0) {
                        container.innerHTML = '';
                        notifications.forEach(notification => {
                            const notificationElement = createAdminNotificationElement(notification);
                            container.appendChild(notificationElement);
                        });
                    } else {
                        container.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-bell-slash fa-2x mb-2"></i><p>No notifications yet</p></div>';
                    }
                }
            } catch (error) {
                console.error('Failed to load admin notifications:', error);
            }
        }

        // Create admin notification element
        function createAdminNotificationElement(notification) {
            const element = document.createElement('div');
            element.className = `notification-item border rounded p-3 mb-3 ${notification.is_read ? 'bg-light' : 'bg-white border-warning'}`;
            
            element.innerHTML = `
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0 fw-bold">${notification.title}</h6>
                    <small class="text-muted">${formatNotificationTime(notification.created_at)}</small>
                    ${notification.priority === 'high' ? '<span class="badge bg-danger ms-2">High Priority</span>' : ''}
                </div>
                <p class="mb-2 text-muted">${notification.message}</p>
                <div class="notification-actions">
                    ${!notification.is_read ? '<button class="btn btn-sm btn-outline-primary" onclick="markAdminNotificationAsRead(' + notification.id + ')">Mark as Read</button>' : ''}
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

        // Mark admin notification as read
        async function markAdminNotificationAsRead(notificationId) {
            try {
                const success = await RealtimeNotifications.markAsRead(notificationId);
                if (success) {
                    // Update UI
                    const notificationElement = document.querySelector(`[onclick="markAdminNotificationAsRead(${notificationId})"]`)?.closest('.notification-item');
                    if (notificationElement) {
                        notificationElement.classList.remove('border-warning');
                        notificationElement.classList.add('bg-light');
                        notificationElement.querySelector('.notification-actions').innerHTML = '';
                    }
                    
                    // Update badge count
                    updateAdminNotificationBadge();
                    
                    // Reload notifications to refresh the list
                    loadAdminNotifications();
                }
            } catch (error) {
                console.error('Failed to mark admin notification as read:', error);
            }
        }

        // Show admin notification banner
        function showAdminNotificationBanner(notification) {
            // Check if we're in the notifications section - don't show banner there
            const notificationsSection = document.getElementById('notifications');
            const isInNotificationsSection = notificationsSection && 
                notificationsSection.classList.contains('active') &&
                window.getComputedStyle(notificationsSection).display !== 'none';
            
            if (isInNotificationsSection) {
                return; // Don't show banner when in notifications section
            }
            
            const banner = document.getElementById('adminNotificationBanner');
            const title = document.getElementById('adminBannerTitle');
            const message = document.getElementById('adminBannerMessage');
            
            if (banner && title && message) {
                title.textContent = notification.title;
                message.textContent = notification.message;
                
                banner.style.display = 'block';
                
                // Auto-hide after 8 seconds (except high priority)
                if (notification.priority !== 'high') {
                    setTimeout(() => {
                        closeAdminNotificationBanner();
                    }, 8000);
                }
            }
        }
        // Close admin notification banner
        function closeAdminNotificationBanner() {
            const banner = document.getElementById('adminNotificationBanner');
            if (banner) {
                banner.style.display = 'none';
            }
        }

        // Test notification function for admin (for debugging)
        function testAdminNotification() {
            console.log('Testing admin notification display...');
            const testNotification = {
                id: 999,
                title: 'Test Admin Notification',
                message: 'This is a test notification to verify the admin display is working.',
                priority: 'high',
                created_at: new Date().toISOString(),
                is_read: false
            };
            
            // Show banner
            showAdminNotificationBanner(testNotification);
            
            // Show toast
            showAdminInAppNotification(testNotification);
            
            // Update badge
            updateAdminNotificationBadge(1);
            
            console.log('Test admin notification triggered');
        }
        // Show notifications dropdown
        function showNotifications(notifications) {
            const dropdown = document.getElementById('notificationDropdown');
            if (!dropdown) return;
            
            if (notifications.length === 0) {
                dropdown.innerHTML = '<div class="notification-item"><div class="notification-title">No notifications</div></div>';
            } else {
                const html = notifications.map(notification => `
                    <div class="notification-item ${!notification.is_read ? 'unread' : ''}" onclick="markNotificationAsRead(${notification.id})">
                        <div class="notification-title">${notification.title}</div>
                        <div class="notification-message">${notification.message}</div>
                        <div class="notification-time">${new Date(notification.created_at).toLocaleString()}</div>
                    </div>
                `).join('');
                
                dropdown.innerHTML = html;
            }
            
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        }

        // Mark notification as read (core implementation)
        async function markNotificationAsRead(notificationId) {
            try {
                const response = await fetch(`backend/notifications.php?id=${notificationId}&action=read&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (response.ok) {
                    if (typeof updateAdminNotificationBadge === 'function') {
                        updateAdminNotificationBadge();
                    } else if (typeof loadAdminNotificationCount === 'function') {
                        loadAdminNotificationCount();
                    }
                    // Update the notification item to show as read
                    const notificationItem = document.querySelector(`[onclick="markNotificationAsRead(${notificationId})"]`);
                    if (notificationItem) {
                        notificationItem.classList.remove('unread');
                    }
                }
            } catch (error) {
                console.error('Error marking notification as read:', error);
            }
        }

        // Define these functions IMMEDIATELY to prevent ReferenceError
        // Define these functions at the TOP LEVEL (outside DOMContentLoaded) to ensure they're available immediately
        // This prevents ReferenceError when HTML onclick handlers try to call them
        // Backward-compatible global helper expected by older HTML: markNotificationRead(id)
        // Delegates to markNotificationAsRead so console doesn't throw ReferenceError
        window.markNotificationRead = window.markNotificationRead || function(notificationId) {
            if (typeof markNotificationAsRead === 'function') {
                return markNotificationAsRead(notificationId);
            }
            console.warn('markNotificationAsRead not available');
        };

        // Global helper for "Mark all as read" button
        window.markAllNotificationsRead = window.markAllNotificationsRead || async function() {
            try {
                if (typeof RealtimeNotifications !== 'undefined' && 
                    typeof RealtimeNotifications.markAllAsRead === 'function') {
                    const success = await RealtimeNotifications.markAllAsRead();
                    if (success) {
                        // Clear badge
                        if (typeof updateAdminNotificationBadge === 'function') {
                            updateAdminNotificationBadge(0);
                        }
                        // Mark all items in dropdown as read
                        document
                            .querySelectorAll('#notificationDropdown .notification-item.unread')
                            .forEach(item => item.classList.remove('unread'));
                    }
                } else {
                    // Fallback: call legacy backend endpoint if needed
                    try {
                        const resp = await fetch('backend/notifications.php?action=read_all', {
                            method: 'POST',
                            headers: { 'Authorization': `Bearer ${token}` }
                        });
                        if (resp.ok && typeof updateAdminNotificationBadge === 'function') {
                            updateAdminNotificationBadge(0);
                        }
                    } catch (e) {
                        console.error('Fallback markAllNotificationsRead failed:', e);
                    }
                }
            } catch (error) {
                console.error('Error marking all notifications as read:', error);
            }
        };
        // Logout function
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                localStorage.removeItem('token');
                localStorage.removeItem('userData');
                window.location.href = 'login.php';
            }
        }
        function initializeInternshipPosting() {
            const previewBtn = document.getElementById('previewInternship');
            if (previewBtn) {
                previewBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    previewInternship();
                });
            }
            bindPostInternshipForm();
        }

        function bindPostInternshipForm() {
            const form = document.getElementById('postInternshipForm');
            if (!form) return;

            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const formData = new FormData(form);
                const payload = Object.fromEntries(formData.entries());
                payload.max_applications = payload.max_applications ? Number(payload.max_applications) : 50;

                try {
                    const response = await fetch(`backend/post_internship.php?token=${encodeURIComponent(token)}`, {
                        method: 'POST',
                        headers: {
                            'Authorization': `Bearer ${token}`,
                            'X-Auth-Token': token,
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const result = await response.json();

                    if (result.success) {
                        showAlert('success', 'Internship posted successfully and students have been notified!');
                        form.reset();
                        currentInternshipTab = 'activeInternshipsPanel';
                        setInternshipTab(currentInternshipTab);
                        loadInternships();
                        loadDashboardData();
                    } else {
                        showAlert('error', result.message || 'Failed to post internship');
                    }
                } catch (error) {
                    console.error('Error posting internship:', error);
                    showAlert('error', 'Failed to post internship. Please try again.');
                }
            });
        }

        function previewInternship() {
            const formData = new FormData(document.getElementById('postInternshipForm'));
            const data = Object.fromEntries(formData.entries());
            
            if (!data.title || !data.company_name) {
                showAlert('error', 'Please fill in at least the title and company name to preview');
                return;
            }
            
            // Create preview modal using the same design as registration form
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                        <div class="modal-content">
                            <div class="modal-header">
                        <h3>Internship Preview</h3>
                        <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">&times;</button>
                            </div>
                            <div class="modal-body">
                        <div class="form-section">
                            <h4>Basic Information</h4>
                            <div class="form-grid">
                                <div><strong>Title:</strong> ${data.title || 'N/A'}</div>
                                <div><strong>Company:</strong> ${data.company_name || 'N/A'}</div>
                                <div><strong>Location:</strong> ${data.location || 'N/A'}</div>
                                <div><strong>Duration:</strong> ${data.duration || 'N/A'}</div>
                                <div><strong>Status:</strong> <span class="status-badge pending">Draft</span></div>
                                <div><strong>Max Applications:</strong> ${data.max_applications || '50'}</div>
                                    </div>
                                    </div>
                        
                        <div class="form-section">
                            <h4>Duration & Timeline</h4>
                            <div class="form-grid">
                                <div><strong>Start Date:</strong> ${data.start_date ? new Date(data.start_date).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>End Date:</strong> ${data.end_date ? new Date(data.end_date).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>Application Deadline:</strong> ${data.application_deadline ? new Date(data.application_deadline).toLocaleDateString() : 'N/A'}</div>
                                <div><strong>Application URL:</strong> ${data.application_url ? `<a href="${data.application_url}" target="_blank">${data.application_url}</a>` : 'Not provided'}</div>
                                </div>
                            </div>
                        
                        <div class="form-section">
                            <h4>Compensation</h4>
                            <div class="form-grid">
                                <div><strong>Stipend:</strong> ${data.stipend && data.stipend > 0 ? 'PKR ' + parseFloat(data.stipend).toLocaleString() : 'Not specified'}</div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h4>Description</h4>
                            <div class="form-grid">
                                <div class="full-width">${data.description || 'No description available.'}</div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h4>Requirements</h4>
                            <div class="form-grid">
                                <div class="full-width">${data.requirements || 'No requirements specified.'}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn-secondary" onclick="this.closest('.modal-overlay').remove()">Cancel</button>
                        <button class="btn-primary" onclick="confirmPostFromPreview(); this.closest('.modal-overlay').remove();">Post Internship</button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
        }
        
        // Function to confirm posting from preview
        function confirmPostFromPreview() {
                    const form = document.getElementById('postInternshipForm');
                    if (form) {
                        // Trigger form submission
                form.dispatchEvent(new Event('submit'));
            }
        }
        
        function formatDate(dateString) {
            if (!dateString) return 'Not specified';
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }
        // Alert/Notification system
        function showAlert(type, message) {
            // Remove existing alerts
            const existingAlerts = document.querySelectorAll('.alert-notification');
            existingAlerts.forEach(alert => alert.remove());
            
            // Create alert element
            const alert = document.createElement('div');
            alert.className = `alert-notification alert-${type}`;
            alert.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                min-width: 300px;
                max-width: 500px;
                padding: 15px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                animation: slideInRight 0.3s ease-out;
                background: ${type === 'success' ? '#d4edda' : type === 'info' ? '#d1ecf1' : '#f8d7da'};
                border: 1px solid ${type === 'success' ? '#c3e6cb' : type === 'info' ? '#bee5eb' : '#f5c6cb'};
                color: ${type === 'success' ? '#155724' : type === 'info' ? '#0c5460' : '#721c24'};
            `;
            
            alert.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'info' ? 'info-circle' : 'exclamation-circle'}" style="font-size: 18px;"></i>
                    <span style="flex: 1;">${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: inherit; cursor: pointer; padding: 5px;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            // Add CSS animation if not exists
            if (!document.getElementById('alert-animations')) {
                const style = document.createElement('style');
                style.id = 'alert-animations';
                style.textContent = `
                    @keyframes slideInRight {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                `;
                document.head.appendChild(style);
            }
            
            // Add to page
            document.body.appendChild(alert);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (alert.parentElement) {
                    alert.remove();
                }
            }, 5000);
        }

        // Approve internship function
        async function approveInternship(id) {
            if (!confirm('Approve this internship?')) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/internships.php?id=${id}&action=approve&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    }
                });
                const result = await response.json();
                
                if (result.success) {
                    showAlert('success', 'Internship approved successfully!');
                    loadInternships();
                    loadDashboardData();
                } else {
                    showAlert('error', 'Failed to approve internship: ' + result.message);
                }
            } catch (error) {
                console.error('Error approving internship:', error);
                showAlert('error', 'Failed to approve internship');
            }
        }
        // Reject internship function
        async function rejectInternship(id) {
            if (!confirm('Reject this internship? This will remove it from the database.')) return;
            
            try {
                const response = await fetch(`backend/internships.php?id=${id}&action=reject`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const result = await response.json();
                
                if (result.success) {
                    showAlert('success', 'Internship rejected and removed successfully!');
                    loadInternships();
                    loadDashboardData();
                } else {
                    showAlert('error', 'Failed to reject internship: ' + result.message);
                }
            } catch (error) {
                console.error('Error rejecting internship:', error);
                showAlert('error', 'Failed to reject internship');
            }
        }

        // Corporate Feedback Management Functions
        async function loadCorporateFeedbackManagement() {
            try {
                await loadCorporatePendingFeedbackRequests();
                await loadCorporateSentFeedbackRequests();
                await loadCorporateRespondedFeedbackRequests();
                await loadCorporateFeedbackStatistics();
            } catch (error) {
                console.error('Error loading corporate feedback management:', error);
            }
        }

        async function loadCorporatePendingFeedbackRequests() {
            try {
                const response = await fetch(`backend/feedback_service_corporate.php?action=pending&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const result = await response.json();

                if (result.success) {
                    renderCorporatePendingFeedbackTable(result.data.pending || []);
                } else {
                    document.getElementById('corporatePendingFeedbackTableBody').innerHTML =
                        '<tr><td colspan="8">Error loading pending requests: ' + (result.message || 'Unknown error') + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading corporate pending feedback requests:', error);
                document.getElementById('corporatePendingFeedbackTableBody').innerHTML =
                    '<tr><td colspan="8">Error loading pending requests. Please check console for details.</td></tr>';
            }
        }

        async function loadCorporateSentFeedbackRequests() {
            try {
                const response = await fetch(`backend/feedback_service_corporate.php?action=sent&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const result = await response.json();

                if (result.success) {
                    const rows = Array.isArray(result.data) ? result.data : (result.data.requests || []);
                    const awaitingResponse = rows.filter(r => r.status === 'sent');
                    renderCorporateSentNoResponseTable(awaitingResponse);
                } else {
                    document.getElementById('corporateSentNoResponseTableBody').innerHTML =
                        '<tr><td colspan="8">Error loading sent requests: ' + (result.message || 'Unknown error') + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading corporate sent feedback requests:', error);
                document.getElementById('corporateSentNoResponseTableBody').innerHTML =
                    '<tr><td colspan="8">Error loading sent requests. Please check console for details.</td></tr>';
            }
        }

        async function loadCorporateRespondedFeedbackRequests() {
            try {
                const response = await fetch(`backend/feedback_service_corporate.php?action=responded&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const result = await response.json();

                if (result.success) {
                    // Handle different response structures
                    let rows = [];
                    if (Array.isArray(result.data)) {
                        rows = result.data;
                    } else if (result.data && Array.isArray(result.data.requests)) {
                        rows = result.data.requests;
                    } else if (result.data && typeof result.data === 'object') {
                        // If it's an object, try to extract the array
                        rows = Object.values(result.data).find(val => Array.isArray(val)) || [];
                    }
                    
                    allCorporateRespondedFeedback = rows;
                    applyCorporateFeedbackFilters();
                } else {
                    document.getElementById('corporateRespondedTableBody').innerHTML =
                        '<tr><td colspan="9">Error loading responded requests: ' + (result.message || 'Unknown error') + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading corporate responded feedback requests:', error);
                allCorporateRespondedFeedback = [];
                document.getElementById('corporateRespondedTableBody').innerHTML =
                    '<tr><td colspan="9">Error loading responded requests. Please check console for details.</td></tr>';
            }
        }

        async function loadCorporateFeedbackStatistics() {
            try {
                const response = await fetch(`backend/feedback_service_corporate.php?action=stats&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const result = await response.json();

                if (result.success) {
                    const stats = result.data || {};
                    document.getElementById('corporatePendingFeedbackCount').textContent = stats.pending ?? 0;
                    document.getElementById('corporateSentFeedbackCount').textContent = stats.sent ?? 0;
                    document.getElementById('corporateCompletedFeedbackCount').textContent = stats.completed ?? 0;
                    document.getElementById('corporateExpiredFeedbackCount').textContent = stats.expired ?? 0;
                }
            } catch (error) {
                console.error('Error loading corporate feedback statistics:', error);
            }
        }

        function renderCorporatePendingFeedbackTable(rows) {
            const tbody = document.getElementById('corporatePendingFeedbackTableBody');

            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="8">No pending corporate feedback requests found</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(req => `
                <tr>
                    <td>${req.student_name || 'N/A'}</td>
                    <td>${req.cms_id || 'N/A'}</td>
                    <td>${req.program || 'N/A'}</td>
                    <td>${req.company_name || 'N/A'}</td>
                    <td>${req.supervisor_email || 'N/A'}</td>
                    <td><span class="status-badge ${req.form_type || 'general'}">${formatCorporateFormType(req.form_type)}</span></td>
                    <td>${req.created_at ? new Date(req.created_at).toLocaleDateString() : 'N/A'}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-send" onclick="sendCorporateFeedbackRequest(${req.registration_id})" title="Send Feedback Form">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function renderCorporateSentNoResponseTable(rows) {
            const tbody = document.getElementById('corporateSentNoResponseTableBody');

            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="8">No sent corporate requests awaiting response</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(req => `
                <tr>
                    <td>${req.student_name || 'N/A'}</td>
                    <td>${req.cms_id || 'N/A'}</td>
                    <td>${req.company_name || 'N/A'}</td>
                    <td>${req.supervisor_email || 'N/A'}</td>
                    <td><span class="status-badge ${req.form_type || 'general'}">${formatCorporateFormType(req.form_type)}</span></td>
                    <td>${req.sent_at ? new Date(req.sent_at).toLocaleDateString() : 'Not sent'}</td>
                    <td>${req.expires_at ? new Date(req.expires_at).toLocaleDateString() : 'N/A'}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-resend" onclick="resendCorporateFeedbackRequest(${req.id})" title="Resend Feedback Form">
                                <i class="fas fa-redo"></i>
                            </button>
                            <button class="btn-view" onclick="viewCorporateFeedbackForm(${req.id})" title="View Survey Form">
                                <i class="fas fa-file-alt"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function renderCorporateRespondedTable(rows) {
            const tbody = document.getElementById('corporateRespondedTableBody');

            if (!rows || !Array.isArray(rows) || rows.length === 0) {
                tbody.innerHTML = '<tr><td colspan="10">No responded corporate requests found</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(req => {
                // Handle date - use completed_at or submitted_at
                const completedDate = req.completed_at || req.submitted_at;
                const formattedDate = completedDate ? new Date(completedDate).toLocaleDateString() : 'N/A';
                
                return `
                <tr>
                    <td>${req.student_name || 'N/A'}</td>
                    <td>${req.cms_id || 'N/A'}</td>
                    <td><span class="department-badge">${req.department || 'N/A'}</span></td>
                    <td>${req.company_name || 'N/A'}</td>
                    <td>${req.number_of_internship || 'N/A'}</td>
                    <td>${req.supervisor_name || 'N/A'}</td>
                    <td><span class="status-badge ${req.form_type || 'general'}">${formatCorporateFormType(req.form_type)}</span></td>
                    <td><span class="performance-badge ${req.overall_performance ? req.overall_performance.toLowerCase().replace(/\s+/g, '-') : 'unknown'}">${req.overall_performance || 'N/A'}</span></td>
                    <td>${formattedDate}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-view" onclick="viewCorporateFeedbackResponse(${req.id})" title="View Feedback Response">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${req.response_id ? `
                            <button class="btn-download" onclick="downloadCorporateIndividualFeedback(${req.response_id})" title="Download Individual Response">
                                <i class="fas fa-download"></i>
                            </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `;
            }).join('');
        }

        function formatCorporateFormType(type) {
            switch ((type || '').toLowerCase()) {
                case 'electrical':
                    return 'Electrical';
                case 'computer_systems':
                    return 'Computer Systems';
                default:
                    return 'General';
            }
        }

        // Apply filters to corporate responded feedback
        function applyCorporateFeedbackFilters() {
            if (!allCorporateRespondedFeedback || allCorporateRespondedFeedback.length === 0) {
                document.getElementById('corporateRespondedTableBody').innerHTML = 
                    '<tr><td colspan="10">No responded corporate requests found</td></tr>';
                return;
            }

            const majorFilter = document.getElementById('corporateFeedbackMajorFilter')?.value || '';
            const dateFrom = document.getElementById('corporateFeedbackDateFrom')?.value || '';
            const dateTo = document.getElementById('corporateFeedbackDateTo')?.value || '';
            const internshipNumberFilter = (document.getElementById('corporateFeedbackInternshipNumberFilter')?.value || '').trim();
            const normalizedMajorFilter = (majorFilter || '').trim().toLowerCase();

            let filtered = allCorporateRespondedFeedback.filter(req => {
                // Major filter
                if (normalizedMajorFilter) {
                    const departmentValue = (req.department || '').trim().toLowerCase();
                    if (departmentValue !== normalizedMajorFilter) {
                        return false;
                    }
                }

                // Internship number filter
                if (internshipNumberFilter) {
                    const rowNumber = String(req.number_of_internship ?? '').trim();
                    if (!rowNumber || rowNumber !== internshipNumberFilter) {
                        return false;
                    }
                }

                // Date range filter
                if (dateFrom || dateTo) {
                    const completedDate = req.completed_at ? new Date(req.completed_at) : (req.submitted_at ? new Date(req.submitted_at) : null);
                    if (!completedDate) return false;

                    if (dateFrom && completedDate < new Date(dateFrom)) {
                        return false;
                    }
                    if (dateTo) {
                        const toDate = new Date(dateTo);
                        toDate.setHours(23, 59, 59, 999);
                        if (completedDate > toDate) {
                            return false;
                        }
                    }
                }

                if (corporateFeedbackSearchTerm) {
                    const name = (req.student_name || '').toLowerCase();
                    const cms = (req.cms_id || '').toLowerCase();
                    if (!name.includes(corporateFeedbackSearchTerm) && !cms.includes(corporateFeedbackSearchTerm)) {
                        return false;
                    }
                }

                return true;
            });

            renderCorporateRespondedTable(filtered);
        }

        // Corporate Feedback Tab Switching
        (function initCorporateFeedbackTabs(){
            const tabHeader = document.getElementById('corporateFeedbackTabs');
            if (!tabHeader) return;

            tabHeader.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-tab]');
                if (!btn) return;

                tabHeader.querySelectorAll('button').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                const tabId = btn.getAttribute('data-tab');
                document.querySelectorAll('#feedback-management-corporate .feedback-tab').forEach(t => t.style.display = 'none');
                const activeTab = document.getElementById(tabId);
                if (activeTab) activeTab.style.display = '';

                // Load data when switching tabs
                if (tabId === 'corporateRespondedTab') {
                    loadCorporateRespondedFeedbackRequests();
                } else if (tabId === 'corporateSentTab') {
                    loadCorporateSentFeedbackRequests();
                } else if (tabId === 'corporatePendingTab') {
                    loadCorporatePendingFeedbackRequests();
                }
            });
        })();

        // Corporate Feedback Search Functionality
        (function initCorporateFeedbackSearch() {
            const searchInput = document.getElementById('corporateFeedbackSearch');
            if (!searchInput) return;

            searchInput.addEventListener('input', function(e) {
                const searchTerm = (e.target.value || '').trim().toLowerCase();
                corporateFeedbackSearchTerm = searchTerm;
                const activeTab = document.querySelector('#corporateFeedbackTabs .filter-btn.active')?.getAttribute('data-tab');
                
                let tableBody;
                if (activeTab === 'corporatePendingTab') {
                    tableBody = document.getElementById('corporatePendingFeedbackTableBody');
                } else if (activeTab === 'corporateSentTab') {
                    tableBody = document.getElementById('corporateSentNoResponseTableBody');
                } else if (activeTab === 'corporateRespondedTab') {
                    tableBody = document.getElementById('corporateRespondedTableBody');
                }
                
                if (tableBody) {
                    const rows = tableBody.querySelectorAll('tr');
                    rows.forEach(row => {
                        if (row.classList.contains('loading')) return;
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(searchTerm) ? '' : 'none';
                    });
                }

                applyCorporateFeedbackFilters();
            });
        })();

        async function sendCorporateFeedbackRequest(registrationId) {
            if (!confirm('Send feedback form to corporate supervisor?')) return;

            try {
                const response = await fetch(`backend/feedback_service_corporate.php?action=send_feedback&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ registration_id: registrationId })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Corporate feedback request sent successfully!');
                    await loadCorporatePendingFeedbackRequests();
                    await loadCorporateSentFeedbackRequests();
                    await loadCorporateFeedbackStatistics();
                } else {
                    alert('Failed to send corporate feedback request: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error sending corporate feedback request:', error);
                alert('Failed to send corporate feedback request');
            }
        }

        async function resendCorporateFeedbackRequest(requestId) {
            if (!confirm('Resend corporate feedback form to supervisor?')) return;

            try {
                const response = await fetch(`backend/feedback_service_corporate.php?action=resend_feedback&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ request_id: requestId })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Corporate feedback request resent successfully!');
                    await loadCorporateSentFeedbackRequests();
                    await loadCorporateFeedbackStatistics();
                } else {
                    alert('Failed to resend corporate feedback request: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error resending corporate feedback request:', error);
                alert('Failed to resend corporate feedback request');
            }
        }

        async function viewCorporateFeedbackForm(requestId) {
            try {
                const response = await fetch(`backend/feedback_service_corporate.php?action=view_form&id=${requestId}&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });

                const result = await response.json();

                if (result.success) {
                    showFeedbackFormModal(result.data);
                } else {
                    alert('Failed to load corporate feedback form: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading corporate feedback form:', error);
                alert('Failed to load corporate feedback form');
            }
        }

        async function viewCorporateFeedbackResponse(requestId) {
            try {
                const response = await fetch(`backend/feedback_service_corporate.php?action=view_response&id=${requestId}&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });

                const result = await response.json();

                if (result.success) {
                    showFeedbackResponseModal(result.data);
                } else {
                    alert('Failed to load corporate feedback response: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading corporate feedback response:', error);
                alert('Failed to load corporate feedback response');
            }
        }

        // Feedback Management Functions
        async function loadFeedbackManagement() {
            try {
                await loadPendingFeedbackRequests();
                await loadSentFeedbackRequests();
                await loadRespondedFeedbackRequests();
                await loadFeedbackStatistics();
                
                // Start auto-refresh for pending requests
                startAutoRefresh();
            } catch (error) {
                console.error('Error loading feedback management:', error);
            }
        }
        
        // Auto-refresh functionality
        let autoRefreshInterval;
        
        function startAutoRefresh() {
            // Clear existing interval
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
            }
            
            // Refresh every 30 seconds
            autoRefreshInterval = setInterval(async () => {
                try {
                    await loadPendingFeedbackRequests();
                    await loadFeedbackStatistics();
                } catch (error) {
                    console.error('Auto-refresh error:', error);
                }
            }, 30000); // 30 seconds
        }
        
        function stopAutoRefresh() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        }

        async function loadPendingFeedbackRequests() {
            try {
                const response = await fetch(`backend/feedback_service.php?action=pending&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    allPendingFeedback = result.data.pending || [];
                    applyFeedbackSearchFilter();
                } else {
                    console.error('Failed to load pending feedback requests:', result.message);
                    document.getElementById('pendingFeedbackTableBody').innerHTML = 
                        '<tr><td colspan="8">Error loading pending requests: ' + result.message + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading pending feedback requests:', error);
                document.getElementById('pendingFeedbackTableBody').innerHTML = 
                    '<tr><td colspan="8">Error loading pending requests. Please check console for details.</td></tr>';
            }
        }

        async function loadSentFeedbackRequests() {
            try {
                const response = await fetch(`backend/feedback_service.php?action=sent&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    // Backend already filters for status='sent' AND no response, so use data directly
                    const rows = Array.isArray(result.data) ? result.data : (result.data.requests || []);
                    allSentFeedback = rows;
                    applyFeedbackSearchFilter();
                } else {
                    console.error('Failed to load sent feedback requests:', result.message);
                    document.getElementById('sentNoResponseTableBody').innerHTML = 
                        '<tr><td colspan="8">Error loading sent requests: ' + result.message + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading sent feedback requests:', error);
                document.getElementById('sentNoResponseTableBody').innerHTML = 
                    '<tr><td colspan="8">Error loading sent requests. Please check console for details.</td></tr>';
            }
        }

        async function loadRespondedFeedbackRequests() {
            try {
                const response = await fetch(`backend/feedback_service.php?action=responded&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                const result = await response.json();
                if (result.success) {
                    // Backend already filters for status='completed' AND response exists
                    const rows = Array.isArray(result.data) ? result.data : (result.data.requests || []);
                    allRespondedFeedback = rows;
                    applyFeedbackFilters();
                } else {
                    document.getElementById('respondedTableBody').innerHTML = 
                        '<tr><td colspan="7">Error loading responded requests: ' + result.message + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading responded feedback requests:', error);
                document.getElementById('respondedTableBody').innerHTML = 
                    '<tr><td colspan="7">Error loading responded requests. Please check console for details.</td></tr>';
            }
        }

        async function loadFeedbackStatistics() {
            try {
                const response = await fetch(`backend/feedback_service.php?action=stats&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                const result = await response.json();
                if (result.success) {
                    const s = result.data || { pending:0, sent:0, completed:0, expired:0 };
                    document.getElementById('pendingFeedbackCount').textContent = s.pending ?? 0;
                    document.getElementById('sentFeedbackCount').textContent = s.sent ?? 0;
                    document.getElementById('completedFeedbackCount').textContent = s.completed ?? 0;
                    document.getElementById('expiredFeedbackCount').textContent = s.expired ?? 0;
                }
            } catch (error) {
                console.error('Error loading feedback statistics:', error);
            }
        }

        function renderPendingFeedbackTable(pendingRequests) {
            const tbody = document.getElementById('pendingFeedbackTableBody');
            
            if (!pendingRequests.length) {
                tbody.innerHTML = '<tr><td colspan="9">No pending feedback requests found</td></tr>';
                return;
            }

            tbody.innerHTML = pendingRequests.map(req => `
                <tr>
                    <td>${req.student_name || 'N/A'}</td>
                    <td>${req.cms_id || 'N/A'}</td>
                    <td>${req.program || 'N/A'}</td>
                    <td>${req.company_name || 'N/A'}</td>
                    <td>${req.supervisor_email || 'N/A'}</td>
                    <td><span class="status-badge ${req.form_type || 'general'}">${req.form_type === 'electrical' ? 'Electrical' : req.form_type === 'computer_systems' ? 'Computer Systems' : 'General'}</span></td>
                    <td>${req.number_of_internship || 'N/A'}</td>
                    <td>${new Date(req.created_at).toLocaleDateString()}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-send" onclick="sendFeedbackRequest(${req.registration_id})" title="Send Feedback Form">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }
        function renderSentNoResponseTable(rows) {
            const tbody = document.getElementById('sentNoResponseTableBody');
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="9">No sent (no response) requests found</td></tr>';
                return;
            }
            tbody.innerHTML = rows.map(req => `
                <tr>
                    <td>${req.student_name || 'N/A'}</td>
                    <td>${req.cms_id || 'N/A'}</td>
                    <td>${req.company_name || 'N/A'}</td>
                    <td>${req.supervisor_email || 'N/A'}</td>
                    <td><span class="status-badge ${req.form_type}">${req.form_type === 'electrical' ? 'Electrical' : req.form_type === 'computer_systems' ? 'Computer Systems' : 'General'}</span></td>
                    <td>${req.number_of_internship || 'N/A'}</td>
                    <td>${req.sent_at ? new Date(req.sent_at).toLocaleDateString() : 'Not sent'}</td>
                    <td>${req.expires_at ? new Date(req.expires_at).toLocaleDateString() : 'N/A'}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-resend" onclick="resendFeedbackRequest(${req.id})" title="Resend Feedback Form">
                                <i class="fas fa-redo"></i>
                            </button>
                            <button class="btn-view" onclick="viewFeedbackForm(${req.id})" title="View Survey Form">
                                <i class="fas fa-file-alt"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }
        function renderRespondedTable(rows) {
            const tbody = document.getElementById('respondedTableBody');
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="10">No responded requests found</td></tr>';
                return;
            }
            tbody.innerHTML = rows.map((req, index) => {
                // Get response_id - handle 0, null, undefined, and empty string
                let responseId = req.response_id;
                if (responseId === null || responseId === undefined || responseId === '') {
                    responseId = req.responseId || req.responseID || '';
                }
                
                // Debug: Log first few rows to see what data we have
                if (index < 3) {
                    console.log(`Row ${index} data:`, {
                        student_name: req.student_name,
                        cms_id: req.cms_id,
                        response_id: req.response_id,
                        id: req.id,
                        registration_id: req.registration_id
                    });
                }
                
                // Convert to string for data attribute (empty string if invalid)
                const responseIdStr = (responseId !== null && responseId !== undefined && responseId !== '' && responseId !== 0) ? String(responseId) : '';
                
                const requestId = req.id || req.request_id || req.requestId || '';
                const registrationId = req.registration_id || '';
                const studentId = req.student_id || '';
                const cmsId = req.cms_id || '';
                const performanceClass = getPerformanceClass(req.overall_performance);
                
                // Store the full request object in a data attribute as JSON for fallback
                const requestDataJson = JSON.stringify({
                    response_id: responseId,
                    request_id: requestId,
                    registration_id: registrationId,
                    student_id: studentId,
                    cms_id: cmsId
                });
                
                return `
                <tr>
                    <td>${req.student_name || 'N/A'}</td>
                    <td>${req.cms_id || 'N/A'}</td>
                    <td><span class="department-badge">${req.department || 'N/A'}</span></td>
                    <td>${req.company_name || 'N/A'}</td>
                    <td>${req.supervisor_name || 'N/A'}</td>
                    <td><span class="status-badge ${req.form_type}">${req.form_type === 'electrical' ? 'Electrical' : req.form_type === 'computer_systems' ? 'Computer Systems' : req.form_type === 'social' ? 'Social' : 'General'}</span></td>
                    <td>${req.number_of_internship || 'N/A'}</td>
                    <td><span class="performance-badge ${performanceClass}">${req.overall_performance || 'N/A'}</span></td>
                    <td>${req.completed_at ? new Date(req.completed_at).toLocaleDateString() : 'N/A'}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-view" onclick="viewFeedbackResponse(${req.id})" title="View Feedback Response">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button 
                                class="btn-download" 
                                data-response-id="${responseIdStr}" 
                                data-request-id="${requestId}"
                                data-registration-id="${registrationId}"
                                data-student-id="${studentId}"
                                data-cms-id="${cmsId}"
                                data-request-data='${requestDataJson.replace(/'/g, "&apos;")}'
                                onclick="downloadIndividualFeedback('${responseIdStr}', '${requestId}', '${registrationId}', '${cmsId}')" 
                                title="Download Individual Response">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            }).join('');
        }

        // Tab switching
        (function initFeedbackTabs(){
            const tabHeader = document.getElementById('feedbackTabs');
            if (!tabHeader) return;
            tabHeader.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-tab]');
                if (!btn) return;
                tabHeader.querySelectorAll('button').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                const tabId = btn.getAttribute('data-tab');
                document.querySelectorAll('.feedback-tab').forEach(t => t.style.display = 'none');
                const active = document.getElementById(tabId);
                if (active) active.style.display = '';
                
                // Load data when switching to responded tab
                if (tabId === 'respondedTab') {
                    loadRespondedFeedback();
                }
            });
        })();
        // Global variables to store data for filtering
        let allRegistrations = []; // Store all social internship registrations for filtering
        let allRespondedFeedback = [];
        let allPendingFeedback = []; // Store pending feedback for search
        let allSentFeedback = []; // Store sent feedback for search
        let allCertificates = [];
        let feedbackSearchTerm = '';
        let allCompletedInternships = []; // Store completed internships for filtering
        // Load responded feedback data
        async function loadRespondedFeedback() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch('backend/feedback_service.php?action=responded', {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    }
                });
                
                if (!response.ok) {
                    throw new Error('Failed to load responded feedback');
                }
                
                const data = await response.json();
                if (data.success) {
                    allRespondedFeedback = data.data.requests || [];
                    // Debug: Log first few responses to check response_id
                    if (allRespondedFeedback.length > 0) {
                        console.log('Sample responded feedback data:', allRespondedFeedback.slice(0, 3).map(r => ({
                            student_name: r.student_name,
                            cms_id: r.cms_id,
                            response_id: r.response_id,
                            id: r.id,
                            registration_id: r.registration_id
                        })));
                    }
                    // Apply existing filters after loading data
                    applyFeedbackFilters();
                } else {
                    document.getElementById('respondedTableBody').innerHTML = 
                        '<tr><td colspan="9" class="error">Error loading responded feedback</td></tr>';
                }
            } catch (error) {
                console.error('Error loading responded feedback:', error);
                document.getElementById('respondedTableBody').innerHTML = 
                    '<tr><td colspan="9" class="error">Error loading responded feedback</td></tr>';
            }
        }
        
        // Apply search filter to all feedback tabs (pending, sent, responded)
        function applyFeedbackSearchFilter() {
            const searchTerm = feedbackSearchTerm || '';
            
            // Filter pending feedback
            if (allPendingFeedback && allPendingFeedback.length > 0) {
                let filteredPending = [...allPendingFeedback];
                if (searchTerm) {
                    filteredPending = filteredPending.filter(item => {
                        const name = (item.student_name || '').toLowerCase();
                        const cms = (item.cms_id || '').toLowerCase();
                        return name.includes(searchTerm) || cms.includes(searchTerm);
                    });
                }
                renderPendingFeedbackTable(filteredPending);
            }
            
            // Filter sent feedback
            if (allSentFeedback && allSentFeedback.length > 0) {
                let filteredSent = [...allSentFeedback];
                if (searchTerm) {
                    filteredSent = filteredSent.filter(item => {
                        const name = (item.student_name || '').toLowerCase();
                        const cms = (item.cms_id || '').toLowerCase();
                        return name.includes(searchTerm) || cms.includes(searchTerm);
                    });
                }
                renderSentNoResponseTable(filteredSent);
            }
            
            // Filter responded feedback (also apply major and date filters)
            if (allRespondedFeedback && allRespondedFeedback.length > 0) {
                applyFeedbackFilters();
            }
        }
        
        // Apply feedback filters and re-render (for responded tab only)
        function applyFeedbackFilters() {
            // If no data loaded yet, return early
            if (!allRespondedFeedback || allRespondedFeedback.length === 0) {
                console.log('No feedback data to filter');
                return;
            }
            
            const majorFilter = document.getElementById('feedbackMajorFilter')?.value || '';
            const internshipNumberFilter = document.getElementById('feedbackInternshipNumberFilter')?.value || '';
            const dateFrom = document.getElementById('feedbackDateFrom')?.value || '';
            const dateTo = document.getElementById('feedbackDateTo')?.value || '';
            // Get search term from input if not already set
            const searchInput = document.getElementById('feedbackSearch');
            if (searchInput) {
                feedbackSearchTerm = (searchInput.value || '').trim().toLowerCase();
            }
            
            let filtered = [...allRespondedFeedback];
            
            // Apply search filter (by name or CMS ID)
            if (feedbackSearchTerm) {
                filtered = filtered.filter(item => {
                    const name = (item.student_name || '').toLowerCase();
                    const cms = (item.cms_id || '').toLowerCase();
                    return name.includes(feedbackSearchTerm) || cms.includes(feedbackSearchTerm);
                });
            }
            
            // Apply major filter - match exactly
            if (majorFilter && majorFilter.trim()) {
                const majorFilterLower = majorFilter.trim().toLowerCase();
                filtered = filtered.filter(item => {
                    const dept = (item.department || item.majors || '').toLowerCase();
                    // Match exactly first, then check if it contains
                    return dept === majorFilterLower || dept.includes(majorFilterLower);
                });
            }
            
            // Apply number of internship filter
            if (internshipNumberFilter && internshipNumberFilter.trim()) {
                filtered = filtered.filter(item => {
                    const internshipNum = String(item.number_of_internship || '').trim();
                    return internshipNum === internshipNumberFilter.trim();
                });
            }
            
            // Apply date filter
            if (dateFrom || dateTo) {
                const from = dateFrom ? new Date(dateFrom + 'T00:00:00') : null;
                const to = dateTo ? new Date(dateTo + 'T23:59:59') : null;
                filtered = filtered.filter(item => {
                    const dateField = item.submitted_at || item.completed_at || item.start_date || item.sent_at || item.created_at;
                    if (!dateField) return false;
                    const itemDate = new Date(dateField);
                    if (from && itemDate < from) return false;
                    if (to && itemDate > to) return false;
                    return true;
                });
            }
            
            renderRespondedTable(filtered);
        }

        async function sendFeedbackRequest(registrationId) {
            if (!confirm('Send feedback form to supervisor?')) return;
            
            try {
                const response = await fetch(`backend/feedback_service.php?action=send_feedback&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ registration_id: registrationId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Feedback request sent successfully!');
                    // Small delay to ensure database commit completes
                    await new Promise(resolve => setTimeout(resolve, 500));
                    // Refresh all feedback data
                    await loadPendingFeedbackRequests();
                    await loadSentFeedbackRequests();
                    await loadFeedbackStatistics();
                } else {
                    alert('Failed to send feedback request: ' + result.message);
                }
            } catch (error) {
                console.error('Error sending feedback request:', error);
                alert('Failed to send feedback request');
            }
        }

        async function resendFeedbackRequest(requestId) {
            if (!confirm('Resend feedback form to supervisor?')) return;
            
            try {
                const response = await fetch(`backend/feedback_service.php?action=resend_feedback&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ request_id: requestId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Feedback request resent successfully!');
                    loadFeedbackManagement();
                } else {
                    alert('Failed to resend feedback request: ' + result.message);
                }
            } catch (error) {
                console.error('Error resending feedback request:', error);
                alert('Failed to resend feedback request');
            }
        }

        async function viewFeedbackForm(requestId) {
            try {
                const response = await fetch(`backend/feedback_service.php?action=view_form&id=${requestId}`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showFeedbackFormModal(result.data);
                } else {
                    console.error('Failed to load feedback form:', result.message);
                    alert('Failed to load feedback form: ' + result.message);
                }
            } catch (error) {
                console.error('Error loading feedback form:', error);
                alert('Failed to load feedback form');
            }
        }

        /**
         * View Feedback Response
         * 
         * Displays the supervisor feedback response in a modal.
         * Handles cases where response_id might be 0 or missing.
         * 
         * @param {number|string} requestId - The feedback request ID
         */
        async function viewFeedbackResponse(requestId) {
            try {
                if (!requestId || requestId === 0) {
                    alert('Invalid request ID. Please try again.');
                    return;
                }

                const response = await fetch(`backend/feedback_service.php?action=view_response&id=${requestId}&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    // Handle 404 specifically
                    if (response.status === 404) {
                        const errorResult = await response.json();
                        alert('Feedback response not found: ' + (errorResult.message || 'The supervisor may not have submitted the feedback yet.'));
                    } else {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return;
                }
                
                const result = await response.json();
                
                if (result.success && result.data) {
                    // Verify response_id is valid
                    if (!result.data.response_id || result.data.response_id === 0) {
                        console.warn('Warning: response_id is 0 or missing for request_id:', requestId);
                        // Try to use the data anyway if it has response fields
                        if (!result.data.overall_performance && !result.data.comments) {
                            alert('Feedback response data is incomplete. The supervisor may not have fully submitted the feedback.');
                            return;
                        }
                    }
                    showFeedbackResponseModal(result.data);
                } else {
                    alert('Failed to load feedback response: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading feedback response:', error);
                alert('Failed to load feedback response. Please check your connection and try again.');
            }
        }

        async function testEmailSystem() {
            if (!confirm('Send a test email to verify the email system is working?')) return;
            
            try {
                const response = await fetch('backend/feedback_service.php?action=test_email', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('✅ Test email sent successfully!\n\nCheck your inbox at: ' + result.test_email);
                } else {
                    alert('❌ Failed to send test email: ' + result.message);
                }
            } catch (error) {
                console.error('Error testing email system:', error);
                alert('❌ Failed to test email system');
            }
        }
        function showFeedbackFormModal(data) {
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            
            const { request, form_fields, response, form_url } = data;
            
            modal.innerHTML = `
                <div class="modal-content" style="max-width: 900px; max-height: 90vh; overflow-y: auto;">
                    <div class="modal-header">
                        <h2>${form_fields.title}</h2>
                        <button class="close-btn" onclick="this.closest('.modal-overlay').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="feedback-form-info">
                            <h3>Student & Internship Information</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <label>Student Name:</label>
                                    <span>${request.student_name}</span>
                                </div>
                                <div class="info-item">
                                    <label>CMS ID:</label>
                                    <span>${request.cms_id}</span>
                                </div>
                                <div class="info-item">
                                    <label>Company:</label>
                                    <span>${request.organization_name}</span>
                                </div>
                                <div class="info-item">
                                    <label>Supervisor:</label>
                                    <span>${request.contact_person_name} (${request.contact_person_email})</span>
                                </div>
                                <div class="info-item">
                                    <label>Program:</label>
                                    <span>${request.program} - ${request.majors}</span>
                                </div>
                                <div class="info-item">
                                    <label>Semester:</label>
                                    <span>${request.semester}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="feedback-form-link">
                            <h3>Feedback Form Link</h3>
                            <div class="form-link-container">
                                <input type="text" value="${form_url}" readonly class="form-link-input">
                                <button onclick="copyToClipboard('${form_url}')" class="copy-btn">
                                    <i class="fas fa-copy"></i> Copy Link
                                </button>
                            </div>
                        </div>
                        
                        <div class="feedback-form-fields">
                            <h3>Form Structure</h3>
                            ${Object.entries(form_fields.sections).map(([sectionKey, section]) => `
                                <div class="form-section">
                                    <h4>${section.title}</h4>
                                    <div class="form-fields-list">
                                        ${section.fields.map(field => `
                                            <div class="form-field-item">
                                                <span class="field-name">${formatFieldName(field)}</span>
                                                ${response && response[field] ? `
                                                    <span class="field-value">${response[field]}</span>
                                                ` : `
                                                    <span class="field-value pending">Pending Response</span>
                                                `}
                                            </div>
                                        `).join('')}
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                        
                        ${response ? `
                            <div class="feedback-response-status">
                                <h3>Response Status</h3>
                                <div class="status-info">
                                    <span class="status-badge completed">Completed</span>
                                    <span>Submitted on: ${new Date(response.submitted_at).toLocaleString()}</span>
                                </div>
                            </div>
                        ` : `
                            <div class="feedback-response-status">
                                <h3>Response Status</h3>
                                <div class="status-info">
                                    <span class="status-badge pending">Pending</span>
                                    <span>Form sent on: ${new Date(request.sent_at).toLocaleString()}</span>
                                    <span>Expires on: ${new Date(request.expires_at).toLocaleString()}</span>
                                </div>
                            </div>
                        `}
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" onclick="this.closest('.modal-overlay').remove()">Close</button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Add styles for the modal
            const style = document.createElement('style');
            style.textContent = `
                .feedback-form-info {
                    background: #f8f9fa;
                    padding: 20px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                }
                
                .info-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                    gap: 15px;
                    margin-top: 15px;
                }
                
                .info-item {
                    display: flex;
                    flex-direction: column;
                }
                
                .info-item label {
                    font-weight: bold;
                    color: #495057;
                    margin-bottom: 5px;
                }
                
                .info-item span {
                    color: #212529;
                }
                
                .feedback-form-link {
                    background: #e3f2fd;
                    padding: 20px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                }
                
                .form-link-container {
                    display: flex;
                    gap: 10px;
                    margin-top: 10px;
                }
                
                .form-link-input {
                    flex: 1;
                    padding: 10px;
                    border: 1px solid #ddd;
                    border-radius: 4px;
                    font-family: monospace;
                    font-size: 12px;
                }
                
                .copy-btn {
                    padding: 10px 15px;
                    background: #007bff;
                    color: white;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                }
                
                .copy-btn:hover {
                    background: #0056b3;
                }
                
                .feedback-form-fields {
                    background: #fff;
                    border: 1px solid #ddd;
                    border-radius: 8px;
                    padding: 20px;
                    margin-bottom: 20px;
                }
                
                .form-section {
                    margin-bottom: 25px;
                }
                
                .form-section h4 {
                    color: #2c5aa0;
                    border-bottom: 2px solid #2c5aa0;
                    padding-bottom: 5px;
                    margin-bottom: 15px;
                }
                
                .form-fields-list {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                    gap: 10px;
                }
                
                .form-field-item {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 8px 12px;
                    background: #f8f9fa;
                    border-radius: 4px;
                    border-left: 3px solid #2c5aa0;
                }
                
                .field-name {
                    font-weight: 500;
                    color: #495057;
                }
                
                .field-value {
                    font-weight: bold;
                    color: #28a745;
                }
                
                .field-value.pending {
                    color: #ffc107;
                }
                
                .feedback-response-status {
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 8px;
                    text-align: center;
                }
                
                .status-info {
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    gap: 15px;
                    margin-top: 10px;
                }
            `;
            document.head.appendChild(style);
        }

        function formatFieldName(fieldName) {
            return fieldName
                .replace(/_/g, ' ')
                .replace(/\b\w/g, l => l.toUpperCase())
                .replace(/ee /g, 'EE ')
                .replace(/general /g, '');
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Link copied to clipboard!');
            }).catch(() => {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                alert('Link copied to clipboard!');
            });
        }
        function showFeedbackResponseModal(response) {
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                <div class="modal-content" style="max-width: 900px; max-height: 90vh; overflow-y: auto;">
                    <div class="modal-header">
                        <h3>Feedback Response - ${response.student_name || 'N/A'}</h3>
                        <button class="btn-close" onclick="this.closest('.modal-overlay').remove()">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="feedback-details">
                            <h4>Student Information</h4>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px;">
                                <p><strong>Name:</strong> ${response.student_name || 'N/A'}</p>
                                <p><strong>CMS ID:</strong> ${response.cms_id || 'N/A'}</p>
                                <p><strong>Email:</strong> ${response.student_email || 'N/A'}</p>
                                <p><strong>Department/Major:</strong> ${response.department || response.majors || 'N/A'}</p>
                                <p><strong>Program:</strong> ${response.program || 'N/A'}</p>
                                <p><strong>Form Type:</strong> ${response.form_type === 'electrical' ? 'Electrical' : response.form_type === 'computer_systems' ? 'Computer Systems' : response.form_type === 'social' ? 'Social' : 'General'}</p>
                            </div>
                            
                            <h4>Internship Information</h4>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px;">
                                <p><strong>Organization/Company:</strong> ${response.company_name || response.organization_name || 'N/A'}</p>
                                <p><strong>Supervisor Name:</strong> ${response.supervisor_name || 'N/A'}</p>
                                <p><strong>Supervisor Email:</strong> ${response.supervisor_email || 'N/A'}</p>
                                <p><strong>Supervisor Designation:</strong> ${response.supervisor_designation || 'N/A'}</p>
                                <p><strong>Intern Position:</strong> ${response.intern_position || 'N/A'}</p>
                                ${response.start_date ? `<p><strong>Start Date:</strong> ${new Date(response.start_date).toLocaleDateString()}</p>` : ''}
                                ${response.end_date ? `<p><strong>End Date:</strong> ${new Date(response.end_date).toLocaleDateString()}</p>` : ''}
                            </div>
                            
                            <h4>Feedback Response</h4>
                            <div class="feedback-scores" style="margin-bottom: 20px;">
                                ${generateFeedbackScores(response)}
                            </div>
                            
                            <h4>Overall Assessment</h4>
                            <div style="margin-bottom: 20px;">
                                <p><strong>Overall Performance:</strong> <span class="performance-badge ${getPerformanceClass(response.overall_performance)}">${response.overall_performance || 'N/A'}</span></p>
                            </div>
                            
                            ${response.recommendations ? `
                                <h4>Recommendations</h4>
                                <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                <p>${response.recommendations}</p>
                                </div>
                            ` : ''}
                            
                            ${response.comments ? `
                                <h4>Additional Comments</h4>
                                <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                    <p>${response.comments}</p>
                                </div>
                            ` : ''}
                            
                            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                                <p><strong>Submitted:</strong> ${response.submitted_at ? new Date(response.submitted_at).toLocaleString() : 'N/A'}</p>
                                ${response.response_id ? `<p><strong>Response ID:</strong> ${response.response_id}</p>` : ''}
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn-secondary" onclick="this.closest('.modal-overlay').remove()">Close</button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
        }
        function generateFeedbackScores(response) {
            const formType = response.form_type;
            let scoresHtml = '';
            
            if (formType === 'electrical' || formType === 'computer_systems') {
                const prefix = formType === 'electrical' ? 'ee_' : 'cse_';
                const labels = {
                    'knowledge_fundamentals': 'Knowledge of Engineering Fundamentals',
                    'problem_solving': 'Problem Solving Skills',
                    'design_ability': 'Design Ability',
                    'investigation': 'Investigation Skills',
                    'hardware_software': 'Hardware/Software Tools',
                    'social_impact': 'Social Impact Awareness',
                    'sustainability': 'Sustainability Awareness',
                    'ethics': 'Work Ethics',
                    'teamwork': 'Teamwork',
                    'communication': 'Communication Skills',
                    'project_management': 'Project Management',
                    'learning_development': 'Learning & Development'
                };
                
                Object.keys(labels).forEach(key => {
                    const value = response[prefix + key];
                    if (value) {
                        scoresHtml += `
                            <div class="score-item">
                                <span class="score-label">${labels[key]}:</span>
                                <span class="score-value ${value.toLowerCase().replace(' ', '-')}">${value}</span>
                            </div>
                        `;
                    }
                });
            } else if (formType === 'social') {
                // Social form scores with comments
                const socialFields = [
                    { key: 'social_quality_work', label: 'Quality of Work', hasComment: true },
                    { key: 'social_productivity', label: 'Productivity', hasComment: true },
                    { key: 'social_technical_skills', label: 'Technical Skills', hasComment: true },
                    { key: 'social_communication', label: 'Communication', hasComment: true },
                    { key: 'social_teamwork', label: 'Teamwork', hasComment: true },
                    { key: 'social_problem_solving', label: 'Problem Solving', hasComment: true },
                    { key: 'social_empathy', label: 'Empathy', hasComment: true },
                    { key: 'social_self_awareness', label: 'Self-Awareness', hasComment: true },
                    { key: 'social_growth', label: 'Growth & Development', hasComment: true }
                ];
                
                socialFields.forEach(field => {
                    const value = response[field.key];
                    const commentKey = field.key + '_comments';
                    const comment = response[commentKey];
                    
                    if (value) {
                        scoresHtml += `
                            <div class="score-item">
                                <span class="score-label">${field.label}:</span>
                                <span class="score-value ${value.toLowerCase().replace(' ', '-')}">${value}</span>
                            </div>
                        `;
                        if (comment) {
                            scoresHtml += `
                                <div class="score-comment">
                                    <em>${comment}</em>
                                </div>
                            `;
                        }
                    }
                });
                
                // Additional social form fields
                if (response.social_strengths) {
                    scoresHtml += `
                        <div class="score-item">
                            <span class="score-label"><strong>Strengths:</strong></span>
                            <p>${response.social_strengths}</p>
                        </div>
                    `;
                }
                
                if (response.social_areas_improvement) {
                    scoresHtml += `
                        <div class="score-item">
                            <span class="score-label"><strong>Areas for Improvement:</strong></span>
                            <p>${response.social_areas_improvement}</p>
                        </div>
                    `;
                }
                
                if (response.social_overall_assessment) {
                    scoresHtml += `
                        <div class="score-item">
                            <span class="score-label"><strong>Overall Assessment:</strong></span>
                            <p>${response.social_overall_assessment}</p>
                        </div>
                    `;
                }
            } else {
                // General form scores
                const generalLabels = {
                    'attendance': 'Attendance',
                    'punctuality': 'Punctuality',
                    'dress': 'Appropriate Dress',
                    'attitude': 'Attitude',
                    'criticism': 'Acceptance of Criticism',
                    'questions': 'Asks Appropriate Questions',
                    'motivation': 'Self-motivated',
                    'ethics': 'Practices Ethical Behavior',
                    'knowledge': 'Sufficient Knowledge',
                    'verbal_communication': 'Verbal Communication',
                    'written_communication': 'Written Communication',
                    'analytical_skills': 'Analytical Skills',
                    'technical_skills': 'Technical Skills',
                    'deadlines': 'Meets Deadlines',
                    'initiative': 'Takes Initiative',
                    'priorities': 'Sets Priorities'
                };
                
                Object.keys(generalLabels).forEach(key => {
                    const value = response['general_' + key];
                    if (value) {
                        scoresHtml += `
                            <div class="score-item">
                                <span class="score-label">${generalLabels[key]}:</span>
                                <span class="score-value ${value.toLowerCase().replace(' ', '-')}">${value}</span>
                            </div>
                        `;
                    }
                });
            }
            
            return scoresHtml;
        }

        // Certificate Management Functions
        async function loadCertificates() {
            try {
                await loadCertificateData();
                await loadCertificateStatistics();
            } catch (error) {
                console.error('Error loading certificates:', error);
            }
        }

        async function loadCertificateData() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin.php?action=list&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    allCertificates = result.data.certificates || [];
                    // Apply existing filters after loading data
                    applyCertificateFilters();
                } else {
                    document.getElementById('certificatesTableBody').innerHTML = 
                        '<tr><td colspan="8">Error loading certificates: ' + result.message + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading certificates:', error);
                document.getElementById('certificatesTableBody').innerHTML = 
                    '<tr><td colspan="8">Error loading certificates. Please check console for details.</td></tr>';
            }
        }
        
        // Apply certificate filters and re-render
        function applyCertificateFilters() {
            // If no data loaded yet, return early
            if (!allCertificates || allCertificates.length === 0) {
                console.log('No certificate data to filter');
                return;
            }
            
            const majorFilter = document.getElementById('certificateMajorFilter')?.value || '';
            const internshipNumberFilter = document.getElementById('certificateInternshipNumberFilter')?.value || '';
            const dateFrom = document.getElementById('certificateDateFrom')?.value || '';
            const dateTo = document.getElementById('certificateDateTo')?.value || '';
            const searchTerm = document.getElementById('certificateSearch')?.value || '';
            
            let filtered = [...allCertificates];
            
            // Apply search filter (by name or CMS ID)
            if (searchTerm && searchTerm.trim()) {
                const term = searchTerm.trim().toLowerCase();
                filtered = filtered.filter(item => {
                    const name = (item.student_name || '').toLowerCase();
                    const cmsId = (item.cms_id || '').toLowerCase();
                    return name.includes(term) || cmsId.includes(term);
                });
            }
            
            if (majorFilter && majorFilter.trim()) {
                const majorFilterLower = majorFilter.trim().toLowerCase();
                filtered = filtered.filter(item => {
                    const dept = (item.department || '').toLowerCase();
                    return dept.includes(majorFilterLower);
                });
            }
            
            // Apply number of internship filter
            if (internshipNumberFilter && internshipNumberFilter.trim()) {
                filtered = filtered.filter(item => {
                    const internshipNum = String(item.number_of_internship || '').trim();
                    return internshipNum === internshipNumberFilter.trim();
                });
            }
            
            if (dateFrom || dateTo) {
                const from = dateFrom ? new Date(dateFrom + 'T00:00:00') : null;
                const to = dateTo ? new Date(dateTo + 'T23:59:59') : null;
                filtered = filtered.filter(item => {
                    const dateStr = item.start_date || item.upload_date || item.created_at;
                    if (!dateStr) return false;
                    const t = new Date(dateStr);
                    if (from && t < from) return false;
                    if (to && t > to) return false;
                    return true;
                });
            }
            
            renderCertificatesTable(filtered);
        }

        async function loadCertificateStatistics() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin.php?action=statistics&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    const stats = result.data.statistics;
                    
                    // Update UI
                    document.getElementById('pendingCertificatesCount').textContent = stats.pending;
                    document.getElementById('approvedCertificatesCount').textContent = stats.approved;
                    document.getElementById('rejectedCertificatesCount').textContent = stats.rejected;
                    document.getElementById('totalCertificatesCount').textContent = stats.total;
                }
            } catch (error) {
                console.error('Error loading certificate statistics:', error);
            }
        }

        function renderCertificatesTable(certificates) {
            const tbody = document.getElementById('certificatesTableBody');
            
            if (!certificates.length) {
                tbody.innerHTML = '<tr><td colspan="10">No certificates found</td></tr>';
                return;
            }

            tbody.innerHTML = certificates.map(cert => `
                <tr>
                    <td>${cert.student_name || 'N/A'}</td>
                    <td>${cert.cms_id || 'N/A'}</td>
                    <td><span class="department-badge">${cert.department || 'N/A'}</span></td>
                    <td>${cert.company_name || 'N/A'}</td>
                    <td>${cert.number_of_internship || 'N/A'}</td>
                    <td><span class="status-badge ${cert.certificate_type}">${cert.certificate_type.charAt(0).toUpperCase() + cert.certificate_type.slice(1)}</span></td>
                    <td>${cert.file_name || 'N/A'}</td>
                    <td>${cert.upload_date ? new Date(cert.upload_date).toLocaleDateString() : 'N/A'}</td>
                    <td><span class="status-badge ${cert.status}">${cert.status.charAt(0).toUpperCase() + cert.status.slice(1)}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-view" onclick="viewCertificate(${cert.id})" title="View Certificate">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${cert.status === 'approved' ? `
                                <button class="btn-download" onclick="downloadIndividualCertificate(${cert.id})" title="Download Certificate">
                                    <i class="fas fa-download"></i>
                                </button>
                            ` : ''}
                            ${cert.status === 'pending' ? `
                                <button class="btn-approve" onclick="approveCertificate(${cert.id})" title="Approve">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn-reject" onclick="rejectCertificate(${cert.id})" title="Reject">
                                    <i class="fas fa-times"></i>
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        async function viewCertificate(certificateId) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin.php?action=view&id=${certificateId}&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Open certificate in new window
                    window.open(result.data.file_url, '_blank');
                } else {
                    alert('Failed to view certificate: ' + result.message);
                }
            } catch (error) {
                console.error('Error viewing certificate:', error);
                alert('Failed to view certificate');
            }
        }

        // Reference Letters Management Functions
        let allReferenceLetters = [];

        async function loadReferenceLetters() {
            try {
                await loadReferenceLetterData();
                await loadReferenceLetterStatistics();
            } catch (error) {
                console.error('Error loading reference letters:', error);
            }
        }

        async function loadReferenceLetterData() {
            try {
                const token = localStorage.getItem('token');
                const statusFilter = document.getElementById('referenceLetterStatusFilter')?.value || '';
                const searchTerm = document.getElementById('referenceLetterSearch')?.value || '';
                
                let url = `backend/reference_letters.php?action=list&token=${encodeURIComponent(token)}`;
                if (statusFilter) url += `&status=${statusFilter}`;
                if (searchTerm) url += `&search=${encodeURIComponent(searchTerm)}`;
                
                const response = await fetch(url, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    allReferenceLetters = result.data.letters || [];
                    renderReferenceLettersTable(allReferenceLetters);
                } else {
                    document.getElementById('referenceLettersTableBody').innerHTML = 
                        '<tr><td colspan="8">Error loading reference letters: ' + result.message + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading reference letters:', error);
                document.getElementById('referenceLettersTableBody').innerHTML = 
                    '<tr><td colspan="8">Error loading reference letters. Please check console for details.</td></tr>';
            }
        }

        async function loadReferenceLetterStatistics() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/reference_letters.php?action=list&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    const letters = result.data.letters || [];
                    const stats = {
                        pending: letters.filter(l => l.status === 'pending').length,
                        approved: letters.filter(l => l.status === 'approved').length,
                        rejected: letters.filter(l => l.status === 'rejected').length,
                        total: letters.length
                    };
                    
                    document.getElementById('pendingReferenceLettersCount').textContent = stats.pending;
                    document.getElementById('approvedReferenceLettersCount').textContent = stats.approved;
                    document.getElementById('rejectedReferenceLettersCount').textContent = stats.rejected;
                    document.getElementById('totalReferenceLettersCount').textContent = stats.total;
                }
            } catch (error) {
                console.error('Error loading reference letter statistics:', error);
            }
        }

        function renderReferenceLettersTable(letters) {
            const tbody = document.getElementById('referenceLettersTableBody');
            
            if (!letters.length) {
                tbody.innerHTML = '<tr><td colspan="8">No reference letters found</td></tr>';
                return;
            }

            tbody.innerHTML = letters.map(letter => {
                const statusClass = {
                    'pending': 'warning',
                    'approved': 'success',
                    'rejected': 'error'
                }[letter.status] || 'info';
                
                const statusText = letter.status.charAt(0).toUpperCase() + letter.status.slice(1);
                
                return `
                    <tr>
                        <td>${letter.student_name || 'N/A'}</td>
                        <td>${letter.cms_id || 'N/A'}</td>
                        <td>${letter.organization_name || 'N/A'}</td>
                        <td>${letter.supervisor_name || 'N/A'}</td>
                        <td>${letter.supervisor_title || 'N/A'}</td>
                        <td>${letter.created_at ? new Date(letter.created_at).toLocaleDateString() : 'N/A'}</td>
                        <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-view" onclick="viewReferenceLetter(${letter.id})" title="View Letter">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-print" onclick="printReferenceLetter(${letter.id})" title="Print Letter">
                                    <i class="fas fa-print"></i>
                                </button>
                                <button class="btn-email" onclick="emailReferenceLetter(${letter.id})" title="Email to Student">
                                    <i class="fas fa-envelope"></i>
                                </button>
                                ${letter.status === 'pending' ? `
                                    <button class="btn-approve" onclick="approveReferenceLetter(${letter.id})" title="Approve">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn-reject" onclick="rejectReferenceLetter(${letter.id})" title="Reject">
                                        <i class="fas fa-times"></i>
                                    </button>
                                ` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Add event listeners for filters
        document.addEventListener('DOMContentLoaded', function() {
            const statusFilter = document.getElementById('referenceLetterStatusFilter');
            const searchInput = document.getElementById('referenceLetterSearch');
            
            if (statusFilter) {
                statusFilter.addEventListener('change', () => loadReferenceLetterData());
            }
            
            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', () => {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => loadReferenceLetterData(), 500);
                });
            }
        });

        async function viewReferenceLetter(letterId) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/reference_letters.php?action=generate&id=${letterId}&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Open letter in new window
                    const newWindow = window.open('', '_blank');
                    newWindow.document.write(result.data.html);
                    newWindow.document.close();
                } else {
                    alert('Failed to view reference letter: ' + result.message);
                }
            } catch (error) {
                console.error('Error viewing reference letter:', error);
                alert('Failed to view reference letter');
            }
        }

        async function printReferenceLetter(letterId) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/reference_letters.php?action=generate&id=${letterId}&print=1&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const printWindow = window.open('', '_blank');
                    printWindow.document.write(`
                        <html>
                            <head>
                                <title>Reference Letter</title>
                                <style>
                                    @media print {
                                        @page { 
                                            margin: 10mm;
                                            size: A4;
                                        }
                                        body { 
                                            margin: 0;
                                            padding: 0;
                                        }
                                        * {
                                            -webkit-print-color-adjust: exact;
                                            print-color-adjust: exact;
                                        }
                                    }
                                    body {
                                        margin: 0;
                                        padding: 0;
                                    }
                                </style>
                            </head>
                            <body>
                                ${result.data.html}
                            </body>
                        </html>
                    `);
                    printWindow.document.close();
                    printWindow.focus();
                    setTimeout(() => {
                        printWindow.print();
                    }, 250);
                } else {
                    alert('Failed to generate reference letter: ' + result.message);
                }
            } catch (error) {
                console.error('Error printing reference letter:', error);
                alert('Failed to print reference letter');
            }
        }

        async function approveReferenceLetter(letterId) {
            if (!confirm('Approve this reference letter request?')) {
                return;
            }

            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/reference_letters.php?action=approve&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    },
                    body: JSON.stringify({ id: letterId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Reference letter approved successfully!');
                    loadReferenceLetters();
                } else {
                    alert('Failed to approve reference letter: ' + result.message);
                }
            } catch (error) {
                console.error('Error approving reference letter:', error);
                alert('Failed to approve reference letter');
            }
        }

        async function rejectReferenceLetter(letterId) {
            const reason = prompt('Please provide a reason for rejection:');
            if (reason === null) {
                return; // User cancelled
            }
            
            if (!reason.trim()) {
                alert('Rejection reason is required');
                return;
            }

            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/reference_letters.php?action=reject&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    },
                    body: JSON.stringify({ id: letterId, reason: reason.trim() })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Reference letter rejected successfully!');
                    loadReferenceLetters();
                } else {
                    alert('Failed to reject reference letter: ' + result.message);
                }
            } catch (error) {
                console.error('Error rejecting reference letter:', error);
                alert('Failed to reject reference letter');
            }
        }

        async function emailReferenceLetter(letterId) {
            if (!confirm('Send this reference letter to the student via email?')) {
                return;
            }

            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/reference_letters.php?action=email&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    },
                    body: JSON.stringify({ id: letterId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Reference letter emailed to student successfully!');
                    loadReferenceLetters();
                } else {
                    alert('Failed to email reference letter: ' + result.message);
                }
            } catch (error) {
                console.error('Error emailing reference letter:', error);
                alert('Failed to email reference letter');
            }
        }
        async function approveCertificate(certificateId) {
            if (!confirm('Approve this certificate?')) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin.php?action=approve&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ certificate_id: certificateId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Certificate approved successfully!');
                    await loadCertificates();
                } else {
                    alert('Failed to approve certificate: ' + result.message);
                }
            } catch (error) {
                console.error('Error approving certificate:', error);
                alert('Failed to approve certificate');
            }
        }
        async function rejectCertificate(certificateId) {
            const reason = prompt('Please provide a reason for rejection:');
            if (!reason) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin.php?action=reject&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ certificate_id: certificateId, reason: reason })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Certificate rejected successfully!');
                    await loadCertificates();
                } else {
                    alert('Failed to reject certificate: ' + result.message);
                }
            } catch (error) {
                console.error('Error rejecting certificate:', error);
                alert('Failed to reject certificate');
            }
        }

        // Corporate Internship Certificates Functions
        async function loadCorporateCertificates() {
            try {
                await loadCorporateCertificatesData();
                await loadCorporateCertificatesStatistics();
            } catch (error) {
                console.error('Error loading corporate certificates:', error);
                showError('Error loading corporate certificates: ' + error.message);
            }
        }

        async function loadCorporateCertificatesData() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin_corporate.php?action=list&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                
                const result = await response.json();
                
                if (result.success) {
                    allCorporateCertificates = result.data.certificates || [];
                    applyCorporateCertificateFilters();
                } else {
                    throw new Error(result.message || 'Failed to load corporate certificates');
                }
            } catch (error) {
                console.error('Error loading corporate certificates data:', error);
                document.getElementById('certificatesCorporateTableBody').innerHTML = 
                    '<tr><td colspan="9">Error loading corporate certificates. Please check console for details.</td></tr>';
            }
        }

        async function loadCorporateCertificatesStatistics() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin_corporate.php?action=statistics&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                
                const result = await response.json();
                
                if (result.success) {
                    const stats = result.data.statistics;
                    document.getElementById('pendingCertificatesCorporateCount').textContent = stats.pending;
                    document.getElementById('approvedCertificatesCorporateCount').textContent = stats.approved;
                    document.getElementById('rejectedCertificatesCorporateCount').textContent = stats.rejected;
                    document.getElementById('totalCertificatesCorporateCount').textContent = stats.total;
                }
            } catch (error) {
                console.error('Error loading corporate certificate statistics:', error);
            }
        }

        function renderCorporateCertificatesTable(certificates) {
            const tbody = document.getElementById('certificatesCorporateTableBody');
            
            if (!certificates.length) {
                tbody.innerHTML = '<tr><td colspan="10">No certificates found</td></tr>';
                return;
            }

            tbody.innerHTML = certificates.map(cert => `
                <tr>
                    <td>${cert.student_name || 'N/A'}</td>
                    <td>${cert.cms_id || 'N/A'}</td>
                    <td><span class="department-badge">${cert.department || 'N/A'}</span></td>
                    <td>${cert.company_name || 'N/A'}</td>
                    <td>${cert.number_of_internship || 'N/A'}</td>
                    <td><span class="status-badge ${cert.certificate_type}">${cert.certificate_type.charAt(0).toUpperCase() + cert.certificate_type.slice(1)}</span></td>
                    <td>${cert.file_name || 'N/A'}</td>
                    <td>${cert.upload_date ? new Date(cert.upload_date).toLocaleDateString() : 'N/A'}</td>
                    <td><span class="status-badge ${cert.status}">${cert.status.charAt(0).toUpperCase() + cert.status.slice(1)}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-view" onclick="viewCorporateCertificate(${cert.id})" title="View Certificate">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${cert.status === 'approved' ? `
                                <button class="btn-download" onclick="downloadIndividualCorporateCertificate(${cert.id})" title="Download Certificate">
                                    <i class="fas fa-download"></i>
                                </button>
                            ` : ''}
                            ${cert.status === 'pending' ? `
                                <button class="btn-approve" onclick="approveCorporateCertificate(${cert.id})" title="Approve">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn-reject" onclick="rejectCorporateCertificate(${cert.id})" title="Reject">
                                    <i class="fas fa-times"></i>
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function applyCorporateCertificateFilters() {
            const statusFilter = document.getElementById('certificateCorporateStatusFilter')?.value || 'all';
            const majorFilter = (document.getElementById('certificateCorporateMajorFilter')?.value || '').trim().toLowerCase();
            const dateFrom = document.getElementById('certificateCorporateDateFrom')?.value || '';
            const dateTo = document.getElementById('certificateCorporateDateTo')?.value || '';
            const searchTerm = (document.getElementById('certificateCorporateSearch')?.value || '').trim().toLowerCase();
            const internshipNumberFilter = (document.getElementById('certificateCorporateInternshipNumberFilter')?.value || '').trim();

            if (!allCorporateCertificates || allCorporateCertificates.length === 0) {
                renderCorporateCertificatesTable([]);
                return;
            }

            const filtered = allCorporateCertificates.filter(cert => {
                if (statusFilter !== 'all' && cert.status !== statusFilter) {
                    return false;
                }

                if (majorFilter) {
                    const departmentValue = (cert.department || '').trim().toLowerCase();
                    if (departmentValue !== majorFilter) {
                        return false;
                    }
                }

                // Internship number filter
                if (internshipNumberFilter) {
                    const rowNumber = String(cert.number_of_internship ?? '').trim();
                    if (!rowNumber || rowNumber !== internshipNumberFilter) {
                        return false;
                    }
                }

                if (dateFrom || dateTo) {
                    if (!cert.upload_date) return false;
                    const uploadDate = new Date(cert.upload_date);
                    if (dateFrom && uploadDate < new Date(dateFrom)) {
                        return false;
                    }
                    if (dateTo) {
                        const toDate = new Date(dateTo);
                        toDate.setHours(23, 59, 59, 999);
                        if (uploadDate > toDate) {
                            return false;
                        }
                    }
                }

                if (searchTerm) {
                    const haystack = [
                        cert.student_name || '',
                        cert.cms_id || '',
                        cert.company_name || '',
                        cert.file_name || ''
                    ].join(' ').toLowerCase();

                    if (!haystack.includes(searchTerm)) {
                        return false;
                    }
                }

                return true;
            });

            renderCorporateCertificatesTable(filtered);
        }

        async function viewCorporateCertificate(certificateId) {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin_corporate.php?action=view&id=${certificateId}&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    window.open(result.data.file_url, '_blank');
                } else {
                    alert('Failed to view certificate: ' + result.message);
                }
            } catch (error) {
                console.error('Error viewing corporate certificate:', error);
                alert('Failed to view certificate');
            }
        }

        async function approveCorporateCertificate(certificateId) {
            if (!confirm('Approve this certificate?')) return;
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin_corporate.php?action=approve&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ certificate_id: certificateId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Certificate approved successfully!');
                    await loadCorporateCertificates();
                } else {
                    alert('Failed to approve certificate: ' + result.message);
                }
            } catch (error) {
                console.error('Error approving corporate certificate:', error);
                alert('Failed to approve certificate');
            }
        }

        async function rejectCorporateCertificate(certificateId) {
            const reason = prompt('Please provide a reason for rejection:');
            if (!reason || reason.trim() === '') {
                alert('Rejection reason is required');
                return;
            }
            
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/certificate_admin_corporate.php?action=reject&token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ certificate_id: certificateId, reason: reason })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Certificate rejected successfully!');
                    await loadCorporateCertificates();
                } else {
                    alert('Failed to reject certificate: ' + result.message);
                }
            } catch (error) {
                console.error('Error rejecting corporate certificate:', error);
                alert('Failed to reject certificate');
            }
        }

        function downloadIndividualCorporateCertificate(certificateId) {
            if (!certificateId) {
                alert('Certificate file is not available for download.');
                return;
            }
            const token = localStorage.getItem('token');
            const tokenParam = token ? `&token=${encodeURIComponent(token)}` : '';
            window.open(`backend/certificate_admin_corporate.php?action=download&id=${certificateId}${tokenParam}`, '_blank');
        }

        // Completed Corporate Internships Functions
        async function loadCompletedCorporateInternships() {
            try {
                await loadCompletedCorporateInternshipsData();
                await loadCompletedCorporateInternshipsStatistics();
            } catch (error) {
                console.error('Error loading completed corporate internships:', error);
                showError('Error loading completed corporate internships: ' + error.message);
            }
        }

        async function loadCompletedCorporateInternshipsData() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/completed_internships_corporate.php?action=list&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                
                const result = await response.json();
                
                if (result.success) {
                    completedCorporateInternships = result.data.completed_internships || [];
                    applyCompletedCorporateInternshipFilters();
                } else {
                    throw new Error(result.message || 'Failed to load completed corporate internships');
                }
            } catch (error) {
                console.error('Error loading completed corporate internships data:', error);
                document.getElementById('completedCorporateInternshipsTableBody').innerHTML = 
                    '<tr><td colspan="12">Error loading completed corporate internships. Please check console for details.</td></tr>';
            }
        }

        async function loadCompletedCorporateInternshipsStatistics() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/completed_internships_corporate.php?action=statistics&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                
                const result = await response.json();
                
                if (result.success) {
                    const stats = result.data.statistics;
                    document.getElementById('totalCompletedCorporateInternships').textContent = stats.total;
                    document.getElementById('completedCorporateThisMonth').textContent = stats.this_month;
                    document.getElementById('completedCorporateThisYear').textContent = stats.this_year;
                }
            } catch (error) {
                console.error('Error loading completed corporate internships statistics:', error);
            }
        }

        function renderCompletedCorporateInternshipsTable(internships) {
            const tbody = document.getElementById('completedCorporateInternshipsTableBody');
            
            if (!internships.length) {
                tbody.innerHTML = '<tr><td colspan="12">No completed corporate internships found. An internship is marked as completed when both the certificate is approved and supervisor feedback is received.</td></tr>';
                return;
            }

            tbody.innerHTML = internships.map(internship => {
                const startDate = internship.start_date ? new Date(internship.start_date).toLocaleDateString() : 'N/A';
                const endDate = internship.end_date ? new Date(internship.end_date).toLocaleDateString() : 'N/A';
                const completionDate = internship.completion_date ? new Date(internship.completion_date).toLocaleDateString() : 'N/A';
                const certificateStatus = (internship.certificate?.status || 'pending').toLowerCase();
                const feedbackStatus = (internship.feedback?.status || 'pending').toLowerCase();
                const performanceValue = internship.feedback?.overall_performance || 'N/A';
                const performanceClass = getPerformanceClass(performanceValue);

                return `
                    <tr>
                        <td>
                            <div class="student-info">
                                <div class="student-name">${internship.student_name || 'N/A'}</div>
                                <div class="student-email">${internship.student_email || 'N/A'}</div>
                            </div>
                        </td>
                        <td>${internship.cms_id || 'N/A'}</td>
                        <td><span class="department-badge">${internship.majors || 'N/A'}</span></td>
                        <td>${internship.company_name || 'N/A'}</td>
                        <td>${internship.number_of_internship || 'N/A'}</td>
                        <td>${internship.supervisor_name || 'N/A'}</td>
                        <td>${startDate}</td>
                        <td>${endDate}</td>
                        <td>
                            <div class="certificate-info">
                                <span class="status-badge ${certificateStatus}">
                                    ${certificateStatus.charAt(0).toUpperCase() + certificateStatus.slice(1)}
                                </span>
                                <div class="certificate-details">
                                    <small>${internship.certificate?.type || 'Completion'}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="status-badge ${feedbackStatus}">
                                ${feedbackStatus.charAt(0).toUpperCase() + feedbackStatus.slice(1)}
                            </span>
                            <div><small>${performanceValue}</small></div>
                        </td>
                        <td>
                            <div class="completion-info">
                                <div class="completion-date">${completionDate}</div>
                                <div class="completion-details">
                                    <small>Certificate & Feedback</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-view" onclick="viewCompletedCorporateInternship(${internship.registration_id})" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function applyCompletedCorporateInternshipFilters() {
            if (!completedCorporateInternships || completedCorporateInternships.length === 0) {
                renderCompletedCorporateInternshipsTable([]);
                return;
            }

            const term = (completedCorporateSearchTerm || '').trim().toLowerCase();

            if (!term) {
                renderCompletedCorporateInternshipsTable(completedCorporateInternships);
                return;
            }

            const filtered = completedCorporateInternships.filter(internship => {
                const name = (internship.student_name || '').toLowerCase();
                const cms = (internship.cms_id || '').toLowerCase();
                return name.includes(term) || cms.includes(term);
            });

            renderCompletedCorporateInternshipsTable(filtered);
        }

        function viewCompletedCorporateInternship(registrationId) {
            if (!completedCorporateInternships || !completedCorporateInternships.length) {
                alert('Corporate internship details are not loaded yet. Please refresh and try again.');
                return;
            }
            
            const internship = completedCorporateInternships.find(ci => Number(ci.registration_id) === Number(registrationId));
            
            if (!internship) {
                alert('Unable to find details for the selected internship.');
                return;
            }
            
            showCompletedCorporateInternshipModal(internship);
        }
        
        function showCompletedCorporateInternshipModal(internship) {
            document.getElementById('completedCorporateInternshipModal')?.remove();
            
            const certificate = internship.certificate || {};
            const feedback = internship.feedback || {};
            const certificateStatus = (certificate.status || 'pending').toLowerCase();
            const feedbackStatus = (feedback.status || 'pending').toLowerCase();
            const performanceValue = feedback.overall_performance || 'N/A';
            const performanceClass = getPerformanceClass(performanceValue);
            const startDate = internship.start_date ? new Date(internship.start_date).toLocaleDateString() : 'N/A';
            const endDate = internship.end_date ? new Date(internship.end_date).toLocaleDateString() : 'N/A';
            const completionDate = internship.completion_date ? new Date(internship.completion_date).toLocaleDateString() : 'N/A';
            const duration = internship.start_date && internship.end_date ? calculateDuration(internship.start_date, internship.end_date) : 'N/A';
            
            const modalHtml = `
                <div id="completedCorporateInternshipModal" class="modal-overlay" onclick="closeModal('completedCorporateInternshipModal')">
                    <div class="modal-content large-modal" onclick="event.stopPropagation()">
                        <div class="modal-header">
                            <h2>Completed Internship Details</h2>
                            <button class="modal-close" onclick="closeModal('completedCorporateInternshipModal')">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="internship-details-grid">
                                <div class="detail-section">
                                    <h3><i class="fas fa-user-graduate"></i> Student Information</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item"><label>Name:</label><span>${internship.student_name || 'N/A'}</span></div>
                                        <div class="detail-item"><label>CMS ID:</label><span>${internship.cms_id || 'N/A'}</span></div>
                                        <div class="detail-item"><label>Email:</label><span>${internship.student_email || 'N/A'}</span></div>
                                        <div class="detail-item"><label>Program:</label><span class="program-badge">${internship.program || 'N/A'}</span></div>
                                        <div class="detail-item"><label>Major:</label><span>${internship.majors || 'N/A'}</span></div>
                                        <div class="detail-item"><label>Internship #:</label><span>${internship.number_of_internship || 'N/A'}</span></div>
                                    </div>
                                </div>

                                <div class="detail-section">
                                    <h3><i class="fas fa-building"></i> Company Information</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item"><label>Company:</label><span>${internship.company_name || 'N/A'}</span></div>
                                        <div class="detail-item"><label>Supervisor:</label><span>${internship.supervisor_name || 'N/A'}</span></div>
                                        <div class="detail-item"><label>Supervisor Email:</label><span>${internship.supervisor_email || 'N/A'}</span></div>
                                    </div>
                                </div>

                                <div class="detail-section">
                                    <h3><i class="fas fa-calendar-alt"></i> Internship Details</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item"><label>Start Date:</label><span>${startDate}</span></div>
                                        <div class="detail-item"><label>End Date:</label><span>${endDate}</span></div>
                                        <div class="detail-item"><label>Duration:</label><span>${duration}</span></div>
                                        <div class="detail-item"><label>Completion Date:</label><span>${completionDate}</span></div>
                                    </div>
                                </div>

                                <div class="detail-section">
                                    <h3><i class="fas fa-certificate"></i> Certificate Information</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item"><label>Type:</label><span>${certificate.type || 'Completion'}</span></div>
                                        <div class="detail-item"><label>Status:</label><span class="status-badge ${certificateStatus}">${certificateStatus.charAt(0).toUpperCase() + certificateStatus.slice(1)}</span></div>
                                        <div class="detail-item"><label>Uploaded:</label><span>${certificate.upload_date ? new Date(certificate.upload_date).toLocaleDateString() : 'N/A'}</span></div>
                                        <div class="detail-item"><label>Reviewed By:</label><span>${certificate.reviewer_name || 'N/A'}</span></div>
                                    </div>
                                    ${certificate.admin_notes ? `<div class="alert alert-warning"><strong>Notes:</strong> ${certificate.admin_notes}</div>` : ''}
                                </div>

                                <div class="detail-section">
                                    <h3><i class="fas fa-star"></i> Performance Information</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item">
                                            <label>Overall Performance:</label>
                                            <span class="performance-badge ${performanceClass}">${performanceValue}</span>
                                        </div>
                                        ${feedback.comments ? `<div class="detail-item"><label>Supervisor Comments:</label><span>${feedback.comments}</span></div>` : ''}
                                    </div>
                                </div>

                                <div class="detail-section completion-summary">
                                    <h3><i class="fas fa-check-circle"></i> Completion Summary</h3>
                                    <div class="completion-checklist">
                                        <div class="completion-item completed"><i class="fas fa-check-circle"></i><span>Internship Registration Approved</span></div>
                                        <div class="completion-item ${certificateStatus === 'approved' ? 'completed' : ''}">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Certificate Uploaded & Approved</span>
                                        </div>
                                        <div class="completion-item ${feedbackStatus === 'completed' ? 'completed' : ''}">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Supervisor Feedback Received</span>
                                        </div>
                                        <div class="completion-item completed"><i class="fas fa-check-circle"></i><span>Internship Marked as Complete</span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-secondary" onclick="closeModal('completedCorporateInternshipModal')">Close</button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
        }

        // Completed Social Internships Functions
        async function loadCompletedInternships() {
            try {
                await loadCompletedInternshipsData();
                await loadCompletedInternshipsStatistics();
                await loadPerformanceChart();
            } catch (error) {
                console.error('Error loading completed internships:', error);
                showError('Error loading completed internships: ' + error.message);
            }
        }

        async function loadCompletedInternshipsData() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch(`backend/completed_internships.php?action=list&token=${encodeURIComponent(token)}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'X-Auth-Token': token
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    allCompletedInternships = result.data.completed_internships || [];
                    // Apply search filter if there's a search term
                    const searchInput = document.getElementById('completedInternshipSearch');
                    if (searchInput && searchInput.value && searchInput.value.trim()) {
                        const searchTerm = searchInput.value.trim().toLowerCase();
                        const filtered = allCompletedInternships.filter(internship => {
                            const name = (internship.student_name || '').toLowerCase();
                            const cms = (internship.cms_id || '').toLowerCase();
                            return name.includes(searchTerm) || cms.includes(searchTerm);
                        });
                        renderCompletedInternshipsTable(filtered);
                    } else {
                        renderCompletedInternshipsTable(allCompletedInternships);
                    }
                } else {
                    throw new Error(result.message || 'Failed to load completed internships');
                }
            } catch (error) {
                console.error('Error loading completed internships data:', error);
                throw error;
            }
        }

        async function loadCompletedInternshipsStatistics() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch('backend/completed_internships.php?action=statistics', {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    const stats = result.data.statistics;
                    
                    // Update UI
                    document.getElementById('totalCompletedInternships').textContent = stats.total_completed || 0;
                    document.getElementById('completedThisMonth').textContent = stats.completed_this_month || 0;
                    document.getElementById('completedThisYear').textContent = stats.completed_this_year || 0;
                    document.getElementById('outstandingPerformance').textContent = stats.performance_distribution?.Outstanding || 0;
                }
            } catch (error) {
                console.error('Error loading completed internships statistics:', error);
            }
        }
        function renderCompletedInternshipsTable(completedInternships) {
            const tbody = document.getElementById('completedInternshipsTableBody');
            
            if (!tbody) {
                console.error('Completed internships table body not found');
                return;
            }
            
            if (!completedInternships || completedInternships.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="9" class="no-data">
                            <div class="no-data-content">
                                <i class="fas fa-graduation-cap"></i>
                                <p>No completed internships found</p>
                                <small>Internships are marked as completed when both certificate is approved and supervisor feedback is received.</small>
                            </div>
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = completedInternships.map(internship => {
                const startDate = new Date(internship.start_date).toLocaleDateString();
                const endDate = new Date(internship.end_date).toLocaleDateString();
                const completionDate = new Date(internship.completion_date).toLocaleDateString();
                const duration = calculateDuration(internship.start_date, internship.end_date);
                
                const performanceClass = getPerformanceClass(internship.feedback.overall_performance);
                
                return `
                    <tr>
                        <td>
                            <div class="student-info">
                                <div class="student-name">${internship.student_name}</div>
                                <div class="student-email">${internship.student_email}</div>
                            </div>
                        </td>
                        <td>${internship.cms_id}</td>
                        <td>
                            <div class="company-info">
                                <div class="company-name">${internship.company_name}</div>
                                <div class="supervisor-name">${internship.supervisor_name}</div>
                            </div>
                        </td>
                        <td>${internship.number_of_internship || 'N/A'}</td>
                        <td>
                            <span class="program-badge">${internship.program}</span>
                        </td>
                        <td>
                            <div class="duration-info">
                                <div class="duration-text">${duration}</div>
                                <div class="date-range">${startDate} - ${endDate}</div>
                            </div>
                        </td>
                        <td>
                            <div class="certificate-info">
                                <span class="status-badge status-approved">
                                    <i class="fas fa-check-circle"></i>
                                    Approved
                                </span>
                                <div class="certificate-details">
                                    <small>${internship.certificate.type}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="performance-badge ${performanceClass}">
                                ${internship.feedback.overall_performance}
                            </span>
                        </td>
                        <td>
                            <div class="completion-info">
                                <div class="completion-date">${completionDate}</div>
                                <div class="completion-details">
                                    <small>Certificate & Feedback</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-sm btn-info" onclick="viewCompletedInternship(${internship.registration_id})" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }
        async function loadPerformanceChart() {
            try {
                const token = localStorage.getItem('token');
                const response = await fetch('backend/completed_internships.php?action=statistics', {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    const performanceData = result.data.statistics.performance_distribution || {};
                    
                    // Destroy existing chart
                    if (window.performanceChart) {
                        window.performanceChart.destroy();
                    }
                    
                    const ctx = document.getElementById('performanceChart');
                    if (ctx) {
                        window.performanceChart = new Chart(ctx, {
                            type: 'doughnut',
                            data: {
                                labels: Object.keys(performanceData),
                                datasets: [{
                                    data: Object.values(performanceData),
                                    backgroundColor: [
                                        '#28a745', // Outstanding
                                        '#17a2b8', // Above Average
                                        '#ffc107', // Satisfactory
                                        '#fd7e14', // Below Average
                                        '#dc3545'  // Unsatisfactory
                                    ],
                                    borderWidth: 2,
                                    borderColor: '#fff'
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: {
                                            padding: 20,
                                            usePointStyle: true
                                        }
                                    }
                                }
                            }
                        });
                    }
                }
            } catch (error) {
                console.error('Error loading performance chart:', error);
            }
        }
        function calculateDuration(startDate, endDate) {
            const start = new Date(startDate);
            const end = new Date(endDate);
            const diffTime = Math.abs(end - start);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            if (diffDays < 30) {
                return `${diffDays} days`;
            } else if (diffDays < 365) {
                const months = Math.floor(diffDays / 30);
                return `${months} month${months > 1 ? 's' : ''}`;
            } else {
                const years = Math.floor(diffDays / 365);
                return `${years} year${years > 1 ? 's' : ''}`;
            }
        }

        function getPerformanceClass(performance) {
            switch (performance) {
                case 'Outstanding': return 'performance-outstanding';
                case 'Above Average': return 'performance-above-average';
                case 'Satisfactory': return 'performance-satisfactory';
                case 'Below Average': return 'performance-below-average';
                case 'Unsatisfactory': return 'performance-unsatisfactory';
                default: return 'performance-unknown';
            }
        }

        function viewCompletedInternship(registrationId) {
            // Find the internship data from the current table
            const table = document.getElementById('completedInternshipsTable');
            const rows = table.querySelectorAll('tbody tr');
            let internshipData = null;
            
            // Find the row with matching registration ID
            rows.forEach(row => {
                const viewButton = row.querySelector('button[onclick*="viewCompletedInternship"]');
                if (viewButton && viewButton.getAttribute('onclick').includes(registrationId)) {
                    // Extract data from the row
                    const cells = row.querySelectorAll('td');
                    if (cells.length >= 9) {
                        internshipData = {
                            registrationId: registrationId,
                            studentName: cells[0].querySelector('.student-name')?.textContent || '',
                            studentEmail: cells[0].querySelector('.student-email')?.textContent || '',
                            cmsId: cells[1].textContent || '',
                            companyName: cells[2].querySelector('.company-name')?.textContent || '',
                            supervisorName: cells[2].querySelector('.supervisor-name')?.textContent || '',
                            program: cells[3].querySelector('.program-badge')?.textContent || '',
                            duration: cells[4].querySelector('.duration-text')?.textContent || '',
                            dateRange: cells[4].querySelector('.date-range')?.textContent || '',
                            certificateType: cells[5].querySelector('.certificate-details small')?.textContent || '',
                            performance: cells[6].querySelector('.performance-badge')?.textContent || '',
                            completionDate: cells[7].querySelector('.completion-date')?.textContent || ''
                        };
                    }
                }
            });
            
            if (!internshipData) {
                showNotification('Internship data not found', 'error', 3000);
                return;
            }
            
            // Create and show modal
            showCompletedInternshipModal(internshipData);
        }

        function showCompletedInternshipModal(internshipData) {
            // Remove existing modal if any
            const existingModal = document.getElementById('completedInternshipModal');
            if (existingModal) {
                existingModal.remove();
            }
            
            const modalHtml = `
                <div id="completedInternshipModal" class="modal-overlay" onclick="closeModal('completedInternshipModal')">
                    <div class="modal-content large-modal" onclick="event.stopPropagation()">
                        <div class="modal-header">
                            <h2>Completed Internship Details</h2>
                            <button class="modal-close" onclick="closeModal('completedInternshipModal')">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="internship-details-grid">
                                <!-- Student Information -->
                                <div class="detail-section">
                                    <h3><i class="fas fa-user-graduate"></i> Student Information</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item">
                                            <label>Student Name:</label>
                                            <span>${internshipData.studentName}</span>
                                        </div>
                                        <div class="detail-item">
                                            <label>CMS ID:</label>
                                            <span>${internshipData.cmsId}</span>
                                        </div>
                                        <div class="detail-item">
                                            <label>Email:</label>
                                            <span>${internshipData.studentEmail}</span>
                                        </div>
                                        <div class="detail-item">
                                            <label>Program:</label>
                                            <span class="program-badge">${internshipData.program}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Company Information -->
                                <div class="detail-section">
                                    <h3><i class="fas fa-building"></i> Company Information</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item">
                                            <label>Company Name:</label>
                                            <span>${internshipData.companyName}</span>
                                        </div>
                                        <div class="detail-item">
                                            <label>Supervisor Name:</label>
                                            <span>${internshipData.supervisorName}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Internship Details -->
                                <div class="detail-section">
                                    <h3><i class="fas fa-calendar-alt"></i> Internship Details</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item">
                                            <label>Duration:</label>
                                            <span>${internshipData.duration}</span>
                                        </div>
                                        <div class="detail-item">
                                            <label>Date Range:</label>
                                            <span>${internshipData.dateRange}</span>
                                        </div>
                                        <div class="detail-item">
                                            <label>Completion Date:</label>
                                            <span>${internshipData.completionDate}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Certificate Information -->
                                <div class="detail-section">
                                    <h3><i class="fas fa-certificate"></i> Certificate Information</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item">
                                            <label>Certificate Type:</label>
                                            <span>${internshipData.certificateType}</span>
                                        </div>
                                        <div class="detail-item">
                                            <label>Status:</label>
                                            <span class="status-badge status-approved">
                                                <i class="fas fa-check-circle"></i>
                                                Approved
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Performance Information -->
                                <div class="detail-section">
                                    <h3><i class="fas fa-star"></i> Performance Information</h3>
                                    <div class="detail-grid">
                                        <div class="detail-item">
                                            <label>Overall Performance:</label>
                                            <span class="performance-badge ${getPerformanceClass(internshipData.performance)}">
                                                ${internshipData.performance}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Completion Summary -->
                                <div class="detail-section completion-summary">
                                    <h3><i class="fas fa-check-circle"></i> Completion Summary</h3>
                                    <div class="completion-checklist">
                                        <div class="completion-item completed">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Internship Registration Approved</span>
                                        </div>
                                        <div class="completion-item completed">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Certificate Uploaded & Approved</span>
                                        </div>
                                        <div class="completion-item completed">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Supervisor Feedback Received</span>
                                        </div>
                                        <div class="completion-item completed">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Internship Marked as Complete</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            
                            <button type="button" class="btn btn-secondary" onclick="closeModal('completedInternshipModal')">
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
        }

        function downloadCertificate(certificateId) {
            showNotification('Download certificate functionality will be implemented', 'info', 3000);
        }

        function openDownload(action, extraParams = {}) {
                const token = localStorage.getItem('token');
            if (!token) {
                alert('Unable to download data: missing admin session token. Please log in again.');
                return;
            }

            const params = new URLSearchParams({ action, token });
            Object.entries(extraParams).forEach(([key, value]) => {
                if (value !== undefined && value !== null && value !== '') {
                    params.append(key, value);
                }
            });

            // Create a temporary link element to trigger download
            const link = document.createElement('a');
            link.href = `backend/download_service.php?${params.toString()}`;
            link.target = '_blank';
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Also try window.open as fallback
            setTimeout(() => {
            window.open(`backend/download_service.php?${params.toString()}`, '_blank');
            }, 100);
        }

        function downloadFeedbackResponses() {
            const majorValue = document.getElementById('feedbackMajorFilter')?.value || '';
            const internshipNumberValue = document.getElementById('feedbackInternshipNumberFilter')?.value || '';
            const dateFrom = document.getElementById('feedbackDateFrom')?.value || '';
            const dateTo = document.getElementById('feedbackDateTo')?.value || '';
            const searchTerm = document.getElementById('feedbackSearch')?.value || '';
            
            const params = {
                date_field: 'submitted_at'
            };
            
            if (majorValue) {
                params.major = majorValue;
            }
            if (internshipNumberValue) {
                params.number_of_internship = internshipNumberValue;
            }
            if (searchTerm && searchTerm.trim()) {
                params.search = searchTerm.trim();
            }
            if (dateFrom) {
                params.date_from = dateFrom;
                params.start_date_from = dateFrom; // Also support this parameter name
            }
            if (dateTo) {
                params.date_to = dateTo;
                params.start_date_to = dateTo; // Also support this parameter name
            }
            
            openDownload('download_feedback', params);
        }

        function downloadAllFeedbackResponses() {
            openDownload('download_feedback');
        }

        async function downloadIndividualFeedback(responseId, requestId, registrationId, cmsId) {
            console.log('=== DOWNLOAD INDIVIDUAL FEEDBACK DEBUG ===');
            console.log('Initial parameters:', { 
                responseId: responseId, 
                requestId: requestId, 
                registrationId: registrationId, 
                cmsId: cmsId,
                responseIdType: typeof responseId,
                requestIdType: typeof requestId
            });
            
            // Try to parse responseId first
            let finalResponseId = null;
            let shouldUseRequestId = false;
            
            if (responseId && responseId !== '' && responseId !== 'null' && responseId !== 'undefined' && responseId !== '0') {
                const parsed = parseInt(responseId, 10);
                if (Number.isFinite(parsed) && parsed > 0) {
                    finalResponseId = parsed;
                    console.log('✓ Using provided response ID:', finalResponseId);
                } else {
                    console.log('✗ Response ID is not a valid number:', responseId);
                    shouldUseRequestId = true;
                }
            } else {
                console.log('✗ Response ID is empty, invalid, or 0:', responseId);
                shouldUseRequestId = true;
            }
            
            // If responseId is 0 or missing, try ONE quick check to see if we can get a valid response_id
            // But don't waste time - if it's 0, immediately use request_id
            if (shouldUseRequestId && requestId && requestId !== '' && requestId !== 'null' && requestId !== 'undefined') {
            const parsedRequestId = parseInt(requestId, 10);
                if (Number.isFinite(parsedRequestId) && parsedRequestId > 0) {
                    console.log('→ Quick check: Attempting to resolve response ID from request ID:', parsedRequestId);
                    finalResponseId = await resolveFeedbackResponseIdFromRequest(parsedRequestId);
                    if (finalResponseId && finalResponseId > 0) {
                        console.log('✓ Resolved response ID from request ID:', finalResponseId);
                        shouldUseRequestId = false; // We got a valid response_id
                    } else {
                        console.log('✗ Response ID is 0 or missing - will use request_id directly');
                        shouldUseRequestId = true; // Confirmed we need to use request_id
                    }
                }
            }
            
            // If we still don't have a valid response_id, use request_id immediately
            if (shouldUseRequestId || !finalResponseId) {
                const parsedRequestId = parseInt(requestId, 10);
                if (Number.isFinite(parsedRequestId) && parsedRequestId > 0) {
                    console.log('=== USING REQUEST_ID FOR DOWNLOAD ===');
                    console.log('  Request ID:', parsedRequestId);
                    console.log('  Reason: response_id is 0 or missing');
                    try {
                        const downloadParams = {
                            individual: 'true',
                            request_id: parsedRequestId
                        };
                        
                        console.log('  Download params:', downloadParams);
                        openDownload('download_feedback', downloadParams);
                        showNotification('Download started using request ID. If the download doesn\'t start, check your browser settings.', 'info', 3000);
                        return; // Exit immediately - don't continue
                    } catch (error) {
                        console.error('  ✗ Error downloading with request_id:', error);
                        showNotification('Failed to download: ' + error.message, 'error', 5000);
                return;
            }
                } else {
                    console.error('=== DOWNLOAD FAILED ===');
                    console.error('Request ID is also invalid:', requestId);
                    showNotification('This feedback response is not available for download. Both Response ID and Request ID are missing.', 'error', 5000);
                    return;
                }
            }
            
            // Decision point: Use response_id if we have it, otherwise use request_id
            if (finalResponseId) {
                // We have a valid response_id - use it
                try {
                    console.log('=== DOWNLOAD SUCCESS (using response_id) ===');
                    console.log('Final response ID:', finalResponseId);
                    const downloadParams = {
                    individual: 'true',
                    response_id: finalResponseId
                    };
                    
                    console.log('  Download params:', downloadParams);
                    openDownload('download_feedback', downloadParams);
                showNotification('Download started. If the download doesn\'t start, check your browser settings.', 'info', 3000);
                    return;
            } catch (error) {
                    console.error('Error downloading with response_id:', error);
                showNotification('Failed to download feedback: ' + error.message, 'error', 5000);
                    return;
                }
            } else if (requestId && requestId !== '' && requestId !== 'null' && requestId !== 'undefined') {
                // We don't have response_id, but we have request_id - use it directly
                const parsedRequestId = parseInt(requestId, 10);
                if (Number.isFinite(parsedRequestId) && parsedRequestId > 0) {
                    console.log('=== DOWNLOAD SUCCESS (using request_id) ===');
                    console.log('⚠ Using request_id for download since response_id is not available');
                    console.log('  Request ID:', parsedRequestId);
                    try {
                        const downloadParams = {
                            individual: 'true',
                            request_id: parsedRequestId
                        };
                        
                        console.log('  Download params:', downloadParams);
                        openDownload('download_feedback', downloadParams);
                        showNotification('Download started using request ID. If the download doesn\'t start, check your browser settings.', 'info', 3000);
                        return;
                    } catch (error) {
                        console.error('  ✗ Error downloading with request_id:', error);
                        showNotification('Failed to download: ' + error.message, 'error', 5000);
                        return;
                    }
                }
            }
            
            // If we get here, all attempts failed
            console.error('=== DOWNLOAD FAILED ===');
            console.error('All attempts failed. Final state:', { 
                responseId, 
                requestId, 
                registrationId, 
                cmsId, 
                finalResponseId,
                allRespondedFeedbackLength: allRespondedFeedback ? allRespondedFeedback.length : 0
            });
            showNotification('This feedback response is not available for download. Response ID and Request ID are both missing. Check console for details.', 'error', 5000);
        }
        
        async function resolveFeedbackResponseIdFromRequest(requestId) {
            try {
                const token = localStorage.getItem('token');
                if (!token) {
                    console.error('  ✗ No token available for resolving response ID');
                    return null;
                }
                
                console.log('  → Querying backend for request_id:', requestId);
                // Query backend to get response_id from request_id
                const response = await fetch(`backend/feedback_service.php?action=view_response&id=${requestId}&token=${encodeURIComponent(token)}`, {
                    headers: { 'Authorization': `Bearer ${token}`, 'X-Auth-Token': token }
                });
                
                if (!response.ok) {
                    console.error('  ✗ Failed to fetch feedback response:', response.status);
                    const errorText = await response.text();
                    console.error('  Error response:', errorText);
                    return null;
                }
                
                const result = await response.json();
                console.log('  → Backend response:', result);
                
                if (result.success && result.data) {
                    const data = result.data;
                    console.log('  → Response data keys:', Object.keys(data));
                    // The response should have an id field from supervisor_feedback_responses
                    // Since we're selecting sfrr.*, the id field from supervisor_feedback_responses 
                    // might be overwritten by sfr.id, so we need to check response_id alias
                    const possibleId = data.response_id || data.id;
                    console.log('  → Possible response IDs:', { response_id: data.response_id, id: data.id, possibleId });
                    
                    const parsed = parseInt(possibleId, 10);
                    if (Number.isFinite(parsed) && parsed > 0) {
                        console.log('  ✓ Resolved response ID from backend:', parsed);
                        return parsed;
                    } else {
                        console.error('  ✗ Response ID is not a valid number:', possibleId);
                    }
                } else {
                    console.error('  ✗ Backend response was not successful:', result);
                }
                
                console.warn('  ✗ Could not resolve response ID from request ID:', requestId);
                return null;
            } catch (error) {
                console.error('  ✗ Exception while resolving feedback response ID from request:', error);
            }
            return null;
        }
        
        async function findResponseIdByStudentInfo(registrationId, cmsId) {
            try {
                const token = localStorage.getItem('token');
                if (!token) {
                    return null;
                }
                
                // Search in allRespondedFeedback first
                if (allRespondedFeedback && allRespondedFeedback.length > 0) {
                    let found = null;
                    if (registrationId) {
                        found = allRespondedFeedback.find(req => 
                            req.registration_id && parseInt(req.registration_id) === parseInt(registrationId)
                        );
                    }
                    if (!found && cmsId) {
                        found = allRespondedFeedback.find(req => 
                            req.cms_id && req.cms_id === cmsId
                        );
                    }
                    if (found) {
                        const possibleId = found.response_id || found.responseId || found.id;
                        const parsed = parseInt(possibleId, 10);
                        if (Number.isFinite(parsed) && parsed > 0) {
                            console.log('Found response ID from allRespondedFeedback:', parsed);
                            return parsed;
                        }
                    }
                }
                
                // If not found in local data, query backend
                const params = new URLSearchParams();
                if (registrationId) params.append('registration_id', registrationId);
                if (cmsId) params.append('cms_id', cmsId);
                
                const response = await fetch(`backend/feedback_service.php?action=responded&${params.toString()}`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                if (response.ok) {
                    const result = await response.json();
                    if (result.success && result.data && result.data.requests) {
                        const matching = result.data.requests.find(req => {
                            if (registrationId && req.registration_id && parseInt(req.registration_id) === parseInt(registrationId)) {
                                return true;
                            }
                            if (cmsId && req.cms_id && req.cms_id === cmsId) {
                                return true;
                            }
                            return false;
                        });
                        
                        if (matching) {
                            const possibleId = matching.response_id || matching.responseId || matching.id;
                            const parsed = parseInt(possibleId, 10);
                            if (Number.isFinite(parsed) && parsed > 0) {
                                console.log('Found response ID from backend:', parsed);
                                return parsed;
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Error finding response ID by student info:', error);
            }
            return null;
        }

        async function resolveFeedbackResponseId(requestId) {
            try {
                const token = localStorage.getItem('token');
                if (!token) {
                    console.error('No token available for resolving response ID');
                    return null;
                }
                
                // Try to get response ID from the responded feedback list
                const response = await fetch(`backend/feedback_service.php?action=responded`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                
                if (!response.ok) {
                    console.error('Failed to fetch responded feedback:', response.status);
                    return null;
                }
                
                const result = await response.json();
                if (result.success && result.data && result.data.requests) {
                    // Find the request with matching requestId
                    const matchingRequest = result.data.requests.find(req => 
                        (req.id && parseInt(req.id) === parseInt(requestId)) ||
                        (req.request_id && parseInt(req.request_id) === parseInt(requestId))
                    );
                    
                    if (matchingRequest) {
                        const possibleId = matchingRequest.response_id || matchingRequest.responseId || matchingRequest.id;
                        const parsed = parseInt(possibleId, 10);
                        if (Number.isFinite(parsed) && parsed > 0) {
                            console.log('Resolved response ID:', parsed, 'from request ID:', requestId);
                            return parsed;
                        }
                    }
                }
                
                console.warn('Could not resolve response ID from request ID:', requestId);
                return null;
            } catch (error) {
                console.error('Failed to resolve feedback response ID:', error);
            }
            return null;
        }

        function downloadCorporateFeedbackResponses() {
            const majorValue = document.getElementById('corporateFeedbackMajorFilter')?.value || '';
            const dateFrom = document.getElementById('corporateFeedbackDateFrom')?.value || '';
            const dateTo = document.getElementById('corporateFeedbackDateTo')?.value || '';
            const internshipNumber = (document.getElementById('corporateFeedbackInternshipNumberFilter')?.value || '').trim();
            
            const params = {
                date_field: 'submitted_at'
            };
            
            if (majorValue) {
                params.major = majorValue;
            }
            if (dateFrom) {
                params.date_from = dateFrom;
                params.start_date_from = dateFrom; // Also support this parameter name
            }
            if (dateTo) {
                params.date_to = dateTo;
                params.start_date_to = dateTo; // Also support this parameter name
            }
            if (internshipNumber) {
                params.number_of_internship = internshipNumber;
            }
            
            openDownload('download_feedback_corporate', params);
        }

        function downloadAllCorporateFeedbackResponses() {
            openDownload('download_feedback_corporate');
        }

        function downloadCorporateIndividualFeedback(responseId) {
            if (!responseId) {
                alert('This corporate feedback response is not available for download.');
                return;
            }
            openDownload('download_feedback_corporate', {
                individual: 'true',
                response_id: responseId
            });
        }

        function viewFeedbackDetails(feedbackId) {
            showNotification('View feedback details functionality will be implemented', 'info', 3000);
        }

        function downloadCertificates() {
            // Use the same filter IDs as the on-screen filters for social certificates
            const major = document.getElementById('certificateMajorFilter')?.value || '';
            const internshipNumber = document.getElementById('certificateInternshipNumberFilter')?.value || '';
            const dateFrom = document.getElementById('certificateDateFrom')?.value || '';
            const dateTo = document.getElementById('certificateDateTo')?.value || '';
            const searchTerm = document.getElementById('certificateSearch')?.value || '';

            const params = {
                major,
                date_from: dateFrom,
                date_to: dateTo,
                // Backend supports both 'upload_date' and 'uploaded_at'
                date_field: 'upload_date'
            };
            
            if (internshipNumber && internshipNumber.trim()) {
                params.number_of_internship = internshipNumber.trim();
            }
            
            if (searchTerm && searchTerm.trim()) {
                params.search = searchTerm.trim();
            }

            openDownload('download_certificates', params);
        }

        function downloadAllCertificates() {
            openDownload('download_certificates');
        }

        function downloadIndividualCertificate(certificateId) {
            if (!certificateId) {
                alert('This certificate is not available for download.');
                return;
            }
            openDownload('download_certificates', {
                individual: 'true',
                certificate_id: certificateId
            });
        }

        function downloadCorporateCertificates() {
            const major = document.getElementById('certificateCorporateMajorFilter')?.value || '';
            const dateFrom = document.getElementById('certificateCorporateDateFrom')?.value || '';
            const dateTo = document.getElementById('certificateCorporateDateTo')?.value || '';
            const internshipNumber = (document.getElementById('certificateCorporateInternshipNumberFilter')?.value || '').trim();
            const searchTerm = (document.getElementById('certificateCorporateSearch')?.value || '').trim();

            const params = {
                major,
                date_from: dateFrom,
                date_to: dateTo,
                date_field: 'upload_date'
            };

            if (internshipNumber) {
                params.number_of_internship = internshipNumber;
            }

            if (searchTerm) {
                params.search = searchTerm;
            }

            openDownload('download_certificates_corporate', params);
        }

        function downloadAllCorporateCertificates() {
            openDownload('download_certificates_corporate');
        }

        function loadFilterOptions() {
            const majorFilter = document.getElementById('majorFilter');
            const programFilter = document.getElementById('programFilter');
            const feedbackMajorFilter = document.getElementById('feedbackMajorFilter');
            const corporateFeedbackMajorFilter = document.getElementById('corporateFeedbackMajorFilter');
            // For social certificates, the select ID is 'certificateMajorFilter'
            const certificatesMajorFilter = document.getElementById('certificateMajorFilter');
            const certificatesCorporateMajorFilter = document.getElementById('certificateCorporateMajorFilter');
            
            // Fetch majors
            const token = localStorage.getItem('token');
            fetch(`backend/filter_options.php?type=majors&token=${encodeURIComponent(token)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const majors = data.data.majors;
                        majors.forEach(major => {
                            const option = document.createElement('option');
                            option.value = major;
                            option.textContent = major;
                            majorFilter.appendChild(option.cloneNode(true));
                            feedbackMajorFilter.appendChild(option.cloneNode(true));
                            corporateFeedbackMajorFilter.appendChild(option.cloneNode(true));
                            certificatesMajorFilter.appendChild(option.cloneNode(true));
                            if (certificatesCorporateMajorFilter) {
                                certificatesCorporateMajorFilter.appendChild(option.cloneNode(true));
                            }
                        });
                    }
                })
                .catch(error => console.error('Error fetching majors:', error));
            
            // Fetch programs
            fetch(`backend/filter_options.php?type=programs&token=${encodeURIComponent(token)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const programs = data.data.programs;
                        programs.forEach(program => {
                            const option = document.createElement('option');
                            option.value = program;
                            option.textContent = program;
                            programFilter.appendChild(option);
                        });
                    }
                })
                .catch(error => console.error('Error fetching programs:', error));
        }

        function loadRespondedFeedback() {
            const feedbackTypeEl = document.getElementById('feedbackType');
            const feedbackStatusEl = document.getElementById('feedbackStatus');
            const feedbackMajorEl = document.getElementById('feedbackMajorFilter');
            const feedbackDateFromEl = document.getElementById('feedbackDateFrom');
            const feedbackDateToEl = document.getElementById('feedbackDateTo');
            
            if (!feedbackTypeEl || !feedbackStatusEl || !feedbackMajorEl || !feedbackDateFromEl || !feedbackDateToEl) {
                console.error('Feedback filter elements not found');
                return;
            }
            
            const feedbackType = feedbackTypeEl.value;
            const feedbackStatus = feedbackStatusEl.value;
            const feedbackMajor = feedbackMajorEl.value;
            const feedbackDateFrom = feedbackDateFromEl.value;
            const feedbackDateTo = feedbackDateToEl.value;
            
            const params = new URLSearchParams({
                feedback_type: feedbackType,
                feedback_status: feedbackStatus,
                major: feedbackMajor,
                date_from: feedbackDateFrom,
                date_to: feedbackDateTo,
                date_field: 'submitted_at'
            });
            
            fetch(`backend/feedback_admin.php?action=list&${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderFeedbackTable(data.data.feedback_responses);
                    } else {
                        showError('Failed to load feedback responses: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error loading feedback responses:', error);
                    showError('Error loading feedback responses: ' + error.message);
                });
        }

        function renderFeedbackTable(feedbackResponses) {
            const tbody = document.getElementById('feedbackTableBody');
            
            if (!tbody) {
                console.error('Feedback table body not found');
                return;
            }
            
            if (!feedbackResponses || feedbackResponses.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="no-data">
                            <div class="no-data-content">
                                <i class="fas fa-file-alt"></i>
                                <p>No feedback responses found</p>
                                <small>Use the filters above to view specific feedback responses.</small>
                            </div>
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = feedbackResponses.map(response => {
                const submittedAt = new Date(response.submitted_at).toLocaleString();
                const feedbackType = response.feedback_type === 'social' ? 'Social Internship' : 'Corporate Internship';
                
                return `
                    <tr>
                        <td>${response.response_id}</td>
                        <td>${response.student_name}</td>
                        <td>${response.cms_id}</td>
                        <td>${response.company_name}</td>
                        <td>${feedbackType}</td>
                        <td>${submittedAt}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-sm btn-info" onclick="viewFeedbackDetails(${response.response_id})" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-download" onclick="downloadIndividualFeedback(${response.response_id})" title="Download">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Make functions global
        window.approveStudent = approveStudent;
        window.rejectStudent = rejectStudent;
        window.approveInternship = approveInternship;
        window.rejectInternship = rejectInternship;
        window.viewProblemReport = viewProblemReport;
        window.loadCertificates = loadCertificates;
        window.viewCertificate = viewCertificate;
        window.approveCertificate = approveCertificate;
        window.rejectCertificate = rejectCertificate;
        window.loadCompletedInternships = loadCompletedInternships;
        window.viewCompletedInternship = viewCompletedInternship;
        window.downloadCertificate = downloadCertificate;
        window.approveProblemReport = approveProblemReport;
        window.rejectProblemReport = rejectProblemReport;
        window.replyToQuery = replyToQuery;
        window.submitReply = submitReply;
        window.loadProblemReports = loadProblemReports;
        window.loadProblemReportsWithFilter = loadProblemReportsWithFilter;
        window.filterProblemReportsByStatus = filterProblemReportsByStatus;
        // markNotificationRead and markAllNotificationsRead already assigned above
        window.sendFeedbackRequest = sendFeedbackRequest;
        window.resendFeedbackRequest = resendFeedbackRequest;
        window.sendCorporateFeedbackRequest = sendCorporateFeedbackRequest;
        window.resendCorporateFeedbackRequest = resendCorporateFeedbackRequest;
        window.viewCorporateFeedbackForm = viewCorporateFeedbackForm;
        window.viewCorporateFeedbackResponse = viewCorporateFeedbackResponse;
        window.viewCorporateRegistrationForm = viewCorporateRegistrationForm;
        window.approveCorporateRegistration = approveCorporateRegistration;
        window.rejectCorporateRegistration = rejectCorporateRegistration;
        window.viewFeedbackForm = viewFeedbackForm;
        window.viewFeedbackResponse = viewFeedbackResponse;
        window.testEmailSystem = testEmailSystem;
        window.downloadFeedbackResponses = downloadFeedbackResponses;
        window.downloadAllFeedbackResponses = downloadAllFeedbackResponses;
        window.downloadIndividualFeedback = downloadIndividualFeedback;
        
        // Comprehensive debug command for social internship downloads
        window.debugSocialDownload = async function(studentCmsId = null) {
            console.log('=== DEBUG SOCIAL INTERNSHIP DOWNLOAD ===');
            console.log('Time:', new Date().toISOString());
            
            // Step 1: Check if data is loaded
            console.log('\n1. Checking data loading...');
            if (!allRespondedFeedback || allRespondedFeedback.length === 0) {
                console.log('  → Loading responded feedback data...');
                await loadRespondedFeedback();
            }
            console.log(`  ✓ Total responses loaded: ${allRespondedFeedback.length}`);
            
            // Step 2: Filter social form types
            console.log('\n2. Filtering social form types...');
            const socialResponses = allRespondedFeedback.filter(r => 
                r.form_type === 'social' || r.form_type === 'Social'
            );
            console.log(`  ✓ Found ${socialResponses.length} social internship responses`);
            
            if (socialResponses.length === 0) {
                console.error('  ✗ No social internship responses found!');
                console.log('  Available form types:', [...new Set(allRespondedFeedback.map(r => r.form_type))]);
                return;
            }
            
            // Step 3: Find specific student or use first one
            let targetResponse = null;
            if (studentCmsId) {
                targetResponse = socialResponses.find(r => r.cms_id === studentCmsId);
                if (!targetResponse) {
                    console.error(`  ✗ Student with CMS ID ${studentCmsId} not found in social responses`);
                    console.log('  Available CMS IDs:', socialResponses.map(r => r.cms_id));
                    return;
                }
            } else {
                targetResponse = socialResponses[0];
                console.log('  → Using first social response for testing');
            }
            
            console.log('\n3. Target response data:');
            console.log('  Student:', targetResponse.student_name);
            console.log('  CMS ID:', targetResponse.cms_id);
            console.log('  Request ID:', targetResponse.id || targetResponse.request_id);
            console.log('  Response ID:', targetResponse.response_id || targetResponse.responseId);
            console.log('  Registration ID:', targetResponse.registration_id);
            console.log('  Form Type:', targetResponse.form_type);
            console.log('  Full data:', targetResponse);
            
            // Step 4: Test download
            console.log('\n4. Testing download function...');
            try {
                await downloadIndividualFeedback(
                    targetResponse.response_id || targetResponse.responseId || '',
                    targetResponse.id || targetResponse.request_id || '',
                    targetResponse.registration_id || '',
                    targetResponse.cms_id || ''
                );
            } catch (error) {
                console.error('  ✗ Download failed with error:', error);
                console.error('  Error stack:', error.stack);
            }
            
            // Step 5: Test backend query directly
            console.log('\n5. Testing backend query directly...');
            const requestId = targetResponse.id || targetResponse.request_id;
            if (requestId) {
                try {
                    const token = localStorage.getItem('token');
                    const response = await fetch(`backend/feedback_service.php?action=view_response&id=${requestId}`, {
                        headers: { 'Authorization': `Bearer ${token}` }
                    });
                    if (response.ok) {
                        const result = await response.json();
                        console.log('  ✓ Backend query successful');
                        console.log('  Response data keys:', Object.keys(result.data || {}));
                        console.log('  Response ID in data:', result.data?.response_id || result.data?.id);
                        console.log('  Form type:', result.data?.form_type);
                    } else {
                        const errorText = await response.text();
                        console.error('  ✗ Backend query failed:', response.status);
                        console.error('  Error:', errorText);
                    }
                } catch (error) {
                    console.error('  ✗ Backend query error:', error);
                }
            }
            
            // Step 6: Test download service directly
            console.log('\n6. Testing download service directly...');
            const responseId = targetResponse.response_id || targetResponse.responseId;
            const testRequestId = targetResponse.id || targetResponse.request_id;
            
            if (responseId && responseId !== '0') {
                console.log(`  → Testing with response_id: ${responseId}`);
                const testUrl = `backend/download_service.php?action=download_feedback&individual=true&response_id=${responseId}&token=${localStorage.getItem('token')}`;
                console.log('  Test URL:', testUrl);
                console.log('  → Open this URL in a new tab to test download');
            } else if (testRequestId) {
                console.log(`  → Testing with request_id: ${testRequestId}`);
                const testUrl = `backend/download_service.php?action=download_feedback&individual=true&request_id=${testRequestId}&token=${localStorage.getItem('token')}`;
                console.log('  Test URL:', testUrl);
                console.log('  → Open this URL in a new tab to test download');
            } else {
                console.error('  ✗ No valid ID found for testing');
            }
            
            console.log('\n=== DEBUG COMPLETE ===');
            return {
                targetResponse,
                socialResponses,
                totalResponses: allRespondedFeedback.length
            };
        };
        
        // Test function specifically for FAIX (023-33-0004)
        window.testFAIXDownload = async function() {
            console.log('=== TESTING DOWNLOAD FOR FAIX (023-33-0004) ===');
            
            // Find FAIX in allRespondedFeedback
            if (!allRespondedFeedback || allRespondedFeedback.length === 0) {
                console.error('✗ allRespondedFeedback is empty. Loading data...');
                await loadRespondedFeedback();
            }
            
            const faixData = allRespondedFeedback.find(r => 
                (r.cms_id === '023-33-0004' || r.student_name === 'FAIX' || r.student_name?.toUpperCase() === 'FAIX')
            );
            
            if (!faixData) {
                console.error('✗ FAIX not found in allRespondedFeedback');
                console.log('Available students:', allRespondedFeedback.map(r => ({
                    name: r.student_name,
                    cms_id: r.cms_id,
                    request_id: r.id,
                    response_id: r.response_id
                })));
                return;
            }
            
            console.log('✓ Found FAIX data:', {
                student_name: faixData.student_name,
                cms_id: faixData.cms_id,
                request_id: faixData.id,
                response_id: faixData.response_id,
                registration_id: faixData.registration_id,
                form_type: faixData.form_type
            });
            
            // Test download with FAIX's data
            console.log('→ Testing download...');
            await downloadIndividualFeedback(
                faixData.response_id || faixData.responseId || '',
                faixData.id || faixData.request_id || '',
                faixData.registration_id || '',
                faixData.cms_id || ''
            );
        };
        
        window.debugSocialDownload = debugSocialDownload;
        window.testDownloadDiagnostics = async function() {
            console.log('=== DOWNLOAD DIAGNOSTICS TEST ===');
            console.log('1. Checking allRespondedFeedback data...');
            if (allRespondedFeedback && allRespondedFeedback.length > 0) {
                console.log(`   ✓ Found ${allRespondedFeedback.length} responses in memory`);
                console.log('   Sample data (first 3):', allRespondedFeedback.slice(0, 3).map(r => ({
                    student_name: r.student_name,
                    cms_id: r.cms_id,
                    request_id: r.id,
                    response_id: r.response_id,
                    registration_id: r.registration_id
                })));
                
                // Check for missing response_ids
                const missingResponseIds = allRespondedFeedback.filter(r => !r.response_id || r.response_id === 0);
                if (missingResponseIds.length > 0) {
                    console.warn(`   ⚠ Found ${missingResponseIds.length} responses with missing response_id:`, missingResponseIds.slice(0, 3));
                } else {
                    console.log('   ✓ All responses have response_id');
                }
            } else {
                console.error('   ✗ allRespondedFeedback is empty or not loaded');
            }
            
            console.log('2. Testing download with first available response...');
            if (allRespondedFeedback && allRespondedFeedback.length > 0) {
                const firstResponse = allRespondedFeedback[0];
                console.log('   Testing with:', {
                    student_name: firstResponse.student_name,
                    cms_id: firstResponse.cms_id,
                    request_id: firstResponse.id,
                    response_id: firstResponse.response_id
                });
                
                if (firstResponse.id) {
                    await downloadIndividualFeedback(
                        firstResponse.response_id || '',
                        firstResponse.id,
                        firstResponse.registration_id || '',
                        firstResponse.cms_id || ''
                    );
                } else {
                    console.error('   ✗ First response has no request_id (id)');
                }
            }
        };
        window.downloadCorporateFeedbackResponses = downloadCorporateFeedbackResponses;
        window.downloadAllCorporateFeedbackResponses = downloadAllCorporateFeedbackResponses;
        window.downloadCorporateIndividualFeedback = downloadCorporateIndividualFeedback;
        window.viewFeedbackDetails = viewFeedbackDetails;
        window.downloadCertificates = downloadCertificates;
        window.downloadAllCertificates = downloadAllCertificates;
        window.downloadIndividualCertificate = downloadIndividualCertificate;
        window.downloadCorporateCertificates = downloadCorporateCertificates;
        window.downloadAllCorporateCertificates = downloadAllCorporateCertificates;
        window.loadFilterOptions = loadFilterOptions;
        window.loadRespondedFeedback = loadRespondedFeedback;
        window.debugSocialDownload = debugSocialDownload;
    </script>
</body>
</html> 