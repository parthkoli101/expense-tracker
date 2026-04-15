# SpendWise – Expense Tracker

A **full-stack Expense Tracker** built with PHP, MySQL, HTML, CSS, and JavaScript.  
Features: User auth (register/login/logout), expense CRUD, search & filters, dashboard analytics.

---

## 📁 Project Structure

```
expense-tracker/
├── index.php              # Landing page
├── login.php              # Login
├── register.php           # Registration
├── logout.php             # Logout
├── dashboard.php          # Dashboard
├── expenses.php           # Expense list + filter/sort
├── add_expense.php        # Add new expense
├── edit_expense.php       # Edit expense
├── delete_expense.php     # Delete expense
├── profile.php            # User profile & password change
├── .htaccess              # Apache config
├── config/
│   └── db.php             # PDO database connection
├── includes/
│   ├── auth_check.php     # Session guard
│   ├── helpers.php        # Flash, sanitize, format helpers
│   ├── header.php         # Shared nav/sidebar
│   └── footer.php         # Shared footer
├── assets/
│   ├── css/style.css      # Full UI stylesheet
│   ├── js/script.js       # Frontend interactions
│   └── images/favicon.svg
└── database/
    └── expense_tracker.sql  # Database schema + sample data
```

---

## 🗄️ Database Schema

Two tables only:
- **users** – id, full_name, email, password, created_at
- **expenses** – id, user_id (FK), title, amount, category, payment_method, expense_date, note, created_at, updated_at

---

## 🖥️ Run Locally with XAMPP / WAMP

### Prerequisites
- XAMPP or WAMP installed
- PHP 8.0+ and MySQL 5.7+

### Steps

1. **Copy project files**  
   Place the `expense-tracker/` folder in `C:\xampp\htdocs\` (XAMPP) or `C:\wamp\www\` (WAMP).

2. **Start Apache and MySQL** via XAMPP/WAMP Control Panel.

3. **Create the database**  
   Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin)  
   → Click **Import** → Select `database/expense_tracker.sql` → Click **Go**

4. **Configure DB credentials** in `config/db.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'expense_tracker');
   define('DB_USER', 'root');
   define('DB_PASS', '');           // your XAMPP MySQL password
   ```

5. **Open in browser**  
   [http://localhost/expense-tracker/](http://localhost/expense-tracker/)

### Demo Credentials
| Email | Password |
|---|---|
| alice@example.com | Test@1234 |
| bob@example.com | Test@1234 |

---

## ☁️ Deploy on AWS EC2 (Ubuntu 22.04)

### 1. Launch EC2 Instance
- AMI: **Ubuntu 22.04 LTS**
- Instance type: `t2.micro` (Free Tier)
- Security Group: Open **port 22** (SSH) and **port 80** (HTTP)
- Generate/use a key pair (`.pem` file)

---

### 2. Connect via SSH

```bash
ssh -i your-key.pem ubuntu@<YOUR_EC2_PUBLIC_IP>
```

---

### 3. Update System

```bash
sudo apt update && sudo apt upgrade -y
```

---

### 4. Install Apache

```bash
sudo apt install apache2 -y
sudo systemctl enable apache2
sudo systemctl start apache2
```

Test: Visit `http://<YOUR_EC2_PUBLIC_IP>` – Apache default page should show.

---

### 5. Install PHP 8.1

```bash
sudo apt install php8.1 libapache2-mod-php8.1 php8.1-mysql php8.1-mbstring php8.1-xml -y
sudo systemctl restart apache2
```

---

### 6. Install MySQL

```bash
sudo apt install mysql-server -y
sudo mysql_secure_installation
# Follow prompts: set root password, remove anonymous users, disable remote root login
```

---

### 7. Create Database & Import Schema

```bash
sudo mysql -u root -p
```

Inside MySQL shell:
```sql
CREATE DATABASE expense_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'spendwise'@'localhost' IDENTIFIED BY 'StrongPass@123';
GRANT ALL PRIVILEGES ON expense_tracker.* TO 'spendwise'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Import the schema:
```bash
sudo mysql -u spendwise -p expense_tracker < /var/www/html/expense-tracker/database/expense_tracker.sql
```

---

### 8. Upload Project Files

**Option A – SCP from local machine:**
```bash
scp -i your-key.pem -r ./expense-tracker ubuntu@<EC2_IP>:/var/www/html/
```

**Option B – Git clone (if repo is on GitHub):**
```bash
cd /var/www/html
sudo git clone https://github.com/yourusername/expense-tracker.git
```

---

### 9. Configure Database Connection

```bash
sudo nano /var/www/html/expense-tracker/config/db.php
```

Update:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'expense_tracker');
define('DB_USER', 'spendwise');
define('DB_PASS', 'StrongPass@123');
```

---

### 10. Set File Permissions

```bash
sudo chown -R www-data:www-data /var/www/html/expense-tracker
sudo chmod -R 755 /var/www/html/expense-tracker
sudo chmod -R 644 /var/www/html/expense-tracker/assets
```

---

### 11. Enable Apache mod_rewrite

```bash
sudo a2enmod rewrite
```

Edit Apache config:
```bash
sudo nano /etc/apache2/sites-available/000-default.conf
```

Add inside `<VirtualHost *:80>`:
```apache
DocumentRoot /var/www/html/expense-tracker
<Directory /var/www/html/expense-tracker>
    AllowOverride All
    Require all granted
</Directory>
```

Restart Apache:
```bash
sudo systemctl restart apache2
```

---

### 12. Test the Application

Open browser: `http://<YOUR_EC2_PUBLIC_IP>`

You should see the **SpendWise landing page** ✅

---

## 🔒 Security Best Practices Used

| Practice | Implementation |
|---|---|
| Password hashing | `password_hash()` with BCRYPT cost=12 |
| Password verification | `password_verify()` |
| Prepared statements | PDO with named/positional params everywhere |
| XSS prevention | `htmlspecialchars()` / `h()` on all output |
| Session fixation | `session_regenerate_id(true)` on login |
| Input whitelisting | `inAllowed()` for category, payment method, sort |
| Ownership check | `WHERE user_id = ?` on all expense queries |
| Secure logout | Session cleared + cookie invalidated |
| Apache hardening | `.htaccess`: X-Frame-Options, nosniff, indexes off |
| SQL injection | Zero raw values in queries – 100% parameterized |

---

## 💡 Additional Notes

- Change `DB_USER` and `DB_PASS` in `config/db.php` before production deployment.
- For HTTPS, install a free SSL cert via [Let's Encrypt / Certbot](https://certbot.eff.org/).
- For a custom domain, point your A record to the EC2 Elastic IP.





to start in terminal

cd expense-tracker
php -S localhost:8000

