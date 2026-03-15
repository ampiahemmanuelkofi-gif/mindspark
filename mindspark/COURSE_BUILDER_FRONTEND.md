# 🎓 Next.js Modern Course Builder - Implementation Guide

## Overview

A production-ready, drag-and-drop course builder interface for modern LMS platforms built with Next.js, React, TailwindCSS, shadcn/ui, and React Query.

**Key Features:**
- ✨ Intuitive drag-and-drop interface
- 🎬 Video support (YouTube, Vimeo)
- 💾 Autosave with debouncing
- 📊 Course analytics and progress tracking
- 🎨 Modern, responsive design
- ⚡ Real-time updates
- 🔄 Two-column layout (structure + editor)

---

## Project Structure

```
mindspark/
├── app/
│   └── dashboard/
│       └── course-builder/
│           └── [courseId]/
│               └── page.tsx              # Page component
├── components/
│   └── course-builder/
│       ├── CourseBuilder.tsx             # Main component
│       ├── CourseHeader.tsx              # Course header with stats
│       ├── ModuleList.tsx                # Module drag-drop list
│       ├── ModuleItem.tsx                # Individual module
│       ├── LessonItem.tsx                # Individual lesson
│       ├── LessonEditor.tsx              # Lesson detail editor
│       └── index.ts                      # Barrel export
├── hooks/
│   └── useCourseBuilder.ts               # React Query hooks
├── lib/
│   ├── types.ts                          # TypeScript interfaces
│   └── courseBuilderUtils.ts             # Utility functions
```

---

## Installation

### 1. Install Dependencies

```bash
npm install \
  @tanstack/react-query \
  @dnd-kit/core \
  @dnd-kit/sortable \
  @dnd-kit/utilities \
  lucide-react
```

### 2. Environment Setup

Create `.env.local`:

```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api
```

### 3. Tailwind & shadcn/ui

Ensure these are configured in your Next.js project:

```bash
# If not already installed
npx shadcn-ui@latest init
npx shadcn-ui@latest add button
npx shadcn-ui@latest add card
npx shadcn-ui@latest add input
npx shadcn-ui@latest add textarea
npx shadcn-ui@latest add label
npx shadcn-ui@latest add badge
npx shadcn-ui@latest add tabs
npx shadcn-ui@latest add switch
npx shadcn-ui@latest add alert-dialog
npx shadcn-ui@latest add use-toast
```

---

## Components Overview

### CourseBuilder
Main orchestrator component that manages state and coordinates all child components.

```typescript
<CourseBuilder 
  courseId={1}
  onBack={() => router.back()}
/>
```

**State Management:**
- Local modules state
- Selected lesson tracking
- Unsaved changes tracking
- Course statistics

**Handlers:**
- Module CRUD operations
- Lesson CRUD operations
- Drag-and-drop reordering
- Course publishing

### CourseHeader
Displays course metadata and action buttons.

**Features:**
- Course title and ID
- Publication status badge
- Course statistics (modules, lessons, duration, students)
- Action buttons (Save, Preview, Publish)

### ModuleList
Drag-and-drop container for modules with expansion/collapse.

**Features:**
- SortableJS integration
- Expand/collapse modules
- Add new modules
- Visual feedback during drag

### ModuleItem
Individual module card with lesson management.

**Features:**
- Drag handle for reordering
- Inline title editing
- Lesson count badge
- Add/delete lesson buttons
- Expandable to show lessons

### LessonItem
Individual lesson row within module.

**Features:**
- Drag handle for reordering
- Click to select and edit
- Inline title editing
- Duration display
- Free preview badge
- Quick delete button

### LessonEditor
Right-side panel for detailed lesson editing.

**Tabs:**
1. **Content** - Title, slug, description, duration
2. **Video** - Video URL input with live preview
3. **Settings** - Free preview toggle, metadata

**Features:**
- Autosave with 2s debounce
- Video preview (YouTube/Vimeo)
- Thumbnail display
- Markdown support in description
- Metadata display (ID, created, updated dates)

### CourseHeader
Top bar with course info and quick actions.

**Displays:**
- Course title
- Publication status
- Statistics cards (modules, lessons, duration, students)
- Action buttons

---

## API Integration

### React Query Hooks

All API operations are managed through hooks:

```typescript
// Fetching
const { data: course } = useCourse(courseId);
const { data: modules } = useModules(courseId);
const { data: lesson } = useLesson(lessonId);

// Creating
const createModuleMutation = useCreateModule(courseId);
const createLessonMutation = useCreateLesson();

// Updating
const updateModuleMutation = useUpdateModule();
const updateLessonMutation = useUpdateLesson();

// Deleting
const deleteModuleMutation = useDeleteModule();
const deleteLessonMutation = useDeleteLesson();

// Bulk Operations
const reorderModulesMutation = useReorderModules(courseId);
const reorderLessonsMutation = useReorderLessons();

// Publishing
const publishCourseMutation = usePublishCourse();
```

### API Endpoints Expected

```
GET    /api/courses/:id                    - Get course
GET    /api/courses/:id/modules            - Get modules
GET    /api/modules/:id/lessons            - Get lessons
GET    /api/lessons/:id                    - Get lesson

POST   /api/courses/:id/modules            - Create module
POST   /api/modules/:id/lessons            - Create lesson
POST   /api/courses/:id/modules/reorder    - Reorder modules
POST   /api/modules/:id/lessons/reorder    - Reorder lessons
POST   /api/courses/:id/publish            - Publish course

PUT    /api/modules/:id                    - Update module
PUT    /api/lessons/:id                    - Update lesson

DELETE /api/modules/:id                    - Delete module
DELETE /api/lessons/:id                    - Delete lesson
```

---

## Usage Example

### Basic Implementation

```typescript
'use client';

import { CourseBuilder } from '@/components/course-builder';
import { useParams } from 'next/navigation';

export default function Page() {
  const { courseId } = useParams();

  return (
    <CourseBuilder
      courseId={parseInt(courseId as string)}
      onBack={() => window.history.back()}
    />
  );
}
```

### With Router

```typescript
import { useRouter } from 'next/navigation';
import { CourseBuilder } from '@/components/course-builder';

export default function Page() {
  const router = useRouter();
  const courseId = 1; // From URL params

  return (
    <CourseBuilder
      courseId={courseId}
      onBack={() => router.push('/dashboard/courses')}
    />
  );
}
```

---

## Key Features

### Drag-and-Drop

Uses `@dnd-kit/sortable` for accessible, performant drag-and-drop:

```typescript
// Module reordering
const handleDragEnd = (event: DragEndEvent) => {
  const { active, over } = event;
  // Reorder modules and update API
  const orderMap = createOrderMap(newModules);
  onReorderModules(orderMap);
};

// Lesson reordering within module
<DndContext onDragEnd={handleDragEnd}>
  <SortableContext items={lessonIds} strategy={verticalListSortingStrategy}>
    {lessons.map(lesson => <LessonItem key={lesson.id} ... />)}
  </SortableContext>
</DndContext>
```

### Autosave

2-second debounced autosave for lesson editing:

```typescript
const debouncedAutoSave = useCallback(
  debounce((data: Partial<Lesson>) => {
    if (onAutoSave) {
      onAutoSave(data);
    }
  }, 2000),
  [onAutoSave]
);

handleFieldChange = (field, value) => {
  debouncedAutoSave({ [field]: value });
};
```

### Video Support

Automatic YouTube and Vimeo embed detection:

```typescript
const embedUrl = getEmbedUrl(videoUrl);  // Returns embed-friendly URL
const thumbnail = getYoutubeThumbnail(videoUrl);  // Returns thumbnail

<iframe src={embedUrl} ... />
<img src={thumbnail} alt="Video thumbnail" />
```

### Course Statistics

Real-time calculation from module/lesson data:

```typescript
const stats = calculateCourseStats(modules);
// Returns:
// - total_modules
// - total_lessons
// - estimated_duration (in minutes)
// - estimated_duration_hours
```

---

## Styling

### TailwindCSS Structure

All components use Tailwind for styling:

```typescript
// Example: Module card
<div className="rounded-lg border transition-colors hover:bg-gray-50">
  <div className="border-t border-gray-200 bg-gray-50 p-4">
    {/* Content */}
  </div>
</div>
```

### Color Scheme

- **Primary**: Blue (`border-blue-500`, `bg-blue-50`)
- **Success**: Green (`bg-green-100`, `text-green-800`)
- **Danger**: Red (`text-red-600`, `hover:bg-red-50`)
- **Info**: Gray (`text-gray-600`, `bg-gray-50`)

### Responsive Design

```typescript
// Two-column layout that stacks on mobile
<div className="grid grid-cols-1 lg:grid-cols-3 h-full gap-6">
  {/* Left panel: 1 col on mobile, 1 col on lg */}
  <div className="lg:col-span-1">
    <ModuleList ... />
  </div>
  
  {/* Right panel: 1 col on mobile, 2 cols on lg */}
  <div className="lg:col-span-2">
    <LessonEditor ... />
  </div>
</div>
```

---

## State Management

### Local Component State

```typescript
const [localModules, setLocalModules] = useState<Module[]>([]);
const [selectedLessonId, setSelectedLessonId] = useState<number | undefined>();
const [unsavedChanges, setUnsavedChanges] = useState(false);
```

### Server State (React Query)

```typescript
const { data: course, isLoading } = useCourse(courseId);
const { data: modules } = useModules(courseId);
```

### Immediate Update Pattern

For better UX, update local state immediately while mutations happen in background:

```typescript
handleUpdateLesson = (lessonId, data) => {
  // 1. Update UI immediately
  const updatedModules = localModules.map(m => ({
    ...m,
    lessons: m.lessons.map(l => 
      l.id === lessonId ? { ...l, ...data } : l
    )
  }));
  setLocalModules(updatedModules);
  
  // 2. Persist to server in background
  updateLessonMutation.mutate({ lessonId, lessonData: data });
};
```

---

## Accessibility Features

- ✅ Keyboard navigation for drag-and-drop (`KeyboardSensor`)
- ✅ ARIA labels on buttons and form controls
- ✅ Semantic HTML structure
- ✅ Alert dialogs for destructive actions
- ✅ Focus management in modals

---

## Performance Optimizations

1. **Code Splitting** - Components lazy loaded via Next.js
2. **Query Caching** - React Query handles caching (5min stale time)
3. **Debounced Autosave** - 2s delay prevents excessive API calls
4. **Optimistic Updates** - UI updates before server response
5. **Memoization** - useCallback for event handlers

---

## Error Handling

All operations include error handling with user feedback:

```typescript
catch (error) {
  toast({
    title: 'Error',
    description: 'Failed to update lesson',
    variant: 'destructive',
  });
}
```

Errors displayed via:
- Toast notifications (bottom right)
- Alert dialogs (important confirmations)
- Inline validation messages

---

## Testing

### Unit Tests

```typescript
// Test drag-and-drop reordering
describe('ModuleList', () => {
  it('should reorder modules on drag end', () => {
    const onReorder = jest.fn();
    render(<ModuleList modules={modules} onReorderModules={onReorder} />);
    
    // Simulate drag
    fireEvent.dragEnd({
      active: { id: 'module-1' },
      over: { id: 'module-2' }
    });
    
    expect(onReorder).toHaveBeenCalledWith(expectedOrder);
  });
});
```

### Integration Tests

```typescript
// Test full course builder workflow
describe('CourseBuilder', () => {
  it('should add lesson and update stats', async () => {
    render(<CourseBuilder courseId={1} />);
    
    await userEvent.click(screen.getByText('Add Lesson'));
    
    expect(screen.getByText('1 lesson')).toBeInTheDocument();
  });
});
```

---

## Deployment

### Vercel (Recommended)

```bash
# Connect GitHub repo and push
git push origin main

# Vercel automatically deploys
```

### Self-Hosted

```bash
npm run build
npm run start

# Or use PM2
pm2 start npm --name "course-builder" -- start
```

---

## Browser Support

- ✅ Chrome/Edge 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Mobile browsers (iOS Safari, Chrome Mobile)

---

## Troubleshooting

### Drag-and-drop not working
- Ensure `@dnd-kit/core` is installed
- Check `transform` CSS is applied
- Verify `DndContext` wraps all draggable items

### Videos not previewing
- Check YouTube/Vimeo URL format
- Ensure `getEmbedUrl()` transforms URL correctly
- For custom video players, update `getEmbedUrl()` function

### Autosave not working
- Verify API endpoint is accessible
- Check network tab in DevTools
- Ensure `onAutoSave` callback is provided

### Performance issues
- Check React Query DevTools for stale queries
- Monitor API response times
- Profile with Next.js Analytics

---

## Future Enhancements

- 🎨 Rich text editor (Slate.js) for lesson content
- 📁 File upload for attachments
- 🎯 Quiz builder integration
- 👥 Collaborative editing
- 📱 Mobile app version
- 🔔 Real-time notifications
- 🎭 Lesson templates
- 🔍 Full-text search
- 🌐 Multi-language support

---

## Support & Documentation

- 📚 [Next.js Docs](https://nextjs.org/docs)
- 📚 [React Query Docs](https://tanstack.com/query/latest)
- 📚 [dnd-kit Docs](https://docs.dndkit.com)
- 📚 [shadcn/ui Docs](https://ui.shadcn.com)
- 📚 [TailwindCSS Docs](https://tailwindcss.com/docs)

---

**Version**: 1.0.0  
**Last Updated**: March 12, 2026  
**Status**: Production Ready ✅
