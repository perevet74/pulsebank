<?php
// Test API Endpoints - Shows if API is working correctly
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html>
<head>
    <title>API Test</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #fff; padding: 10px; border-radius: 5px; overflow-x: auto; }
        h1 { color: #333; }
        h2 { color: #555; margin-top: 20px; }
        button { padding: 10px 20px; margin: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>🔍 API Endpoint Test</h1>
    
    <div class="info">
        <p><strong>This page tests if your API endpoints are accessible and working correctly.</strong></p>
        <p>If you see "Unauthorized" or "Authentication required" - that's NORMAL! It means the API is working correctly and just needs you to login first.</p>
    </div>
    
    <h2>Test Auth API (Should work without login)</h2>
    <button onclick="testAuth()">Test Auth Endpoint</button>
    <div id="authResult"></div>
    
    <h2>Test User API (Will show "Authentication required" - this is normal!)</h2>
    <button onclick="testUser()">Test User Endpoint</button>
    <div id="userResult"></div>
    
    <h2>Test Admin API (Will show "Unauthorized" - this is normal!)</h2>
    <button onclick="testAdmin()">Test Admin Endpoint</button>
    <div id="adminResult"></div>
    
    <script>
        async function testAuth() {
            const result = document.getElementById('authResult');
            result.innerHTML = '<p>Testing...</p>';
            
            try {
                const response = await fetch('api/auth.php?action=test', {
                    credentials: 'include'
                });
                const data = await response.json();
                
                result.innerHTML = `
                    <div class="info">
                        <h3>✅ Auth API is accessible!</h3>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                        <p><strong>Status:</strong> ${response.status}</p>
                        <p><em>This is normal - it's showing you how to use the API.</em></p>
                    </div>
                `;
            } catch (error) {
                result.innerHTML = `
                    <div class="error">
                        <h3>❌ Error</h3>
                        <p>${error.message}</p>
                    </div>
                `;
            }
        }
        
        async function testUser() {
            const result = document.getElementById('userResult');
            result.innerHTML = '<p>Testing...</p>';
            
            try {
                const response = await fetch('api/user.php?action=dashboard', {
                    credentials: 'include'
                });
                const data = await response.json();
                
                if (response.status === 401 || response.status === 403) {
                    result.innerHTML = `
                        <div class="success">
                            <h3>✅ User API is working correctly!</h3>
                            <p><strong>Status:</strong> ${response.status}</p>
                            <pre>${JSON.stringify(data, null, 2)}</pre>
                            <p><strong>✅ This is CORRECT behavior!</strong> The API requires authentication. Login first to access protected endpoints.</p>
                        </div>
                    `;
                } else {
                    result.innerHTML = `
                        <div class="info">
                            <h3>Response:</h3>
                            <pre>${JSON.stringify(data, null, 2)}</pre>
                            <p><strong>Status:</strong> ${response.status}</p>
                        </div>
                    `;
                }
            } catch (error) {
                result.innerHTML = `
                    <div class="error">
                        <h3>❌ Error</h3>
                        <p>${error.message}</p>
                    </div>
                `;
            }
        }
        
        async function testAdmin() {
            const result = document.getElementById('adminResult');
            result.innerHTML = '<p>Testing...</p>';
            
            try {
                const response = await fetch('api/admin.php?action=dashboard', {
                    credentials: 'include'
                });
                const data = await response.json();
                
                if (response.status === 401 || response.status === 403) {
                    result.innerHTML = `
                        <div class="success">
                            <h3>✅ Admin API is working correctly!</h3>
                            <p><strong>Status:</strong> ${response.status}</p>
                            <pre>${JSON.stringify(data, null, 2)}</pre>
                            <p><strong>✅ This is CORRECT behavior!</strong> The API requires admin authentication. Login as admin first.</p>
                        </div>
                    `;
                } else {
                    result.innerHTML = `
                        <div class="info">
                            <h3>Response:</h3>
                            <pre>${JSON.stringify(data, null, 2)}</pre>
                            <p><strong>Status:</strong> ${response.status}</p>
                        </div>
                    `;
                }
            } catch (error) {
                result.innerHTML = `
                    <div class="error">
                        <h3>❌ Error</h3>
                        <p>${error.message}</p>
                    </div>
                `;
            }
        }
    </script>
    
    <div class="info" style="margin-top: 30px;">
        <h3>📝 What to expect:</h3>
        <ul>
            <li><strong>Auth API:</strong> Should show usage info (this is correct!)</li>
            <li><strong>User API:</strong> Should show "Authentication required" (this is correct!)</li>
            <li><strong>Admin API:</strong> Should show "Unauthorized" or "Authentication required" (this is correct!)</li>
        </ul>
        <p><strong>✅ If you see these messages, your API is working correctly!</strong></p>
        <p>The "Unauthorized" message is NOT an error - it means the API is protecting endpoints correctly. Just login through the website and it will work.</p>
    </div>
</body>
</html>

