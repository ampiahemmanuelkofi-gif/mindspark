# MindSpark Academy - Quick Start Guide

## System Setup Complete ✅

Your LMS/CMS platform is now fully configured and ready for development. Here's how to get started:

---

## 🚀 GETTING STARTED

### 1. Start XAMPP Services
```bash
# Start Apache and MySQL
- Open XAMPP Control Panel
- Click "Start" on Apache
- Click "Start" on MySQL
```

### 2. Access the Admin Panel
```
URL: http://localhost/mind/admin/
```

**Default Credentials (Create these first):**
- Email: admin@mindspark.local
- Password: admin123 (change after login)

### 3. Understand the Two-System Architecture

#### Legacy PHP System (`/mind`)
- **Purpose:** Current website, student-facing pages
- **Tech:** PHP 7.4+, Bootstrap 5
- **Pages:**
  - `index.php` - Homepage with dynamic hero section
  - `blog.php` - Blog/news listing
  - `courses.php` - Courses catalog
  - `enroll.php` - Enrollment page
  - `login.php`/`register.php` - Authentication
  - `my-courses.php` - Student dashboard

####Laravel API Backend (`/mind/mindspark`)
- **Purpose:** Data layer and admin API
- **Tech:** Laravel 11, Sanctum, Eloquent ORM
- **API Base:** `http://localhost:8000/api/`
- **Admin Routes:** Protected by `manage-cms` and `manage-courses` gates

---

## 📝 QUICK ADMIN TASKS

### Create a Blog Post
1. Go to `http://localhost/mind/admin/`
2. Log in with admin credentials
3. Click "Blog Posts" in sidebar
4. Click "New Post"
5. Fill in:
   - Title
   - Content (HTML supported)
   - Category
   - Status (Draft/Published)
   - Featured (optional)
6. Click "Create Post"

### Create a Course
1. From admin dashboard, click "Courses"
2. Click "New Course"
3. Fill in course details:
   - Title
   - Description
   - Price
   - Level (Beginner/Intermediate/Advanced)
   - Status
4. Click "Create Course"
5. Add lessons by going to course detail page
6. Create modules for lesson organization

### Manage Categories
1. From admin dashboard, click "Categories"
2. Click "New Category"
3. Enter category name and slug
4. Click "Create Category"
5. Use these when creating blog posts

### Update Hero Section
1. From admin dashboard, click "Hero Section"
2. Edit the homepage banner:
   - Title
   - Subtitle
   - CTA Button Text
   - CTA Button Link
   - Background Image
3. Click "Save"
4. Changes appear immediately on `index.php`

### Create Static Pages
1. From admin dashboard, click "Pages"
2. Click "New Page"
3. Enter:
   - Page Title
   - URL slug
   - Content (HTML supported)
   - Published status
4. Click "Create Page"
5. Access via `/pages/{slug}` or hardcode links

---

## 🔗 API INTEGRATION FOR DEVELOPERS

### Test API Endpoints

**Get All Courses:**
```bash
curl http://localhost:8000/api/courses
```

**Get All Blog Posts:**
```bash
curl http://localhost:8000/api/posts
```

**Get Categories:**
```bash
curl http://localhost:8000/api/categories
```

**Get Hero Sections:**
```bash
curl http://localhost:8000/api/hero-sections
```

### Authenticated Requests

**Get User Profile:**
```bash
curl -H "Authorization: Bearer {token}" \
     http://localhost:8000/api/user
```

**Create Enrollment:**
```bash
curl -X POST http://localhost:8000/api/enrollments \
     -H "Authorization: Bearer {token}" \
     -H "Content-Type: application/json" \
     -d '{"course_id":1,"price_paid":29.99}'
```

---

## 📊 DATABASE INFORMATION

### Legacy Database: `mind`
- **Connection:** localhost, user: root, no password
- **Tables:** courses, users, enrollments, hero_sections, categories, posts, pages, events
- **Used by:** Legacy PHP pages and admin interface

### Laravel Database: `mindspark_db`
- **Connection:** localhost, user: root, no password
- **Tables:** courses, users, lessons, enrollments, certificates, posts, categories, pages, events, hero_sections, modules, gallery_items, settings
- **Used by:** Laravel API backend

### Database Sync
Both databases can coexist. The strategy is:
1. Legacy PHP uses `mind` database for backward compatibility
2. New features use `mindspark_db` (Laravel)
3. Gradually migrate to Laravel-only architecture

---

## 🔧 COMMON TASKS

### Add Seed Data to Legacy Database
```bash
# Access via browser
http://localhost/mind/seed-data.php

# Or via command line
php /mind/seed-data.php
```

### Start Laravel Development Server
```bash
cd /mind/mindspark
php artisan serve --host=localhost --port=8000
```

### Access Laravel Tinker
```bash
cd /mind/mindspark
php artisan tinker

# Examples:
# App\Models\Course::count()
# App\Models\User::first()
# App\Models\Post::all()
```

### Run Database Migrations
```bash
cd /mind/mindspark
php artisan migrate  # Run pending migrations
php artisan migrate:fresh --seed  # Reset and seed
```

---

## 🎨 CUSTOMIZATION GUIDE

### Update Site Name/Settings
1. Go to admin dashboard
2. Click "Settings" (if available)
3. Update:
   - Site name
   - Site email
   - Default language
   - etc.

### Brand Customization
- **logo:** Place in `/assets/img/logo.png`
- **favicon:** `/assets/favicon.ico`
- **CSS:** `/assets/css/style.css`
- **Colors:** Edit CSS variables in style.css

### Email Configuration
In `/mind/mindspark/.env`:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@mindspark.local"
```

---

## 🔐 SECURITY CHECKLIST

Before going live:
- [ ] Change admin password
- [ ] Set strong APP_KEY in .env
- [ ] Enable HTTPS
- [ ] Configure email properly
- [ ] Set up backups
- [ ] Review CORS settings in Laravel
- [ ] Add rate limiting to API
- [ ] Remove debug mode (APP_DEBUG=false)
- [ ] Test all user roles and permissions

---

## 📞 TROUBLESHOOTING

### "Cannot connect to database"
1. Ensure MySQL is running in XAMPP
2. Check database name matches .env file
3. Verify credentials (default: root, no password)

### "404 Not Found" on admin pages
1. Ensure Apache is running
2. Check the URL format: `http://localhost/mind/admin/...`
3. Verify files exist in `/admin/` directory

### "Could not open input file" artisan error
1. Navigate to correct directory: `cd c:\xampp\htdocs\mind\mindspark`
2. Ensure `artisan` file exists
3. Use full PHP path if needed: `php artisan ...`

### API returning 401 Unauthorized
1. Check that Sanctum token is included: `Authorization: Bearer {token}`
2. Verify token hasn't expired
3. Check that user has correct role/gate

### Blog posts not showing
1. Ensure you're querying the new `posts` table, not `blog_posts`
2. Check post status is `published`
3. Verify category relationship is working

---

## 📚 DIRECTORY GUIDE

```
c:\xampp\htdocs\mind\
├── admin/                    # Admin interface
│   ├── blog.php             # Blog management
│   ├── courses.php          # Course management
│   ├── categories.php       # Category management
│   └── includes/            # Admin templates
│
├── mindspark/               # Laravel API backend
│   ├── app/
│   │   ├── Http/Controllers/Api/    # API controllers
│   │   ├── Models/                   # Eloquent models
│   │   └── Policies/                 # Authorization policies
│   ├── database/
│   │   ├── migrations/               # DB schema
│   │   └── seeders/                  # Seed data
│   ├── routes/
│   │   ├── api.php                   # API routes
│   │   └── web.php                   # Web routes
│   └── .env                          # Configuration
│
├── config/
│   └── db.php               # Legacy database config
│
├── includes/
│   ├── functions.php        # Helper functions
│   ├── header.php           # Page header
│   └── footer.php           # Page footer
│
├── assets/
│   ├── css/
│   ├── js/
│   └── img/
│
├── index.php                # Homepage
├── blog.php                 # Blog listing
├── courses.php              # Courses listing
├── course-detail.php        # courseimestamp details
├── blog-detail.php          # Post details
├── enroll.php               # Enrollment page
├── login.php                # Student login
├── register.php             # Student registration
├── my-courses.php           # Student dashboard
├── logout.php               # Logout
└── SYSTEM_STATUS.md         # This systems status document
```

---

## ✅ NEXT STEPS

1. **Create admin user** 2. **Populate content** - Create courses, posts, pages
3. **Test all pages** - Verify functionality
4. **Build frontend** - Create Next.js interface (optional)
5. **Set up payments** - Integrate Stripe
6. **Deploy** - Move to production server

---

## 📈 PERFORMANCE TIPS

1. **Enable query caching** - Use Redis for session/cache
2. **Use pagination** - Set 12 items per page
3. **Optimize images** - Compress before uploading
4. **Enable gzip** - Compress HTTP responses
5. **Use CDN** - For static assets
6. **Database indexes** - Already configured in migrations

---

## 👥 USER ROLES

### Admin
- Can manage courses, posts, pages, events
- Can manage users and roles
- Can view analytics
- Full system access

### Instructor
- Can create and manage own courses
- Can view student progress
- Cannot manage other instructors' courses

### Student
- Can enroll in courses
- Can track progress
- Can submit reviews
- Can download certificates

---

**System Status:** ✅ READY FOR USE  
**Last Updated:** March 12, 2026  
**Support:** This is a custom Laravel-PHP hybrid system. Refer to Laravel and PHP documentation for detailed support.
