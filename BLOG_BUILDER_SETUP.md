# Blog Builder - Quick Start Guide (5 Minutes)

## Installation

### Step 1: Install Dependencies

```bash
cd mindspark
npm install @dnd-kit/core @dnd-kit/sortable @dnd-kit/utilities uuid
npm install -D @types/uuid
```

### Step 2: Add shadcn/ui Components

```bash
npx shadcn-ui@latest add button input textarea select dialog tabs
```

### Step 3: Configure Environment

Create `.env.local`:

```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api
```

### Step 4: Copy Files

All files are already created:
- ✅ Components: `components/blog-builder/`
- ✅ Hooks: `hooks/useBlogBuilder.ts`
- ✅ Types: `lib/blogBuilder*.ts`
- ✅ Pages: `app/dashboard/blog-builder/`

## Quick Usage

### Access the Editor

**Create new post:**
```
http://localhost:3000/dashboard/blog-builder
```

**Edit existing post:**
```
http://localhost:3000/dashboard/blog-builder/123
```

### Basic Example

```typescript
'use client';

import { BlogBuilder } from '@/components/blog-builder';
import { useSaveBlogDraft, usePublishBlogPost } from '@/hooks/useBlogBuilder';

export default function BlogPage() {
  const saveDraft = useSaveBlogDraft();
  const publish = usePublishBlogPost();

  return (
    <BlogBuilder
      onSaveDraft={(post) => saveDraft.mutateAsync(post)}
      onPublish={(post) => publish.mutateAsync()}
    />
  );
}
```

## API Endpoints Required

Your Laravel API needs these endpoints:

```
POST   /api/posts/draft        - Save draft
POST   /api/posts              - Create post
PUT    /api/posts/{id}         - Update post
DELETE /api/posts/{id}         - Delete post
POST   /api/posts/{id}/publish - Publish
POST   /api/media/upload       - Upload images
GET    /api/media              - List media
GET    /api/categories         - Get categories
```

### Laravel Response Format

```php
return response()->json([
    'success' => true,
    'data' => $post,
    'message' => 'Post saved successfully'
]);
```

## Features

✨ **Drag-and-drop sections**
✨ **10 content types** (text, image, video, quote, etc.)
✨ **Auto-save** every 10 seconds
✨ **Media library** with upload
✨ **SEO settings** (meta title, description)
✨ **Post scheduling**
✨ **Featured image**
✨ **Category selection**
✨ **Auto-generated slugs**
✨ **Preview mode**

## Section Types

1. **Text** - Markdown support
2. **Heading** - H1-H6 levels
3. **Image** - Upload, URL, or media library
4. **Gallery** - Multiple images with reordering
5. **Quote** - Text with author
6. **Bullet List** - Unorganized list
7. **Numbered List** - Organized list
8. **Video** - YouTube or Vimeo embed
9. **Callout** - Tip, Important, or Note
10. **Divider** - Visual separator

## Customization

### Change Auto-Save Interval

Edit `lib/blogBuilderConfig.ts`:

```typescript
AUTOSAVE: {
  enabled: true,
  interval: 10000,  // Change this (milliseconds)
  debounce: 500,
}
```

### Change API Base URL

Edit `.env.local`:

```env
NEXT_PUBLIC_API_URL=https://your-domain.com/api
```

### Add Custom Section Type

1. Add to `blogBuilderTypes.ts` in `SectionType` union
2. Create editor: `components/blog-builder/CustomSectionEditor.tsx`
3. Add to `SectionRenderer.tsx` switch statement
4. Add to `blogBuilderConfig.ts` SECTION_TYPES array

## Testing with Mock Data

The media library uses mock data by default. Replace with API calls:

```typescript
// In MediaLibraryModal.tsx, replace mockMediaItems with:
const { data: mediaItems } = useMediaLibrary(page, search);
```

## Development Workflow

```bash
# Start Next.js dev server
npm run dev

# Visit http://localhost:3000/dashboard/blog-builder
# Start creating posts!

# Check auto-save in DevTools Network tab
# Posts save every 10 seconds
```

## Common Issues

### "Cannot find module '@/components/blog-builder'"
- Make sure all component files are created in `components/blog-builder/`
- Check `tsconfig.json` has correct path aliases

### API requests failing
- Check `.env.local` has correct API URL
- Verify Laravel API is running
- Check Laravel CORS configuration

### Drag-and-drop not working
- Verify dnd-kit is installed: `npm list @dnd-kit/core`
- Check browser console for errors
- Ensure sections have unique IDs

### Images not displaying
- Check image URL is publicly accessible
- Verify MIME type is supported
- Check file size < 5MB

## Next Steps

1. ✅ Configure API endpoints in Laravel
2. ✅ Test with a sample post
3. ✅ Customize styling if needed
4. ✅ Add authentication if required
5. ✅ Deploy to production

## File Structure

```
mindspark/
├── components/blog-builder/          # 16 components
│   ├── BlogBuilder.tsx              # Main orchestrator
│   ├── SectionCard.tsx              # Section wrapper
│   ├── SectionRenderer.tsx          # Routes to editors
│   ├── [SectionEditors].tsx         # 10 section types
│   ├── AddSectionMenu.tsx           # Add section button
│   ├── MediaLibraryModal.tsx        # Image picker
│   ├── PostSettingsSidebar.tsx      # Settings panel
│   ├── AutoSaveIndicator.tsx        # Save status
│   └── index.ts                     # Barrel export
├── hooks/
│   └── useBlogBuilder.ts            # React Query hooks
├── lib/
│   ├── blogBuilderTypes.ts          # TypeScript types
│   ├── blogBuilderUtils.ts          # Helper functions
│   └── blogBuilderConfig.ts         # Configuration
└── app/dashboard/blog-builder/
    ├── page.tsx                      # Create new
    └── [postId]/page.tsx             # Edit existing
```

## Documentation

- `BLOG_BUILDER_FRONTEND.md` - Complete guide with all features
- `BLOG_BUILDER_SETUP.md` - This quick start guide
- Code comments explain key functions

## Support

If you need help:

1. Check the main documentation: `BLOG_BUILDER_FRONTEND.md`
2. Review component source code comments
3. Check Laravel API responses in DevTools Network tab
4. Look at React Query DevTools (install with: `npm install @tanstack/react-query-devtools`)

---

**Ready to create some amazing blog posts!** 🚀
