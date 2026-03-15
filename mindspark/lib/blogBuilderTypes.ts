/**
 * Blog Builder Type Definitions
 */

export type SectionType = 
  | 'text' 
  | 'heading' 
  | 'image' 
  | 'gallery' 
  | 'quote' 
  | 'bullet-list' 
  | 'numbered-list' 
  | 'video' 
  | 'callout' 
  | 'divider';

export type PostStatus = 'draft' | 'published' | 'scheduled';
export type PostCategory = 'Blog' | 'News' | 'Events';
export type CalloutType = 'tip' | 'important' | 'note';
export type ImageAlignment = 'left' | 'center' | 'right';

export interface TextSection {
  type: 'text';
  id: string;
  content: string; // HTML content from TipTap
}

export interface HeadingSection {
  type: 'heading';
  id: string;
  level: 1 | 2 | 3 | 4 | 5 | 6;
  content: string;
}

export interface ImageSection {
  type: 'image';
  id: string;
  url: string;
  caption?: string;
  alignment: ImageAlignment;
  alt?: string;
}

export interface GallerySection {
  type: 'gallery';
  id: string;
  images: Array<{
    id: string;
    url: string;
    caption?: string;
  }>;
}

export interface QuoteSection {
  type: 'quote';
  id: string;
  text: string;
  author?: string;
}

export interface BulletListSection {
  type: 'bullet-list';
  id: string;
  items: string[];
}

export interface NumberedListSection {
  type: 'numbered-list';
  id: string;
  items: string[];
}

export interface VideoSection {
  type: 'video';
  id: string;
  url: string;
  platform: 'youtube' | 'vimeo';
  title?: string;
}

export interface CalloutSection {
  type: 'callout';
  id: string;
  calloutType: CalloutType;
  content: string;
}

export interface DividerSection {
  type: 'divider';
  id: string;
}

export type Section = 
  | TextSection 
  | HeadingSection 
  | ImageSection 
  | GallerySection 
  | QuoteSection 
  | BulletListSection 
  | NumberedListSection 
  | VideoSection 
  | CalloutSection 
  | DividerSection;

export interface BlogPost {
  id?: number;
  title: string;
  slug: string;
  content: string; // JSON string of sections
  sections: Section[];
  featured_image?: string;
  category: PostCategory;
  status: PostStatus;
  published_at?: string;
  scheduled_at?: string;
  meta_title?: string;
  meta_description?: string;
  author?: string;
  author_id?: number;
  created_at?: string;
  updated_at?: string;
}

export interface DraftPost extends Partial<BlogPost> {
  id?: string;
  title: string;
  sections: Section[];
}

export interface MediaItem {
  id: string | number;
  url: string;
  filename: string;
  size: number;
  mime_type: string;
  created_at: string;
}

export interface AutoSaveState {
  status: 'idle' | 'saving' | 'saved' | 'error';
  lastSaved: Date | null;
  error?: string;
}

export interface BlogBuilderState {
  post: BlogPost;
  unsavedChanges: boolean;
  selectedSectionId: string | null;
  autoSaveState: AutoSaveState;
  isPreviewMode: boolean;
}

export interface DragItem {
  type: 'section';
  id: string;
  index: number;
}

export interface ApiResponse<T> {
  success: boolean;
  data?: T;
  message?: string;
  errors?: Record<string, string[]>;
}
