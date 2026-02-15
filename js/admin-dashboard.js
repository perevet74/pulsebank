const API_URL = 'api';
let currentUserId = null;

// Check authentication and admin role
window.addEventListener('DOMContentLoaded', async () => {
    // Check if admin is logged in via session
    try {
        const response = await fetch(`${API_URL}/admin.php?action=dashboard`, {
            credentials: 'include',
        });

        if (response.status === 401 || response.status === 403) {
            window.location.href = 'admin-login.html';
            return;
        }

        const data = await response.json();
        if (data.stats) {
            await loadDashboard();
            await loadUsers();
            await loadPendingDeposits();
            await loadActivities();
        }
    } catch (error) {
        console.error('Auth check failed:', error);
        window.location.href = 'admin-login.html';
    }
});

async function loadDashboard() {
    try {
        const response = await fetch(`${API_URL}/admin.php?action=dashboard`, {
            credentials: 'include',
        });

        if (response.status === 401 || response.status === 403) {
            window.location.href = 'admin-login.html';
            return;
        }

        const data = await response.json();
        const stats = data.stats;

        document.getElementById('totalUsers').textContent = stats.totalUsers;
        document.getElementById('totalCheckingBalance').textContent = parseFloat(stats.totalBalance).toFixed(2);
        document.getElementById('totalSavingsBalance').textContent = parseFloat(stats.totalSavings).toFixed(2);
        document.getElementById('totalAssets').textContent = parseFloat(stats.totalAssets).toFixed(2);
        
        // Get admin name from recent users or set default
        if (data.recentUsers && data.recentUsers.length > 0) {
            const adminUser = data.recentUsers.find(u => u.role === 'admin') || data.recentUsers[0];
            document.getElementById('adminName').textContent = 'Administrator';
        }
    } catch (error) {
        console.error('Error loading dashboard:', error);
    }
}

async function loadUsers() {
    try {
        const response = await fetch(`${API_URL}/admin.php?action=users`, {
            credentials: 'include',
        });

        if (response.ok) {
            const data = await response.json();
            const tbody = document.getElementById('usersBody');
            
            if (data.users && data.users.length > 0) {
                tbody.innerHTML = data.users.map(user => {
                    const createdAt = new Date(user.createdAt);
                    const isNew = (Date.now() - createdAt.getTime()) < 60000; // New if created less than 1 minute ago
                    return `
                    <tr ${isNew ? 'style="background: #f0f9ff; animation: highlightRow 2s;"' : ''}>
                        <td><strong>${user.firstName} ${user.lastName}</strong> ${isNew ? '<span style="color: #10b981; font-size: 12px;">(NEW)</span>' : ''}</td>
                        <td>${user.email}</td>
                        <td>${user.accountNumber || '<span style="color: #999;">Not assigned</span>'}</td>
                        <td>$${parseFloat(user.balance || 0).toFixed(2)}</td>
                        <td>$${parseFloat(user.savingsBalance || 0).toFixed(2)}</td>
                        <td><span style="text-transform: capitalize; padding: 4px 8px; background: var(--primary-light); border-radius: 4px;">${user.accountType || 'checking'}</span></td>
                        <td>${createdAt.toLocaleDateString()} ${createdAt.toLocaleTimeString()}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-primary btn-small" onclick="manageUser(${user.id})" title="Manage User">
                                    <i class="fas fa-cog"></i> Manage
                                </button>
                                <button class="btn-info btn-small" onclick="viewUserTransactions(${user.id})" title="View Transactions">
                                    <i class="fas fa-history"></i> History
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
                }).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 2rem;">No users found</td></tr>';
            }
        }
    } catch (error) {
        console.error('Error loading users:', error);
        document.getElementById('usersBody').innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 2rem; color: red;">Error loading users</td></tr>';
    }
}

// Auto-refresh users list every 5 seconds to show new registrations immediately
setInterval(() => {
    if (document.getElementById('usersTab') && document.getElementById('usersTab').classList.contains('active')) {
        loadUsers();
    }
    // Auto-refresh pending deposits
    if (document.getElementById('pendingTab') && document.getElementById('pendingTab').classList.contains('active')) {
        loadPendingDeposits();
    }
}, 5000);

async function loadActivities() {
    try {
        const response = await fetch(`${API_URL}/admin.php?action=transactions&limit=100`, {
            credentials: 'include',
        });

        if (response.ok) {
            const data = await response.json();
            const tbody = document.getElementById('activitiesBody');
            
            if (data.transactions && data.transactions.length > 0) {
                tbody.innerHTML = data.transactions.map(trans => {
                    const date = new Date(trans.date);
                    const amountColor = trans.type === 'deposit' || trans.type === 'transfer' ? '#10b981' : '#ef4444';
                    return `
                        <tr>
                            <td>${date.toLocaleString()}</td>
                            <td><strong>${trans.firstName} ${trans.lastName}</strong><br><small>${trans.email}</small></td>
                            <td>${trans.accountNumber}</td>
                            <td><span style="text-transform: capitalize; padding: 4px 8px; background: var(--primary-light); border-radius: 4px;">${trans.type}</span></td>
                            <td>${trans.description || '-'}</td>
                            <td style="color: ${amountColor}; font-weight: 600;">$${parseFloat(trans.amount).toFixed(2)}</td>
                            <td>$${parseFloat(trans.balance).toFixed(2)}</td>
                        </tr>
                    `;
                }).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem;">No transactions found</td></tr>';
            }
        }
    } catch (error) {
        console.error('Error loading activities:', error);
        document.getElementById('activitiesBody').innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem; color: red;">Error loading activities</td></tr>';
    }
}

async function manageUser(userId) {
    currentUserId = userId;
    try {
        const response = await fetch(`${API_URL}/admin.php?action=user&id=${userId}`, {
            credentials: 'include',
        });

        if (response.ok) {
            const data = await response.json();
            const user = data.user;
            
            const content = `
                <div style="padding: 1rem 0;">
                    <div style="background: var(--bg-subtle); padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                        <h3 style="margin: 0 0 15px 0; color: var(--text);">
                            <i class="fas fa-user"></i> ${user.firstName} ${user.lastName}
                        </h3>
                        <p><strong>Email:</strong> ${user.email}</p>
                        <p><strong>Account Type:</strong> <span style="text-transform: capitalize;">${user.accountType || 'checking'}</span></p>
                        <p><strong>Role:</strong> <span style="text-transform: capitalize;">${user.role}</span></p>
                    </div>

                    <div class="balance-controls">
                        <div class="balance-control">
                            <h4><i class="fas fa-wallet"></i> Checking Account</h4>
                            <div class="balance-display">$${parseFloat(user.balance || 0).toFixed(2)}</div>
                            <div style="display: flex; gap: 8px; margin-top: 10px;">
                                <input type="number" id="checkingAmount" placeholder="Amount" step="0.01" min="0.01" style="flex: 1; padding: 8px; border: 1px solid var(--border); border-radius: 4px;">
                                <input type="text" id="checkingDesc" placeholder="Description" style="flex: 1; padding: 8px; border: 1px solid var(--border); border-radius: 4px;">
                            </div>
                            <div style="display: flex; gap: 8px; margin-top: 8px;">
                                <button class="btn-success btn-small" onclick="adjustBalance('checking', 'add')" style="flex: 1;">
                                    <i class="fas fa-plus"></i> Add Funds
                                </button>
                                <button class="btn-danger btn-small" onclick="adjustBalance('checking', 'debit')" style="flex: 1;">
                                    <i class="fas fa-minus"></i> Debit Funds
                                </button>
                            </div>
                        </div>

                        <div class="balance-control">
                            <h4><i class="fas fa-piggy-bank"></i> Savings Account</h4>
                            <div class="balance-display">$${parseFloat(user.savingsBalance || 0).toFixed(2)}</div>
                            <div style="display: flex; gap: 8px; margin-top: 10px;">
                                <input type="number" id="savingsAmount" placeholder="Amount" step="0.01" min="0.01" style="flex: 1; padding: 8px; border: 1px solid var(--border); border-radius: 4px;">
                                <input type="text" id="savingsDesc" placeholder="Description" style="flex: 1; padding: 8px; border: 1px solid var(--border); border-radius: 4px;">
                            </div>
                            <div style="display: flex; gap: 8px; margin-top: 8px;">
                                <button class="btn-success btn-small" onclick="adjustBalance('savings', 'add')" style="flex: 1;">
                                    <i class="fas fa-plus"></i> Add Funds
                                </button>
                                <button class="btn-danger btn-small" onclick="adjustBalance('savings', 'debit')" style="flex: 1;">
                                    <i class="fas fa-minus"></i> Debit Funds
                                </button>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 20px; padding: 15px; background: var(--primary-light); border-radius: 8px;">
                        <h4 style="margin: 0 0 10px 0;"><i class="fas fa-id-card"></i> Account Number Management</h4>
                        <div style="display: flex; gap: 8px;">
                            <input type="text" id="accountNumberInput" value="${user.accountNumber || ''}" placeholder="Account Number (e.g., PULSE1234567890)" style="flex: 1; padding: 8px; border: 1px solid var(--border); border-radius: 4px;">
                            <button class="btn-primary btn-small" onclick="assignAccountNumber()">
                                <i class="fas fa-save"></i> Assign/Update
                            </button>
                            <button class="btn-warning btn-small" onclick="generateAccountNumber()">
                                <i class="fas fa-magic"></i> Generate New
                            </button>
                        </div>
                        <p style="margin: 8px 0 0 0; font-size: 12px; color: var(--text-secondary);">
                            Leave empty and click "Generate New" to auto-generate a unique account number
                        </p>
                    </div>
                </div>
            `;
            
            document.getElementById('userManageContent').innerHTML = content;
            document.getElementById('userManageModal').classList.add('active');
        }
    } catch (error) {
        console.error('Error loading user details:', error);
        alert('Error loading user details');
    }
}

async function adjustBalance(accountType, operation) {
    if (!currentUserId) return;
    
    const amountInput = document.getElementById(`${accountType}Amount`);
    const descInput = document.getElementById(`${accountType}Desc`);
    const amount = parseFloat(amountInput.value);
    const description = descInput.value.trim() || `${operation === 'add' ? 'Admin Credit' : 'Admin Debit'}`;
    
    if (!amount || amount <= 0) {
        alert('Please enter a valid amount');
        return;
    }
    
    if (!confirm(`Are you sure you want to ${operation === 'add' ? 'ADD' : 'DEBIT'} $${amount.toFixed(2)} to/from ${accountType} account?`)) {
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}/admin.php?action=balance`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({
                userId: currentUserId,
                amount: amount,
                operation: operation,
                accountType: accountType,
                description: description
            }),
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            alert(`Balance ${operation === 'add' ? 'added' : 'debited'} successfully!`);
            amountInput.value = '';
            descInput.value = '';
            // Reload user management
            await manageUser(currentUserId);
            // Reload users list and dashboard
            await loadUsers();
            await loadDashboard();
        } else {
            alert(data.message || 'Operation failed');
        }
    } catch (error) {
        console.error('Error adjusting balance:', error);
        alert('Error adjusting balance');
    }
}

async function assignAccountNumber() {
    if (!currentUserId) return;
    
    const accountNumber = document.getElementById('accountNumberInput').value.trim();
    
    if (!accountNumber) {
        alert('Please enter an account number');
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}/admin.php?action=account-number`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({
                userId: currentUserId,
                accountNumber: accountNumber
            }),
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            alert('Account number assigned successfully!');
            await manageUser(currentUserId);
            await loadUsers();
        } else {
            alert(data.message || 'Failed to assign account number');
        }
    } catch (error) {
        console.error('Error assigning account number:', error);
        alert('Error assigning account number');
    }
}

async function generateAccountNumber() {
    if (!currentUserId) return;
    
    try {
        const response = await fetch(`${API_URL}/admin.php?action=account-number`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({
                userId: currentUserId,
                accountNumber: '' // Empty to generate
            }),
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            document.getElementById('accountNumberInput').value = data.accountNumber;
            alert(`Account number generated: ${data.accountNumber}`);
            await loadUsers();
        } else {
            alert(data.message || 'Failed to generate account number');
        }
    } catch (error) {
        console.error('Error generating account number:', error);
        alert('Error generating account number');
    }
}

async function viewUserTransactions(userId) {
    try {
        const response = await fetch(`${API_URL}/admin.php?action=user-transactions&userId=${userId}`, {
            credentials: 'include',
        });
        
        if (response.ok) {
            const data = await response.json();
            const transactions = data.transactions || [];
            
            if (transactions.length === 0) {
                alert('No transactions found for this user');
                return;
            }
            
            let content = '<div style="max-height: 400px; overflow-y: auto;"><table style="width: 100%; border-collapse: collapse;"><thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Amount</th><th>Balance</th></tr></thead><tbody>';
            
            transactions.forEach(trans => {
                const date = new Date(trans.date);
                const amountColor = trans.type === 'deposit' || trans.type === 'transfer' ? '#10b981' : '#ef4444';
                content += `
                    <tr>
                        <td>${date.toLocaleString()}</td>
                        <td><span style="text-transform: capitalize;">${trans.type}</span></td>
                        <td>${trans.description || '-'}</td>
                        <td style="color: ${amountColor}; font-weight: 600;">$${parseFloat(trans.amount).toFixed(2)}</td>
                        <td>$${parseFloat(trans.balance).toFixed(2)}</td>
                    </tr>
                `;
            });
            
            content += '</tbody></table></div>';
            
            document.getElementById('userManageContent').innerHTML = `
                <div style="padding: 1rem 0;">
                    <h3 style="margin-bottom: 15px;">Transaction History</h3>
                    ${content}
                    <div style="margin-top: 20px; text-align: center;">
                        <button class="btn-primary" onclick="manageUser(${userId})">
                            <i class="fas fa-arrow-left"></i> Back to User Management
                        </button>
                    </div>
                </div>
            `;
            
            document.getElementById('userManageModal').classList.add('active');
        }
    } catch (error) {
        console.error('Error loading transactions:', error);
        alert('Error loading transaction history');
    }
}

async function loadPendingDeposits() {
    try {
        const response = await fetch(`${API_URL}/admin.php?action=pending-deposits`, {
            credentials: 'include',
        });

        if (response.ok) {
            const data = await response.json();
            const body = document.getElementById('pendingDepositsBody');
            const pending = data.pendingDeposits || [];
            
            // Update badge count
            const badge = document.getElementById('pendingCount');
            if (badge) {
                badge.textContent = pending.length;
                badge.style.display = pending.length > 0 ? 'inline-block' : 'none';
            }
            
            if (pending.length > 0) {
                body.innerHTML = pending.map(dep => {
                    const date = new Date(dep.createdAt);
                    return `
                        <div style="
                            background: white;
                            padding: 20px;
                            border-radius: 8px;
                            margin-bottom: 15px;
                            border-left: 4px solid #f59e0b;
                            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                        ">
                            <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 15px;">
                                <div style="flex: 1; min-width: 200px;">
                                    <h3 style="margin: 0 0 10px 0; color: var(--text);">
                                        ${dep.firstName} ${dep.lastName}
                                    </h3>
                                    <p style="margin: 5px 0; color: var(--text-secondary);"><strong>Email:</strong> ${dep.email}</p>
                                    <p style="margin: 5px 0; color: var(--text-secondary);"><strong>Account:</strong> ${dep.accountNumber}</p>
                                    <p style="margin: 5px 0; color: var(--text-secondary);"><strong>Account Type:</strong> <span style="text-transform: capitalize;">${dep.accountType}</span></p>
                                    <p style="margin: 5px 0; color: var(--text-secondary);"><strong>Date:</strong> ${date.toLocaleString()}</p>
                                    ${dep.description ? `<p style="margin: 5px 0; color: var(--text-secondary);"><strong>Description:</strong> ${dep.description}</p>` : ''}
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 28px; font-weight: 700; color: var(--primary); margin-bottom: 15px;">
                                        $${parseFloat(dep.amount).toFixed(2)}
                                    </div>
                                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                        <button class="btn-success btn-small" onclick="approveDeposit(${dep.id})" style="min-width: 100px;">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button class="btn-danger btn-small" onclick="rejectDeposit(${dep.id})" style="min-width: 100px;">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                body.innerHTML = '<p style="text-align: center; padding: 2rem; color: var(--text-secondary);">No pending deposits</p>';
            }
        }
    } catch (error) {
        console.error('Error loading pending deposits:', error);
        document.getElementById('pendingDepositsBody').innerHTML = '<p style="text-align: center; padding: 2rem; color: red;">Error loading pending deposits</p>';
    }
}

async function approveDeposit(pendingId) {
    if (!confirm('Are you sure you want to approve this deposit?')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}/admin.php?action=approve-deposit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({ pendingId }),
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            alert('Deposit approved successfully!');
            await loadPendingDeposits();
            await loadUsers();
            await loadDashboard();
        } else {
            alert(data.message || 'Failed to approve deposit');
        }
    } catch (error) {
        console.error('Error approving deposit:', error);
        alert('Error approving deposit');
    }
}

async function rejectDeposit(pendingId) {
    const reason = prompt('Enter rejection reason (optional):');
    if (reason === null) return; // User cancelled
    
    try {
        const response = await fetch(`${API_URL}/admin.php?action=reject-deposit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({ pendingId, reason: reason || 'Deposit rejected by admin' }),
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            alert('Deposit rejected');
            await loadPendingDeposits();
        } else {
            alert(data.message || 'Failed to reject deposit');
        }
    } catch (error) {
        console.error('Error rejecting deposit:', error);
        alert('Error rejecting deposit');
    }
}

function switchTab(tabName) {
    // Update tab buttons
    document.querySelectorAll('.admin-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    if (event && event.target) {
        event.target.classList.add('active');
    } else {
        // Find the button by tab name
        const buttons = document.querySelectorAll('.admin-tab');
        buttons.forEach(btn => {
            if (btn.textContent.includes(tabName === 'users' ? 'Users' : tabName === 'pending' ? 'Pending' : 'Activities')) {
                btn.classList.add('active');
            }
        });
    }
    
    // Update tab content
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    if (tabName === 'users') {
        document.getElementById('usersTab').classList.add('active');
    } else if (tabName === 'pending') {
        document.getElementById('pendingTab').classList.add('active');
        loadPendingDeposits();
    } else if (tabName === 'activities') {
        document.getElementById('activitiesTab').classList.add('active');
        loadActivities();
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
    currentUserId = null;
}

// Close modal when clicking outside
window.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
        currentUserId = null;
    }
});

async function logout() {
    try {
        await fetch(`${API_URL}/auth.php?action=logout`, {
            method: 'POST',
            credentials: 'include',
        });
        window.location.href = 'index.html';
    } catch (error) {
        console.error('Logout error:', error);
        window.location.href = 'index.html';
    }
}
