const API_URL = 'api';

// Check authentication - redirect admin to admin dashboard
window.addEventListener('DOMContentLoaded', async () => {
    try {
        const response = await fetch(`${API_URL}/user.php?action=dashboard`, {
            credentials: 'include',
        });

        if (response.status === 401) {
            window.location.href = 'login.html';
            return;
        }

        const data = await response.json();
        
        // If user is admin, redirect to admin dashboard
        if (data.user && data.user.role === 'admin') {
            window.location.href = 'admin-dashboard.html';
            return;
        }

        await loadDashboard();
        await loadTransactions();
        await loadPendingDeposits();
        setupForms();
    } catch (error) {
        console.error('Auth check failed:', error);
        window.location.href = 'login.html';
    }
});

async function loadDashboard() {
    try {
        const response = await fetch(`${API_URL}/user.php?action=dashboard`, {
            credentials: 'include',
        });

        if (response.status === 401) {
            window.location.href = 'login.html';
            return;
        }

        const data = await response.json();
        const user = data.user;

        document.getElementById('userName').textContent = `${user.firstName} ${user.lastName}`;
        document.getElementById('accountNumber').textContent = user.accountNumber;
        document.getElementById('checkingBalance').textContent = parseFloat(user.balance).toFixed(2);
        document.getElementById('savingsBalance').textContent = parseFloat(user.savingsBalance).toFixed(2);
        document.getElementById('totalBalance').textContent = (parseFloat(user.balance) + parseFloat(user.savingsBalance)).toFixed(2);
    } catch (error) {
        console.error('Error loading dashboard:', error);
    }
}

async function loadPendingDeposits() {
    try {
        const response = await fetch(`${API_URL}/user.php?action=pending-deposits`, {
            credentials: 'include',
        });

        if (response.ok) {
            const data = await response.json();
            const section = document.getElementById('pendingDepositsSection');
            if (!section) return;
            
            const pending = data.pendingDeposits || [];
            
            if (pending.length > 0) {
                section.innerHTML = `
                    <div style="margin-bottom: 15px;">
                        <p style="color: var(--text); margin-bottom: 10px;"><strong>You have ${pending.length} pending deposit(s) awaiting admin approval:</strong></p>
                        ${pending.map(dep => {
                            const date = new Date(dep.createdAt);
                            const statusColor = dep.status === 'pending' ? '#f59e0b' : dep.status === 'approved' ? '#10b981' : '#ef4444';
                            return `
                                <div style="
                                    padding: 15px;
                                    background: var(--bg-subtle);
                                    border-radius: 8px;
                                    margin-bottom: 10px;
                                    border-left: 4px solid ${statusColor};
                                ">
                                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                        <div>
                                            <strong>$${parseFloat(dep.amount).toFixed(2)}</strong> - 
                                            <span style="text-transform: capitalize;">${dep.accountType}</span> Account
                                            <br>
                                            <small style="color: var(--text-secondary);">${date.toLocaleString()}</small>
                                            ${dep.description ? `<br><small style="color: var(--text-secondary);">${dep.description}</small>` : ''}
                                        </div>
                                        <span style="
                                            padding: 6px 12px;
                                            background: ${statusColor};
                                            color: white;
                                            border-radius: 20px;
                                            font-size: 12px;
                                            font-weight: 600;
                                            text-transform: uppercase;
                                        ">${dep.status}</span>
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                `;
            } else {
                section.innerHTML = '<p style="text-align: center; color: var(--text-secondary); padding: 1rem;">No pending deposits</p>';
            }
        }
    } catch (error) {
        console.error('Error loading pending deposits:', error);
    }
}

async function loadTransactions() {
    try {
        const response = await fetch(`${API_URL}/user.php?action=transactions`, {
            credentials: 'include',
        });

        if (response.ok) {
            const data = await response.json();
            const tbody = document.getElementById('transactionsBody');
            
            if (data.transactions && data.transactions.length > 0) {
                tbody.innerHTML = data.transactions.map(transaction => {
                    const isCredit = transaction.type === 'deposit';
                    const isDebit = transaction.type === 'withdrawal' || transaction.type === 'transfer';
                    return `
                    <tr>
                        <td>${new Date(transaction.date).toLocaleDateString()}</td>
                        <td><span style="text-transform: capitalize;">${transaction.type}</span></td>
                        <td>${transaction.description}</td>
                        <td style="color: ${isCredit ? 'var(--success-color)' : '#dc3545'};">
                            ${isCredit ? '+' : '-'}$${parseFloat(transaction.amount).toFixed(2)}
                        </td>
                        <td>$${parseFloat(transaction.balance).toFixed(2)}</td>
                    </tr>
                `;
                }).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 2rem;">No transactions found</td></tr>';
            }
        }
    } catch (error) {
        console.error('Error loading transactions:', error);
    }
}

function setupForms() {
    // Deposit form
    document.getElementById('depositForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        await handleDeposit();
    });

    // Withdraw form
    document.getElementById('withdrawForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        await handleWithdraw();
    });

    // Transfer form
    document.getElementById('transferForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        await handleTransfer();
    });
}

async function handleDeposit() {
    const amount = parseFloat(document.getElementById('depositAmount').value);
    const accountType = document.getElementById('depositAccountType').value;
    const messageDiv = document.getElementById('depositMessage');

    try {
        const response = await fetch(`${API_URL}/user.php?action=deposit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({ amount, accountType }),
        });

        const data = await response.json();

        if (response.ok && data.success) {
            messageDiv.className = 'form-success';
            messageDiv.textContent = data.message || 'Deposit request submitted. Waiting for admin approval.';
            messageDiv.style.display = 'block';
            
            document.getElementById('depositForm').reset();
            setTimeout(() => {
                closeModal('depositModal');
                loadDashboard();
                loadTransactions();
                loadPendingDeposits();
            }, 1500);
        } else {
            messageDiv.className = 'form-error';
            messageDiv.textContent = data.message || 'Deposit request failed';
            messageDiv.style.display = 'block';
        }
    } catch (error) {
        messageDiv.className = 'form-error';
        messageDiv.textContent = 'An error occurred';
        messageDiv.style.display = 'block';
    }
}

async function handleWithdraw() {
    const amount = parseFloat(document.getElementById('withdrawAmount').value);
    const accountType = document.getElementById('withdrawAccountType').value;
    const messageDiv = document.getElementById('withdrawMessage');

    try {
        const response = await fetch(`${API_URL}/user.php?action=withdraw`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({ amount, accountType }),
        });

        const data = await response.json();

        if (response.ok) {
            messageDiv.className = 'form-success';
            messageDiv.textContent = 'Withdrawal successful!';
            messageDiv.style.display = 'block';
            
            document.getElementById('withdrawForm').reset();
            setTimeout(() => {
                closeModal('withdrawModal');
                loadDashboard();
                loadTransactions();
            }, 1500);
        } else {
            messageDiv.className = 'form-error';
            messageDiv.textContent = data.message || 'Withdrawal failed';
            messageDiv.style.display = 'block';
        }
    } catch (error) {
        messageDiv.className = 'form-error';
        messageDiv.textContent = 'An error occurred';
        messageDiv.style.display = 'block';
    }
}

async function handleTransfer() {
    const amount = parseFloat(document.getElementById('transferAmount').value);
    const fromAccountType = document.getElementById('transferFromAccount').value;
    const toAccountNumber = document.getElementById('transferToAccount').value;
    const messageDiv = document.getElementById('transferMessage');

    try {
        const response = await fetch(`${API_URL}/user.php?action=transfer`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({ amount, fromAccountType, toAccountNumber }),
        });

        const data = await response.json();

        if (response.ok) {
            messageDiv.className = 'form-success';
            messageDiv.textContent = 'Transfer successful!';
            messageDiv.style.display = 'block';
            
            document.getElementById('transferForm').reset();
            setTimeout(() => {
                closeModal('transferModal');
                loadDashboard();
                loadTransactions();
            }, 1500);
        } else {
            messageDiv.className = 'form-error';
            messageDiv.textContent = data.message || 'Transfer failed';
            messageDiv.style.display = 'block';
        }
    } catch (error) {
        messageDiv.className = 'form-error';
        messageDiv.textContent = 'An error occurred';
        messageDiv.style.display = 'block';
    }
}

function openModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
    // Clear form messages
    const messageDiv = document.getElementById(modalId.replace('Modal', 'Message'));
    if (messageDiv) {
        messageDiv.style.display = 'none';
    }
}

// Close modal when clicking outside
window.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
    }
});
