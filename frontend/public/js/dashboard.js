// Dashboard page functionality
document.addEventListener('DOMContentLoaded', async () => {
    if (!requireAuth()) return;
    
    const user = getCurrentUser();
    updateNavbar();
    
    // Update welcome text
    const welcomeText = document.getElementById('welcome-text');
    if (welcomeText) {
        welcomeText.textContent = `Welcome, ${user.name} (${user.role}${user.department ? ' - ' + user.department : ''})`;
    }
    
    // Show leave balance for non-CEO users
    if (user.role !== 'CEO') {
        const leaveBalanceCard = document.getElementById('leave-balance-card');
        const leaveBalanceValue = document.getElementById('leave-balance');
        if (leaveBalanceCard && leaveBalanceValue) {
            leaveBalanceCard.style.display = 'block';
            leaveBalanceValue.textContent = user.leave_balance || 0;
        }
    }
    
    // Show leave request form for Team Member and Manager
    if (user.role === 'TEAM_MEMBER' || user.role === 'MANAGER') {
        const leaveRequestCard = document.getElementById('leave-request-card');
        if (leaveRequestCard) {
            leaveRequestCard.style.display = 'block';
        }
        
        // Handle leave request form
        const leaveRequestForm = document.getElementById('leave-request-form');
        if (leaveRequestForm) {
            leaveRequestForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const startDate = document.getElementById('start-date').value;
                const endDate = document.getElementById('end-date').value;
                const days = document.getElementById('days').value;
                const reason = document.getElementById('reason').value;
                
                const errorDiv = document.getElementById('leave-error');
                const successDiv = document.getElementById('leave-success');
                
                errorDiv.style.display = 'none';
                successDiv.style.display = 'none';
                
                try {
                    await apiCall('/leave', {
                        method: 'POST',
                        body: JSON.stringify({
                            start_date: startDate,
                            end_date: endDate,
                            days: parseFloat(days),
                            reason
                        })
                    });
                    
                    successDiv.textContent = 'Leave request submitted successfully!';
                    successDiv.style.display = 'block';
                    leaveRequestForm.reset();
                    
                    // Reload leave requests
                    loadLeaveRequests();
                } catch (error) {
                    errorDiv.textContent = error.message || 'Failed to submit leave request';
                    errorDiv.style.display = 'block';
                }
            });
        }
    }
    
    // Show all employees for CEO
    if (user.role === 'CEO') {
        const ceoCard = document.getElementById('ceo-all-employees');
        if (ceoCard) {
            ceoCard.style.display = 'block';
            loadAllEmployees();
        }
    }
    
    // Load user's leave requests
    loadLeaveRequests();
});

async function loadLeaveRequests() {
    try {
        const requests = await apiCall('/leave', { method: 'GET' });
        const tbody = document.getElementById('leave-requests-body');
        
        if (!tbody) return;
        
        if (requests.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center" data-testid="no-leave-requests">No leave requests found</td></tr>';
            return;
        }
        
        tbody.innerHTML = requests.map(req => `
            <tr>
                <td>${req.start_date} → ${req.end_date}</td>
                <td>${req.days}</td>
                <td>${req.reason || 'N/A'}</td>
                <td><span class="status-badge status-${req.status.toLowerCase()}" data-testid="status-${req.status.toLowerCase()}">${req.status}</span></td>
                <td>${req.comment || ''}</td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Failed to load leave requests:', error);
    }
}

async function loadAllEmployees() {
    try {
        const users = await apiCall('/users', { method: 'GET' });
        const tbody = document.getElementById('all-employees-body');
        
        if (!tbody) return;
        
        tbody.innerHTML = users.map(user => `
            <tr>
                <td>${user.name}</td>
                <td>${user.email}</td>
                <td>${user.role}</td>
                <td>${user.department || 'N/A'}</td>
                <td>${user.leave_balance || 0}</td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Failed to load employees:', error);
    }
}
