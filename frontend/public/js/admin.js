// Admin page functionality
document.addEventListener('DOMContentLoaded', async () => {
    if (!requireAuth()) return;
    
    const user = getCurrentUser();
    
    // Check if user is admin
    if (user.role !== 'ADMIN') {
        window.location.href = '/dashboard.html';
        return;
    }
    
    updateNavbar();
    loadUsers();
    
    // Handle add user form
    const addUserForm = document.getElementById('add-user-form');
    if (addUserForm) {
        addUserForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = {
                name: document.getElementById('name').value,
                email: document.getElementById('email').value,
                password: document.getElementById('password').value,
                role: document.getElementById('role').value,
                department: document.getElementById('department').value || null,
                employment_type: document.getElementById('employment_type').value || null,
                leave_balance: parseFloat(document.getElementById('leave_balance').value)
            };
            
            const errorDiv = document.getElementById('add-user-error');
            const successDiv = document.getElementById('add-user-success');
            
            errorDiv.style.display = 'none';
            successDiv.style.display = 'none';
            
            try {
                await apiCall('/users', {
                    method: 'POST',
                    body: JSON.stringify(formData)
                });
                
                successDiv.textContent = 'User added successfully!';
                successDiv.style.display = 'block';
                addUserForm.reset();
                document.getElementById('leave_balance').value = '20';
                
                // Reload users list
                loadUsers();
            } catch (error) {
                errorDiv.textContent = error.message || 'Failed to add user';
                errorDiv.style.display = 'block';
            }
        });
    }
});

async function loadUsers() {
    try {
        const users = await apiCall('/users', { method: 'GET' });
        const tbody = document.getElementById('users-body');
        
        if (!tbody) return;
        
        if (users.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center" data-testid="no-users">No users found</td></tr>';
            return;
        }
        
        tbody.innerHTML = users.map(user => `
            <tr>
                <td>${user.name}</td>
                <td>${user.email}</td>
                <td>${user.role}</td>
                <td>${user.department || 'N/A'}</td>
                <td>${user.employment_type || 'N/A'}</td>
                <td>${user.leave_balance || 0}</td>
                <td>
                    <button class="btn btn-danger btn-sm" data-testid="delete-user-${user.id}" onclick="deleteUser('${user.id}', '${user.name}')">Delete</button>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Failed to load users:', error);
    }
}

async function deleteUser(userId, userName) {
    if (!confirm(`Are you sure you want to delete user: ${userName}?`)) {
        return;
    }
    
    try {
        await apiCall(`/users/${userId}`, { method: 'DELETE' });
        loadUsers();
    } catch (error) {
        alert('Failed to delete user: ' + error.message);
    }
}
