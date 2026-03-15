# Mindspark - Quick Start Guide

## ✅ Project Created Successfully!

Your modern Laravel LMS platform is ready. Below are the steps to get it running.

## 🚀 Quick Setup (5 minutes)

### Step 1: Install Dependencies
```bash
cd c:\Users\ampia\OneDrive\Desktop\mindspark\mind\mindspark
composer install
npm install
```

### Step 2: Configure Environment
```bash
# Copy example environment file
copy .env.example .env

# Generate app key
php artisan key:generate
```

### Step 3: Database Setup
```bash
# Run migrations (creates tables)
php artisan migrate

# Seed test data (creates courses + users)
php artisan migrate:seed
```

### Step 4: Build Frontend
```bash
# For development with hot reload
npm run dev

# OR for production
npm run build
```

### Step 5: Start Development Server
```bash
php artisan serve
```

Visit: **http://localhost:8000**

## 🔐 Test Accounts

After running seeds, you have these accounts:

| Email | Password | Role |
|-------|----------|------|
| student@mindspark.com | password | Student |
| admin@mindspark.com | password | Admin/Instructor |
| instructor@mindspark.com | password | Instructor |

## 📊 What's Included

### ✅ Completed
- [x] Database schema (7 tables: courses, lessons, enrollments, progress, certificates, reviews, users)
- [x] Eloquent models with relationships
- [x] 6 API controllers (Course, Lesson, Enrollment, Progress, Certificate, Review)
- [x] Authorization policies (view, create, update, delete)
- [x] Complete API routes (public + protected)
- [x] Authentication setup (Jetstream + Sanctum)
- [x] Test data seeder (4 flagship courses)
- [x] User roles (student, instructor, admin)
- [x] Comprehensive README

### 🎯 Frontend Components (Next Steps)

You need to create Vue 3 components:

```
resources/js/Pages/
├── Courses/
│   ├── Index.vue              # Course catalog with filters
│   ├── Show.vue               # Single course detail
│   └── Enroll.vue             # Enrollment modal
├── Dashboard/
│   ├── Index.vue              # Student dashboard
│   ├── MyCourses.vue          # Enrolled courses
│   └── Profile.vue            # User profile
├── Lessons/
│   ├── Player.vue             # Video player + progress
│   └── Navigation.vue         # Lesson sidebar
├── Certificates/
│   └── Index.vue              # My certificates
├── Auth/
│   ├── Register.vue           # Sign up
│   └── Login.vue              # Sign in
└── Admin/
    ├── Dashboard.vue          # Admin overview
    ├── Courses/
    │   ├── Create.vue
    │   ├── Edit.vue
    │   └── Index.vue
    └── Lessons/
        ├── Create.vue
        └── Edit.vue
```

## 📱 API Testing

### Test Course Catalog
```bash
curl http://localhost:8000/api/courses
```

### Response Example
```json
{
  "data": [
    {
      "id": 1,
      "title": "Photoshop & Creativity Masterclass",
      "slug": "photoshop-creativity-masterclass",
      "price": "199.00",
      "status": "published",
      "instructor": {
        "id": 1,
        "name": "Mindspark Instructor"
      },
      "lessons": [
        {
          "id": 1,
          "title": "Module 1: Getting Started",
          "duration_minutes": 45,
          "order": 1
        }
      ]
    }
  ]
}
```

## 🔧 Common Commands

### Database
```bash
# Run migrations
php artisan migrate

# Rollback last migration
php artisan migrate:rollback

# Fresh setup (warning: deletes data!)
php artisan migrate:fresh --seed

# Seed without fresh
php artisan db:seed
```

### Development
```bash
# Watch for changes
npm run dev

# Build for production
npm run build

# Run tests
php artisan test

# Cache clearing
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

### Tinker (Interactive Shell)
```bash
# Access Laravel REPL
php artisan tinker

# Examples:
>>> $courses = App\Models\Course::all();
>>> $course = App\Models\Course::with('lessons')->first();
>>> $enrollment = App\Models\Enrollment::create([...]);
```

## 🌐 Environment Variables

Key `.env` settings:

```env
# App
APP_NAME=Mindspark
APP_URL=http://localhost:8000
APP_ENV=local
APP_DEBUG=true

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=mindspark
DB_USERNAME=root
DB_PASSWORD=

# Mail (for notifications)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=465
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password

# Sanctum (API tokens)
SANCTUM_STATEFUL_DOMAINS=localhost:3000,localhost:8000

# Stripe (payment)
STRIPE_KEY=pk_test_xxx
STRIPE_SECRET=sk_test_xxx

# Paystack (UAE payment)
PAYSTACK_PUBLIC_KEY=pk_test_xxx
PAYSTACK_SECRET_KEY=sk_test_xxx
```

## 📦 Project Structure at a Glance

```
mindspark/
├── app/                          # Application code
│   ├── Models/                   # 7 models with relationships
│   ├── Http/Controllers/Api/     # 6 API controllers
│   └── Policies/                 # 4 authorization policies
├── database/
│   ├── migrations/               # 7 table schemas
│   └── seeders/                  # Test data
├── routes/
│   ├── api.php                   # API endpoints
│   └── web.php                   # Web routes
├── resources/
│   ├── js/                       # Vue 3 components (to create)
│   └── css/                      # Tailwind styles
├── config/                       # Configuration files
├── storage/                      # Logs, uploads
└── README_MINDSPARK.md           # Full documentation
```

## 🎯 Next Phase: Frontend Development

### 1. Course Listing Page
```vue
<!-- Courses/Index.vue -->
<template>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div v-for="course in courses" :key="course.id" class="card">
      <img :src="course.image_url" alt="">
      <h3>{{ course.title }}</h3>
      <p class="text-gray-600">{{ course.description }}</p>
      <div class="flex justify-between">
        <span class="text-lg font-bold">AED {{ course.price }}</span>
        <button @click="enroll(course)" class="btn-primary">Enroll Now</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const courses = ref([])

onMounted(async () => {
  const response = await fetch('/api/courses')
  courses.value = await response.json()
})

const enroll = async (course) => {
  // POST /api/enrollments
}
</script>
```

### 2. Lesson Player
- Embedded video (YouTube/Vimeo iframe)
- Progress bar with watch percentage
- Resource downloads
- Next/previous lesson navigation
- Quiz completion tracking

### 3. Dashboard
- Enrolled courses list with progress bars
- Certificates earned
- Statistics (hours watched, courses completed)
- Course recommendations

## ⚠️ Important Notes

1. **Database**: Uses MySQL by default. To use SQLite:
   ```env
   DB_CONNECTION=sqlite
   DB_DATABASE=/absolute/path/to/database.sqlite
   ```

2. **File Uploads**: Videos should be hosted on AWS S3 or similar (not local storage for production)

3. **Payment Gateway**: Stripe and Paystack accounts needed for real transactions

4. **Email**: Configure mail in `.env` for enrollment confirmations

## 🆘 Troubleshooting

### "SQLSTATE connection error"
```bash
# Check MySQL is running and credentials are correct in .env
# Recreate with:
php artisan migrate:fresh --seed
```

### "Port 8000 already in use"
```bash
# Use different port
php artisan serve --port=8001
```

### "npm run dev not working"
```bash
# Reinstall node modules
rm -rf node_modules package-lock.json
npm install
npm run dev
```

### "Storage logs permission denied"
```bash
# Fix permissions
chmod -R 775 storage/
chmod -R 775 bootstrap/cache/
```

## 📞 Support Resources

- **API Docs**: See `README_MINDSPARK.md` section "API Endpoints"
- **Models & Relations**: See `README_MINDSPARK.md` section "Database Models"
- **Laravel Docs**: https://laravel.com/docs/11
- **Vue 3 Docs**: https://vuejs.org
- **Inertia.js**: https://inertiajs.com

---

**You're all set! 🚀**

Start with `php artisan serve` and visit http://localhost:8000

Questions? Check the full README_MINDSPARK.md file.
