# Pulse Bank - PHP Version

A complete full-stack banking website built with **PHP and MySQL** - no Node.js required!

## ⚡ Quick Setup

### Step 1: Edit Database Configuration

Open `config/database.php` and update with your MySQL credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_mysql_username');
define('DB_PASS', 'your_mysql_password');
define('DB_NAME', 'your_database_name');
```

**How to get credentials:**
1. Login to cPanel
2. Go to "MySQL Databases"
3. Create database and user
4. Note the FULL names (includes cPanel username prefix)
5. Example: If cPanel username is `john`, database will be `john_pulse_bank`

### Step 2: Test Database Connection

Upload `test-connection.php` to your server and open in browser:
```
http://yourdomain.com/test-connection.php
```

This will show you exactly what's wrong if there are any issues.

### Step 3: Setup Database (Optional)

Run `setup-database.php` once to create tables:
```
http://yourdomain.com/setup-database.php
```

Or tables will be created automatically on first use.

### Step 4: Upload Files

Upload all files to your web server root directory.

### Step 5: Access Website

Open your website - it should work!

## 🔑 Default Admin Login

- **Email:** admin@pulsebank.com
- **Password:** admin123

⚠️ **Change this password immediately after first login!**

## 📁 Project Structure

```
├── *.html                     (All website pages)
├── css/style.css              (Styles)
├── js/                        (JavaScript files)
├── images/                    (Image files)
├── api/                       (PHP API)
│   ├── auth.php
│   ├── user.php
│   └── admin.php
├── config/
│   └── database.php           (EDIT THIS!)
├── test-connection.php        (Test database)
├── setup-database.php         (Setup tables)
└── .htaccess                  (Apache config)
```

## 🔧 Troubleshooting

**Blank pages?**
1. Upload `test-connection.php` and check errors
2. Verify database credentials in `config/database.php`
3. Check PHP error logs in cPanel

**Database errors?**
- Run `test-connection.php` - shows detailed error messages
- Verify username/password in cPanel
- Make sure database exists
- Check user has ALL PRIVILEGES on database

**Still problems?**
- Contact your hosting support
- Check PHP error logs
- Verify PHP version is 7.4 or higher

---

**Ready to deploy!** Just upload all files and configure database credentials. 🚀
