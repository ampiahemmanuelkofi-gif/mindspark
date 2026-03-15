# 🔗 Frontend-Backend Integration Guide

## Overview

This guide explains how to integrate the Next.js Course Builder Frontend with the PHP Laravel/Custom backend API.

---

## Architecture

```
Next.js Frontend                PHP Backend
┌─────────────────┐            ┌──────────────────┐
│  CourseBuilder  │  ──HTTP──> │  API Controllers │
│   Components    │  <─JSON──  │  (Laravel/PHP)   │
│                 │            │                  │
│ React Query     │            │  Database        │
│ TailwindCSS     │            │  (MySQL)         │
│ shadcn/ui       │            │                  │
└─────────────────┘            └──────────────────┘
```

---

## Prerequisites

- ✅ PHP Backend running on `http://localhost:8000` (or configured URL)
- ✅ MySQL database seeded with courses/modules/lessons
- ✅ API endpoints responding to requests
- ✅ CORS enabled for frontend domain

---

## Setup Steps

### 1. Backend: Enable CORS

#### If using Laravel (Fortify/Sanctum)

Update `config/cors.php`:

```php
'paths' => ['api/*', 'sanctum/csrf-cookie'],
'allowed_methods' => ['*'],
'allowed_origins' => ['http://localhost:3000', 'https://yourdomain.com'],
'allow_credentials' => true,
```

#### If using custom PHP

Add to API controller headers:

```php
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
```

### 2. Frontend: Configure API URL

Create `.env.local`:

```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api
```

### 3. Verify Endpoints

Test each endpoint with `curl` or Postman:

```bash
# Get course
curl http://localhost:8000/api/courses/1

# Get modules
curl http://localhost:8000/api/courses/1/modules

# Get lessons
curl http://localhost:8000/api/modules/1/lessons
```

Expected response format:

```json
{
  "success": true,
  "data": { ... },
  "message": "Success"
}
```

---

## API Endpoint Mapping

### Course Endpoints

```typescript
// Frontend: useCourse(courseId)
GET /api/courses/:id

Response:
{
  "success": true,
  "data": {
    "id": 1,
    "title": "Course Title",
    "description": "...",
    "status": "published",
    "thumbnail": "...",
    "duration_hours": 10,
    "students_count": 25,
    "instructor_id": 1,
    "created_at": "2024-01-01T00:00:00Z",
    "updated_at": "2024-01-02T00:00:00Z"
  }
}
```

### Module Endpoints

```typescript
// Frontend: useModules(courseId)
GET /api/courses/:courseId/modules

Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "course_id": 1,
      "title": "Module 1",
      "description": "...",
      "order": 0,
      "lessons": [ ... ],
      "created_at": "...",
      "updated_at": "..."
    }
  ]
}
```

```typescript
// Frontend: useCreateModule()
POST /api/courses/:courseId/modules

Request Body:
{
  "title": "New Module",
  "description": "Optional"
}

Response: Module object (same as GET)
```

```typescript
// Frontend: useUpdateModule()
PUT /api/modules/:id

Request Body:
{
  "title": "Updated Title",
  "description": "..."
}

Response: Updated module object
```

```typescript
// Frontend: useDeleteModule()
DELETE /api/modules/:id

Response:
{
  "success": true,
  "message": "Module deleted"
}
```

```typescript
// Frontend: useReorderModules()
POST /api/courses/:courseId/modules/reorder

Request Body:
{
  "order": {
    "1": 0,
    "2": 1,
    "3": 2
  }
}

Response:
{
  "success": true,
  "message": "Modules reordered"
}
```

### Lesson Endpoints

```typescript
// Frontend: useLesson(lessonId)
GET /api/lessons/:id

Response:
{
  "success": true,
  "data": {
    "id": 1,
    "course_id": 1,
    "module_id": 1,
    "title": "Lesson 1",
    "slug": "lesson-1",
    "description": "...",
    "video_url": "https://youtube.com/watch?v=...",
    "duration_minutes": 30,
    "is_free": false,
    "order": 0,
    "created_at": "...",
    "updated_at": "..."
  }
}
```

```typescript
// Frontend: useCreateLesson()
POST /api/modules/:moduleId/lessons

Request Body:
{
  "title": "New Lesson",
  "description": "...",
  "video_url": "...",
  "duration_minutes": 30,
  "is_free": false
}

Response: Lesson object
```

```typescript
// Frontend: useUpdateLesson()
PUT /api/lessons/:id

Request Body:
{
  "title": "Updated Title",
  "description": "...",
  "video_url": "...",
  "duration_minutes": 45,
  "is_free": true
}

Response: Updated lesson object
```

```typescript
// Frontend: useDeleteLesson()
DELETE /api/lessons/:id

Response:
{
  "success": true,
  "message": "Lesson deleted"
}
```

```typescript
// Frontend: useReorderLessons()
POST /api/modules/:moduleId/lessons/reorder

Request Body:
{
  "order": {
    "1": 0,
    "2": 1,
    "3": 2
  }
}

Response:
{
  "success": true,
  "message": "Lessons reordered"
}
```

### Publishing

```typescript
// Frontend: usePublishCourse()
POST /api/courses/:id/publish

Request Body: {} (empty)

Response:
{
  "success": true,
  "data": { ...updated course with status: "published" },
  "message": "Course published"
}
```

---

## Backend Implementation Reference

### PHP Response Helper

```php
<?php
// app/Helpers/ApiResponse.php

class ApiResponse {
    public static function success($data = null, $message = 'Success') {
        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => $message,
        ]);
    }

    public static function error($message = 'Error', $statusCode = 400) {
        return response()->json([
            'success' => false,
            'error' => $message,
        ], $statusCode);
    }
}
```

Usage in controllers:

```php
return ApiResponse::success($module, 'Module created');
return ApiResponse::error('Module not found', 404);
```

### Example API Endpoint (PHP)

```php
<?php
// GET /api/courses/{courseId}/modules

$courseId = $_GET['course_id'] ?? null;

if (!$courseId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'course_id required']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT m.*, 
           COUNT(l.id) as lesson_count
    FROM modules m
    LEFT JOIN lessons l ON m.id = l.module_id
    WHERE m.course_id = ?
    GROUP BY m.id
    ORDER BY m.order ASC
");

$stmt->execute([$courseId]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch lessons for each module
foreach ($modules as &$module) {
    $lessons_stmt = $pdo->prepare("
        SELECT * FROM lessons 
        WHERE module_id = ? 
        ORDER BY order ASC
    ");
    $lessons_stmt->execute([$module['id']]);
    $module['lessons'] = $lessons_stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode([
    'success' => true,
    'data' => $modules,
]);
```

---

## Error Handling

### Frontend Error Recovery

All mutations include error handling via React Query:

```typescript
const updateLessonMutation = useMutation({
  mutationFn: ({ lessonId, lessonData }) => 
    courseApi.updateLesson(lessonId, lessonData),
  onError: (error) => {
    toast({
      title: 'Error',
      description: error.message || 'Failed to update lesson',
      variant: 'destructive',
    });
  },
});
```

### Common Status Codes

| Code | Meaning | Frontend Action |
|------|---------|-----------------|
| 200 | Success | Display success toast |
| 400 | Bad Request | Show validation error |
| 401 | Unauthorized | Redirect to login |
| 403 | Forbidden | Show permission error |
| 404 | Not Found | Show 404 page |
| 500 | Server Error | Show generic error |

### Retry Logic

React Query automatically retries failed requests:

```typescript
// Configure in queryClient
queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,  // Retry once
    },
    mutations: {
      retry: 1,
    },
  },
});
```

---

## Authentication

### If using API Tokens

```typescript
// hooks/useCourseBuilder.ts

const headers = {
  'Content-Type': 'application/json',
  'Authorization': `Bearer ${token}`,  // Add token
};

const response = await fetch(url, {
  method: 'POST',
  headers,
  body: JSON.stringify(data),
});
```

### If using Sessions

Ensure cookies are sent:

```typescript
const response = await fetch(url, {
  method: 'POST',
  credentials: 'include',  // Send cookies
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify(data),
});
```

---

## Debugging Integration Issues

### 1. CORS Error

**Error**: `Access to XMLHttpRequest blocked by CORS policy`

**Solution**:
- Check backend CORS headers
- Verify frontend URL matches allowed origins
- Test with `curl -H "Origin: http://localhost:3000" http://localhost:8000/api/...`

### 2. 404 API Endpoints

**Error**: `404 not found` for API calls

**Solution**:
- Verify endpoint URL in `.env.local`
- Check API routes in backend
- Confirm controller methods exist

### 3. Invalid JSON Response

**Error**: `SyntaxError: Unexpected token in JSON`

**Solution**:
- Check API response is valid JSON
- Look for PHP errors in response
- Test endpoint with Postman

### 4. Network Timeout

**Error**: Request times out

**Solution**:
- Check backend server is running
- Increase timeout in config
- Check database performance

---

## Testing Integration

### Manual Testing

1. **Create Course**
   - Add new module via UI
   - Verify POST request in network tab
   - Confirm module appears in list

2. **Edit Lesson**
   - Update lesson video URL
   - Wait 2 seconds (autosave)
   - Verify PUT request sent
   - Refresh page and check persistence

3. **Reorder**
   - Drag module to new position
   - Check POST reorder request
   - Verify order persisted

### Automated Testing

```typescript
// __tests__/courseBuilder.test.ts

describe('Course Builder Integration', () => {
  it('should fetch and display modules', async () => {
    const { findByText } = render(<CourseBuilder courseId={1} />);
    
    expect(await findByText('Module 1')).toBeInTheDocument();
  });

  it('should create new module', async () => {
    const { getByText } = render(<CourseBuilder courseId={1} />);
    
    fireEvent.click(getByText('Add Module'));
    // Assert module created
  });
});
```

---

## Performance Optimization

### API Response Caching

```typescript
// Configure React Query cache
const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 1000 * 60 * 5,  // 5 minutes
      gcTime: 1000 * 60 * 10,     // 10 minutes
    },
  },
});
```

### Pagination (Optional)

For courses with 100+ modules:

```typescript
// Fetch paginated modules
GET /api/courses/:courseId/modules?page=1&per_page=20

Response:
{
  "data": [ ... ],
  "pagination": {
    "current_page": 1,
    "per_page": 20,
    "total": 150,
    "last_page": 8
  }
}
```

### Lazy Loading

```typescript
// Load lessons only when module is opened
{isExpanded && (
  <DndContext onDragEnd={handleDragEnd}>
    <SortableContext items={lessonIds}>
      {module.lessons.map(...)}
    </SortableContext>
  </DndContext>
)}
```

---

## Deployment Checklist

- [ ] Backend API deployed and accessible
- [ ] CORS configured for production domain
- [ ] HTTPS enabled on backend
- [ ] Database backups in place
- [ ] Error logging configured
- [ ] Rate limiting enabled
- [ ] Frontend `.env.local` updated with production API URL
- [ ] Frontend deployed to Vercel/hosting
- [ ] SSL certificate installed
- [ ] DNS records pointing to frontend

---

## Support

For integration issues:
1. Check browser console for errors
2. Inspect network tab in DevTools
3. Verify database has data using `SELECT * FROM modules`
4. Test API endpoints with Postman
5. Review backend logs for errors

---

**Integration Guide Version**: 1.0  
**Last Updated**: March 12, 2026  
**Status**: Production Ready ✅
