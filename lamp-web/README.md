# Campus Feedback System - LAMP Stack Deployment Guide

A lightweight, secure, and full-stack web application built to collect, store, and display student feedback on academic courses, campus facilities, and university events.

---

## 1. Technology Stack Overview

| Component | Technology | Version | Purpose |
|---|---|---|---|
| **OS / Platform** | **Linux (Ubuntu)** | 22.04 LTS / 24.04 LTS | Operating System |
| **Web Server** | **Apache HTTP Server** | 2.4+ (`apache2`) | HTTP Request Dispatching & Static File Serving |
| **Database** | **MySQL Server** | 8.0+ | Relational Persistence & Structured Queries |
| **Backend** | **PHP** | 8.3+ | Server-Side Logic & Prepared Statements |
| **Frontend** | **HTML5 & Pure CSS3** | Modern Standards | Responsive UI (Zero External JS/CSS Frameworks) |

---

## 2. Project Directory Structure

```text
lamp-web/
├── css/
│   └── style.css       # Custom responsive stylesheet (no external CDN or framework)
├── db.php              # PDO database connection handler with error diagnostics
├── index.php           # Main web application (form, validation, listing & stats)
├── README.md           # Step-by-step Ubuntu LAMP deployment instructions
└── schema.sql          # MySQL database & table creation script with sample seed data
```

---

## 3. Ubuntu LAMP Deployment (Step-by-Step)

Follow these exact steps in your Ubuntu terminal.

### Step 1: Update System Packages

```bash
sudo apt update && sudo apt upgrade -y
```

---

### Step 2: Install Apache HTTP Server

1. Install Apache:
   ```bash
   sudo apt install -y apache2
   ```

2. Enable and start the Apache service:
   ```bash
   sudo systemctl enable apache2
   sudo systemctl start apache2
   ```

3. Verify Apache is running:
   ```bash
   sudo systemctl status apache2 --no-pager
   ```

4. *(Optional)* If UFW firewall is active, allow HTTP/HTTPS traffic:
   ```bash
   sudo ufw allow "Apache Full"
   ```

---

### Step 3: Install MySQL 8 Server

1. Install MySQL:
   ```bash
   sudo apt install -y mysql-server
   ```

2. Enable and start MySQL service:
   ```bash
   sudo systemctl enable mysql
   sudo systemctl start mysql
   ```

3. Verify MySQL service status:
   ```bash
   sudo systemctl status mysql --no-pager
   ```

4. *(Optional but Recommended)* Run the security script:
   ```bash
   sudo mysql_secure_installation
   ```

---

### Step 4: Install PHP 8.3 and Required Modules

#### Option A: On Ubuntu 24.04 LTS (PHP 8.3 is the default)
```bash
sudo apt install -y php php-mysql libapache2-mod-php php-mbstring
```

#### Option B: On Ubuntu 22.04 LTS (Install PHP 8.3 via Ondřej Surý PPA)
```bash
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3 php8.3-mysql libapache2-mod-php8.3 php8.3-mbstring
```

#### Verify PHP Installation:
```bash
php -v
```
*(Ensure the output shows PHP 8.3.x)*

#### Restart Apache to Load the PHP Module:
```bash
sudo systemctl restart apache2
```

---

### Step 5: Create Database and Dedicated MySQL User

Log into the MySQL console as root:
```bash
sudo mysql
```

Execute the following SQL commands (replace `your_secure_password` with your strong password):

```sql
-- Create database with UTF-8 support
CREATE DATABASE IF NOT EXISTS campus_feedback CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Create a dedicated application user
CREATE USER IF NOT EXISTS 'campus_user'@'localhost' IDENTIFIED BY 'your_secure_password';

-- Grant privileges to the application database
GRANT ALL PRIVILEGES ON campus_feedback.* TO 'campus_user'@'localhost';

-- Apply changes and exit
FLUSH PRIVILEGES;
EXIT;
```

---

### Step 6: Import the Database Schema and Sample Data

Navigate to the directory where `lamp-web` is located and import `schema.sql`:

```bash
mysql -u campus_user -p campus_feedback < schema.sql
```
*(When prompted, enter the password configured in Step 5)*

#### Verify the Table and Seed Data:
```bash
mysql -u campus_user -p campus_feedback -e "SELECT id, student_name, category, rating, comments FROM feedback;"
```

---

### Step 7: Deploy Application Files to Apache Web Root

1. Copy the `lamp-web` folder to `/var/www/html/`:
   ```bash
   sudo cp -r lamp-web /var/www/html/lamp-web
   ```

2. Set proper ownership and file permissions:
   ```bash
   # Assign ownership to Apache web user (www-data)
   sudo chown -R www-data:www-data /var/www/html/lamp-web

   # Set directory and file permissions
   sudo find /var/www/html/lamp-web -type d -exec chmod 755 {} \;
   sudo find /var/www/html/lamp-web -type f -exec chmod 644 {} \;
   ```

---

### Step 8: Configure Database Credentials

Configure your database password using one of two methods:

#### Method A: Using a local `.env` file (Recommended)
Create `/var/www/html/lamp-web/.env`:
```bash
sudo cp .env.example /var/www/html/lamp-web/.env
sudo nano /var/www/html/lamp-web/.env
```
Set your credentials:
```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=campus_feedback
DB_USER=campus_user
DB_PASS=your_secure_password
```

#### Method B: Direct in `db.php`
Edit `/var/www/html/lamp-web/db.php`:
```bash
sudo nano /var/www/html/lamp-web/db.php
```

---

### Step 9: Configure Apache VirtualHost (Optional)

By default, the application is accessible at:
```text
http://<your-server-ip>/lamp-web/
# or locally:
http://localhost/lamp-web/
```

To configure a dedicated VirtualHost:
1. Create a configuration file:
   ```bash
   sudo nano /etc/apache2/sites-available/campus-feedback.conf
   ```

2. Add the following configuration:
   ```apache
   <VirtualHost *:80>
       ServerAdmin webmaster@localhost
       DocumentRoot /var/www/html/lamp-web

       <Directory /var/www/html/lamp-web>
           Options -Indexes +FollowSymLinks
           AllowOverride All
           Require all granted
           DirectoryIndex index.php index.html
       </Directory>

       ErrorLog ${APACHE_LOG_DIR}/campus_feedback_error.log
       CustomLog ${APACHE_LOG_DIR}/campus_feedback_access.log combined
   </VirtualHost>
   ```

3. Enable the site and restart Apache:
   ```bash
   sudo a2ensite campus-feedback.conf
   sudo systemctl reload apache2
   ```

---

## 4. Verification and Testing

1. Open your web browser and navigate to:
   ```text
   http://localhost/lamp-web/
   # or http://<your-server-ip>/lamp-web/
   ```

2. **Verify Functionality:**
   - **Analytical Cards:** View the pre-seeded total submissions, average rating, and category breakdown.
   - **Submit Form:**
     - Enter Student Name: e.g. `Alexander Bell`
     - Select Category: e.g. `Course`
     - Choose Rating: e.g. `5 Stars - Excellent`
     - Enter Comments: `CS302 database query optimization lab was very helpful.`
     - Click **Submit Feedback**.
   - **Verification:**
     - A green success message appears: *"Thank you, Alexander Bell! Your feedback has been recorded successfully."*
     - The new feedback immediately appears at the top of the **Recent Submissions** list.
     - The summary statistics automatically update.
     - Refreshing the browser page does **not** duplicate the submission (due to the Post/Redirect/Get design pattern).

3. **Verify Input Validation:**
   - Leave the name empty or enter fewer than 5 characters in comments to verify client and server-side validation messages.

---

## 5. Security & Engineering Best Practices

- **SQL Injection Prevention:** All database operations utilize PHP PDO with prepared statements and parameter binding (`PDO::prepare()` & `$stmt->execute()`).
- **Cross-Site Scripting (XSS) Prevention:** All user-supplied data rendered on the page is sanitized using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Duplicate Resubmission Prevention:** Uses the Post/Redirect/Get (PRG) pattern with session flash messaging.
- **Principle of Least Privilege:** Uses a dedicated MySQL user (`campus_user`) limited strictly to the `campus_feedback` database.
- **Zero Third-Party Dependencies:** Zero npm, Composer, React, Vue, jQuery, or Bootstrap dependencies—100% native LAMP compliance.

---

## 6. Troubleshooting Common Issues

| Issue | Cause | Solution |
|---|---|---|
| **"Database connection is currently unavailable"** | MySQL service stopped or credentials incorrect | Run `sudo systemctl status mysql`. Verify user credentials in `.env` or `db.php` match those created in MySQL. |
| **Apache shows raw PHP code instead of executing** | `libapache2-mod-php` not installed or enabled | Run `sudo apt install libapache2-mod-php && sudo a2enmod php8.3 && sudo systemctl restart apache2`. |
| **HTTP 403 Forbidden** | Incorrect file permissions | Run `sudo chown -R www-data:www-data /var/www/html/lamp-web` and `sudo chmod -R 755 /var/www/html/lamp-web`. |
| **Inspect Server Error Logs** | PHP or Apache runtime error | View logs with `sudo tail -n 50 -f /var/log/apache2/error.log`. |
