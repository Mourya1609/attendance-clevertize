// Login page functionality
document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login-form');
    const loginPage = document.getElementById('login-page');
    
    // Redirect if already logged in
    if (isLoggedIn() && loginPage) {
        window.location.href = '/dashboard.html';
        return;
    }
    
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const errorDiv = document.getElementById('login-error');
            const btnText = document.getElementById('login-btn-text');
            const spinner = document.getElementById('login-spinner');
            
            // Show loading
            btnText.style.display = 'none';
            spinner.style.display = 'inline-block';
            errorDiv.style.display = 'none';
            
            try {
                const data = await apiCall('/auth/login', {
                    method: 'POST',
                    body: JSON.stringify({ email, password })
                });
                
                setAuthData(data.token, data.user);
                window.location.href = '/dashboard.html';
            } catch (error) {
                errorDiv.textContent = error.message || 'Login failed';
                errorDiv.style.display = 'block';
                btnText.style.display = 'inline';
                spinner.style.display = 'none';
            }
        });
    }
});
