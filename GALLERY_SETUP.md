# Gallery System - Setup Guide

## What's Been Created

A complete Gallery Management System with the following features:

### 1. **Admin Gallery Page** (`/admin/gallery.php`)
- Upload images and events
- Set featured items for homepage display
- Manage categories and event details
- View all gallery items with statistics
- Delete gallery items

### 2. **Public Gallery Page** (`/gallery.php`)
- Browse all gallery items (images and events)
- Filter by type (Images/Events)
- Filter by category
- Lightbox modal view for detailed viewing
- Responsive grid layout

### 3. **Featured Gallery Section** (Homepage)
- Displays featured gallery items on the homepage
- Clickable cards with hover effects
- Link to full gallery page

### 4. **Database Table** (`gallery_items`)
- Stores all gallery items with metadata
- Fields: type, title, description, image_url, category, event_date, event_location, featured, is_active

## Setup Instructions

### Step 1: Create Database Table

Run the following SQL query in your phpMyAdmin or MySQL client:

```sql
CREATE TABLE IF NOT EXISTS gallery_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type ENUM('image', 'event') NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    image_url TEXT NOT NULL,
    category VARCHAR(100),
    event_date DATETIME,
    event_location VARCHAR(255),
    featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_featured (featured),
    INDEX idx_active (is_active),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Or use the SQL file: `gallery-table.sql`

### Step 2: Create Gallery Directory

✅ **Already Done!** The directory `/xampp/htdocs/mind/assets/img/gallery/` has been created for storing uploaded images.

### Step 3: Access Admin Gallery

1. Log in to the admin panel
2. Click on **Gallery** in the sidebar
3. Start uploading images and events

## Features

### Admin Panel Features
- **Upload Images**: Add photos from events, workshops, or promotional content
- **Upload Events**: Create event records with date, time, and location
- **Featured Items**: Mark items to appear on the homepage
- **Categories**: Organize items by category (Workshop, Seminar, Course, etc.)
- **Manage**: View, featured-toggle, and delete gallery items
- **Statistics**: See total items, featured items, and events count

### Public Gallery Features
- **Two-Column Filter**: Filter by type (All/Images/Events) and category
- **Lightbox Modal**: Click any item to view full details
- **Responsive Grid**: 4-column desktop, 2-column tablet, 1-column mobile
- **Event Details**: Display event date and location in modal
- **Image Optimization**: Images scale on hover with smooth animations

## Usage

### Adding a Gallery Item (Admin)

1. Go to **Admin Panel** → **Gallery**
2. Fill in the form:
   - **Type**: Select "Image" or "Event"
   - **Title**: Name of the item
   - **Description**: Details about the item
   - **Category**: Optional category (e.g., "Workshop", "Seminar")
   - **Image**: Upload a JPG, PNG, or GIF (max 5MB)
   - **Featured**: Check to display on homepage
   - **Event Details** (if event type):
     - Event Date & Time
     - Event Location
3. Click **Upload to Gallery**

### Viewing Gallery

Users can view the gallery at: `/mind/gallery.php`

Featured items also appear on the homepage in a dedicated section.

## File Structure

```
/mind/
├── admin/
│   └── gallery.php          (Admin upload & manage page)
├── gallery.php              (Public gallery view)
├── assets/img/
│   └── gallery/             (Uploaded images storage)
├── gallery-table.sql        (Database schema)
└── includes/
    └── header.php           (Updated with Gallery link)
```

## Navigation

- **Public Navigation**: Home → All Courses → **Gallery**
- **Admin Navigation**: Dashboard → Courses → Students → Enrollments → Certificates → **Gallery**

## Customization

### Change Upload Limits
Edit `admin/gallery.php` line with `move_uploaded_file()` to adjust file size limits.

### Change Grid Layout
Edit `gallery.php` grid classes:
- Desktop: `col-lg-3` (4 columns)
- Tablet: `col-md-6` (2 columns)
- Mobile: Default (1 column)

### Change Featured Items Count
Edit `index.php` line with `LIMIT 6` to show more/fewer featured items on homepage.

## Troubleshooting

### Images Not Uploading
1. Check folder permissions: `assets/img/gallery/` must be writable
2. Verify max upload size in `php.ini` (default 2MB)
3. Check file format is JPG, PNG, or GIF

### Gallery Not Showing
1. Ensure database table was created
2. Verify at least one item is uploaded with `is_active = 1`
3. For homepage, featured items need `featured = 1`

### Modal Not Opening
1. Check browser console for JavaScript errors
2. Ensure Bootstrap 5.3 is loaded
3. Verify `openGalleryModal()` function is defined

## Next Steps

1. ✅ Create database table
2. ✅ View gallery page at `/mind/gallery.php`
3. Log in to admin panel
4. Start uploading gallery items
5. Mark items as featured to display on homepage

Enjoy your new gallery system!
