// Utility functions for Course Builder

import { Module, Lesson, DragItem } from '@/lib/types';

/**
 * Calculate estimated course duration in minutes
 */
export function calculateCourseDuration(modules: Module[]): number {
  return modules.reduce((total, module) => {
    const moduleDuration = module.lessons.reduce(
      (sum, lesson) => sum + (lesson.duration_minutes || 0),
      0
    );
    return total + moduleDuration;
  }, 0);
}

/**
 * Calculate statistics for course
 */
export function calculateCourseStats(modules: Module[]) {
  const totalModules = modules.length;
  const totalLessons = modules.reduce((sum, m) => sum + m.lessons.length, 0);
  const estimatedDuration = calculateCourseDuration(modules);

  return {
    total_modules: totalModules,
    total_lessons: totalLessons,
    estimated_duration: estimatedDuration,
    estimated_duration_hours: Math.ceil(estimatedDuration / 60),
  };
}

/**
 * Format duration in minutes to readable string
 */
export function formatDuration(minutes: number): string {
  if (minutes < 60) {
    return `${minutes}m`;
  }
  const hours = Math.floor(minutes / 60);
  const mins = minutes % 60;
  return mins > 0 ? `${hours}h ${mins}m` : `${hours}h`;
}

/**
 * Generate slug from title
 */
export function generateSlug(title: string): string {
  return title
    .toLowerCase()
    .trim()
    .replace(/[^\w\s-]/g, '')
    .replace(/[\s_]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

/**
 * Reorder array items based on new order
 */
export function reorderItems<T extends { id: number; order: number }>(
  items: T[],
  sourceIndex: number,
  destinationIndex: number
): T[] {
  const result = Array.from(items);
  const [movedItem] = result.splice(sourceIndex, 1);
  result.splice(destinationIndex, 0, movedItem);

  return result.map((item, index) => ({
    ...item,
    order: index,
  }));
}

/**
 * Validate drag and drop source and destination
 */
export function isValidDropTarget(dragItem: DragItem, dropZone: string): boolean {
  if (dragItem.type === 'module' && dropZone === 'module-list') {
    return true;
  }
  if (dragItem.type === 'lesson' && dropZone === `module-${dragItem.moduleId}`) {
    return true;
  }
  return false;
}

/**
 * Get video platform from URL
 */
export function getVideoPlatform(url: string): 'youtube' | 'vimeo' | 'other' | null {
  if (!url) return null;
  if (url.includes('youtube.com') || url.includes('youtu.be')) return 'youtube';
  if (url.includes('vimeo.com')) return 'vimeo';
  return 'other';
}

/**
 * Transform YouTube URL to embed URL
 */
export function getYoutubeThumbnail(url: string): string | null {
  if (!url) return null;

  let videoId: string | null = null;

  // Try to extract from different YouTube URL formats
  const youtubeRegex =
    /(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([^&\n?#]+)/;
  const match = url.match(youtubeRegex);
  if (match) {
    videoId = match[1];
  }

  return videoId ? `https://img.youtube.com/vi/${videoId}/hqdefault.jpg` : null;
}

/**
 * Transform video URL to embeddable format
 */
export function getEmbedUrl(url: string): string | null {
  if (!url) return null;

  const platform = getVideoPlatform(url);

  if (platform === 'youtube') {
    const videoId = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\n?#]+)/)?.[1];
    return videoId ? `https://www.youtube.com/embed/${videoId}` : null;
  }

  if (platform === 'vimeo') {
    const videoId = url.match(/vimeo\.com\/(\d+)/)?.[1];
    return videoId ? `https://player.vimeo.com/video/${videoId}` : null;
  }

  return url;
}

/**
 * Check if lesson has valid video
 */
export function hasValidVideo(lessonVideoUrl: string | undefined): boolean {
  if (!lessonVideoUrl) return false;
  const platform = getVideoPlatform(lessonVideoUrl);
  return platform !== null;
}

/**
 * Create order map for API
 */
export function createOrderMap<T extends { id: number }>(items: T[]): Record<number, number> {
  return items.reduce(
    (acc, item, index) => {
      acc[item.id] = index;
      return acc;
    },
    {} as Record<number, number>
  );
}

/**
 * Debounce function for autosave
 */
export function debounce<T extends (...args: any[]) => any>(
  func: T,
  wait: number
): (...args: Parameters<T>) => void {
  let timeout: NodeJS.Timeout;

  return function executedFunction(...args: Parameters<T>) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };

    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

/**
 * Merge modules with updated data
 */
export function updateModuleInList(modules: Module[], updatedModule: Module): Module[] {
  return modules.map((m) => (m.id === updatedModule.id ? updatedModule : m));
}

/**
 * Merge lesson with updated data
 */
export function updateLessonInModule(
  modules: Module[],
  lessonId: number,
  updatedLesson: Lesson
): Module[] {
  return modules.map((m) => ({
    ...m,
    lessons: m.lessons.map((l) => (l.id === lessonId ? updatedLesson : l)),
  }));
}
