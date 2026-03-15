/**
 * Blog Builder Configuration
 */

export const BLOG_BUILDER_CONFIG = {
  API: {
    baseURL: process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api',
    timeout: 30000,
    headers: {
      'Content-Type': 'application/json',
    },
  },

  AUTOSAVE: {
    enabled: true,
    interval: 10000, // 10 seconds
    debounce: 500, // 500ms debounce before save
  },

  DRAG_DROP: {
    distance: 8,
    animationDuration: 150,
  },

  UPLOAD: {
    maxFileSize: 5 * 1024 * 1024, // 5MB
    allowedMimeTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
    allowedExtensions: ['.jpg', '.jpeg', '.png', '.gif', '.webp'],
  },

  MEDIA_LIBRARY: {
    itemsPerPage: 24,
    gridCols: 6, // responsive: md:grid-cols-2, lg:grid-cols-4, xl:grid-cols-6
  },

  VALIDATION: {
    titleMaxLength: 200,
    slugMaxLength: 200,
    metaTitleMaxLength: 60,
    metaDescriptionMaxLength: 160,
    captionMaxLength: 500,
    authorMaxLength: 100,
  },

  CACHE: {
    staleTime: 1000 * 60 * 5, // 5 minutes
    gcTime: 1000 * 60 * 10, // 10 minutes
  },

  UI: {
    toastDuration: 3000,
  },

  SECTION_TYPES: [
    { id: 'text', label: 'Text', icon: '📝' },
    { id: 'heading', label: 'Heading', icon: '📌' },
    { id: 'image', label: 'Image', icon: '🖼️' },
    { id: 'gallery', label: 'Gallery', icon: '🎨' },
    { id: 'quote', label: 'Quote', icon: '💬' },
    { id: 'bullet-list', label: 'Bullet List', icon: '📋' },
    { id: 'numbered-list', label: 'Numbered List', icon: '📊' },
    { id: 'video', label: 'Video', icon: '🎬' },
    { id: 'callout', label: 'Callout', icon: '⚡' },
    { id: 'divider', label: 'Divider', icon: '✂️' },
  ] as const,

  CATEGORIES: ['Blog', 'News', 'Events'] as const,

  POST_STATUSES: ['draft', 'published', 'scheduled'] as const,

  CALLOUT_TYPES: ['tip', 'important', 'note'] as const,

  HEADING_LEVELS: [1, 2, 3, 4, 5, 6] as const,

  IMAGE_ALIGNMENTS: ['left', 'center', 'right'] as const,

  VIDEO_PLATFORMS: ['youtube', 'vimeo'] as const,
};

/**
 * Default blog post state
 */
export const DEFAULT_BLOG_POST = {
  title: '',
  slug: '',
  sections: [],
  category: 'Blog' as const,
  status: 'draft' as const,
  featured_image: '',
  meta_title: '',
  meta_description: '',
  author: '',
};

/**
 * Section templates for quick creation
 */
export const SECTION_TEMPLATES = {
  text: {
    type: 'text' as const,
    content: '<p>Start typing your content here...</p>',
  },
  heading: {
    type: 'heading' as const,
    level: 2 as const,
    content: 'Heading',
  },
  image: {
    type: 'image' as const,
    url: '',
    alignment: 'center' as const,
    caption: '',
  },
  gallery: {
    type: 'gallery' as const,
    images: [],
  },
  quote: {
    type: 'quote' as const,
    text: 'Add your quote here',
    author: 'Author name',
  },
  bulletList: {
    type: 'bullet-list' as const,
    items: ['Item 1', 'Item 2', 'Item 3'],
  },
  numberedList: {
    type: 'numbered-list' as const,
    items: ['First', 'Second', 'Third'],
  },
  video: {
    type: 'video' as const,
    url: '',
    platform: 'youtube' as const,
  },
  callout: {
    type: 'callout' as const,
    calloutType: 'tip' as const,
    content: 'Important information goes here',
  },
  divider: {
    type: 'divider' as const,
  },
};

/**
 * API endpoint paths
 */
export const API_ENDPOINTS = {
  posts: {
    list: '/posts',
    create: '/posts',
    get: (id: number) => `/posts/${id}`,
    update: (id: number) => `/posts/${id}`,
    delete: (id: number) => `/posts/${id}`,
    saveDraft: '/posts/draft',
    publish: (id: number) => `/posts/${id}/publish`,
    schedule: (id: number) => `/posts/${id}/schedule`,
  },
  media: {
    list: '/media',
    upload: '/media/upload',
    get: (id: number) => `/media/${id}`,
    delete: (id: number) => `/media/${id}`,
    search: (query: string) => `/media/search?q=${query}`,
  },
  categories: {
    list: '/categories',
  },
};

/**
 * Local storage keys
 */
export const STORAGE_KEYS = {
  draftPost: 'blog_draft_post',
  mediaLibraryFilters: 'media_library_filters',
  editorPreferences: 'blog_editor_preferences',
};
