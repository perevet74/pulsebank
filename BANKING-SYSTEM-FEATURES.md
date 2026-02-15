# Pulse Insurance Bank - Complete Online Banking System

## 🎯 System Overview

A fully functional online banking system with complete separation between **User** and **Admin** access, built entirely with PHP and MySQL.

---

## 👥 USER FEATURES

### Registration & Login
- **Registration Page** (`register.html`): Users can create accounts with:
  - First Name, Last Name
  - Email (unique)
  - Phone Number
  - Account Type (Checking, Savings, Business)
  - Password (minimum 6 characters)
  
- **Login Page** (`login.html`): Regular users login with email/password
  - Blocks admin access (redirects to admin-login)
  - Session-based authentication
  - Automatic redirect to user dashboard

### User Dashboard (`dashboard.html`)
- **Personal Information Display**:
  - Welcome message with user name
  - Account number display
  - Checking balance
  - Savings balance
  - Total balance

- **Banking Operations**:
  - **Deposit**: Add funds to checking or savings account
  - **Withdraw**: Remove funds from checking or savings account
  - **Transfer**: Transfer funds between accounts or to other users

- **Transaction History**:
  - View all personal transactions
  - See transaction type, amount, description, date, and balance
  - Real-time updates after operations

- **Security**:
  - Only shows user's own data
  - Blocks admin access (redirects to admin dashboard)
  - Session-based authentication

---

## 🔐 ADMIN FEATURES

### Admin Login
- **Admin Login Page** (`admin-login.html`): Separate login for administrators
  - Blocks regular users (redirects to regular login)
  - Only admin accounts can access
  - Direct link: `admin-login.html` (not in navigation)

### Admin Dashboard (`admin-dashboard.html`)
- **Overview Statistics**:
  - Total number of users
  - Total checking balance across all users
  - Total savings balance across all users
  - Total assets (checking + savings)

- **Two Main Tabs**:

#### 1. User Management Tab
- **View All Users**:
  - Complete user list with all details
  - Name, Email, Account Number
  - Checking and Savings balances
  - Account type and join date
  - Role (user/admin)

- **User Actions**:
  - **Manage User**: Full user management interface
  - **View Transaction History**: See all transactions for specific user

#### 2. Activity Monitoring Tab
- **All Transactions**:
  - View every transaction across all users
  - See user name, email, account number
  - Transaction type, description, amount, balance
  - Date and time of each transaction
  - Real-time activity monitoring

### User Management Features
When admin clicks "Manage" on any user:

1. **Balance Management**:
   - **Checking Account Controls**:
     - View current balance
     - Add funds (credit)
     - Debit funds (withdraw)
     - Add description for each operation
   
   - **Savings Account Controls**:
     - View current balance
     - Add funds (credit)
     - Debit funds (withdraw)
     - Add description for each operation

2. **Account Number Management**:
   - View current account number
   - Assign/Update account number manually
   - Generate new unique account number automatically
   - Format: `PULSE` + 10 digits (e.g., PULSE1234567890)

3. **User Information**:
   - View complete user profile
   - Email, account type, role
   - All balance information

4. **Transaction History**:
   - View all transactions for specific user
   - Complete transaction details
   - Date, type, description, amount, balance

---

## 🔒 SECURITY FEATURES

### Access Control
- **User Login** (`login.html`):
  - Only regular users can login
  - Admins are redirected to admin-login
  - Session-based authentication

- **Admin Login** (`admin-login.html`):
  - Only admin accounts can login
  - Regular users are redirected to regular login
  - Separate authentication flow

- **Dashboard Protection**:
  - User dashboard blocks admin access
  - Admin dashboard requires admin role
  - Automatic redirects based on role

### Session Management
- PHP sessions for authentication
- No localStorage for sensitive data
- Secure session cookies
- Automatic logout on unauthorized access

### API Security
- Role-based API access
- Session validation on every request
- Admin-only endpoints protected
- User data isolation

---

## 📁 FILE STRUCTURE

### Frontend Pages
- `index.html` - Homepage (public)
- `about.html` - About page (public)
- `services.html` - Services page (public)
- `contact.html` - Contact page (public)
- `login.html` - **User login** (public)
- `register.html` - **User registration** (public)
- `dashboard.html` - **User dashboard** (protected - users only)
- `admin-login.html` - **Admin login** (public, special access)
- `admin-dashboard.html` - **Admin dashboard** (protected - admins only)

### Backend API
- `api/auth.php` - Authentication (login, register, logout)
- `api/user.php` - User operations (dashboard, transactions, deposit, withdraw, transfer)
- `api/admin.php` - Admin operations (user management, balance control, activity monitoring)

### Configuration
- `config/database.php` - Database configuration
- `.htaccess` - Apache routing and security

### JavaScript
- `js/main.js` - General functionality (dark mode, navigation)
- `js/auth.js` - Authentication handling
- `js/dashboard.js` - User dashboard functionality
- `js/admin-dashboard.js` - Admin dashboard functionality

---

## 🚀 DEFAULT ADMIN ACCOUNT

After database setup, a default admin account is created:

- **Email**: `admin@pulsebank.com`
- **Password**: `admin123`

⚠️ **IMPORTANT**: Change this password immediately after first login!

---

## 💾 DATABASE STRUCTURE

### Users Table
- `id` - Primary key
- `firstName`, `lastName` - User name
- `email` - Unique email address
- `password` - Hashed password
- `phone` - Phone number
- `accountNumber` - Unique account number (PULSE + 10 digits)
- `accountType` - checking, savings, or business
- `balance` - Checking account balance
- `savingsBalance` - Savings account balance
- `role` - user or admin
- `createdAt` - Account creation timestamp

### Transactions Table
- `id` - Primary key
- `userId` - Foreign key to users
- `type` - deposit, withdrawal, transfer, payment
- `amount` - Transaction amount
- `description` - Transaction description
- `balance` - Account balance after transaction
- `date` - Transaction timestamp

---

## 🎨 DESIGN FEATURES

- Modern, responsive design
- Dark/Light mode toggle
- Mobile-friendly interface
- Professional banking UI
- Smooth animations and transitions
- Accessible and user-friendly

---

## ✅ COMPLETE FEATURE LIST

### User Features ✅
- [x] User registration
- [x] User login
- [x] User dashboard
- [x] View balances (checking & savings)
- [x] Deposit funds
- [x] Withdraw funds
- [x] Transfer funds
- [x] Transaction history
- [x] Account number display
- [x] Session-based authentication

### Admin Features ✅
- [x] Separate admin login
- [x] Admin dashboard
- [x] View all users
- [x] View all transactions (activity monitoring)
- [x] Manage user balances (add/debit)
- [x] Assign account numbers
- [x] Generate account numbers
- [x] View user transaction history
- [x] User statistics and analytics
- [x] Complete user management

### Security Features ✅
- [x] Role-based access control
- [x] Session management
- [x] Password hashing
- [x] API authentication
- [x] User data isolation
- [x] Admin-only endpoints
- [x] Automatic redirects

---

## 🎯 HOW IT WORKS

1. **Users** register and login through `login.html` or `register.html`
2. **Users** access their dashboard at `dashboard.html` to manage their accounts
3. **Admins** login through `admin-login.html` (special link, not in navigation)
4. **Admins** access admin dashboard at `admin-dashboard.html` to manage all users
5. **Admins** can:
   - See all users and their balances
   - Add or debit funds from any account
   - Assign or generate account numbers
   - Monitor all activities and transactions
   - View individual user transaction history

---

## 📝 NOTES

- All authentication is session-based (PHP sessions)
- No sensitive data stored in localStorage
- Admin login is separate from user login
- Admin dashboard is not accessible from frontend navigation
- All operations are logged in transactions table
- Account numbers are auto-generated if not assigned
- Balance operations require confirmation
- Complete audit trail of all activities

---

**System is fully functional and ready for production use!** 🚀

