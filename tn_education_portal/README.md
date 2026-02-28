# 🎓 Tamil Nadu Education Portal

A state-of-the-art, comprehensive PHP-based educational platform designed for students in Tamil Nadu. The portal provides seamless access to 1st-12th standard textbooks, government exam preparation resources (TNPSC, TRB, TET), and an advanced AI-powered learning assistant.

---

## 🚀 Key Features

### 🤖 Intelligent AI Tutor (Bilingual)
- **Bilingual Support:** Automatically detects and responds in both **Tamil** and **English**.
- **Context-Aware Learning:** Explains complex concepts, generates study calendars, and provides exam tips.
- **Powered by OpenRouter:** High-performance AI integration with a realistic "thinking" persona.
- **Bilingual Interface:** Toggle between languages for a localized experience.

### � Content Management System
- **Textbooks:** Access 1st-12th standard books with "Read Online" and "Download" functionality.
- **Enhanced Metadata:** Detailed descriptions, language selection, and download tracking.
- **Admin Control:** Full-featured dashboard for managing textbooks, exams, and video content.

### 📝 Exam Preparation Center
- **Government Exams:** Comprehensive details for TNPSC, TET, TRB, and more.
- **Rich Resources:** Integrated syllabus, eligibility criteria, and preparation videos.
- **Live Links:** Direct access to official application portals and important dates.

### 🔐 Security & Communication
- **Bilingual Chat:** Real-time messaging with study buddies (WhatsApp-style).
- **Secure Auth:** Google OAuth 2.0, AJAX login, and OTP-based verification.
- **Role-Based Access:** Strict separation between Admin and Student functionalities.

---

### 🏗️ Application Architecture & Flow

```mermaid
graph TD
    User((User)) --> Login[index.php / Login]
    Login -->|Auth Success| Dash[pages/dashboard.php]
    Login -->|Google OAuth| Google[(Google Auth)]
    
    Dash -->|Browse| Books[pages/textbooks.php]
    Dash -->|Study| AI[pages/ai-tutor.php]
    Dash -->|Prepare| Exams[pages/exams.php]
    Dash -->|Chat| Chat[assets/js/chatbox.js]
    
    AI -->|Request| OpenAI[OpenRouter API]
    Chat -->|AJAX| API[api/chatbox.php]
    API -->|Prompt| OpenAI
    
    Admin((Admin)) --> AdminLogin[index.php]
    AdminLogin -->|Role Check| AdminDash[admin/index.php]
    
    AdminDash -->|Manage| AT[admin/textbooks.php]
    AdminDash -->|Manage| AE[admin/exams.php]
    AdminDash -->|Manage| AV[admin/videos.php]
    
    Books & Exams & AT & AE & AV -->|Data| DB[(MySQL Database)]
    
    style User fill:#f9f,stroke:#333,stroke-width:2px
    style Admin fill:#bbf,stroke:#333,stroke-width:2px
    style DB fill:#f96,stroke:#333,stroke-width:2px
    style OpenAI fill:#6fcf97,stroke:#333,stroke-width:2px
```

## 🛠️ Technology Stack

- **Backend:** PHP 7.4+ (MySQLi / PDO)
- **Database:** MySQL 5.7+ / MariaDB
- **AI Engine:** OpenRouter (Gemini-2.0-Flash-Lite)
- **Frontend:** HTML5, CSS3 (Vanilla), JavaScript (ES6+)
- **Real-time:** AJAX Long Polling / SweetAlert2 / FontAwesome 6

---

## ⚙️ Installation & Setup

### 1. Database Configuration
1. Create a database named `tn_education_portal`.
2. Import `database.sql` into your MySQL server.
3. If upgrading from an older version, run the fix scripts in the `tools/` directory.

### 2. Service Credentials (.env)
Create a `.env` file in the root directory (refer to `.env.example`) and add your credentials:
```env
DB_HOST=localhost
DB_NAME=tn_education_portal
DB_USERNAME=root
DB_PASSWORD=

OPENROUTER_API_KEY=your_key_here
GOOGLE_CLIENT_ID=your_id_here
GOOGLE_CLIENT_SECRET=your_secret_here
```

### 3. Server Configuration (XAMPP/Apache)
To handle large textbook uploads (up to 100MB), you **must** update your `php.ini` file:
1. Open your `php.ini` (XAMPP Control Panel > Apache > Config).
2. Set the following values:
   - `post_max_size = 100M`
   - `upload_max_filesize = 100M`
3. **Restart Apache.**

---

## 📂 Directory Structure

```
tn_education_portal/
├── admin/              # Management Dashboard
├── api/                # AI and Messaging Endpoints
├── assets/             # CSS (Vanilla), JS (ES6), Images
├── includes/           # Config, Helper Functions, EnvLoader
├── pages/              # Hub for Students (Dashboard, Exams, Books)
├── tools/              # Database maintenance scripts
├── uploads/            # PDFs and Cover Images
└── database.sql        # Master Schema
```

---

## 👤 Default Admin Credentials

- **Email:** `admin@tneducation.gov.in`
- **Password:** `admin123`

---

## 🛡️ Security Best Practices
- **Prepared Statements:** Protections against SQL Injection.
- **Sanitization:** Strict XSS filtering on all user inputs.
- **Session Hardening:** Role-based redirection and secure cookie handling.

---

## 🌐 Hosting & Deployment

To host the Tamil Nadu Education Portal, follow these steps:

### Option 1: Shared Hosting (cPanel/Plesk)
1. **Upload Files:** Compress the project folder into a `.zip` and upload it to your `public_html` directory using File Manager or FTP.
2. **Database:** Create a new MySQL Database and User in cPanel. Use PHPMyAdmin to import `database.sql`.
3. **Configuration:** Update the `.env` file with your production database credentials and `APP_URL`.
4. **PHP Version:** Ensure your hosting is running **PHP 7.4 or higher**.
5. **Config Limits:** In cPanel's "Select PHP Version" > "Options", set:
   - `post_max_size = 128M`
   - `upload_max_filesize = 128M`

### Option 2: VPS / Cloud (Ubuntu/Debian)
1. **Install LAMP Stack:**
   ```bash
   sudo apt update
   sudo apt install apache2 mysql-server php libapache2-mod-php php-mysql
   ```
2. **Clone Project:**
   ```bash
   cd /var/www/html
   git clone https://github.com/sriramsanthoshkumar13-bot/tneducationportal.git .
   ```
3. **Set Permissions:**
   ```bash
   sudo chown -R www-data:www-data /var/www/html/uploads
   sudo chmod -R 775 /var/www/html/uploads
   ```
4. **Apache Config:** Enable `mod_rewrite` for clean URLs:
   ```bash
   sudo a2enmod rewrite
   sudo systemctl restart apache2
   ```

### ⚠️ Can I use Netlify or Vercel?
**No.** Netlify and Vercel are for **static websites** (React, Vue, HTML). This project requires a **PHP Server** and a **MySQL Database**.
- Use **Shared Hosting** (Hostinger, Bluehost, Namecheap)
- Use **VPS** (DigitalOcean, AWS)
- Use **Free PHP Hosting** (InfinityFree, 000webhost)
- Use **Cloud App Platforms** (Railway.app, Render.com - requires Docker)

---

**© 2026 Government of Tamil Nadu. All Rights Reserved.**
