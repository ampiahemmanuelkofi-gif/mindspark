# Visual Blog Builder - Complete Implementation Guide

A modern, drag-and-drop blog post editor for Next.js admin dashboards. Built with React, TailwindCSS, shadcn/ui, and React Query.

## 📋 Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Architecture](#architecture)
- [Installation](#installation)
- [Configuration](#configuration)
- [Components](#components)
- [API Integration](#api-integration)
- [Usage](#usage)
- [Styling](#styling)
- [Accessibility](#accessibility)
- [Performance Optimization](#performance-optimization)
- [Troubleshooting](#troubleshooting)

## Overview

The Visual Blog Builder provides a Notion-like interface for creating blog posts without coding. Non-technical users can:

- Add and arrange content sections via drag-and-drop
- Format text, add images, embed videos
- Manage featured image and SEO metadata
- Auto-save drafts
- Preview posts before publishing
- Schedule posts for later

## Features

✅ **Visual Editor**
- Drag-and-drop section reordering
- Expandable/collapsible sections
- Duplicate and delete operations
- Real-time preview

✅ **Content Sections**
- Text (with markdown support)
- Headings (H1-H6)
- Images (upload, URL, media library)
- Image galleries
- Quotes
- Bullet and numbered lists
- Video embeds (YouTube, Vimeo)
- Callout boxes (Tip, Important, Note)
- Dividers

✅ **Post Management**
- Save as draft
- Publish immediately
- Schedule for later
- Auto-save every 10 seconds
- Featured image upload

✅ **SEO Settings**
- Meta title (60 character limit)
- Meta description (160 character limit)
- Auto-generated slug from title
- Editable slug

✅ **Media Library**
- Upload images
- Search functionality
- Multi-select gallery
- Preview before selection

✅ **User Experience**
- Minimal, clean interface
- Large spacing and typography
- Clear icons and labels
- Responsive design
- Auto-save with status indicator

## Architecture

### Component Structure

```
BlogBuilder (Main Orchestrator)
├── SectionCard (Wrapper for each section)
├── SectionRenderer (Routes to correct editor)
├── TextSectionEditor
├── HeadingSectionEditor
├── ImageSectionEditor
├── GallerySectionEditor
├── QuoteSectionEditor
├── ListSectionEditor
├── VideoSectionEditor
├── CalloutSectionEditor
├── DividerSectionEditor
├── AddSectionMenu (Section type selector)
├── MediaLibraryModal (Image selection)
├── PostSettingsSidebar (Metadata panel)
└── AutoSaveIndicator (Status display)
```

### Data Flow

```
User Action
    ↓
BlogBuilder Handler
    ↓
Update Post State
    ↓
Auto-save Trigger (debounced)
    ↓
React Query Mutation
    ↓
Laravel API
    ↓
Database
    ↓
Query Invalidation → UI Update
```

## Installation

### 1. Copy Files

All files have been created in:
- `mindspark/components/blog-builder/` - React components
- `mindspark/hooks/useBlogBuilder.ts` - React Query hooks
- `mindspark/lib/blogBuilder*.ts` - Types, utilities, config
- `mindspark/app/dashboard/blog-builder/` - Next.js pages

### 2. Install Dependencies

```bash
npm install @dnd-kit/core @dnd-kit/sortable @dnd-kit/utilities uuid
```

Ensure these are already installed:
- `@tanstack/react-query`
- `axios`
- `tailwindcss`
- `@/components/ui` (shadcn/ui components)
- `lucide-react`

### 3. shadcn/ui Components

Install required shadcn/ui components:

```bash
npx shadcn-ui@latest add button input textarea select dialog tabs
```

## Configuration

### Environment Variables

Create `.env.local`:

```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api
```

### Blog Builder Config

Edit `mindspark/lib/blogBuilderConfig.ts`:

```typescript
export const BLOG_BUILDER_CONFIG = {
  API: {
    baseURL: process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api',
    timeout: 30000,
  },
  AUTOSAVE: {
    enabled: true,
    interval: 10000, // 10 seconds
    debounce: 500,   // 500ms debounce
  },
  UPLOAD: {
    maxFileSize: 5 * 1024 * 1024, // 5MB
    allowedMimeTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
  },
  CACHE: {
    staleTime: 1000 * 60 * 5,     // 5 minutes
    gcTime: 1000 * 60 * 10,       // 10 minutes
  },
};
```

## Components

### BlogBuilder

Main orchestrator component. Manages all state and coordinates other components.

**Props:**
```typescript
interface BlogBuilderProps {
  initialPost?: BlogPost;              // Load existing post
  onPublish?: (post: BlogPost) => Promise<void>;    // Publish handler
  onSaveDraft?: (post: BlogPost) => Promise<void>;  // Draft save handler
}
```

**Usage:**
```tsx
<BlogBuilder
  initialPost={existingPost}
  onPublish={handlePublish}
  onSaveDraft={handleSaveDraft}
/>
```

### Section Editors

Each section type has its own editor component:

- **TextSectionEditor** - Rich text with markdown support
- **HeadingSectionEditor** - Heading level selector
- **ImageSectionEditor** - Single image upload/URL
- **GallerySectionEditor** - Multiple images with reordering
- **QuoteSectionEditor** - Quote with author
- **ListSectionEditor** - Bullet or numbered lists
- **VideoSectionEditor** - YouTube/Vimeo embed with preview
- **CalloutSectionEditor** - Styled callout box
- **DividerSectionEditor** - Visual divider

### MediaLibraryModal

Modal dialog for browsing and selecting images.

**Props:**
```typescript
interface MediaLibraryModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSelect: (items: any[]) => void;
  multiple?: boolean;  // Allow multi-select
}
```

### PostSettingsSidebar

Right sidebar with post metadata and settings.

**Props:**
```typescript
interface PostSettingsSidebarProps {
  post: BlogPost;
  onUpdate: (updates: Partial<BlogPost>) => void;
}
```

## API Integration

### Required Endpoints

The application expects these Laravel API endpoints:

#### Posts
```
GET    /api/posts              # List posts
POST   /api/posts              # Create post
GET    /api/posts/{id}         # Get post
PUT    /api/posts/{id}         # Update post
DELETE /api/posts/{id}         # Delete post
POST   /api/posts/draft        # Save as draft
POST   /api/posts/{id}/publish # Publish post
POST   /api/posts/{id}/schedule # Schedule post
```

#### Media
```
GET    /api/media              # List media items
POST   /api/media/upload       # Upload file
GET    /api/media/{id}         # Get media item
DELETE /api/media/{id}         # Delete media
GET    /api/media/search?q=... # Search media
```

#### Categories
```
GET    /api/categories         # List categories
```

### Laravel Controller Examples

**PostController - Save Draft:**
```php
public function saveDraft(Request $request)
{
    $data = $request->validate([
        'title' => 'required|string|max:200',
        'slug' => 'required|string|max:200|unique:posts',
        'sections' => 'required|json',
        'category' => 'required|in:Blog,News,Events',
        'status' => 'required|in:draft,published,scheduled',
        'meta_title' => 'nullable|string|max:60',
        'meta_description' => 'nullable|string|max:160',
        'featured_image' => 'nullable|string',
        'author' => 'nullable|string|max:100',
    ]);

    $post = Post::create($data);

    return response()->json([
        'success' => true,
        'data' => $post,
        'message' => 'Draft saved successfully',
    ]);
}
```

**MediaController - Upload:**
```php
public function upload(Request $request)
{
    $file = $request->file('file');
    
    $path = $file->store('blog-images', 'public');
    
    $media = Media::create([
        'url' => Storage::url($path),
        'filename' => $file->getClientOriginalName(),
        'size' => $file->getSize(),
        'mime_type' => $file->getMimeType(),
    ]);

    return response()->json([
        'success' => true,
        'data' => $media,
    ]);
}
```

### React Query Hooks

All API calls are handled through custom React Query hooks:

```typescript
// Save draft
const { mutate: saveDraft } = useSaveBlogDraft();

// Publish post
const { mutate: publish } = usePublishBlogPost(postId);

// Upload files
const { mutate: upload } = useUploadMedia();

// Get media library
const { data: mediaItems } = useMediaLibrary(page, search);
```

## Usage

### Create New Post

Navigate to `/dashboard/blog-builder`:

```tsx
// This page has automatic API integration
<BlogBuilder
  onSaveDraft={handleSaveDraft}
  onPublish={handlePublish}
/>
```

### Edit Existing Post

Navigate to `/dashboard/blog-builder/123`:

```tsx
// The [postId] dynamic route handles loading
const { data: post } = useBlogPost(postId);

<BlogBuilder
  initialPost={post}
  onSaveDraft={handleSaveDraft}
  onPublish={handlePublish}
/>
```

### Add Sections

Click "Add Section" button to open the section menu. Select a section type:

```typescript
const handleAddSection = (type: SectionType) => {
  const newSection = createEmptySection(type);
  // Section is added and automatically focused
};
```

### Drag to Reorder

Click and drag the grip handle to reorder sections. The editor uses dnd-kit for accessible drag-and-drop.

### Auto-Save

Posts are automatically saved as drafts every 10 seconds. The auto-save indicator shows:
- "Saving..." - Network request in progress
- "Saved ✓" - Successfully saved
- "Save failed" - Error state

## Styling

### TailwindCSS Classes

The editor uses standard TailwindCSS utilities. Key classes:

```typescript
// Main layout
'flex flex-col min-h-screen'
'grid grid-cols-1 lg:grid-cols-3'

// Sections
'border rounded-lg bg-white'
'p-4 space-y-3'

// Responsive
'hidden lg:block'
'max-w-2xl mx-auto'

// States
'border-blue-500 bg-blue-50 ring-2 ring-blue-200'
'text-gray-500 hover:text-gray-600'
```

### Customizing Theme

Colors can be customized in `tailwind.config.js`:

```javascript
theme: {
  extend: {
    colors: {
      primary: '#3B82F6',
      success: '#10B981',
      warning: '#F59E0B',
    },
  },
}
```

## Accessibility

The blog builder includes:

- ✅ Keyboard navigation (Tab, arrow keys, Enter)
- ✅ Drag-and-drop keyboard support (Space to grab)
- ✅ ARIA labels on all buttons
- ✅ Color contrast compliance (WCAG AA)
- ✅ Focus indicators on interactive elements
- ✅ Semantic HTML structure

### Keyboard Shortcuts

```
Tab             - Navigate between sections
Enter/Space     - Select/activate button
Ctrl+S          - Save draft (implement with onKeyDown)
Escape          - Close modals
```

## Performance Optimization

### Code Splitting

Components are automatically code-split by Next.js App Router:

```typescript
// Page component (loaded on demand)
import { BlogBuilder } from '@/components/blog-builder';

// This component code is only loaded when the route is accessed
```

### Query Caching

React Query manages caching automatically:

```typescript
// Stale time: 5 minutes (won't refetch if data is newer)
// GC time: 10 minutes (keeps data in memory for 10 min after last use)
// Results in minimal API calls
```

### Image Optimization

Use Next.js Image component for featured images:

```tsx
import Image from 'next/image';

<Image
  src={post.featured_image}
  alt={post.title}
  width={800}
  height={600}
  priority
/>
```

### Debounced Auto-Save

Auto-save is debounced by 500ms to prevent excessive API calls:

```typescript
debounce((post) => saveDraft(post), 500)
```

## Troubleshooting

### Auto-Save Not Working

1. Check `.env.local` has correct API URL
2. Verify network requests in DevTools Network tab
3. Check browser console for errors
4. Ensure `onSaveDraft` callback is provided

### Images Not Uploading

1. Verify file size < 5MB
2. Check MIME types (jpg, png, gif, webp)
3. Ensure `/api/media/upload` endpoint exists
4. Check Laravel file storage configuration

### Sections Not Dragging

1. Verify dnd-kit is installed
2. Check `DndContext` wraps `SortableContext`
3. Each section should have unique ID
4. Verify `useSortable` hook is called

### API Errors

1. Check CORS configuration in Laravel
2. Verify authentication headers if needed
3. Check request/response format matches API
4. Review Laravel validation rules

### Performance Issues

1. Check React Query DevTools: `npm install @tanstack/react-query-devtools`
2. Profile with React DevTools Profiler
3. Check for unnecessary re-renders
4. Verify image optimization

## Advanced Usage

### Custom Section Type

To add a new section type:

1. Add to `SectionType` union in `blogBuilderTypes.ts`
2. Create editor component `CustomSectionEditor.tsx`
3. Import in `SectionRenderer.tsx` and add case
4. Add to `SECTION_TYPES` in `blogBuilderConfig.ts`

### Custom Styling

Override default styles:

```typescript
// In css file
.blog-editor .section-card {
  @apply border-2 border-purple-500;
}

.blog-editor .section-card.selected {
  @apply ring-4 ring-purple-200;
}
```

### Multi-Language Support

Wrap strings with i18n:

```typescript
import { useTranslation } from 'next-i18next';

export function BlogBuilder() {
  const { t } = useTranslation('blog-builder');
  
  return <h1>{t('editor.title')}</h1>;
}
```

## Support & Resources

- [dnd-kit Documentation](https://docs.dndkit.com/)
- [React Query Documentation](https://tanstack.com/query/latest)
- [shadcn/ui Components](https://ui.shadcn.com/)
- [TailwindCSS Documentation](https://tailwindcss.com/)
- [Next.js Documentation](https://nextjs.org/docs)

---

**Version:** 1.0.0  
**Last Updated:** 2026-03-12  
**License:** MIT
