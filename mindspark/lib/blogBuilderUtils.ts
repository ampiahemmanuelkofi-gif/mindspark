/**
 * Blog Builder Utility Functions
 */

import { v4 as uuidv4 } from 'uuid';
import { Section, SectionType, BlogPost } from './blogBuilderTypes';

/**
 * Generate a URL-friendly slug from title
 */
export function generateSlug(title: string): string {
  return title
    .toLowerCase()
    .trim()
    .replace(/[^\w\s-]/g, '') // Remove special characters
    .replace(/\s+/g, '-') // Replace spaces with hyphens
    .replace(/--+/g, '-') // Replace multiple hyphens with single hyphen
    .replace(/^-+|-+$/g, ''); // Remove leading/trailing hyphens
}

/**
 * Create a new empty section of specified type
 */
export function createEmptySection(type: SectionType): Section {
  const id = uuidv4();

  const baseSection = { id };

  switch (type) {
    case 'text':
      return { type, ...baseSection, content: '' };
    case 'heading':
      return { type, ...baseSection, level: 2 as const, content: '' };
    case 'image':
      return { type, ...baseSection, url: '', alignment: 'center' as const };
    case 'gallery':
      return { type, ...baseSection, images: [] };
    case 'quote':
      return { type, ...baseSection, text: '', author: '' };
    case 'bullet-list':
      return { type, ...baseSection, items: [''] };
    case 'numbered-list':
      return { type, ...baseSection, items: [''] };
    case 'video':
      return { type, ...baseSection, url: '', platform: 'youtube' as const };
    case 'callout':
      return { type, ...baseSection, calloutType: 'tip' as const, content: '' };
    case 'divider':
      return { type, ...baseSection };
    default:
      return { type, ...baseSection } as never;
  }
}

/**
 * Reorder sections array (for drag-and-drop)
 */
export function reorderSections(
  sections: Section[],
  from: number,
  to: number
): Section[] {
  const result = Array.from(sections);
  const [removed] = result.splice(from, 1);
  result.splice(to, 0, removed);
  return result;
}

/**
 * Update a section in the array
 */
export function updateSection(
  sections: Section[],
  sectionId: string,
  updates: Partial<Section>
): Section[] {
  return sections.map((section) =>
    section.id === sectionId ? { ...section, ...updates } : section
  );
}

/**
 * Delete a section
 */
export function deleteSection(sections: Section[], sectionId: string): Section[] {
  return sections.filter((section) => section.id !== sectionId);
}

/**
 * Duplicate a section
 */
export function duplicateSection(sections: Section[], sectionId: string): Section[] {
  const index = sections.findIndex((s) => s.id === sectionId);
  if (index === -1) return sections;

  const sectionToDuplicate = sections[index];
  const newSection: Section = {
    ...sectionToDuplicate,
    id: uuidv4(),
  };

  const result = [...sections];
  result.splice(index + 1, 0, newSection);
  return result;
}

/**
 * Get video platform from URL
 */
export function detectVideoPlatform(
  url: string
): 'youtube' | 'vimeo' | null {
  if (!url) return null;

  if (
    url.includes('youtube.com') ||
    url.includes('youtu.be') ||
    url.includes('youtube-nocookie.com')
  ) {
    return 'youtube';
  }

  if (url.includes('vimeo.com')) {
    return 'vimeo';
  }

  return null;
}

/**
 * Extract video ID from YouTube URL
 */
export function getYoutubeVideoId(url: string): string | null {
  const regexes = [
    /(?:https?:\/\/)?(?:www\.)?youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/,
    /(?:https?:\/\/)?(?:www\.)?youtu\.be\/([a-zA-Z0-9_-]+)/,
    /(?:https?:\/\/)?(?:www\.)?youtube-nocookie\.com\/embed\/([a-zA-Z0-9_-]+)/,
  ];

  for (const regex of regexes) {
    const match = url.match(regex);
    if (match) return match[1];
  }

  return null;
}

/**
 * Extract video ID from Vimeo URL
 */
export function getVimeoVideoId(url: string): string | null {
  const regex = /(?:https?:\/\/)?(?:www\.)?vimeo\.com\/(\d+)/;
  const match = url.match(regex);
  return match ? match[1] : null;
}

/**
 * Get embeddable iframe URL
 */
export function getEmbedUrl(url: string, platform: 'youtube' | 'vimeo'): string {
  if (platform === 'youtube') {
    const videoId = getYoutubeVideoId(url);
    return videoId
      ? `https://www.youtube-nocookie.com/embed/${videoId}?rel=0`
      : '';
  }

  if (platform === 'vimeo') {
    const videoId = getVimeoVideoId(url);
    return videoId ? `https://player.vimeo.com/video/${videoId}` : '';
  }

  return '';
}

/**
 * Get YouTube thumbnail URL
 */
export function getYoutubeThumbnail(url: string): string | null {
  const videoId = getYoutubeVideoId(url);
  return videoId
    ? `https://img.youtube.com/vi/${videoId}/maxresdefault.jpg`
    : null;
}

/**
 * Validate a blog post has required fields
 */
export function validateBlogPost(post: BlogPost): string[] {
  const errors: string[] = [];

  if (!post.title?.trim()) {
    errors.push('Title is required');
  }

  if (!post.slug?.trim()) {
    errors.push('Slug is required');
  }

  if (post.sections.length === 0) {
    errors.push('At least one section is required');
  }

  if (post.status === 'scheduled' && !post.scheduled_at) {
    errors.push('Scheduled date is required for scheduled posts');
  }

  return errors;
}

/**
 * Convert sections array to JSON string for storage
 */
export function sectionsToJSON(sections: Section[]): string {
  return JSON.stringify(sections);
}

/**
 * Parse sections from JSON string
 */
export function parseJSON (json: string): Section[] {
  try {
    return JSON.parse(json);
  } catch {
    return [];
  }
}

/**
 * Calculate estimated reading time
 */
export function calculateReadingTime(sections: Section[]): number {
  const wordsPerMinute = 200;
  let totalWords = 0;

  for (const section of sections) {
    if (section.type === 'text' || section.type === 'heading') {
      // Remove HTML tags for word count
      const text = section.content.replace(/<[^>]*>/g, '');
      totalWords += text.split(/\s+/).length;
    } else if (section.type === 'bullet-list' || section.type === 'numbered-list') {
      const items = section.items.join(' ');
      totalWords += items.split(/\s+/).length;
    } else if (section.type === 'quote') {
      totalWords += (section.text + (section.author || '')).split(/\s+/).length;
    }
  }

  return Math.max(1, Math.ceil(totalWords / wordsPerMinute));
}

/**
 * Debounce function with proper typing
 */
export function debounce<T extends (...args: any[]) => any>(
  func: T,
  wait: number
): (...args: Parameters<T>) => void {
  let timeout: NodeJS.Timeout | null = null;

  return function (...args: Parameters<T>) {
    if (timeout) clearTimeout(timeout);
    timeout = setTimeout(() => func(...args), wait);
  };
}

/**
 * Format date to readable string
 */
export function formatDate(date: Date | string): string {
  const d = typeof date === 'string' ? new Date(date) : date;
  return d.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
}

/**
 * Format datetime to localized string
 */
export function formatDateTime(date: Date | string): string {
  const d = typeof date === 'string' ? new Date(date) : date;
  return d.toLocaleString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

/**
 * Image alt text generator
 */
export function generateAltText(filename: string): string {
  return filename
    .replace(/\.[^.]+$/, '') // Remove extension
    .replace(/[_-]/g, ' ')
    .replace(/\b\w/g, (l) => l.toUpperCase());
}

/**
 * Get callout icon by type
 */
export function getCalloutIcon(type: string): string {
  switch (type) {
    case 'tip':
      return '💡';
    case 'important':
      return '⚠️';
    case 'note':
      return '📝';
    default:
      return '📌';
  }
}

/**
 * Get callout color style by type
 */
export function getCalloutStyles(type: string): {
  bg: string;
  border: string;
  text: string;
} {
  switch (type) {
    case 'tip':
      return {
        bg: 'bg-blue-50',
        border: 'border-l-4 border-blue-400',
        text: 'text-blue-900',
      };
    case 'important':
      return {
        bg: 'bg-amber-50',
        border: 'border-l-4 border-amber-400',
        text: 'text-amber-900',
      };
    case 'note':
      return {
        bg: 'bg-gray-50',
        border: 'border-l-4 border-gray-400',
        text: 'text-gray-900',
      };
    default:
      return {
        bg: 'bg-gray-50',
        border: 'border-l-4 border-gray-400',
        text: 'text-gray-900',
      };
  }
}
