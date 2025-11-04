// Leave requests page functionality
document.addEventListener('DOMContentLoaded', async () => {
    if (!requireAuth()) return;
    
    const user = getCurrentUser();
    
    // Check if user has permission
    if (user.role !== 'MANAGER' && user.role !== 'CEO') {
        window.location.href = '/dashboard.html';
        return;
    }
    
    updateNavbar();
    loadPendingRequests();
    
    // Handle action form submission
    const actionForm = document.getElementById('action-form');
    if (actionForm) {
        actionForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const requestId = document.getElementById('request-id').value;
            const action = document.getElementById('action-type').value;
            const comment = document.getElementById('action-comment').value;
            
            try {
                await apiCall(`/leave/${requestId}`, {
                    method: 'PUT',
                    body: JSON.stringify({ action, comment })
                });
                
                showMessage('Request processed successfully!', 'success');
                closeModal();
                loadPendingRequests();
            } catch (error) {
                showMessage(error.message || 'Failed to process request', 'error');
            }
        });
    }
});

async function loadPendingRequests() {
    try {
        const requests = await apiCall('/leave', { method: 'GET' });
        const tbody = document.getElementById('pending-requests-body');
        
        if (!tbody) return;
        
        // Filter only pending requests
        const pendingRequests = requests.filter(req => req.status === 'PENDING');
        
        if (pendingRequests.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center" data-testid="no-pending-requests">No pending requests</td></tr>';
            return;
        }
        
        tbody.innerHTML = pendingRequests.map(req => `
            <tr>
                <td>${req.user_name}</td>
                <td>Team Member</td>
                <td>N/A</td>
                <td>${req.start_date} → ${req.end_date}</td>
                <td>${req.days}</td>
                <td>${req.reason || 'N/A'}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-success btn-sm" data-testid="approve-btn-${req.id}" onclick="openModal('${req.id}', 'approve')">Approve</button>
                        <button class="btn btn-danger btn-sm" data-testid="reject-btn-${req.id}" onclick="openModal('${req.id}', 'reject')">Reject</button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Failed to load pending requests:', error);
    }
}

function openModal(requestId, action) {
    const modal = document.getElementById('action-modal');
    const modalTitle = document.getElementById('modal-title');
    const requestIdInput = document.getElementById('request-id');
    const actionTypeInput = document.getElementById('action-type');
    
    if (modal && modalTitle && requestIdInput && actionTypeInput) {
        requestIdInput.value = requestId;
        actionTypeInput.value = action;
        modalTitle.textContent = action === 'approve' ? 'Approve Leave Request' : 'Reject Leave Request';
        modal.style.display = 'flex';
    }
}

function closeModal() {
    const modal = document.getElementById('action-modal');
    const actionComment = document.getElementById('action-comment');
    
    if (modal) {
        modal.style.display = 'none';
    }
    
    if (actionComment) {
        actionComment.value = '';
    }
}

function showMessage(message, type) {
    const messageDiv = document.getElementById('leave-message');
    if (messageDiv) {
        messageDiv.textContent = message;
        messageDiv.className = type === 'success' ? 'success-message' : 'error-message';
        messageDiv.style.display = 'block';
        
        setTimeout(() => {
            messageDiv.style.display = 'none';
        }, 5000);
    }
}
