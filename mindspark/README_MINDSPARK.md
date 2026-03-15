# Mindspark - Modern Laravel LMS Platform

**Dubai-based online learning academy** for professional graphic design, AI tools, and career readiness courses.

## 🏗️ Project Architecture

### Modern Stack
- **Backend**: Laravel 11 (PHP 8.1+)
- **Frontend**: Vue 3 + Inertia.js
- **Styling**: Tailwind CSS
- **Authentication**: Laravel Jetstream + Sanctum
- **Database**: MySQL
- **Build Tool**: Vite
- **Payment**: Stripe + Paystack (UAE/Africa)

## 📁 Project Structure

```
mindspark/
├── app/
│   ├── Models/
│   │   ├── Course.php              # Course model with relationships
│   │   ├── Lesson.php              # Video lessons for courses
│   │   ├── Enrollment.php          # Student course enrollments
│   │   ├── LessonProgress.php      # Track lesson completion
│   │   ├── Certificate.php         # Course completion certificates
│   │   ├── CourseReview.php        # Student reviews & ratings
│   │   └── User.php                # User with instructor/admin roles
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── CourseController.php        # Course CRUD + catalog
│   │   │   ├── LessonController.php        # Lesson management
│   │   │   ├── EnrollmentController.php    # Course enrollment
│   │   │   ├── LessonProgressController.php # Progress tracking
│   │   │   ├── CertificateController.php   # Certificate generation
│   │   │   └── CourseReviewController.php  # Reviews & ratings
│   └── Policies/
│       ├── CoursePolicy.php
│       ├── LessonPolicy.php
│       ├── EnrollmentPolicy.php
│       └── CourseReviewPolicy.php
├── database/
│   └── migrations/
│       ├── create_courses_table.php
│       ├── create_lessons_table.php
│       ├── create_enrollments_table.php
│       ├── create_lesson_progress_table.php
│       ├── create_certificates_table.php
│       ├── create_course_reviews_table.php
│       └── add_roles_to_users_table.php
├── routes/
│   └── api.php                     # API endpoints
├── resources/
│   ├── js/
│   │   └── Pages/
│   │       ├── Courses.vue         # Course catalog
│   │       ├── CourseDetail.vue    # Course detail page
│   │       ├── Dashboard.vue       # Student dashboard
│   │       ├── LessonPlayer.vue    # Video player with progress
│   │       ├── Certificates.vue    # Certificate management
│   │       └── AdminPanel.vue      # Admin course management
│   └── css/
│       └── app.css                 # Tailwind + custom styles
└── README_MINDSPARK.md             # This file
```

## 🗄️ Database Models

### 1. **Course**
```
- id (primary)
- title, slug (unique)
- description, long_description
- price (AED)
- image_url, video_preview_url
- duration_hours, lessons_count
- rating, reviews_count, students_count
- status (draft|published|archived)
- learning_outcomes, requirements
- category, level (beginner|intermediate|advanced)
- instructor_id (foreign)
- timestamps
```

### 2. **Lesson**
```
- id (primary)
- course_id (foreign)
- title, slug
- description
- video_url
- duration_minutes, order
- downloadable_resources (JSON)
- transcript
- has_quiz, quiz_data (JSON)
- status (draft|published)
- timestamps
```

### 3. **Enrollment**
```
- id (primary)
- user_id (foreign)
- course_id (foreign) - unique with user_id
- price_paid (AED)
- payment_method, transaction_id
- status (active|completed|cancelled)
- progress_percentage
- has_certificate
- date_started, date_completed, expiry_date
- timestamps
```

### 4. **LessonProgress**
```
- id (primary)
- user_id (foreign)
- lesson_id (foreign) - unique with user_id
- completed (boolean)
- watch_time_seconds, watch_percentage
- quiz_answers (JSON), quiz_passed (boolean)
- completed_at (datetime)
- timestamps
```

### 5. **Certificate**
```
- id (primary)
- user_id, enrollment_id, course_id (foreign)
- certificate_number (unique)
- pdf_url, qr_code
- issued_at, expires_at
- is_verified (boolean)
- timestamps
```

### 6. **CourseReview**
```
- id (primary)
- user_id, course_id (foreign) - unique with user_id
- rating (1-5), review (text)
- verified_purchase (boolean)
- helpful_count
- timestamps
```

## 🔌 API Endpoints

### Public Endpoints
```
GET    /api/courses                         # List courses (paginated)
GET    /api/courses/{slug}                  # Course details with lessons
GET    /api/courses/{courseId}/lessons      # Lessons for course
GET    /api/courses/{courseId}/lessons/{id} # Lesson details
GET    /api/courses/{courseId}/reviews      # Course reviews
GET    /api/certificates/{number}/verify    # Verify certificate
```

### Protected Endpoints (auth required)
```
# User Profile
GET    /api/user                            # Current user info

# Enrollments
GET    /api/enrollments                     # My enrollments
POST   /api/enrollments                     # Enroll in course
GET    /api/enrollments/{id}                # Enrollment details
PUT    /api/enrollments/{id}                # Update enrollment (admin)
DELETE /api/enrollments/{id}                # Cancel enrollment

# Progress Tracking
GET    /api/lessons/{id}/progress           # Lesson progress
PUT    /api/lessons/{id}/progress           # Update progress

# Certificates
GET    /api/certificates                    # My certificates
POST   /api/certificates                    # Generate certificate
GET    /api/certificates/{id}               # Certificate details

# Reviews
POST   /api/reviews                         # Submit review
PUT    /api/reviews/{id}                    # Update review
DELETE /api/reviews/{id}                    # Delete review
```

### Admin-Only Endpoints
```
POST   /api/courses                         # Create course
PUT    /api/courses/{id}                    # Update course
DELETE /api/courses/{id}                    # Delete course

POST   /api/lessons                         # Create lesson
PUT    /api/lessons/{id}                    # Update lesson
DELETE /api/lessons/{id}                    # Delete lesson
```

## 🔐 Authentication & Authorization

### User Roles
- **Student**: Default, can enroll, watch, review
- **Instructor**: Can create/manage courses, view analytics
- **Admin**: Full control, manage all users and content

### Laravel Policies
- **CoursePolicy**: View (all), Create/Update/Delete (instructor|admin)
- **LessonPolicy**: View (all), Create/Update/Delete (instructor|admin)
- **EnrollmentPolicy**: View (own|admin), Create (all), Delete (own|admin)
- **CourseReviewPolicy**: View (all), Create/Update/Delete (own|admin)

## 📱 Frontend Pages (Vue 3 + Inertia)

### Public Pages
- **Home**: Hero + featured courses + testimonials
- **Courses**: Browse catalog with filters/search
- **Course Detail**: Curriculum + pricing + reviews

### Student Pages
- **Dashboard**: Enrolled courses + progress + stats
- **Lesson Player**: Video player + progress tracking + resources
- **Certificates**: Download issued certificates
- **My Reviews**: View/edit written reviews

### Admin Pages
- **Course Management**: Create/edit/delete courses
- **Lesson Management**: Add videos + resources + quizzes
- **Enrollments**: View student enrollments + revenue
- **Reports**: Analytics + completion rates

## 🚀 Setup Instructions

### Prerequisites
```bash
- PHP 8.1+ with extensions: openssl, pdo, mbstring, ctype, json
- MySQL 5.7+ or SQLite
- Node.js 18+
- Composer 2.x
```

### Installation
```bash
# Clone repo
cd mindspark

# Install dependencies
composer install
npm install

# Environment setup
cp .env.example .env
php artisan key:generate

# Database setup
php artisan migrate --seed

# Build frontend
npm run build  # Production
npm run dev    # Development

# Start development server
php artisan serve
# Visit: http://localhost:8000
```

### Configure Environment
```env
# .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mindspark
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost:8000

# Stripe
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...

# Paystack (AED)
PAYSTACK_PUBLIC_KEY=pk_...
PAYSTACK_SECRET_KEY=sk_...
```

## 💰 Pricing (MVP Phase 1)

| Package | Price | Details |
|---------|-------|---------|
| Single Course | AED 199 | Access forever, 7-day money-back |
| 2-Course Bundle | AED 349 | Save AED 49 |
| 4-Course Bundle | AED 499 | All 4 flagship courses |
| Full Diploma | AED 999 | All courses + live Q&A sessions |

### Launch Offers
- 50% off first 100 students: **AED 99 single course**
- Free shipping (digital)
- 7-day no-questions refund guarantee

## 📊 Success Metrics (MVP)

| Week | Target | Status |
|------|--------|--------|
| Week 1 | 50 course visits | |
| Week 2 | 10 paid enrollments | |
| Month 1 | 50 students (AED 10K revenue) | |
| Month 3 | 200 students (AED 40K revenue) | |

## 🛠️ Development Workflow

### Creating a New Course
```php
// 1. Create course (API or admin panel)
POST /api/courses
{
    "title": "Photoshop Masterclass",
    "slug": "photoshop-masterclass",
    "description": "...",
    "price": 199,
    "category": "design",
    "level": "beginner"
}

// 2. Create lessons
POST /api/lessons
{
    "course_id": 1,
    "title": "Module 1: Getting Started",
    "video_url": "s3://videos/...",
    "duration_minutes": 45,
    "order": 1
}

// 3. Publish course
PUT /api/courses/1
{ "status": "published" }
```

### Student Journey
```
1. Browse courses → GET /api/courses
2. View details → GET /api/courses/{slug}
3. Enroll → POST /api/enrollments
4. Watch lessons → GET /api/lessons/{id}
5. Track progress → PUT /api/lessons/{id}/progress
6. Get certificate → POST /api/certificates
7. Leave review → POST /api/reviews
```

## 📦 Payment Integration

### Stripe Setup
```php
// Process payment for enrollment
// See: StripeCertificate service
$payment = Stripe::createPaymentIntent([
    'amount' => 199 * 100, // AED 199 in fils
    'currency' => 'aed',
    'metadata' => ['enrollment_id' => 1]
]);
```

### Paystack Setup (Primary for UAE)
```php
// Alternative payment gateway
// See: PaystackPayment service
$payment = Paystack::initializeTransaction([
    'amount' => 19900, // AED 199 in kobo
    'email' => 'student@example.com',
    'reference' => 'enrollment_1_'
]);
```

## 🎯 Next Steps (Phase 2)

- [ ] Live Q&A sessions with Zoom integration
- [ ] Student cohorts + peer learning
- [ ] Progress dashboards + admin analytics
- [ ] Email notifications + SMS reminders
- [ ] Community forums + discussion boards
- [ ] Mobile app (React Native / Flutter)
- [ ] Certificate verification + employer integration

## 📞 Support

For issues or questions:
1. Check documentation (this file)
2. Review API endpoints above
3. Check Laravel logs: `storage/logs/laravel.log`
4. Contact: support@mindsparkcourses.com

## 📄 License

Proprietary © 2026 Mindspark. All rights reserved.

---

**Ready to launch!** 🚀
