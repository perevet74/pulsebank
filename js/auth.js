// API base URL - PHP endpoints
const API_URL = 'api';

// Login form handler
const loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const messageDiv = document.getElementById('formMessage');
        const submitBtn = loginForm.querySelector('button[type="submit"]');
        
        const emailOrAccount = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;

        submitBtn.disabled = true;
        submitBtn.textContent = 'Logging in...';
        messageDiv.style.display = 'none';

        try {
            // Determine if input is email or account number
            const isEmail = emailOrAccount.includes('@');
            const loginData = isEmail 
                ? { email: emailOrAccount, password }
                : { accountNumber: emailOrAccount, password };
            
            const response = await fetch(`${API_URL}/auth.php?action=login`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify(loginData),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                // Check if admin trying to login from regular login page
                if (data.user && data.user.role === 'admin') {
                    messageDiv.className = 'form-error';
                    messageDiv.textContent = 'Admins must use the admin login page. Redirecting...';
                    messageDiv.style.display = 'block';
                    setTimeout(() => {
                        window.location.href = 'admin-login.html';
                    }, 2000);
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Login';
                    return;
                }
                
                messageDiv.className = 'form-success';
                messageDiv.textContent = 'Login successful! Redirecting...';
                messageDiv.style.display = 'block';

                setTimeout(() => {
                    window.location.href = 'dashboard.html';
                }, 1000);
            } else {
                messageDiv.className = 'form-error';
                messageDiv.textContent = data.message || 'Login failed. Please check your credentials.';
                messageDiv.style.display = 'block';
            }
        } catch (error) {
            messageDiv.className = 'form-error';
            messageDiv.textContent = 'An error occurred. Please try again.';
            messageDiv.style.display = 'block';
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Login';
        }
    });
}

// Register form handler
const registerForm = document.getElementById('registerForm');
if (registerForm) {
    registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const messageDiv = document.getElementById('formMessage');
        const submitBtn = registerForm.querySelector('button[type="submit"]');

        const firstName = document.getElementById('firstName').value;
        const lastName = document.getElementById('lastName').value;
        const email = document.getElementById('email').value;
        const phone = document.getElementById('phone').value;
        const accountType = document.getElementById('accountType').value;
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        if (password !== confirmPassword) {
            messageDiv.className = 'form-error';
            messageDiv.textContent = 'Passwords do not match.';
            messageDiv.style.display = 'block';
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating account...';
        messageDiv.style.display = 'none';

        try {
            const response = await fetch(`${API_URL}/auth.php?action=register`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify({
                    firstName,
                    lastName,
                    email,
                    phone,
                    accountType,
                    password,
                }),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                // Show popup notification
                showRegistrationSuccessPopup(data.user, data.accountNumber);
            } else {
                messageDiv.className = 'form-error';
                messageDiv.textContent = data.message || 'Registration failed. Please try again.';
                messageDiv.style.display = 'block';
            }
        } catch (error) {
            messageDiv.className = 'form-error';
            messageDiv.textContent = 'An error occurred. Please try again.';
            messageDiv.style.display = 'block';
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-check"></i> Create Account';
        }
    });
}

// Show registration success popup
function showRegistrationSuccessPopup(user, accountNumber) {
    const popup = document.createElement('div');
    popup.id = 'registrationPopup';
    popup.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 10000;
        animation: fadeIn 0.3s;
    `;
    
    popup.innerHTML = `
        <div style="
            background: white;
            padding: 40px;
            border-radius: 20px;
            max-width: 480px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            text-align: center;
            animation: slideUp 0.3s;
            font-family: 'Inter',system-ui,sans-serif;
        ">
            <div style="width:64px;height:64px;border-radius:50%;background:#E6FFF6;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:28px;color:#00C896;">✓</div>
            <h2 style="color: #1A1A2E; margin: 0 0 8px 0; font-family:'Space Grotesk',sans-serif;font-size:24px;">Account Created!</h2>
            <p style="color: #9AA3B4; margin-bottom: 24px;font-size:15px;">Your Pulse Bank account is ready to use.</p>
            
            <div style="background: #E8F0FE; padding: 20px; border-radius: 12px; margin: 20px 0;">
                <p style="margin: 0 0 4px; color: #5A6477; font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:1px">Account Number</p>
                <p style="font-size: 22px; font-weight: 700; color: #0052FF; margin: 8px 0;font-family:'Space Grotesk',sans-serif">${accountNumber}</p>
                <p style="font-size: 13px; color: #9AA3B4; margin-top: 4px;">Use this to sign in to your account</p>
            </div>
            
            <div style="background: #FFF3E0; padding: 14px 16px; border-radius: 12px; margin: 16px 0; text-align: left;">
                <p style="margin: 0; color: #E65100; font-weight: 600; font-size:14px;">Check your email</p>
                <p style="margin: 4px 0 0; color: #BF360C; font-size: 13px;">
                    Confirmation sent to <strong>${user.email}</strong> with your account details.
                </p>
            </div>
            
            <button onclick="closeRegistrationPopup()" style="
                background: #0052FF;
                color: white;
                border: none;
                padding: 14px 30px;
                border-radius: 12px;
                font-size: 15px;
                font-weight: 600;
                cursor: pointer;
                margin-top: 16px;
                width: 100%;
                font-family:'Inter',sans-serif;
                transition: all 0.3s;
            ">Continue to Login</button>
        </div>
    `;
    
    document.body.appendChild(popup);
    
    // Add animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
}

function closeRegistrationPopup() {
    const popup = document.getElementById('registrationPopup');
    if (popup) {
        popup.remove();
        window.location.href = 'login.html';
    }
}

// Logout function
async function logout() {
    try {
        await fetch(`${API_URL}/auth.php?action=logout`, {
            method: 'POST',
            credentials: 'include'
        });
    } catch (error) {
        console.error('Logout error:', error);
    }
    window.location.href = 'index.html';
}

