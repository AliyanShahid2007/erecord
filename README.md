# E Record System
[![PHP](https://img.shields.io/badge/PHP-5.6%2B-blue)](https://www.php.net/) [![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-brightgreen)](https://www.mysql.com/)

**Multi Coaching Center Management Platform** - Complete web-based system for managing multiple coaching centers with role-based access for Super Admin, Coaching Admin, Teachers, Students, and Parents.

## 🚀 Features

### Super Admin
- Manage multiple coaching centers (add/edit/delete)
- Coaching profiles, logos, settings
- Global activity logs
- System settings & profile management
- Subscription management for coachings

### Coaching Admin
- Complete student management (CRUD, profiles, admission numbers)
- Teacher management (CRUD, credentials)
- Courses & Subjects management
- Timetable scheduling
- Attendance tracking
- Fee collection & receipts
- Exam management & results
- Assignment management
- Study materials upload/download
- Reports & analytics
- Notifications system
- Parent management

### Teachers
- Student attendance marking
- Assignment creation & management
- Study materials upload
- Result entry & grading
- Timetable view
- Student list & profiles
- Dashboard with quick stats

### Students
- Personal dashboard & profile (ID card)
- Attendance history
- Fee status
- Exam results & grades
- Assignments & materials download
- Timetable
- Materials library

### Parents
- Multiple students management
- Attendance tracking
- Fee payments & receipts
- Results & report cards
- Timetable
- Notifications
- Teacher & admin communication

### General Features
- Role-based authentication & authorization
- File uploads (materials, photos, receipts)
- API endpoints for dynamic operations
- Activity logging & audit trails
- Cron jobs for automation
- Subscription expiry handling
- Print-friendly reports & ID cards

## 🛠 Tech Stack
- **Backend**: PHP 7+ (procedural/OOP mix)
- **Database**: MySQL 5.7+
- **Server**: PHP Built-in Server (with PM2 for production)
- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Icons**: Font Awesome 6
- **Deployment**: PM2 for process management
- **File Storage**: Server filesystem (`assets/uploads/`)

## 📦 Quick Setup (Development)

1. **Clone/Download** the project
2. **Database Setup**:
   ```sql
   CREATE DATABASE erecord_system;
   ```
   Import SQL files:
   ```bash
   mysql -u root -p erecord_system < erecord_system.sql
   mysql -u root -p erecord_system < system_notifications.sql
   ```

3. **Configuration**:
   Edit `config/database.php` if needed (defaults: localhost/root/no-password/erecord_system)

4. **Run Server**:
   ```bash
   # Development (port 3000)
   cd d:/erecord
   php -S 0.0.0.0:3000 router.php
   
   # Or Production with PM2 (install PM2 globally: npm i -g pm2)
   pm2 start ecosystem.config.cjs
   pm2 save
   ```

5. **Access**: http://localhost:3000

## 🔑 Default Login Credentials

| Role          | Email                     | Password    |
|---------------|---------------------------|-------------|
| Super Admin  | admin@super.com          | password   |
| Coaching Admin | admin@excelacademy.com  | password   |
| Teacher      | teacher@test.com         | teacher123 |
| Student      | student@test.com         | student123 |
| Parent       | parent@test.com          | parent123  |

*New users get auto-generated credentials with defaults above. Users can change passwords after login.*

## 📁 Project Structure
```
d:/erecord/
├── index.php              # Login page
├── router.php             # URL router
├── config/                # Database config
├── includes/              # Auth, helpers, layout
├── assets/                # CSS, JS, Images, Uploads
├── api/                   # REST API endpoints
├── cron/                  # Automated jobs
├── super_admin/           # Super admin panel
├── coaching_admin/        # Coaching management
├── teacher/               # Teacher dashboard
├── student/               # Student portal
├── parent/                # Parent portal
├── *.sql                  # Database schema
└── README.md              # You're reading it!
```

## 🖥 Screenshots
*(Add screenshots of dashboards here)*

## 🚀 Production Deployment
1. Update `config/database.php` with production DB credentials
2. Adjust `ecosystem.config.cjs` (cwd, ports, log paths)
3. Secure uploads: Set proper permissions on `assets/uploads/`
4. Setup cron for `cron/run.php`
5. Use HTTPS reverse proxy (Nginx/Apache)
6. PM2 ecosystem:
   ```bash
   pm2 start ecosystem.config.cjs --env production
   pm2 startup
   pm2 save
   ```

## 🔒 Security Notes
- Passwords hashed with `password_hash()`
- SQL prepared statements (PDO/MySQLi)
- Session-based auth with role checks
- File upload validation (type/size)
- CSRF protection recommended (add tokens)

## 📈 Database
Main tables: `users`, `coachings`, `students`, `teachers`, `courses`, `subjects`, `attendance`, `fees`, `exams`, `results`, `timetable`, `activity_logs`, etc.

## 🤝 Contributing
1. Fork the repo
2. Create feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit changes (`git commit -m 'Add some AmazingFeature'`)
4. Push (`git push origin feature/AmazingFeature`)
5. Open Pull Request

## 📄 License
MIT License - See `LICENSE` file (create if needed).

## 🙏 Support
- Found a bug? [Open an issue](https://github.com/yourusername/erecord/issues)
- Feature request? Comment below!
- Questions? Check FIXES_SUMMARY.md or database schema.

**Built with ❤️ for coaching institutes. Managed by Super Admin across multiple centers.**

