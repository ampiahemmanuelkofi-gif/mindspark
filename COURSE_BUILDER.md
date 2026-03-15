# 🎓 MindSpark Course Builder - Drag & Drop Module/Lesson Management

## Overview

The Course Builder is an intuitive drag-and-drop interface for managing course modules and lessons. It uses SortableJS for smooth drag-and-drop interactions and provides real-time database updates.

## Features

### ✨ Core Functionality

- **📦 Drag-and-Drop Modules** - Reorganize course modules by dragging
- **📄 Drag-and-Drop Lessons** - Arrange lessons within each module
- **➕ Add Modules** - Create new modules with a simple modal form
- **➕ Add Lessons** - Add lessons to any module
- **✏️ Edit Lessons** - Click the edit icon to open detailed lesson form
- **🗑️ Delete Modules** - Remove modules (with confirmation)
- **🗑️ Delete Lessons** - Remove individual lessons (with confirmation)
- **🔄 Auto-Save Order** - Drag changes are automatically saved to the database
- **🎬 Video Support** - Track lessons with video content
- **⏱️ Duration Tracking** - Set lesson duration in minutes

## How to Access

### From Admin Dashboard

1. Go to **Admin Panel** → **Courses**
2. Find the course you want to manage
3. Click the **Cube Icon** (🧩) in the actions column
4. You'll be taken to the Course Builder

### Direct URL

```
/mind/admin/course-builder.php?course_id={COURSE_ID}
```

## How to Use

### Adding a Module

1. Click the **"+ Add Module"** button
2. Enter the module name (e.g., "Introduction to Design")
3. Optionally add a description
4. Click **"Save Module"**

### Adding a Lesson

1. Click the **"+"** button on the module card
2. Enter the lesson name (e.g., "Getting Started")
3. Click **"Create Lesson"**
4. The lesson form will open automatically (optional)

### Reordering Modules

1. Click and hold the module header (grab handle: ≡)
2. Drag the module up or down
3. Release to save the new order
4. Order is automatically persisted to the database

### Reordering Lessons

1. Click and hold the lesson item (grab handle: ≡)
2. Drag the lesson up or down within the module
3. Release to save the new order
4. Changes are automatically saved

### Editing a Lesson

1. Click the **Edit Icon** (✏️) on the lesson
2. Update lesson details:
   - **Title** - Lesson name (required)
   - **Description** - Lesson overview
   - **Video URL** - YouTube/video provider link
   - **Duration** - Time in minutes
3. Click **"Save Changes"**

### Deleting Items

**Delete a Module**
1. Click the **Red Trash Icon** on the module
2. Confirm the deletion (⚠️ this deletes all lessons in the module)

**Delete a Lesson**
1. Click the **Red Trash Icon** on the lesson
2. Confirm the deletion

## Database Schema

### Modules Table
```sql
CREATE TABLE modules (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    course_id BIGINT NOT NULL,
    title VARCHAR(255),
    description TEXT,
    order INT DEFAULT 0,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id)
);
```

### Lessons Table
```sql
CREATE TABLE lessons (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    course_id BIGINT NOT NULL,
    module_id BIGINT NOT NULL,
    title VARCHAR(255),
    slug VARCHAR(255),
    description LONGTEXT,
    video_url VARCHAR(255),
    duration_minutes INT,
    order INT DEFAULT 0,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (module_id) REFERENCES modules(id)
);
```

## API Endpoints

All endpoints are accessed via POST to `course-builder.php` with the `?course_id={id}&action={action}` parameters.

### Save Module/Lesson Order
```
POST /mind/admin/course-builder.php?course_id=1&action=save_order
Body: {
    "type": "modules" | "lessons",
    "order": [module_id_1, module_id_2, ...],
    "module_id": 5 // Only for lessons type
}
```

### Add Module
```
POST /mind/admin/course-builder.php?course_id=1&action=add_module
Body: { "title": "New Module" }
```

### Add Lesson
```
POST /mind/admin/course-builder.php?course_id=1&action=add_lesson
Body: { "module_id": 5, "title": "New Lesson" }
```

### Delete Module
```
POST /mind/admin/course-builder.php?course_id=1&action=delete_module
Body: { "module_id": 5 }
```

### Delete Lesson
```
POST /mind/admin/course-builder.php?course_id=1&action=delete_lesson
Body: { "lesson_id": 42 }
```

## Files Created

- **`admin/course-builder.php`** - Main drag-and-drop interface (22KB)
- **`admin/lesson-form.php`** - Individual lesson editor

## Required JavaScript Library

The builder uses **SortableJS** via CDN:
```html
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
```

## UI/UX Features

- **Visual Feedback**
  - Grab handles (≡) indicate draggable areas
  - Ghost class shows transparent preview while dragging
  - Smooth animations (150ms transitions)
  - Color-coded actions (blue=edit, green=add, red=delete)

- **Responsive Design**
  - Works on desktop, tablet, and mobile
  - Touch-friendly drag handles
  - Bootstrap 5 styling

- **Status Indicators**
  - Shows lesson count for each module
  - Video badge (🎬) for lessons with videos
  - Published/draft status badges

## Error Handling

- Confirmation dialogs prevent accidental deletions
- Validation ensures module/lesson names are required
- AJAX errors are logged to browser console
- Database constraints prevent orphaned records

## Performance

- Lazy-loads modules and lessons on page load
- Uses efficient jQuery-free JavaScript
- Auto-saves don't require page reload
- Optimized SQL queries with proper indexing

## Security

- Requires admin authentication (session check)
- RESTful API with proper HTTP methods
- Input sanitization via PHP functions
- Foreign key constraints at database level

## Future Enhancements

- Bulk move lessons between modules
- Template modules for quick setup
- Lesson preview thumbnails
- Module/lesson duplication
- Version history and undo/redo
- Collaborative editing
- Mobile app integration

## Troubleshooting

### Modules not saving order
- Check browser console for JavaScript errors
- Verify course_id parameter in URL
- Ensure `order` column exists in modules table

### Drag-and-drop not working
- Verify SortableJS CDN is loading
- Check that grab handle (≡) is being hovered
- Ensure JavaScript is enabled in browser

### AJAX requests failing
- Check admin authentication session
- Verify correct course_id in URL
- Review browser network tab for HTTP errors

## Technical Stack

- **Frontend**: Vanilla JavaScript + SortableJS
- **Backend**: PHP 8.1+
- **Database**: MySQL 5.7+
- **UI Framework**: Bootstrap 5
- **Icons**: FontAwesome 6

---

**Version**: 1.0  
**Last Updated**: March 12, 2026  
**Maintained by**: MindSpark Team
