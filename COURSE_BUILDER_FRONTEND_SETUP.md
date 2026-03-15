# 🚀 Course Builder Setup Guide

## Quick Start (5 minutes)

### Step 1: Install Dependencies

```bash
cd mindspark

npm install \
  @tanstack/react-query \
  @tanstack/react-query-devtools \
  @dnd-kit/core \
  @dnd-kit/sortable \
  @dnd-kit/utilities \
  @dnd-kit/announcements \
  lucide-react
```

### Step 2: Configure shadcn/ui Components

```bash
# Install shadcn/ui components used by Course Builder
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
npx shadcn-ui@latest add toaster
```

### Step 3: Environment Configuration

Create or update `.env.local`:

```env
# API Configuration
NEXT_PUBLIC_API_URL=http://localhost:8000/api

# Optional: Development
NEXT_PUBLIC_DEBUG=false
```

### Step 4: Layout Setup (If needed)

Ensure your app layout includes the `Toaster` component for notifications:

```typescript
// app/layout.tsx
import { Toaster } from '@/components/ui/toaster';
import { QueryClientProvider } from '@tanstack/react-query';
import { queryClient } from '@/lib/queryClient';

export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html>
      <body>
        <QueryClientProvider client={queryClient}>
          {children}
          <Toaster />
        </QueryClientProvider>
      </body>
    </html>
  );
}
```

### Step 5: Create Query Client (If needed)

Create `lib/queryClient.ts`:

```typescript
import { QueryClient } from '@tanstack/react-query';

export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 1000 * 60 * 5, // 5 minutes
      gcTime: 1000 * 60 * 10, // 10 minutes
      retry: 1,
    },
    mutations: {
      retry: 1,
    },
  },
});
```

### Step 6: Update TypeScript Paths (Optional)

In `tsconfig.json`, ensure paths are configured:

```json
{
  "compilerOptions": {
    "baseUrl": ".",
    "paths": {
      "@/*": ["./*"]
    }
  }
}
```

---

## File Structure Reference

Files created for the Course Builder:

```
mindspark/
├── app/
│   └── dashboard/
│       └── course-builder/
│           └── [courseId]/
│               └── page.tsx
├── components/
│   └── course-builder/
│       ├── CourseBuilder.tsx
│       ├── CourseHeader.tsx
│       ├── ModuleList.tsx
│       ├── ModuleItem.tsx
│       ├── LessonItem.tsx
│       ├── LessonEditor.tsx
│       └── index.ts
├── hooks/
│   └── useCourseBuilder.ts
├── lib/
│   ├── types.ts
│   ├── courseBuilderUtils.ts
│   └── courseBuilderConfig.ts
└── COURSE_BUILDER_FRONTEND.md
```

---

## API Integration

### Verify API Endpoints

Before running, ensure your Laravel backend has these endpoints:

```
GET    /api/courses/{id}
GET    /api/courses/{id}/modules
POST   /api/courses/{id}/modules
GET    /api/modules/{id}
PUT    /api/modules/{id}
DELETE /api/modules/{id}
POST   /api/modules/{id}/lessons
GET    /api/lessons/{id}
PUT    /api/lessons/{id}
DELETE /api/lessons/{id}
POST   /api/courses/{id}/publish
```

See `COURSE_BUILDER.md` (PHP version) for backend implementation reference.

---

## Usage

### Access Course Builder

Navigate to:
```
http://localhost:3000/dashboard/course-builder/[courseId]
```

Replace `[courseId]` with actual course ID, e.g.:
```
http://localhost:3000/dashboard/course-builder/1
```

### Features Available

✅ Drag-and-drop modules  
✅ Drag-and-drop lessons within modules  
✅ Add/edit/delete modules  
✅ Add/edit/delete lessons  
✅ Video URL support (YouTube/Vimeo)  
✅ Autosave with debouncing  
✅ Course statistics  
✅ Publish course  

---

## Development

### Run Development Server

```bash
npm run dev
```

Then open:
```
http://localhost:3000/dashboard/course-builder/1
```

### Debugging

#### React Query DevTools

Import and add to your layout:

```typescript
import { ReactQueryDevtools } from '@tanstack/react-query-devtools';

export default function RootLayout({ children }) {
  return (
    <QueryClientProvider client={queryClient}>
      {children}
      <ReactQueryDevtools initialIsOpen={false} />
    </QueryClientProvider>
  );
}
```

Open DevTools:
- Press `Ctrl+Shift+I` (or `Cmd+Option+I` on Mac)
- Look for "React Query" tab

#### Network Debugging

Monitor API calls in browser DevTools:
1. Open DevTools (`F12`)
2. Go to "Network" tab
3. Perform actions in course builder
4. Inspect requests and responses

---

## Configuration Customization

### Adjust Autosave Delay

In `lib/courseBuilderConfig.ts`:

```typescript
AUTOSAVE: {
  DEBOUNCE_MS: 3000, // Change from 2000ms to 3000ms (3 seconds)
}
```

### Change API Timeout

In `lib/courseBuilderConfig.ts`:

```typescript
API: {
  TIMEOUT: 60000, // Change from 30s to 60s
}
```

### Modify Video Platforms

In `lib/courseBuilderUtils.ts`, update `getVideoPlatform()` function to add support for additional platforms (Dailymotion, etc.)

---

## Troubleshooting

### Issue: "Cannot find module '@/components/ui/...'"

**Solution**: Ensure all shadcn/ui components are installed:

```bash
npx shadcn-ui@latest add button
npx shadcn-ui@latest add card
# etc...
```

### Issue: API calls return 404

**Solution**: 
1. Verify `NEXT_PUBLIC_API_URL` in `.env.local`
2. Ensure backend API is running
3. Check network tab in DevTools

### Issue: Drag-and-drop not working

**Solution**:
1. Verify `@dnd-kit/core` is installed
2. Check browser console for errors
3. Ensure pointer events are enabled on elements

### Issue: Video preview not showing

**Solution**:
1. Verify YouTube/Vimeo URL is correct
2. Check `getEmbedUrl()` transforms URL properly
3. Inspect iframe in DevTools

### Issue: Slow performance

**Solution**:
1. Monitor React Query cache in DevTools
2. Reduce number of modules/lessons displayed at once
3. Check API response times
4. Profile with Next.js Analytics

---

## Production Deployment

### Build for Production

```bash
npm run build
npm run start
```

### Deploy to Vercel

```bash
# Connect your GitHub repo
vercel --prod

# Or push to GitHub and Vercel auto-deploys
git push origin main
```

### Environment Variables (Production)

Set in Vercel dashboard or CI/CD:

```
NEXT_PUBLIC_API_URL=https://api.yourdomain.com/api
```

### Performance Optimization

1. **Enable caching:**
   - Set appropriate `staleTime` in React Query
   - Use `gcTime` for garbage collection

2. **Compress assets:**
   - Next.js handles this automatically
   - Verify in Vercel Analytics

3. **Monitor:**
   - Enable Web Vitals in Vercel Analytics
   - Set up error tracking (Sentry)

---

## Testing

### Run Tests

```bash
npm run test
```

### Test Coverage

```bash
npm run test -- --coverage
```

### E2E Testing (Optional)

Set up Cypress or Playwright:

```bash
npm install -D cypress
npx cypress open
```

---

## Next Steps

1. ✅ Complete setup following this guide
2. 🧪 Test the course builder interface
3. 📝 Create sample courses
4. 🔗 Integrate with admin dashboard
5. 🚀 Deploy to production

---

## Support

### Documentation
- [Next.js Docs](https://nextjs.org/docs)
- [React Query Docs](https://tanstack.com/query/docs)
- [dnd-kit Docs](https://docs.dndkit.com)
- [shadcn/ui Docs](https://ui.shadcn.com)

### Community
- GitHub Issues: Report bugs
- Discussions: Ask questions

---

**Setup Time**: ~10 minutes  
**Difficulty**: ⭐⭐☆☆☆ (Easy to Moderate)  
**Status**: Ready for Production ✅
