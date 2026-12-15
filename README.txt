====================================================
  DIGITAL BUSINESS HUB — Setup Instructions
====================================================

REQUIREMENTS:
- XAMPP (Apache + MySQL + PHP 8.x)

SETUP STEPS:
1. Copy the "digital_business_hub" folder to:
   C:\xampp\htdocs\

2. Open phpMyAdmin:
   http://localhost/phpmyadmin

3. Create a new database named:
   digital_business_hub

4. Click the database → Import tab
   → Choose file: database.sql → Go

5. Open the project:
   http://localhost/digital_business_hub/frontend/index.html

====================================================
  LOGIN CREDENTIALS
====================================================

ADMIN:
  URL:      http://localhost/digital_business_hub/backend/admin-dashboard.php
  Email:    (use the admin account you created via admin-setup.php)

STUDENT:
  Register at: http://localhost/digital_business_hub/frontend/register.html
  Select: Student → fill details → Create Account

COMPANY:
  Register at: http://localhost/digital_business_hub/frontend/register.html
  Select: Company → fill details → Create Account

====================================================
  DATABASE
====================================================

  Host:     localhost
  Database: digital_business_hub
  Username: root
  Password: (empty — no password needed)

====================================================
  PROJECT STRUCTURE
====================================================

  frontend/   → HTML pages (public website)
  backend/    → PHP pages (dashboards, APIs)
  upload/     → Uploaded files (CVs, photos)
  database.sql → Database export

====================================================
  Digital Business Hub © 2026
====================================================
