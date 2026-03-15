# MindSpark Courses - Online Learning Platform

A complete learning management system built with PHP, MySQL, and Bootstrap 5 for XAMPP.

## 🚀 Quick Start

### 1. Start XAMPP
- Open XAMPP Control Panel
- Start **Apache** and **MySQL**

### 2. Import Database
- Open phpMyAdmin: `http://localhost/phpmyadmin`
- Create database: `mindspark_db`
- Import file: `database.sql`

### 3. Access Platform
- **Website**: `http://localhost/mind/`
- **Admin Panel**: `http://localhost/mind/admin/`

## 🔑 Demo Credentials

### Student Account
- Email: `demo@example.com`
- Password: `demo123`

### Admin Account
- Username: `admin`
- Password: `admin123`

## ✨ Features

### Public Features
- 🏠 Modern homepage with featured courses
- 📚 Course browsing with search and filters
- 📖 Detailed course pages with tabs
- 👤 User registration and authentication
- 🎓 Student dashboard with progress tracking
- ✅ Course enrollment system

### Admin Features
- 📊 Analytics dashboard
- ➕ Add/Edit/Delete courses
- 👥 Student management
- 📋 Enrollment tracking
- 🔍 Search and filter functionality

## 🛡️ Security

- ✅ Password hashing (bcrypt)
- ✅ SQL injection prevention (PDO)
- ✅ XSS protection
- ✅ CSRF tokens
- ✅ Session security

## 📱 Responsive Design

- Mobile-friendly (< 768px)
- Tablet optimized (768px - 992px)
- Desktop enhanced (> 992px)

## 🎨 Tech Stack

- **Backend**: PHP 8.x
- **Database**: MySQL 8.x
- **Frontend**: Bootstrap 5.3, HTML5, CSS3
- **JavaScript**: jQuery
- **Icons**: Font Awesome 6.x
- **Server**: Apache (XAMPP)

## 📂 File Structure

```
mind/
├── config/          # Database configuration
├── includes/        # Common components
├── assets/          # CSS, JS, images
├── admin/           # Admin panel
├── *.php            # Public pages
└── database.sql     # Database schema
```

## 📖 Documentation

See [walkthrough.md](walkthrough.md) for detailed documentation including:
- Complete installation guide
- Feature descriptions
- Testing procedures
- Troubleshooting tips

## 🎯 Sample Data

The platform includes 4 sample courses:
1. Complete Graphic Design Masterclass (AED 299)
2. AI Tools for Professionals (AED 249)
3. Advanced Photoshop Techniques (AED 199)
4. Career Development Bootcamp (AED 179)

## 🔧 Troubleshooting

**Database Error?**
- Ensure MySQL is running
- Verify database name is `mindspark_db`

**Pages Not Loading?**
- Check Apache is running
- Verify files are in `c:\xampp\htdocs\mind\`

**Styles Missing?**
- Check internet connection (CDN)
- Clear browser cache

## 📞 Support

For issues or questions, refer to the comprehensive walkthrough documentation.

---

**Built for MindSpark Courses, Dubai** 🇦🇪

*Ready for XAMPP deployment!*
