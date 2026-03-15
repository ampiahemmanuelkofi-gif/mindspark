/**
 * Course Builder Configuration & Type Definitions
 * 
 * This file contains constants and configurations used throughout
 * the course builder application.
 */

export const COURSE_BUILDER_CONFIG = {
  API: {
    BASE_URL: process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api',
    TIMEOUT: 30000,
  },
  
  DRAG_DROP: {
    DISTANCE: 8, // Minimum distance before drag initiates
    ANIMATION_DURATION: 150, // ms
  },
  
  AUTOSAVE: {
    DEBOUNCE_MS: 2000, // 2 seconds
    ENABLED: true,
  },
  
  VALIDATION: {
    MIN_COURSE_LESSONS: 1,
    MAX_TITLE_LENGTH: 255,
    MAX_DESCRIPTION_LENGTH: 5000,
    MAX_VIDEO_URL_LENGTH: 500,
    MIN_DURATION_MINUTES: 0,
    MAX_DURATION_MINUTES: 600, // 10 hours
  },
  
  CACHE: {
    STALE_TIME: 1000 * 60 * 5, // 5 minutes
    GC_TIME: 1000 * 60 * 10, // 10 minutes
  },
  
  VIDEO_PLATFORMS: {
    YOUTUBE: {
      name: 'YouTube',
      domains: ['youtube.com', 'youtu.be'],
      embedBaseUrl: 'https://www.youtube.com/embed',
      thumbnailBaseUrl: 'https://img.youtube.com/vi',
    },
    VIMEO: {
      name: 'Vimeo',
      domains: ['vimeo.com'],
      embedBaseUrl: 'https://player.vimeo.com/video',
    },
  },

  UI: {
    TOAST_DURATION: 3000,
    MODAL_ANIMATION: 'fade-in-out',
  },
};

// Default pagination settings
export const PAGINATION_DEFAULTS = {
  PAGE_SIZE: 20,
  MAX_PAGE_SIZE: 100,
};

// Lesson types for filtering
export const LESSON_TYPES = {
  VIDEO: 'video',
  TEXT: 'text',
  QUIZ: 'quiz',
  ASSIGNMENT: 'assignment',
} as const;

// Course statuses
export const COURSE_STATUSES = {
  DRAFT: 'draft',
  PUBLISHED: 'published',
  ARCHIVED: 'archived',
} as const;

// Sortable IDs generator
export const createSortableId = (type: string, id: number): string => `${type}-${id}`;

export const parseSortableId = (id: string): { type: string; id: number } => {
  const [type, idStr] = id.split('-');
  return { type, id: parseInt(idStr, 10) };
};
