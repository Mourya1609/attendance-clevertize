// Authentication functions
function isLoggedIn() {
    return !!localStorage.getItem('auth_token');
}

function getCurrentUser() {
    const userStr = localStorage.getItem('current_user');
    return userStr ? JSON.parse(userStr) : null;
}

function setAuthData(token, user) {
    localStorage.setItem('auth_token', token);
    localStorage.setItem('current_user', JSON.stringify(user));
}

function clearAuthData() {
    localStorage.removeItem('auth_token');
    localStorage.removeItem('current_user');
}

function handleLogout() {
    clearAuthData();
    window.location.href = '/index.html';
}

// Check auth on protected pages
function requireAuth() {
    if (!isLoggedIn()) {
        window.location.href = '/index.html';
        return false;
    }
    return true;
}

// Update navbar based on user role
function updateNavbar() {
    const navbar = document.getElementById('navbar');
    const navbarMenu = document.getElementById('navbar-menu');
    const user = getCurrentUser();
    
    if (!user) return;
    
    navbar.style.display = 'block';
    
    let menuHTML = `
        <a href="/dashboard.html" class="nav-link" data-testid="nav-dashboard">Dashboard</a>
        <a href="/attendance.html" class="nav-link" data-testid="nav-attendance">Attendance</a>
    `;
    
    // Show Leave Requests for Manager and CEO
    if (user.role === 'MANAGER' || user.role === 'CEO') {
        menuHTML += `<a href="/leave.html" class="nav-link" data-testid="nav-leave">Leave Requests</a>`;
    }
    
    // Show Admin for Admin role
    if (user.role === 'ADMIN') {
        menuHTML += `<a href="/admin.html" class="nav-link" data-testid="nav-admin">Admin</a>`;
    }
    
    menuHTML += `<a href="#" class="nav-link" data-testid="nav-logout" onclick="handleLogout()">Logout</a>`;
    
    navbarMenu.innerHTML = menuHTML;
}
