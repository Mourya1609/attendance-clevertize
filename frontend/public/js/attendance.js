// Attendance page functionality
document.addEventListener('DOMContentLoaded', async () => {
    if (!requireAuth()) return;
    
    updateNavbar();
    
    // Set today's date as default
    const filterDate = document.getElementById('filter-date');
    if (filterDate) {
        filterDate.value = getTodayDate();
    }
    
    // Handle mark attendance form
    const markAttendanceForm = document.getElementById('mark-attendance-form');
    if (markAttendanceForm) {
        markAttendanceForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const errorDiv = document.getElementById('attendance-error');
            const successDiv = document.getElementById('attendance-success');
            
            errorDiv.style.display = 'none';
            successDiv.style.display = 'none';
            
            try {
                await apiCall('/attendance', {
                    method: 'POST',
                    body: JSON.stringify({
                        date: getTodayDate(),
                        status: 'PRESENT'
                    })
                });
                
                successDiv.textContent = 'Attendance marked successfully!';
                successDiv.style.display = 'block';
                
                // Reload attendance records
                loadAttendanceRecords(getTodayDate());
            } catch (error) {
                errorDiv.textContent = error.message || 'Failed to mark attendance';
                errorDiv.style.display = 'block';
            }
        });
    }
    
    // Handle date filter form
    const dateFilterForm = document.getElementById('date-filter-form');
    if (dateFilterForm) {
        dateFilterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const date = document.getElementById('filter-date').value;
            loadAttendanceRecords(date);
        });
    }
    
    // Load today's attendance by default
    loadAttendanceRecords(getTodayDate());
});

function getTodayDate() {
    return new Date().toISOString().split('T')[0];
}

function loadTodayAttendance() {
    const filterDate = document.getElementById('filter-date');
    if (filterDate) {
        filterDate.value = getTodayDate();
    }
    loadAttendanceRecords(getTodayDate());
}

async function loadAttendanceRecords(date) {
    try {
        const records = await apiCall(`/attendance?date=${date}`, { method: 'GET' });
        const tbody = document.getElementById('attendance-records-body');
        
        if (!tbody) return;
        
        if (records.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center" data-testid="no-attendance-records">No attendance records for this date</td></tr>';
            return;
        }
        
        tbody.innerHTML = records.map(record => `
            <tr>
                <td>${record.user_name || 'Unknown'}</td>
                <td>${record.att_date}</td>
                <td><span class="status-badge status-${record.status.toLowerCase()}" data-testid="attendance-status-${record.status.toLowerCase()}">${record.status}</span></td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Failed to load attendance records:', error);
    }
}
