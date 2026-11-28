# ITOM_A2 - Campus Feedback System (LAMP Stack)

[![Target Repository](https://img.shields.io/badge/GitHub-gokkul--ks%2FITOM__A2-blue?logo=github)](https://github.com/gokkul-ks/ITOM_A2.git)
[![Stack](https://img.shields.io/badge/Stack-LAMP-orange)](#technology-stack)
[![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql)](https://www.mysql.com/)
[![Apache](https://img.shields.io/badge/Apache-2.4-D22128?logo=apache)](https://httpd.apache.org/)

A full-stack, secure, web-based **Campus Feedback System** deployed on the **LAMP** (Linux, Apache, MySQL, PHP) stack. Built using pure HTML5, CSS3, vanilla PHP 8.3 with PDO prepared statements, and MySQL 8, without any external JavaScript frameworks, npm dependencies, or heavy backend frameworks.

---

## 1. Assignment Objectives & Requirements

- **Task**: Take a full-stack application and deploy it in the LAMP stack (Linux, Apache, MySQL, and PHP).
- **Frontend**: Semantic HTML5 and pure CSS3 (clean, responsive, academic portal layout).
- **Backend**: Vanilla PHP 8.3 using native PDO prepared statements for all database operations.
- **Database**: MySQL 8.0+ with UTF-8 character encoding (`utf8mb4`).
- **Web Server**: Apache HTTP Server 2.4+.
- **Zero Third-Party Libraries**: No React, Vue, jQuery, Node.js, Laravel, or Bootstrap.
- **Security-First**: Protection against SQL Injection (prepared statements), Cross-Site Scripting (XSS escaping), and duplicate submissions (Post/Redirect/Get pattern).

---

## 2. Repository Layout

```text
ITOM_A2/
├── .env.example              # Template for environment variables and DB credentials
├── .gitignore                # Comprehensive ignore rules (OS, IDE, logs, secrets)
├── README.md                 # Assignment documentation & repository overview
└── lamp-web/                 # Deployable LAMP web application
    ├── css/
    │   └── style.css         # Pure CSS3 stylesheet (modern, responsive card UI)
    ├── db.php                # PDO database connection handler with .env & fallback support
    ├── index.php             # Full-stack application (form, validation, listing & stats)
    ├── README.md             # Detailed Ubuntu LAMP deployment guide
    └── schema.sql            # MySQL database & table creation script with sample seed data
```

---

## 3. Technology Stack

| Layer | Component | Specification |
|---|---|---|
| **Operating System** | Linux | Ubuntu 22.04 LTS / 24.04 LTS |
| **Web Server** | Apache | Apache HTTP Server 2.4+ (`apache2`) |
| **Database** | MySQL | MySQL Server 8.0+ (`mysql-server`) |
| **Backend** | PHP | PHP 8.3 (`libapache2-mod-php`, `php-mysql`, `php-mbstring`) |
| **Frontend** | HTML5 / CSS3 | Modern, semantic, accessible, zero external dependencies |

---

## 4. Key Functional Features

1. **Feedback Submission Form**:
   - **Student Full Name**: Text input with client and server-side length validation (2–100 characters).
   - **Feedback Category**: Selection dropdown (`Course`, `Event`, `Facility`, `General Campus`).
   - **Rating (1–5)**: Visual star rating selector (1 to 5 stars).
   - **Comments**: Textarea with character length validation (5–1000 characters).
2. **Database Persistence**:
   - All submissions are safely validated and inserted into MySQL using PHP PDO prepared statements.
3. **Historical Submissions Display**:
   - Displays all submitted feedback in reverse chronological order with student identity, category badges, star ratings, comments, and formatted timestamps.
4. **Analytical Summary Cards**:
   - Real-time aggregate statistics: total submissions, campus-wide average rating, course reviews count, and facilities & events count.
5. **Post/Redirect/Get (PRG) Pattern**:
   - Uses session-based flash notifications and browser redirection to prevent duplicate submissions when the user refreshes the page.

---

## 5. Security & Engineering Best Practices

- **SQL Injection Prevention**: 100% of database interactions (both reads and writes) execute through parameterized prepared statements (`$pdo->prepare()` and `$stmt->execute()`).
- **Cross-Site Scripting (XSS) Prevention**: All dynamic values rendered in HTML are safely escaped with `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`.
- **Credential Safety**:
  - No plaintext production passwords in source control.
  - Database credentials read from environment variables or a local `.env` file (copied from `.env.example`).
  - `.env` and local override files are strictly ignored by `.gitignore`.
- **Database Least Privilege**:
  - Instructions recommend provisioning a dedicated application user (`campus_user`) scoped strictly to the `campus_feedback` database.

---

## 6. Deployment Quick Start (Ubuntu)

For complete, detailed instructions with troubleshooting guides, see [lamp-web/README.md](lamp-web/README.md).

```bash
# 1. Update packages and install LAMP stack components
sudo apt update && sudo apt install -y apache2 mysql-server php php-mysql libapache2-mod-php php-mbstring

# 2. Configure MySQL Database and Dedicated User
sudo mysql -e "CREATE DATABASE IF NOT EXISTS campus_feedback CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER IF NOT EXISTS 'campus_user'@'localhost' IDENTIFIED BY 'your_secure_password';"
sudo mysql -e "GRANT ALL PRIVILEGES ON campus_feedback.* TO 'campus_user'@'localhost'; FLUSH PRIVILEGES;"

# 3. Import Schema and Seed Data
mysql -u campus_user -p campus_feedback < lamp-web/schema.sql

# 4. Deploy web application to Apache document root
sudo cp -r lamp-web /var/www/html/lamp-web
sudo chown -R www-data:www-data /var/www/html/lamp-web
sudo chmod -R 755 /var/www/html/lamp-web

# 5. Access the application in your browser
# http://localhost/lamp-web/  or  http://<server-ip>/lamp-web/
```

---

## 7. License & Credits

- **Course Assignment**: ITOM / SWE Full-Stack Web Deployment
- **Target Repository**: [gokkul-ks/ITOM_A2](https://github.com/gokkul-ks/ITOM_A2.git)
- **Author**: Gokkul KS
